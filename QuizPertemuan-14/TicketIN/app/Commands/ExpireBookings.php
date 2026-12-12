<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membatalkan booking pending yang melewati batas waktu dan melepas stok (FR-034).
 * Jadwalkan via cron setiap menit: * * * * * php spark bookings:expire
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'bookings:expire';
    protected $description = 'Expire booking pending yang melewati batas waktu pembayaran dan melepas stok tiket.';

    public function run(array $params)
    {
        $count = (new BookingService())->expireOverdue();
        CLI::write("{$count} booking diubah menjadi expired.", $count ? 'yellow' : 'green');
    }
}
