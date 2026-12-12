<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class CheckInServiceTest extends TiketinTestCase
{
    private function paidTicket(): array
    {
        $booking = (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1], $this->buyer());
        $payment = (new PaymentService())->createPayment($booking, 'va');
        (new PaymentService())->markPaid((int) $payment['id']);

        return $this->db->table('e_tickets')->get()->getRowArray();
    }

    public function testValidTicketChecksInOnceThenRejected(): void
    {
        $ticket  = $this->paidTicket();
        $service = new CheckInService();

        $first = $service->validate(QRCodeService::payload($ticket['qr_token']), $this->users['officer'], $this->eventId);
        $this->assertTrue($first['ok']);
        $this->seeInDatabase('e_tickets', ['id' => $ticket['id'], 'status' => 'used']);
        $this->seeInDatabase('check_ins', ['e_ticket_id' => $ticket['id'], 'officer_id' => $this->users['officer']['id'], 'status' => 'success']);

        $second = $service->validate($ticket['qr_token'], $this->users['officer'], $this->eventId);
        $this->assertFalse($second['ok']);
        $this->assertSame('used', $second['code']);
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'success')->countAllResults());
    }

    public function testManualTicketCodeAccepted(): void
    {
        $ticket = $this->paidTicket();
        $this->assertTrue((new CheckInService())->validate(strtolower($ticket['ticket_code']), $this->users['officer'])['ok']);
    }

    public function testUnknownTokenRejected(): void
    {
        $result = (new CheckInService())->validate(str_repeat('a', 64), $this->users['officer']);
        $this->assertSame('not_found', $result['code']);
    }

    public function testUnassignedOfficerRejected(): void
    {
        $ticket = $this->paidTicket();
        $result = (new CheckInService())->validate($ticket['qr_token'], $this->users['officer2']);

        $this->assertSame('forbidden', $result['code']);
        $this->seeInDatabase('e_tickets', ['id' => $ticket['id'], 'status' => 'valid']);
    }

    public function testOtherOrganizerRejected(): void
    {
        $ticket = $this->paidTicket();
        $this->assertSame('forbidden', (new CheckInService())->validate($ticket['qr_token'], $this->users['organizer2'])['code']);
        $this->assertTrue((new CheckInService())->validate($ticket['qr_token'], $this->users['organizer'])['ok']);
    }

    public function testRefundedTicketRejected(): void
    {
        $ticket  = $this->paidTicket();
        $booking = $this->db->table('bookings')->get()->getRowArray();
        (new BookingService())->refund((int) $booking['id'], (int) $this->users['admin']['id']);

        $this->assertFalse((new CheckInService())->validate($ticket['qr_token'], $this->users['admin'])['ok']);
    }

    public function testQrCodeImageGenerated(): void
    {
        $uri = (new QRCodeService())->dataUri(str_repeat('b', 64));
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
    }
}
