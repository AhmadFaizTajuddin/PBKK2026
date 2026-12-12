<?php

use App\Models\UserModel;

if (! function_exists('current_user')) {
    /**
     * User yang sedang login (dengan role_name), atau null.
     */
    function current_user(bool $refresh = false): ?array
    {
        static $cache = [];
        $id = session('user_id');
        if (! $id) {
            return null;
        }
        if ($refresh || ! array_key_exists($id, $cache)) {
            $user = (new UserModel())->findWithRole((int) $id);
            $cache[$id] = ($user && $user['status'] === 'active') ? $user : null;
        }

        return $cache[$id];
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        $user = current_user();

        return $user !== null && in_array($user['role_name'], $roles, true);
    }
}

if (! function_exists('home_url_for')) {
    /** Halaman awal sesuai role. */
    function home_url_for(?array $user): string
    {
        return match ($user['role_name'] ?? null) {
            'admin', 'organizer' => site_url('admin/dashboard'),
            'officer'            => site_url('admin/checkin'),
            'customer'           => site_url('customer/dashboard'),
            default              => site_url('/'),
        };
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('tanggal')) {
    /**
     * Format tanggal Indonesia, contoh: Sabtu, 12 Desember 2026.
     */
    function tanggal(?string $date, bool $withDay = false, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts     = strtotime($date);
        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $days   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $out    = date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($withDay) {
            $out = $days[(int) date('w', $ts)] . ', ' . $out;
        }
        if ($withTime) {
            $out .= ' ' . date('H:i', $ts);
        }

        return $out;
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $map = [
            'pending'     => ['warning', 'Pending'],
            'paid'        => ['success', 'Paid'],
            'expired'     => ['secondary', 'Expired'],
            'cancelled'   => ['danger', 'Cancelled'],
            'refunded'    => ['info', 'Refunded'],
            'failed'      => ['danger', 'Failed'],
            'valid'       => ['success', 'Valid'],
            'used'        => ['primary', 'Used'],
            'success'     => ['success', 'Berhasil'],
            'rejected'    => ['danger', 'Ditolak'],
            'active'      => ['success', 'Aktif'],
            'inactive'    => ['secondary', 'Nonaktif'],
            'draft'       => ['secondary', 'Draft'],
            'published'   => ['success', 'Published'],
            'archived'    => ['dark', 'Diarsipkan'],
            'on_sale'     => ['success', 'Dijual'],
            'not_started' => ['info', 'Segera'],
            'ended'       => ['secondary', 'Berakhir'],
            'sold_out'    => ['danger', 'Habis'],
        ];
        [$color, $label] = $map[$status] ?? ['secondary', ucfirst((string) $status)];
        if ($status === 'pending') {
            $label = 'Menunggu';
        }

        return '<span class="badge text-bg-' . $color . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return $poster ? base_url('uploads/posters/' . rawurlencode($poster)) : base_url('assets/img/poster-placeholder.svg');
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return ['admin' => 'Super Admin', 'organizer' => 'Event Organizer', 'officer' => 'Ticket Officer', 'customer' => 'Customer'][$role] ?? (string) $role;
    }
}

if (! function_exists('bulan_singkat')) {
    function bulan_singkat(string $date): string
    {
        return ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][(int) date('n', strtotime($date))];
    }
}

if (! function_exists('angka')) {
    /** Format angka Indonesia: 1.500 */
    function angka(float|int|string|null $n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('tanggal_singkat')) {
    /** Contoh: Sab, 23 Des 2026 */
    function tanggal_singkat(?string $date, bool $withYear = true): string
    {
        if (! $date) {
            return '-';
        }
        $ts   = strtotime($date);
        $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        return $days[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . bulan_singkat($date) . ($withYear ? ' ' . date('Y', $ts) : '');
    }
}

if (! function_exists('tone_for')) {
    /**
     * Warna latar placeholder poster yang stabil per kategori (bukan acak per render).
     */
    function tone_for(?string $key): string
    {
        $tones = ['#123B72', '#1E3A5F', '#7C2D12', '#14532D', '#3F2A56', '#0F4C5C', '#5B3A1E'];

        return $tones[abs(crc32((string) $key)) % count($tones)];
    }
}

if (! function_exists('banner_url')) {
    function banner_url(string $image): string
    {
        return base_url('uploads/banners/' . rawurlencode($image));
    }
}

if (! function_exists('safe_link')) {
    /** Tautan banner: path internal atau http(s) saja. */
    function safe_link(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return base_url(ltrim($url, '/'));
    }
}
