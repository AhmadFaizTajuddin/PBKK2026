<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi bisnis TIKETIN. Semua nilai dapat dioverride melalui .env,
 * contoh: tiketin.adminFee = 5000
 */
class Tiketin extends BaseConfig
{
    public string $appName = 'TIKETIN';

    /** Biaya admin per booking (Rupiah). */
    public int $adminFee = 5000;

    /** Batas waktu pembayaran dalam menit (PRD: awal 15 menit, dapat dikonfigurasi). */
    public int $paymentTimeoutMinutes = 15;

    /**
     * Driver payment gateway: 'sandbox' (simulator bawaan) atau 'midtrans'.
     */
    public string $paymentGateway = 'sandbox';

    /** Secret HMAC untuk signature webhook sandbox. WAJIB diganti di .env. */
    public string $sandboxWebhookSecret = '';

    /** Midtrans (opsional). */
    public string $midtransServerKey = '';
    public bool $midtransIsProduction = false;

    /** Jika true, event yang dipublikasikan organizer harus disetujui admin. */
    public bool $requireEventApproval = false;

    /** Maksimal ukuran poster (KB). */
    public int $posterMaxSizeKb = 2048;

    /** Kirim e-ticket lewat email setelah pembayaran terverifikasi. */
    public bool $emailTickets = true;

    /** @var array<string, string> */
    public array $paymentMethods = [
        'va'            => 'Virtual Account',
        'qris'          => 'QRIS',
        'ewallet'       => 'E-Wallet',
        'bank_transfer' => 'Transfer Bank',
    ];
}
