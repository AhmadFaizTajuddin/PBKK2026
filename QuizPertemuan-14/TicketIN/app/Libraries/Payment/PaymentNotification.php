<?php

namespace App\Libraries\Payment;

/**
 * Notifikasi pembayaran yang sudah dinormalisasi dari payload gateway.
 */
final class PaymentNotification
{
    public const STATUS_PAID    = 'paid';
    public const STATUS_PENDING = 'pending';
    public const STATUS_FAILED  = 'failed';
    public const STATUS_EXPIRED = 'expired';

    public function __construct(
        public readonly bool $signatureValid,
        public readonly ?string $reference,
        public readonly ?string $status,
        public readonly ?float $amount,
        public readonly ?string $eventId,
        public readonly ?string $gatewayReference = null,
        public readonly ?string $method = null,
    ) {
    }
}
