<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

/**
 * Laporan (FR-061 s.d. FR-068). Setiap laporan menghasilkan struktur tabel generik
 * yang dapat dirender ke HTML, PDF (Dompdf), atau Excel (PhpSpreadsheet).
 */
class ReportService
{
    public const TYPES = [
        'events'     => 'Daftar Acara',
        'sales'      => 'Penjualan Tiket',
        'payments'   => 'Transaksi Pembayaran',
        'revenue'    => 'Pendapatan per Acara',
        'categories' => 'Penjualan per Kategori Tiket',
        'attendees'  => 'Daftar Peserta',
        'attendance' => 'Kehadiran Peserta',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param list<int>|null $eventIds null = semua acara (admin)
     * @param array{event_id?: int|null, from?: string|null, to?: string|null} $filters
     *
     * @return array{title: string, columns: array<string, string>, rows: list<array>, money: list<string>, totals: array<string, float|int>}
     */
    public function build(string $type, ?array $eventIds, array $filters = []): array
    {
        $method = 'report' . ucfirst($type);
        if (! isset(self::TYPES[$type]) || ! method_exists($this, $method)) {
            throw new \InvalidArgumentException('Jenis laporan tidak dikenal');
        }

        $report          = $this->{$method}($eventIds, $filters);
        $report['title'] = self::TYPES[$type];
        $report['totals'] ??= [];
        foreach ($report['sum'] ?? [] as $col) {
            $report['totals'][$col] = array_sum(array_map(static fn ($r) => (float) $r[$col], $report['rows']));
        }
        unset($report['sum']);
        $report['money'] ??= [];

        return $report;
    }

    private function scope(BaseBuilder $b, ?array $eventIds, array $filters, string $eventCol, ?string $dateCol = null): BaseBuilder
    {
        if ($eventIds !== null) {
            $b->whereIn($eventCol, $eventIds ?: [0]);
        }
        if (! empty($filters['event_id'])) {
            $b->where($eventCol, (int) $filters['event_id']);
        }
        if ($dateCol !== null && ! empty($filters['from'])) {
            $b->where($dateCol . ' >=', $filters['from'] . ' 00:00:00');
        }
        if ($dateCol !== null && ! empty($filters['to'])) {
            $b->where($dateCol . ' <=', $filters['to'] . ' 23:59:59');
        }

        return $b;
    }

    private function reportEvents(?array $eventIds, array $f): array
    {
        $b = $this->db->table('events e')
            ->select('e.event_name, c.category_name, u.name AS organizer, e.event_date, e.venue, e.status')
            ->select('COALESCE(SUM(tc.quota),0) AS quota, COALESCE(SUM(tc.sold_qty),0) AS sold', false)
            ->join('event_categories c', 'c.id = e.category_id', 'left')
            ->join('users u', 'u.id = e.organizer_id', 'left')
            ->join('ticket_categories tc', 'tc.event_id = e.id AND tc.deleted_at IS NULL', 'left')
            ->where('e.deleted_at', null)
            ->groupBy('e.id')->orderBy('e.event_date', 'DESC');
        $this->scope($b, $eventIds, $f, 'e.id');
        if (! empty($f['from'])) {
            $b->where('e.event_date >=', $f['from']);
        }
        if (! empty($f['to'])) {
            $b->where('e.event_date <=', $f['to']);
        }

        return [
            'columns' => ['event_name' => 'Acara', 'category_name' => 'Kategori', 'organizer' => 'Organizer', 'event_date' => 'Tanggal', 'venue' => 'Lokasi', 'status' => 'Status', 'quota' => 'Kuota', 'sold' => 'Terjual'],
            'rows'    => $b->get()->getResultArray(),
            'sum'     => ['quota', 'sold'],
        ];
    }

    private function reportSales(?array $eventIds, array $f): array
    {
        $b = $this->db->table('booking_items bi')
            ->select('b.booking_code, b.paid_at, b.customer_name, e.event_name, bi.ticket_name, bi.quantity, bi.unit_price, bi.subtotal')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.status', 'paid')
            ->orderBy('b.paid_at', 'DESC');
        $this->scope($b, $eventIds, $f, 'b.event_id', 'b.paid_at');

        return [
            'columns' => ['booking_code' => 'No. Booking', 'paid_at' => 'Tanggal Bayar', 'customer_name' => 'Pemesan', 'event_name' => 'Acara', 'ticket_name' => 'Kategori', 'quantity' => 'Qty', 'unit_price' => 'Harga', 'subtotal' => 'Subtotal'],
            'rows'    => $b->get()->getResultArray(),
            'money'   => ['unit_price', 'subtotal'],
            'sum'     => ['quantity', 'subtotal'],
        ];
    }

    private function reportPayments(?array $eventIds, array $f): array
    {
        $b = $this->db->table('payments p')
            ->select('p.payment_reference, p.created_at, b.booking_code, e.event_name, p.payment_method, p.payment_status, p.paid_at, p.amount')
            ->join('bookings b', 'b.id = p.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->orderBy('p.created_at', 'DESC');
        $this->scope($b, $eventIds, $f, 'b.event_id', 'p.created_at');
        $rows = $b->get()->getResultArray();

        $paid = array_sum(array_map(static fn ($r) => $r['payment_status'] === 'paid' ? (float) $r['amount'] : 0, $rows));

        return [
            'columns' => ['payment_reference' => 'Referensi', 'created_at' => 'Dibuat', 'booking_code' => 'No. Booking', 'event_name' => 'Acara', 'payment_method' => 'Metode', 'payment_status' => 'Status', 'paid_at' => 'Dibayar', 'amount' => 'Nominal'],
            'rows'    => $rows,
            'money'   => ['amount'],
            'totals'  => ['amount' => $paid],
            'note'    => 'Total hanya menghitung pembayaran berstatus paid.',
        ];
    }

    private function reportRevenue(?array $eventIds, array $f): array
    {
        $b = $this->db->table('bookings b')
            ->select('e.event_name, e.event_date, COUNT(b.id) AS bookings, SUM(bq.qty) AS tickets, SUM(b.subtotal) AS ticket_revenue, SUM(b.admin_fee) AS admin_fee, SUM(b.discount) AS discount, SUM(b.total_amount) AS total')
            ->join('events e', 'e.id = b.event_id')
            ->join('(SELECT booking_id, SUM(quantity) AS qty FROM booking_items GROUP BY booking_id) bq', 'bq.booking_id = b.id', 'inner', false)
            ->where('b.status', 'paid')
            ->groupBy('e.id')->orderBy('total', 'DESC');
        $this->scope($b, $eventIds, $f, 'b.event_id', 'b.paid_at');

        return [
            'columns' => ['event_name' => 'Acara', 'event_date' => 'Tanggal', 'bookings' => 'Booking', 'tickets' => 'Tiket', 'ticket_revenue' => 'Penjualan Tiket', 'admin_fee' => 'Biaya Admin', 'discount' => 'Diskon', 'total' => 'Total'],
            'rows'    => $b->get()->getResultArray(),
            'money'   => ['ticket_revenue', 'admin_fee', 'discount', 'total'],
            'sum'     => ['bookings', 'tickets', 'ticket_revenue', 'admin_fee', 'discount', 'total'],
        ];
    }

    private function reportCategories(?array $eventIds, array $f): array
    {
        $b = $this->db->table('ticket_categories tc')
            ->select('e.event_name, tc.ticket_name, tc.price, tc.quota, tc.reserved_qty, tc.sold_qty, (tc.quota - tc.reserved_qty - tc.sold_qty) AS available', false)
            ->select('(tc.sold_qty * tc.price) AS revenue_estimate', false)
            ->join('events e', 'e.id = tc.event_id')
            ->where('tc.deleted_at', null)
            ->orderBy('e.event_name')->orderBy('tc.price');
        $this->scope($b, $eventIds, $f, 'tc.event_id');

        return [
            'columns' => ['event_name' => 'Acara', 'ticket_name' => 'Kategori', 'price' => 'Harga', 'quota' => 'Kuota', 'reserved_qty' => 'Direservasi', 'sold_qty' => 'Terjual', 'available' => 'Tersedia', 'revenue_estimate' => 'Pendapatan'],
            'rows'    => $b->get()->getResultArray(),
            'money'   => ['price', 'revenue_estimate'],
            'sum'     => ['quota', 'reserved_qty', 'sold_qty', 'available', 'revenue_estimate'],
            'note'    => 'Pendapatan = terjual x harga saat ini; nilai transaksi aktual ada di laporan Penjualan.',
        ];
    }

    private function reportAttendees(?array $eventIds, array $f): array
    {
        $b = $this->db->table('e_tickets t')
            ->select('t.ticket_code, t.attendee_name, t.attendee_email, e.event_name, bi.ticket_name, b.booking_code, t.status, t.used_at')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = t.event_id')
            ->orderBy('e.event_name')->orderBy('t.attendee_name');
        $this->scope($b, $eventIds, $f, 't.event_id', 't.issued_at');

        return [
            'columns' => ['ticket_code' => 'Kode Tiket', 'attendee_name' => 'Nama Peserta', 'attendee_email' => 'Email', 'event_name' => 'Acara', 'ticket_name' => 'Kategori', 'booking_code' => 'No. Booking', 'status' => 'Status', 'used_at' => 'Check-in'],
            'rows'    => $b->get()->getResultArray(),
        ];
    }

    private function reportAttendance(?array $eventIds, array $f): array
    {
        $b = $this->db->table('e_tickets t')
            ->select('e.event_name, e.event_date, COUNT(t.id) AS issued')
            ->select('SUM(t.status = "used") AS checked_in, SUM(t.status = "valid") AS not_checked_in, SUM(t.status = "cancelled") AS cancelled', false)
            ->join('events e', 'e.id = t.event_id')
            ->groupBy('e.id')->orderBy('e.event_date', 'DESC');
        $this->scope($b, $eventIds, $f, 't.event_id');
        if (! empty($f['from'])) {
            $b->where('e.event_date >=', $f['from']);
        }
        if (! empty($f['to'])) {
            $b->where('e.event_date <=', $f['to']);
        }

        $rows = $b->get()->getResultArray();
        foreach ($rows as &$r) {
            $active        = (int) $r['issued'] - (int) $r['cancelled'];
            $r['rate']     = $active > 0 ? round((int) $r['checked_in'] / $active * 100, 1) . '%' : '0%';
        }
        unset($r);

        return [
            'columns' => ['event_name' => 'Acara', 'event_date' => 'Tanggal', 'issued' => 'Tiket Terbit', 'checked_in' => 'Hadir', 'not_checked_in' => 'Belum Hadir', 'cancelled' => 'Dibatalkan', 'rate' => 'Tingkat Kehadiran'],
            'rows'    => $rows,
            'sum'     => ['issued', 'checked_in', 'not_checked_in', 'cancelled'],
        ];
    }

    /**
     * Statistik dashboard (FR-068).
     *
     * @param list<int>|null $eventIds
     */
    public function dashboard(?array $eventIds): array
    {
        helper('tiketin');
        $scope = static function (BaseBuilder $b, string $col) use ($eventIds) {
            if ($eventIds !== null) {
                $b->whereIn($col, $eventIds ?: [0]);
            }

            return $b;
        };

        $events = $scope($this->db->table('events')->where('deleted_at', null), 'id')->countAllResults();
        $tickets = $scope($this->db->table('ticket_categories')->select('COALESCE(SUM(quota),0) quota, COALESCE(SUM(sold_qty),0) sold, COALESCE(SUM(quota - reserved_qty - sold_qty),0) available', false)->where('deleted_at', null), 'event_id')->get()->getRowArray();
        $paid = $scope($this->db->table('bookings')->select('COUNT(*) n, COALESCE(SUM(total_amount),0) revenue', false)->where('status', 'paid'), 'event_id')->get()->getRowArray();
        $pending = $scope($this->db->table('bookings')->where('status', 'pending'), 'event_id')->countAllResults();
        $checkins = $scope($this->db->table('e_tickets')->select('COUNT(*) issued, COALESCE(SUM(status = "used"),0) used', false)->where('status !=', 'cancelled'), 'event_id')->get()->getRowArray();

        // Grafik penjualan 30 hari terakhir.
        $from  = date('Y-m-d', strtotime('-29 days'));
        $daily = $scope($this->db->table('bookings')->select('DATE(paid_at) d, SUM(total_amount) revenue, COUNT(*) n', false)
            ->where('status', 'paid')->where('paid_at >=', $from . ' 00:00:00')->groupBy('DATE(paid_at)'), 'event_id')->get()->getResultArray();
        $daily  = array_column($daily, null, 'd');
        $labels = $revenue = $count = [];
        for ($i = 0; $i < 30; $i++) {
            $d        = date('Y-m-d', strtotime($from . " +{$i} days"));
            $labels[] = date('d', strtotime($d)) . ' ' . bulan_singkat($d);
            $revenue[] = (float) ($daily[$d]['revenue'] ?? 0);
            $count[]   = (int) ($daily[$d]['n'] ?? 0);
        }

        $recent = $scope($this->db->table('bookings b')->select('b.booking_code, b.customer_name, b.total_amount, b.status, b.created_at, e.event_name')
            ->join('events e', 'e.id = b.event_id')->orderBy('b.id', 'DESC')->limit(8), 'b.event_id')->get()->getResultArray();

        $popular = $scope($this->db->table('events e')->select('e.event_name, e.slug, e.event_date, COALESCE(SUM(tc.sold_qty),0) sold, COALESCE(SUM(tc.quota),0) quota', false)
            ->join('ticket_categories tc', 'tc.event_id = e.id AND tc.deleted_at IS NULL', 'left')
            ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('sold', 'DESC')->limit(5), 'e.id')->get()->getResultArray();

        return [
            'events'      => $events,
            'quota'       => (int) $tickets['quota'],
            'sold'        => (int) $tickets['sold'],
            'available'   => (int) $tickets['available'],
            'paid_count'  => (int) $paid['n'],
            'revenue'     => (float) $paid['revenue'],
            'pending'     => $pending,
            'issued'      => (int) $checkins['issued'],
            'checked_in'  => (int) $checkins['used'],
            'chart'       => ['labels' => $labels, 'revenue' => $revenue, 'count' => $count],
            'recent'      => $recent,
            'popular'     => $popular,
        ];
    }
}
