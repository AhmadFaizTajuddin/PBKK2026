<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Libraries\Payment\GatewayInterface;
use App\Libraries\Payment\MidtransGateway;
use App\Libraries\Payment\PaymentNotification;
use App\Libraries\Payment\SandboxGateway;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use Throwable;

/**
 * Pembayaran: membuat transaksi, memproses callback (signature, idempotency, nominal),
 * dan memindahkan stok reserved -> sold serta menerbitkan e-ticket.
 */
class PaymentService
{
    private BaseConnection $db;
    private Tiketin $config;
    private ?GatewayInterface $gateway;

    public function __construct(?BaseConnection $db = null, ?Tiketin $config = null, ?GatewayInterface $gateway = null)
    {
        $this->db      = $db ?? db_connect();
        $this->config  = $config ?? config('Tiketin');
        $this->gateway = $gateway;
    }

    public function gateway(): GatewayInterface
    {
        return $this->gateway ??= match ($this->config->paymentGateway) {
            'midtrans' => new MidtransGateway($this->config->midtransServerKey, $this->config->midtransIsProduction),
            default    => new SandboxGateway($this->config->sandboxWebhookSecret),
        };
    }

    /**
     * Membuat (atau memakai ulang) percobaan pembayaran untuk booking pending (FR-037).
     */
    public function createPayment(array $booking, string $method): array
    {
        if (! array_key_exists($method, $this->config->paymentMethods)) {
            throw new BusinessException('Metode pembayaran tidak valid.');
        }
        if ($booking['status'] !== 'pending') {
            throw new BusinessException('Booking ini tidak menunggu pembayaran.');
        }
        if (strtotime($booking['expired_at']) <= time()) {
            (new BookingService($this->db, $this->config))->release((int) $booking['id'], 'expired');

            throw new BusinessException('Batas waktu pembayaran telah lewat. Booking dibatalkan.');
        }

        $existing = $this->db->table('payments')
            ->where('booking_id', $booking['id'])
            ->where('payment_method', $method)
            ->where('payment_status', 'pending')
            ->where('gateway', $this->gateway()->name())
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if ($existing !== null && $existing['checkout_url']) {
            return $existing;
        }

        $now     = date('Y-m-d H:i:s');
        $payment = [
            'booking_id'        => $booking['id'],
            'payment_reference' => 'PAY-' . $booking['booking_code'] . '-' . strtoupper(bin2hex(random_bytes(2))),
            'gateway'           => $this->gateway()->name(),
            'payment_method'    => $method,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
            'created_at'        => $now,
            'updated_at'        => $now,
        ];
        $this->db->table('payments')->insert($payment);
        $payment['id'] = (int) $this->db->insertID();

        try {
            $tx = $this->gateway()->createTransaction($booking, $payment);
        } catch (Throwable $e) {
            $this->db->table('payments')->where('id', $payment['id'])->update(['payment_status' => 'failed', 'notes' => 'Gagal membuat transaksi gateway']);

            throw new BusinessException('Payment gateway sedang tidak dapat dihubungi. Silakan coba lagi.', 0, $e);
        }

        $this->db->table('payments')->where('id', $payment['id'])->update([
            'checkout_url'      => $tx['checkout_url'],
            'gateway_reference' => $tx['gateway_reference'] ?? null,
        ]);

        return $this->db->table('payments')->where('id', $payment['id'])->get()->getRowArray();
    }

    /**
     * Memproses webhook pembayaran (FR-039 s.d. FR-043, PRD 11.5).
     *
     * @param array<string, string> $headers
     *
     * @return array{code: int, result: string}
     */
    public function handleWebhook(string $rawBody, array $headers, ?string $ip = null): array
    {
        $notification = $this->gateway()->parseNotification($rawBody, array_change_key_case($headers, CASE_LOWER));
        $payment      = $notification->reference
            ? $this->db->table('payments')->where('payment_reference', $notification->reference)->get()->getRowArray()
            : null;

        $this->db->table('payment_logs')->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $notification->eventId ? mb_substr($notification->eventId, 0, 100) : null,
            'payload'          => $rawBody,
            'signature_valid'  => $notification->signatureValid ? 1 : 0,
            'ip_address'       => $ip,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $logId = (int) $this->db->insertID();

        $outcome = $this->processNotification($notification, $payment);

        $this->db->table('payment_logs')->where('id', $logId)->update([
            'result'       => $outcome['result'],
            'processed_at' => date('Y-m-d H:i:s'),
        ]);

        return $outcome;
    }

    /**
     * @return array{code: int, result: string}
     */
    private function processNotification(PaymentNotification $n, ?array $payment): array
    {
        if (! $n->signatureValid) {
            return ['code' => 401, 'result' => 'invalid_signature'];
        }
        if ($payment === null) {
            return ['code' => 404, 'result' => 'unknown_reference'];
        }

        // Idempotency: event gateway yang sama tidak diproses dua kali.
        if ($n->eventId !== null) {
            $dup = $this->db->table('payment_logs')
                ->where('gateway_event_id', mb_substr($n->eventId, 0, 100))
                ->where('result IS NOT NULL', null, false)
                ->whereNotIn('result', ['invalid_signature', 'error'])
                ->countAllResults();
            if ($dup > 0) {
                return ['code' => 200, 'result' => 'duplicate_event'];
            }
        }

        if ($n->amount === null || abs($n->amount - (float) $payment['amount']) > 0.009) {
            return ['code' => 422, 'result' => 'amount_mismatch'];
        }

        try {
            return match ($n->status) {
                PaymentNotification::STATUS_PAID => ['code' => 200, 'result' => $this->markPaid((int) $payment['id'])],
                PaymentNotification::STATUS_FAILED,
                PaymentNotification::STATUS_EXPIRED => ['code' => 200, 'result' => $this->markFailed((int) $payment['id'], $n->status)],
                default => ['code' => 200, 'result' => 'ignored_pending'],
            };
        } catch (Throwable $e) {
            log_message('error', 'Webhook processing error: {msg}', ['msg' => $e->getMessage()]);

            return ['code' => 500, 'result' => 'error'];
        }
    }

