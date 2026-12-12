<?php

namespace App\Libraries\Payment;

interface GatewayInterface
{
    public function name(): string;

    /**
     * Membuat transaksi di gateway.
     *
     * @param array $booking baris tabel bookings
     * @param array $payment baris tabel payments (sudah memiliki payment_reference)
     *
     * @return array{checkout_url: string, gateway_reference?: string|null}
     */
    public function createTransaction(array $booking, array $payment): array;

    /**
     * Mem-parsing dan memverifikasi signature notifikasi/webhook.
     *
     * @param array<string, string> $headers header dengan nama huruf kecil
     */
    public function parseNotification(string $rawBody, array $headers): PaymentNotification;
}
