<?php

namespace Tests\Unit;

use App\Exceptions\BusinessException;
use App\Services\BookingService;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class BookingServiceTest extends TiketinTestCase
{
    public function testCalculateTotalsMatchesPrdExample(): void
    {
        // PRD 11.1: VIP Rp250.000 x 2 + admin Rp5.000 - diskon 0 = Rp505.000
        $totals = BookingService::calculateTotals([['price' => 250000, 'quantity' => 2]], 5000, 0);

        $this->assertSame(500000.0, $totals['subtotal']);
        $this->assertSame(505000.0, $totals['total_amount']);
    }

    public function testDiscountIsNeverNegativeOrAboveTotal(): void
    {
        $totals = BookingService::calculateTotals([['price' => 10000, 'quantity' => 1]], 5000, 999999);
        $this->assertSame(0.0, $totals['total_amount']);
    }

    public function testCreateBookingReservesStockAndSnapshotsPrice(): void
    {
        $booking = (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 2, $this->tickets['Early Bird'] => 1], $this->buyer(), [$this->tickets['VIP'] => ['Andi', 'Budi']]);

        $this->assertSame('pending', $booking['status']);
        $this->assertEquals(605000, $booking['total_amount']);
        $this->assertMatchesRegularExpression('/^BK\d{6}[A-F0-9]{6}$/', $booking['booking_code']);
        $this->assertSame(2, (int) $this->ticketCategory('VIP')['reserved_qty']);
        $this->assertSame(1, (int) $this->ticketCategory('Early Bird')['reserved_qty']);

        // Perubahan harga setelah booking tidak mengubah snapshot di booking_items.
        $this->db->table('ticket_categories')->where('id', $this->tickets['VIP'])->update(['price' => 999999]);
        $this->seeInDatabase('booking_items', ['booking_id' => $booking['id'], 'ticket_category_id' => $this->tickets['VIP'], 'unit_price' => 250000, 'quantity' => 2]);
    }

    public function testOversellingIsPrevented(): void
    {
        $service = new BookingService();
        $service->create($this->users['customer']['id'], $this->eventId, [$this->tickets['Early Bird'] => 4], $this->buyer());

        try {
            $service->create($this->users['customer2']['id'], $this->eventId, [$this->tickets['Early Bird'] => 2], $this->buyer('customer2'));
            $this->fail('Seharusnya stok tidak mencukupi');
        } catch (BusinessException $e) {
            $this->assertStringContainsString('tidak mencukupi', $e->getMessage());
        }

        $this->assertSame(4, (int) $this->ticketCategory('Early Bird')['reserved_qty']);
        $this->assertSame(1, $this->db->table('bookings')->countAllResults());
    }

    public function testFailedLineRollsBackWholeBooking(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->tickets['Early Bird'])->update(['sold_qty' => 5]);

        try {
            (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1, $this->tickets['Early Bird'] => 1], $this->buyer());
            $this->fail('Seharusnya gagal');
        } catch (BusinessException) {
        }

        $this->assertSame(0, (int) $this->ticketCategory('VIP')['reserved_qty'], 'Reservasi VIP harus di-rollback');
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testMaxPerOrderEnforced(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('Maksimal pembelian VIP');
        (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 3], $this->buyer());
    }

    public function testTicketFromAnotherEventRejected(): void
    {
        $this->expectException(BusinessException::class);
        (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['Umum'] => 1], $this->buyer());
    }

    public function testSalePeriodEnforced(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->tickets['VIP'])->update(['sale_start' => date('Y-m-d H:i:s', strtotime('+1 day'))]);
        $this->expectException(BusinessException::class);
        (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1], $this->buyer());
    }

    public function testUnpublishedEventCannotBeBooked(): void
    {
        $this->db->table('events')->where('id', $this->eventId)->update(['status' => 'draft']);
        $this->expectException(BusinessException::class);
        (new BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1], $this->buyer());
    }

    public function testExpiredBookingReleasesStockOnce(): void
    {
        $service = new BookingService();
        $booking = $service->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 2], $this->buyer());

        $this->assertSame(0, $service->expireOverdue(), 'Belum lewat batas waktu');

        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame(1, $service->expireOverdue());
        $this->assertSame(0, $service->expireOverdue(), 'Idempotent');

        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'expired']);
        $this->assertSame(0, (int) $this->ticketCategory('VIP')['reserved_qty']);
    }

    public function testCancelPendingBooking(): void
    {
        $service = new BookingService();
        $booking = $service->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1], $this->buyer());

        $this->assertTrue($service->release((int) $booking['id'], 'cancelled'));
        $this->assertFalse($service->release((int) $booking['id'], 'cancelled'));
        $this->assertSame(0, (int) $this->ticketCategory('VIP')['reserved_qty']);
    }
}
