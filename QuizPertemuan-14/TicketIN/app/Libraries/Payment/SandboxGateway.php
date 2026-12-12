<?php

namespace App\Libraries\Payment;

use RuntimeException;

/**
 * Gateway simulasi untuk development/testing. Mengirim webhook bertanda tangan
 * HMAC-SHA256 ke endpoint /webhooks/payment, sama seperti gateway sungguhan.
 *
 * Header: X-Tiketin-Signature: hex(hmac_sha256(rawBody, secret))
 * Body  : {"event_id","reference","status","amount","method","paid_at"}
 */
class SandboxGateway implements GatewayInterface
{
    public function __construct(private readonly string $secret)
    {
        if ($this->secret === '') {
            throw new RuntimeException('tiketin.sandboxWebhookSecret belum dikonfigurasi di .env');
        }
    }

    public function name(): string
    {
        return 'sandbox';
    }

    public function createTransaction(array $booking, array $payment): array
    {
        return [
            'checkout_url'      => site_url('payment/sandbox/' . $payment['payment_reference']),
            'gateway_reference' => 'SBX-' . strtoupper(bin2hex(random_bytes(5))),
        ];
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, $this->secret);
    }

    /**
     * Membuat payload webhook bertanda tangan (dipakai oleh simulator).
     *
     * @return array{body: string, signature: string}
     */
    public function buildWebhook(array $payment, string $status): array
    {
        $body = json_encode([
            'event_id'  => 'evt_' . bin2hex(random_bytes(8)),
            'reference' => $payment['payment_reference'],
            'status'    => $status,
            'amount'    => (float) $payment['amount'],
            'method'    => $payment['payment_method'],
            'paid_at'   => $status === 'paid' ? date('c') : null,
        ], JSON_THROW_ON_ERROR);

        return ['body' => $body, 'signature' => $this->sign($body)];
    }

    public function parseNotification(string $rawBody, array $headers): PaymentNotification
    {
        $signature = (string) ($headers['x-tiketin-signature'] ?? '');
        $valid     = $signature !== '' && hash_equals($this->sign($rawBody), $signature);
        $data      = json_decode($rawBody, true);

        if (! is_array($data)) {
            return new PaymentNotification(false, null, null, null, null);
        }

        $status = match ($data['status'] ?? null) {
            'paid', 'settlement', 'success' => PaymentNotification::STATUS_PAID,
            'failed', 'deny', 'cancel'      => PaymentNotification::STATUS_FAILED,
            'expired', 'expire'             => PaymentNotification::STATUS_EXPIRED,
            default                         => PaymentNotification::STATUS_PENDING,
        };

        return new PaymentNotification(
            $valid,
            isset($data['reference']) ? (string) $data['reference'] : null,
            $status,
            isset($data['amount']) ? (float) $data['amount'] : null,
            isset($data['event_id']) ? (string) $data['event_id'] : null,
            null,
            $data['method'] ?? null,
        );
    }
}