    /**
     * Menandai pembayaran sukses. Idempotent dan atomik.
     *
     * @return string paid | already_paid | needs_refund
     */
    public function markPaid(int $paymentId, ?int $verifiedBy = null): string
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $this->db->table('payments')
                ->set(['payment_status' => 'paid', 'paid_at' => $now, 'verified_by' => $verifiedBy, 'updated_at' => $now])
                ->where('id', $paymentId)
                ->whereIn('payment_status', ['pending', 'failed', 'expired'])
                ->update();
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return 'already_paid';
            }

            $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
            $booking = $this->db->table('bookings')->where('id', $payment['booking_id'])->get()->getRowArray();
            $items   = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();

            // Jalur normal: pending -> paid, stok reserved dipindah ke sold.
            $this->db->table('bookings')->set(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now])
                ->where('id', $booking['id'])->where('status', 'pending')->update();

            if ($this->db->affectedRows() === 1) {
                foreach ($items as $item) {
                    $qty = (int) $item['quantity'];
                    $this->db->table('ticket_categories')
                        ->set('reserved_qty', "GREATEST(reserved_qty, {$qty}) - {$qty}", false)
                        ->set('sold_qty', "sold_qty + {$qty}", false)
                        ->where('id', $item['ticket_category_id'])->update();
                }
                $result = 'paid';
            } elseif (in_array($booking['status'], ['expired', 'cancelled'], true) && $this->recoverLatePayment($booking, $items, $now)) {
                // Pembayaran terlambat tetapi stok masih tersedia: booking dipulihkan.
                $result = 'paid';
            } else {
                $note = $booking['status'] === 'paid'
                    ? 'Pembayaran ganda: booking sudah lunas. Perlu refund.'
                    : 'Pembayaran diterima setelah booking ' . $booking['status'] . ' dan stok tidak tersedia. Perlu refund.';
                $this->db->table('payments')->where('id', $paymentId)->update(['notes' => $note]);
                $this->db->transCommit();
                (new ActivityLogModel())->log('payment.needs_refund', "{$payment['payment_reference']}: {$note}", $verifiedBy);

                return 'needs_refund';
            }

            (new TicketService($this->db))->issueForBooking((int) $booking['id']);

            // Percobaan pembayaran lain yang masih pending tidak lagi berlaku.
            $this->db->table('payments')->set(['payment_status' => 'failed', 'notes' => 'Digantikan pembayaran ' . $payment['payment_reference'], 'updated_at' => $now])
                ->where('booking_id', $booking['id'])->where('id !=', $paymentId)->where('payment_status', 'pending')->update();

            if ($this->db->transStatus() === false) {
                throw new BusinessException('Gagal memproses pembayaran.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->log(
            $verifiedBy ? 'payment.verified_manual' : 'payment.paid',
            "Pembayaran {$payment['payment_reference']} untuk booking {$booking['booking_code']} lunas",
            $verifiedBy,
        );
        (new TicketService($this->db))->emailTickets((int) $booking['id']);

        return $result;
    }

    private function recoverLatePayment(array $booking, array $items, string $now): bool
    {
        foreach ($items as $item) {
            $qty = (int) $item['quantity'];
            $this->db->table('ticket_categories')
                ->set('sold_qty', "sold_qty + {$qty}", false)
                ->where('id', $item['ticket_category_id'])
                ->where("(quota - reserved_qty - sold_qty) >= {$qty}", null, false)
                ->update();
            if ($this->db->affectedRows() !== 1) {
                // Batalkan sebagian perubahan dalam transaksi yang sama.
                foreach ($items as $done) {
                    if ($done === $item) {
                        break;
                    }
                    $q = (int) $done['quantity'];
                    $this->db->table('ticket_categories')->set('sold_qty', "GREATEST(sold_qty, {$q}) - {$q}", false)
                        ->where('id', $done['ticket_category_id'])->update();
                }

                return false;
            }
        }

        $this->db->table('bookings')->set(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now])
            ->where('id', $booking['id'])->whereIn('status', ['expired', 'cancelled'])->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Pembayaran gagal/kedaluwarsa. Booking tetap pending sampai batas waktu
     * sehingga customer dapat mencoba metode lain (FR-043).
     */
    public function markFailed(int $paymentId, string $status = 'failed'): string
    {
        $this->db->table('payments')
            ->set(['payment_status' => $status === 'expired' ? 'expired' : 'failed', 'updated_at' => date('Y-m-d H:i:s')])
            ->where('id', $paymentId)->where('payment_status', 'pending')->update();

        return $this->db->affectedRows() === 1 ? $status : 'ignored';
    }
}
