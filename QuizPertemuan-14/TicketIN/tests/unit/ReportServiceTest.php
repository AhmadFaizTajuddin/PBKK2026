<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class ReportServiceTest extends TiketinTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $bookings = new BookingService();
        $payments = new PaymentService();

        // Lunas: 2 VIP (505.000) dan 1 Umum di acara lain (55.000). Pending: 1 Early Bird.
        foreach ([[$this->eventId, $this->tickets['VIP'], 2, true], [$this->otherEventId, $this->tickets['Umum'], 1, true], [$this->eventId, $this->tickets['Early Bird'], 1, false]] as [$event, $tc, $qty, $pay]) {
            $b = $bookings->create($this->users['customer']['id'], $event, [$tc => $qty], $this->buyer());
            if ($pay) {
                $payments->markPaid((int) $payments->createPayment($b, 'va')['id']);
            }
        }
        $token = $this->db->table('e_tickets')->where('event_id', $this->eventId)->get()->getFirstRow('array')['qr_token'];
        (new CheckInService())->validate($token, $this->users['officer']);
    }

    public function testRevenueReportCountsOnlyPaidBookings(): void
    {
        $report = (new ReportService())->build('revenue', null);

        $this->assertEquals(560000, $report['totals']['total']);
        $this->assertEquals(3, $report['totals']['tickets']);
        $this->assertEquals(10000, $report['totals']['admin_fee']);
    }

    public function testOrganizerScopeOnlySeesOwnEvents(): void
    {
        $report = (new ReportService())->build('sales', [$this->eventId]);

        $this->assertCount(1, $report['rows']);
        $this->assertEquals(500000, $report['totals']['subtotal']);
    }

    public function testAttendanceReport(): void
    {
        $report = (new ReportService())->build('attendance', null, ['event_id' => $this->eventId]);

        $this->assertSame('1', (string) $report['rows'][0]['checked_in']);
        $this->assertSame('2', (string) $report['rows'][0]['issued']);
        $this->assertSame('50%', $report['rows'][0]['rate']);
    }

    public function testDashboardStats(): void
    {
        $stats = (new ReportService())->dashboard(null);

        $this->assertSame(2, $stats['paid_count']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(3, $stats['sold']);
        $this->assertSame(1, $stats['checked_in']);
        $this->assertCount(30, $stats['chart']['labels']);
    }

    public function testAllReportTypesBuild(): void
    {
        foreach (array_keys(ReportService::TYPES) as $type) {
            $report = (new ReportService())->build($type, null, ['from' => date('Y-m-d', strtotime('-1 day')), 'to' => date('Y-m-d', strtotime('+30 days'))]);
            $this->assertNotEmpty($report['columns'], $type);
        }
    }
}
