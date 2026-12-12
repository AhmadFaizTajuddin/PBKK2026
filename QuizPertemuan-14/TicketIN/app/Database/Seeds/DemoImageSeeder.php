<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Memasang foto demo (lisensi CC0, lihat public/assets/img/demo/CREDITS.md)
 * sebagai poster acara demo dan banner beranda. Aman dijalankan berulang.
 *
 *   php spark db:seed DemoImageSeeder
 */
class DemoImageSeeder extends Seeder
{
    /** slug acara demo => file foto */
    private const POSTERS = [
        'konser-senja-di-kota'                        => 'concert.jpg',
        'festival-kuliner-nusantara-2027'             => 'food.jpg',
        'workshop-laravel-codeigniter-untuk-pemula'   => 'workshop.jpg',
        'seminar-nasional-pendidikan-digital'         => 'seminar.jpg',
        'fun-run-komunitas-5k'                        => 'run.jpg',
    ];

    /** [file, judul, subjudul, slug tujuan, label tombol] */
    private const BANNERS = [
        ['banner-concert.jpg', 'Konser Senja di Kota', 'Tiga panggung, satu malam di Istora Senayan. Early Bird mulai Rp150.000.', 'konser-senja-di-kota', 'Beli tiket'],
        ['banner-festival.jpg', 'Festival Kuliner Nusantara 2027', 'Jajanan dari puluhan daerah dalam satu akhir pekan di JIExpo Kemayoran.', 'festival-kuliner-nusantara-2027', 'Lihat jadwal'],
        ['banner-run.jpg', 'Fun Run Komunitas 5K', 'Lari pagi bersama komunitas di Gelora Bung Karno. Termasuk jersey dan medali.', 'fun-run-komunitas-5k', 'Daftar lari'],
    ];

    public function run()
    {
        $src     = FCPATH . 'assets/img/demo/';
        $credits = $this->credits();
        $now     = date('Y-m-d H:i:s');

        foreach (self::POSTERS as $slug => $file) {
            if (! is_file($src . $file)) {
                continue;
            }
            $name = 'demo-' . $file;
            @mkdir(FCPATH . 'uploads/posters', 0775, true);
            copy($src . $file, FCPATH . 'uploads/posters/' . $name);
            $this->db->table('events')->where('slug', $slug)->update(['poster' => $name, 'updated_at' => $now]);
        }

        foreach (self::BANNERS as $i => [$file, $title, $subtitle, $slug, $button]) {
            if (! is_file($src . $file) || $this->db->table('banners')->where('title', $title)->countAllResults() > 0) {
                continue;
            }
            $name = 'demo-' . $file;
            @mkdir(FCPATH . 'uploads/banners', 0775, true);
            copy($src . $file, FCPATH . 'uploads/banners/' . $name);
            $this->db->table('banners')->insert([
                'title'        => $title,
                'subtitle'     => $subtitle,
                'image'        => $name,
                'link_url'     => '/events/' . $slug,
                'button_label' => $button,
                'credit'       => $credits[$file] ?? null,
                'sort_order'   => $i,
                'is_active'    => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        if (is_cli()) {
            \CodeIgniter\CLI\CLI::write('Foto demo dipasang ke poster acara dan banner beranda.', 'green');
        }
    }

    /** @return array<string, string> file => teks kredit, dibaca dari credits.json */
    private function credits(): array
    {
        $path = FCPATH . 'assets/img/demo/credits.json';

        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }
}
