<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\PaymentService;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class PaymentServiceTest extends TiketinTestCase
{
    private function bookAndCreatePayment(int $qty = 2): array
    {
        $booking = (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => $qty], $this->buyer(), [$this->tickets['VIP'] => ['Andi']]);
        $payment = (new PaymentService())->createPayment($booking, 'va');

        return [$booking, $payment];
    }

    private function webhook(array $payload, ?string $signature = null): array
    {
        $body = json_encode($payload);

        return (new PaymentService())->handleWebhook($body, ['X-Tiketin-Signature' => $signature ?? hash_hmac('sha256', $body, 'test-secret')], '127.0.0.1');
    }

    public function testCreatePaymentUsesBookingTotal(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment();

        $this->assertSame('pending', $payment['payment_status']);
        $this->assertEquals($booking['total_amount'], $payment['amount']);
        $this->assertStringContainsString('payment/sandbox/' . $payment['payment_reference'], $payment['checkout_url']);
    }

    public function testInvalidSignatureIsRejectedAndLogged(): void
    {
        [, $payment] = $this->bookAndCreatePayment();
        $result      = $this->webhook(['event_id' => 'e1', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => (float) $payment['amount']], str_repeat('0', 64));

        $this->assertSame(401, $result['code']);
        $this->seeInDatabase('payment_logs', ['gateway_event_id' => 'e1', 'signature_valid' => 0, 'result' => 'invalid_signature']);
        $this->seeInDatabase('payments', ['id' => $payment['id'], 'payment_status' => 'pending']);
    }

    public function testAmountMismatchIsRejected(): void
    {
        [, $payment] = $this->bookAndCreatePayment();
        $result      = $this->webhook(['event_id' => 'e2', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => 1000]);

        $this->assertSame('amount_mismatch', $result['result']);
        $this->seeInDatabase('payments', ['id' => $payment['id'], 'payment_status' => 'pending']);
    }

    public function testPaidCallbackMovesStockAndIssuesTickets(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment(2);
        $result              = $this->webhook(['event_id' => 'e3', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => (float) $payment['amount']]);

        $this->assertSame(['code' => 200, 'result' => 'paid'], $result);
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'paid']);
        $vip = $this->ticketCategory('VIP');
        $this->assertSame(0, (int) $vip['reserved_qty']);
        $this->assertSame(2, (int) $vip['sold_qty']);

        $tickets = $this->db->table('e_tickets')->get()->getResultArray();
        $this->assertCount(2, $tickets);
        $this->assertSame('Andi', $tickets[0]['attendee_name']);
        $this->assertSame($booking['customer_name'], $tickets[1]['attendee_name'], 'Nama kosong memakai nama pemesan');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $tickets[0]['qr_token']);
        $this->assertNotSame($tickets[0]['qr_token'], $tickets[1]['qr_token']);
    }

    public function testDuplicateCallbackDoesNotIssueDuplicateTickets(): void
    {
        [, $payment] = $this->bookAndCreatePayment(2);
        $payload     = ['event_id' => 'e4', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => (float) $payment['amount']];

        $this->webhook($payload);
        $this->assertSame('duplicate_event', $this->webhook($payload)['result']);
        $payload['event_id'] = 'e5';
        $this->assertSame('already_paid', $this->webhook($payload)['result']);

        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());
        $this->assertSame(2, (int) $this->ticketCategory('VIP')['sold_qty']);
    }

    public function testFailedCallbackKeepsBookingPendingForRetry(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment();
        $this->webhook(['event_id' => 'e6', 'reference' => $payment['payment_reference'], 'status' => 'failed', 'amount' => (float) $payment['amount']]);

        $this->seeInDatabase('payments', ['id' => $payment['id'], 'payment_status' => 'failed']);
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'pending']);

        $retry = (new PaymentService())->createPayment($booking, 'qris');
        $this->assertNotSame($payment['payment_reference'], $retry['payment_reference']);
    }

    public function testLatePaymentRecoversBookingWhenStockAvailable(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment(1);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 5)]);
        (new BookingService())->expireOverdue();

        $this->assertSame('paid', (new PaymentService())->markPaid((int) $payment['id']));
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'paid']);
        $this->assertSame(1, (int) $this->ticketCategory('VIP')['sold_qty']);
        $this->assertSame(0, (int) $this->ticketCategory('VIP')['reserved_qty']);
    }

    public function testLatePaymentWithoutStockNeedsRefund(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment(1);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 5)]);
        (new BookingService())->expireOverdue();
        $this->db->table('ticket_categories')->where('id', $this->tickets['VIP'])->update(['sold_qty' => 10]);

        $this->assertSame('needs_refund', (new PaymentService())->markPaid((int) $payment['id']));
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'expired']);
        $this->assertSame(0, $this->db->table('e_tickets')->countAllResults());
    }

    public function testRefundCancelsTicketsAndRestoresStock(): void
    {
        [$booking, $payment] = $this->bookAndCreatePayment(2);
        (new PaymentService())->markPaid((int) $payment['id']);

        (new BookingService())->refund((int) $booking['id'], (int) $this->users['admin']['id'], 'Acara batal');

        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'refunded']);
        $this->seeInDatabase('payments', ['id' => $payment['id'], 'payment_status' => 'refunded']);
        $this->assertSame(0, (int) $this->ticketCategory('VIP')['sold_qty']);
        $this->assertSame(2, $this->db->table('e_tickets')->where('status', 'cancelled')->countAllResults());
    }
}
