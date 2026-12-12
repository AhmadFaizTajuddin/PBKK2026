<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use Throwable;

/**
 * Logika pemesanan: kalkulasi harga, reservasi stok atomik, kedaluwarsa, pembatalan, refund.
 *
 * Stok: Available = quota - reserved_qty - sold_qty (PRD 8.4).
 */
class BookingService
{
    private BaseConnection $db;
    private Tiketin $config;

    public function __construct(?BaseConnection $db = null, ?Tiketin $config = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = $config ?? config('Tiketin');
    }

    /**
     * Total = (Harga x Quantity) + Admin Fee - Discount (PRD 11.1).
     *
     * @param list<array{price: float|int|string, quantity: int}> $lines
     *
     * @return array{subtotal: float, admin_fee: float, discount: float, total_amount: float}
     */
    public static function calculateTotals(array $lines, float $adminFee, float $discount = 0.0): array
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += round((float) $line['price'] * (int) $line['quantity'], 2);
        }
        $discount = min(max($discount, 0.0), $subtotal + $adminFee);

        return [
            'subtotal'     => $subtotal,
            'admin_fee'    => $adminFee,
            'discount'     => $discount,
            'total_amount' => max(0.0, $subtotal + $adminFee - $discount),
        ];
    }

    public static function available(array $ticketCategory): int
    {
        return max(0, (int) $ticketCategory['quota'] - (int) $ticketCategory['reserved_qty'] - (int) $ticketCategory['sold_qty']);
    }

    public static function isOnSale(array $ticketCategory, ?int $now = null): bool
    {
        $now ??= time();

        return $ticketCategory['status'] === 'active'
            && strtotime($ticketCategory['sale_start']) <= $now
            && strtotime($ticketCategory['sale_end']) >= $now;
    }

    /**
     * Status penjualan untuk ditampilkan: on_sale | not_started | ended | sold_out | inactive.
     */
    public static function saleState(array $ticketCategory, ?int $now = null): string
    {
        $now ??= time();
        if ($ticketCategory['status'] !== 'active') {
            return 'inactive';
        }
        if (strtotime($ticketCategory['sale_start']) > $now) {
            return 'not_started';
        }
        if (strtotime($ticketCategory['sale_end']) < $now) {
            return 'ended';
        }

        return self::available($ticketCategory) > 0 ? 'on_sale' : 'sold_out';
    }

    /**
     * Membuat booking dan mereservasi stok dalam satu transaksi database.
     *
     * @param array<int|string, int|string>         $quantities ticket_category_id => qty
     * @param array{name: string, email: string, phone?: string|null} $buyer
     * @param array<int|string, list<string>>       $attendees  ticket_category_id => daftar nama peserta
     *
     * @throws BusinessException
     */
    public function create(int $userId, int $eventId, array $quantities, array $buyer, array $attendees = []): array
    {
        $event = $this->db->table('events')->where('id', $eventId)->where('deleted_at', null)->get()->getRowArray();
        if ($event === null || $event['status'] !== 'published') {
            throw new BusinessException('Acara tidak tersedia untuk pemesanan.');
        }
        if ($event['event_date'] < date('Y-m-d')) {
            throw new BusinessException('Acara sudah berlangsung.');
        }

        $quantities = array_filter(array_map('intval', $quantities), static fn (int $q) => $q > 0);
        if ($quantities === []) {
            throw new BusinessException('Pilih minimal satu tiket.');
        }

        $categories = $this->db->table('ticket_categories')
            ->whereIn('id', array_map('intval', array_keys($quantities)))
            ->where('event_id', $eventId)
            ->where('deleted_at', null)
            ->get()->getResultArray();
        $categories = array_column($categories, null, 'id');

        $lines = [];
        foreach ($quantities as $categoryId => $qty) {
            $category = $categories[$categoryId] ?? null;
            if ($category === null) {
                throw new BusinessException('Kategori tiket tidak valid.');
            }
            if (! self::isOnSale($category)) {
                throw new BusinessException("Tiket {$category['ticket_name']} sedang tidak dijual.");
            }
            if ($qty > (int) $category['max_per_order']) {
                throw new BusinessException("Maksimal pembelian {$category['ticket_name']} adalah {$category['max_per_order']} tiket per transaksi.");
            }
            $lines[] = ['category' => $category, 'price' => $category['price'], 'quantity' => $qty];
        }

        $totals = self::calculateTotals($lines, (float) $this->config->adminFee);
        $now    = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            foreach ($lines as $line) {
                $this->reserve((int) $line['category']['id'], $line['quantity'], $line['category']['ticket_name']);
            }

            $bookingCode = $this->generateBookingCode();
            $this->db->table('bookings')->insert([
                'booking_code'   => $bookingCode,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'booking_date'   => $now,
                'customer_name'  => trim($buyer['name']),
                'customer_email' => strtolower(trim($buyer['email'])),
                'customer_phone' => $buyer['phone'] ?? null,
                'subtotal'       => $totals['subtotal'],
                'admin_fee'      => $totals['admin_fee'],
                'discount'       => $totals['discount'],
                'total_amount'   => $totals['total_amount'],
                'status'         => 'pending',
                'expired_at'     => date('Y-m-d H:i:s', time() + $this->config->paymentTimeoutMinutes * 60),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $bookingId = (int) $this->db->insertID();

            foreach ($lines as $line) {
                $categoryId = (int) $line['category']['id'];
                $names      = array_values(array_map(
                    static fn ($n) => mb_substr(trim((string) $n), 0, 100),
                    (array) ($attendees[$categoryId] ?? []),
                ));

                $this->db->table('booking_items')->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $categoryId,
                    'ticket_name'        => $line['category']['ticket_name'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $line['category']['price'],
                    'subtotal'           => round((float) $line['category']['price'] * $line['quantity'], 2),
                    'attendees'          => json_encode(array_slice($names, 0, $line['quantity'])),
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }

            if ($this->db->transStatus() === false) {
                throw new BusinessException('Gagal menyimpan pemesanan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e instanceof BusinessException ? $e : new BusinessException('Gagal menyimpan pemesanan. Silakan coba lagi.', 0, $e);
        }

        (new ActivityLogModel())->log('booking.created', "Booking {$bookingCode} dibuat", $userId);

        return $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
    }

    /**
     * Reservasi atomik: hanya berhasil bila stok masih cukup (mencegah overselling).
     */
    private function reserve(int $categoryId, int $qty, string $name): void
    {
        $this->db->table('ticket_categories')
            ->set('reserved_qty', 'reserved_qty + ' . $qty, false)
            ->where('id', $categoryId)
            ->where("(quota - reserved_qty - sold_qty) >= {$qty}", null, false)
            ->update();

        if ($this->db->affectedRows() !== 1) {
            throw new BusinessException("Stok tiket {$name} tidak mencukupi.");
        }
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BK' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while ($this->db->table('bookings')->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }

    /**
     * Mengubah booking pending menjadi expired/cancelled dan mengembalikan stok yang direservasi.
     * Aman dipanggil berulang (idempotent) karena transisi status dilakukan secara kondisional.
     */
    public function release(int $bookingId, string $newStatus = 'expired'): bool
    {
        if (! in_array($newStatus, ['expired', 'cancelled'], true)) {
            throw new BusinessException('Status tidak valid.');
        }

        $this->db->transBegin();

        try {
            $builder = $this->db->table('bookings')
                ->set(['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')])
                ->where('id', $bookingId)
                ->where('status', 'pending');
            if ($newStatus === 'expired') {
                $builder->where('expired_at <=', date('Y-m-d H:i:s'));
            }
            $builder->update();

            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false;
            }

            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $this->db->table('ticket_categories')
                    ->set('reserved_qty', "GREATEST(reserved_qty, {$qty}) - {$qty}", false)
                    ->where('id', $item['ticket_category_id'])
                    ->update();
            }

            $this->db->table('payments')
                ->set(['payment_status' => $newStatus === 'expired' ? 'expired' : 'failed', 'updated_at' => date('Y-m-d H:i:s')])
                ->where('booking_id', $bookingId)
                ->where('payment_status', 'pending')
                ->update();

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->log('booking.' . $newStatus, "Booking #{$bookingId} {$newStatus}, stok dilepas");

        return true;
    }

    /**
     * Mengakhiri semua booking pending yang melewati batas waktu (FR-034).
     */
    public function expireOverdue(): int
    {
        $ids = $this->db->table('bookings')
            ->select('id')
            ->where('status', 'pending')
            ->where('expired_at <=', date('Y-m-d H:i:s'))
            ->limit(500)
            ->get()->getResultArray();

        $count = 0;
        foreach ($ids as $row) {
            if ($this->release((int) $row['id'], 'expired')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Refund booking yang sudah dibayar: tiket dibatalkan dan stok terjual dikembalikan.
     */
    public function refund(int $bookingId, int $actorId, string $reason = ''): void
    {
        $used = $this->db->table('e_tickets')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $bookingId)
            ->where('e_tickets.status', 'used')
            ->countAllResults();
        if ($used > 0) {
            throw new BusinessException('Booking tidak dapat direfund karena sudah ada tiket yang digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $this->db->table('bookings')->set(['status' => 'refunded', 'updated_at' => $now])
                ->where('id', $bookingId)->where('status', 'paid')->update();
            if ($this->db->affectedRows() !== 1) {
                throw new BusinessException('Hanya booking berstatus Paid yang dapat direfund.');
            }

            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $this->db->table('ticket_categories')
                    ->set('sold_qty', "GREATEST(sold_qty, {$qty}) - {$qty}", false)
                    ->where('id', $item['ticket_category_id'])->update();
                $this->db->table('e_tickets')->set(['status' => 'cancelled', 'updated_at' => $now])
                    ->where('booking_item_id', $item['id'])->where('status', 'valid')->update();
            }

            $this->db->table('payments')->set(['payment_status' => 'refunded', 'updated_at' => $now, 'notes' => mb_substr('Refund: ' . $reason, 0, 255)])
                ->where('booking_id', $bookingId)->where('payment_status', 'paid')->update();

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->log('booking.refunded', "Booking #{$bookingId} direfund. {$reason}", $actorId);
    }
}
