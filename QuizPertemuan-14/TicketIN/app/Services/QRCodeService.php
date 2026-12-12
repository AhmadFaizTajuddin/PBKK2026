<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Pembuatan gambar QR Code. QR hanya berisi token acak (bukan nomor urut tiket).
 */
class QRCodeService
{
    public const PREFIX = 'TKTN:';

    /** Isi QR untuk sebuah token tiket. */
    public static function payload(string $qrToken): string
    {
        return self::PREFIX . $qrToken;
    }

    /** Ambil token dari hasil scan (menerima dengan atau tanpa prefix). */
    public static function extractToken(string $scanned): string
    {
        $scanned = trim($scanned);
        if (str_starts_with($scanned, self::PREFIX)) {
            $scanned = substr($scanned, strlen(self::PREFIX));
        }

        return $scanned;
    }

    /** Data URI PNG, cocok untuk <img> maupun Dompdf. */
    public function dataUri(string $qrToken, int $scale = 6): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64'    => true,
            'eccLevel'        => EccLevel::M,
            'scale'           => $scale,
            'addQuietzone'    => true,
            'quietzoneSize'   => 2,
        ]);

        return (new QRCode($options))->render(self::payload($qrToken));
    }
}
