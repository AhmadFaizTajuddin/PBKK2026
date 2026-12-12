<?php

namespace App\Libraries\Payment;

use RuntimeException;

/**
 * Driver Midtrans Snap (opsional).
 *
 * - Create transaction : POST {base}/snap/v1/transactions, Basic auth server key.
 * - Notification       : signature_key = sha512(order_id + status_code + gross_amount + server_key)
 *
 * Catatan: driver ini perlu diuji terhadap Midtrans Sandbox sebelum dipakai produksi.
 */
class MidtransGateway implements GatewayInterface
{
    public function __construct(private readonly string $serverKey, private readonly bool $production = false)
    {
        if ($this->serverKey === '') {
            throw new RuntimeException('tiketin.midtransServerKey belum dikonfigurasi di .env');
        }
    }

    public function name(): string
    {
        return 'midtrans';
    }

    private function snapUrl(): string
    {
        return $this->production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function createTransaction(array $booking, array $payment): array
    {
        $enabled = match ($payment['payment_method']) {
            'va'            => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel'],
            'qris'          => ['other_qris'],
            'ewallet'       => ['gopay', 'shopeepay'],
            'bank_transfer' => ['bank_transfer'],
            default         => null,
        };

        $payload = [
            'transaction_details' => [
                'order_id'     => $payment['payment_reference'],
                'gross_amount' => (int) round((float) $payment['amount']),
            ],
            'customer_details' => [
                'first_name' => $booking['customer_name'],
                'email'      => $booking['customer_email'],
                'phone'      => $booking['customer_phone'] ?? '',
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit'       => 'minute',
                'duration'   => max(1, (int) ceil((strtotime($booking['expired_at']) - time()) / 60)),
            ],
            'callbacks' => ['finish' => site_url('customer/bookings/' . $booking['booking_code'])],
        ];
        if ($enabled !== null) {
            $payload['enabled_payments'] = $enabled;
        }

        $response = service('curlrequest')->post($this->snapUrl(), [
            'auth'        => [$this->serverKey, ''],
            'json'        => $payload,
            'headers'     => ['Accept' => 'application/json'],
            'http_errors' => false,
            'timeout'     => 20,
        ]);

        $data = json_decode($response->getBody(), true);
        if ($response->getStatusCode() >= 300 || empty($data['redirect_url'])) {
            log_message('error', 'Midtrans create transaction failed: {body}', ['body' => $response->getBody()]);

            throw new RuntimeException('Gagal membuat transaksi di payment gateway.');
        }

        return ['checkout_url' => $data['redirect_url'], 'gateway_reference' => $data['token'] ?? null];
    }

    public function parseNotification(string $rawBody, array $headers): PaymentNotification
    {
        $data = json_decode($rawBody, true);
        if (! is_array($data) || ! isset($data['order_id'], $data['status_code'], $data['gross_amount'], $data['signature_key'])) {
            return new PaymentNotification(false, null, null, null, null);
        }

        $expected = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $this->serverKey);
        $valid    = hash_equals($expected, (string) $data['signature_key']);

        $txStatus = $data['transaction_status'] ?? '';
        $fraud    = $data['fraud_status'] ?? 'accept';
        $status   = match (true) {
            $txStatus === 'settlement',
            $txStatus === 'capture' && $fraud === 'accept'         => PaymentNotification::STATUS_PAID,
            in_array($txStatus, ['deny', 'cancel', 'failure'], true) => PaymentNotification::STATUS_FAILED,
            $txStatus === 'expire'                                  => PaymentNotification::STATUS_EXPIRED,
            default                                                 => PaymentNotification::STATUS_PENDING,
        };

        return new PaymentNotification(
            $valid,
            (string) $data['order_id'],
            $status,
            (float) $data['gross_amount'],
            ($data['transaction_id'] ?? '') . ':' . $txStatus,
            $data['transaction_id'] ?? null,
            $data['payment_type'] ?? null,
        );
    }
}
