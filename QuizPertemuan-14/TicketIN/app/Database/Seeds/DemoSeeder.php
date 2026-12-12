<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Database\Seeder;

/**
 * Data demo untuk development / UAT. Semua akun demo memakai password: password123
 * JANGAN dijalankan di production.
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('DemoSeeder tidak boleh dijalankan di production.');
        }
        $this->call(RoleSeeder::class);
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');
        $users = new UserModel();
        $now   = date('Y-m-d H:i:s');

        $mk = function (string $role, string $name, string $email, ?string $phone = null) use ($users, $roles): int {
            $existing = $users->withDeleted()->where('email', $email)->first();
            if ($existing) {
                return (int) $existing['id'];
            }

            return (int) $users->insert(['role_id' => $roles[$role], 'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => 'password123', 'status' => 'active']);
        };

        $admin    = $mk('admin', 'Super Admin', 'admin@tiketin.test', '081200000001');
        $org1     = $mk('organizer', 'Nusantara Event Organizer', 'organizer@tiketin.test', '081200000002');
        $org2     = $mk('organizer', 'Kampus Kreatif', 'organizer2@tiketin.test', '081200000003');
        $officer  = $mk('officer', 'Petugas Gerbang A', 'officer@tiketin.test', '081200000004');
        $customer = $mk('customer', 'Budi Santoso', 'customer@tiketin.test', '081200000005');
        $cust2    = $mk('customer', 'Siti Aminah', 'siti@tiketin.test', '081200000006');

        if ($this->db->table('events')->countAllResults() > 0) {
            return;
        }

        $cats = [];
        foreach ([['Seminar & Workshop', 'seminar-workshop'], ['Konser & Pertunjukan', 'konser-pertunjukan'], ['Pendidikan', 'pendidikan'], ['Festival & Pameran', 'festival-pameran'], ['Komunitas', 'komunitas']] as [$name, $slug]) {
            $this->db->table('event_categories')->insert(['category_name' => $name, 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now]);
            $cats[$slug] = (int) $this->db->insertID();
        }

        $events = [
            [$org1, 'konser-pertunjukan', 'Konser Senja di Kota', 'Istora Senayan', 'Jl. Pintu Satu Senayan', 'Jakarta', '+21 days', '19:00', '23:00',
                [['Early Bird', 150000, 100, 4], ['Regular', 250000, 300, 6], ['VIP', 750000, 50, 2]]],
            [$org1, 'festival-pameran', 'Festival Kuliner Nusantara 2027', 'JIExpo Kemayoran', 'Jl. Benyamin Sueb', 'Jakarta', '+35 days', '10:00', '22:00',
                [['Day Pass', 50000, 1000, 10], ['Weekend Pass', 85000, 500, 10]]],
            [$org2, 'seminar-workshop', 'Workshop Laravel & CodeIgniter untuk Pemula', 'Aula Kampus Kreatif', 'Jl. Dago No. 10', 'Bandung', '+10 days', '08:30', '16:00',
                [['Mahasiswa', 75000, 60, 2], ['Umum', 125000, 40, 2]]],
            [$org2, 'pendidikan', 'Seminar Nasional Pendidikan Digital', 'Gedung Serbaguna UNY', 'Jl. Colombo No. 1', 'Yogyakarta', '+14 days', '09:00', '15:00',
                [['Peserta', 0, 200, 1], ['Peserta + Sertifikat', 50000, 150, 1]]],
            [$org1, 'komunitas', 'Fun Run Komunitas 5K', 'Gelora Bung Karno', 'Jl. Pintu Satu Senayan', 'Jakarta', '+28 days', '06:00', '10:00',
                [['Runner 5K', 175000, 500, 5]]],
        ];

        $ticketIds = [];
        foreach ($events as $i => [$org, $cat, $name, $venue, $address, $city, $when, $start, $end, $tickets]) {
            $this->db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $cats[$cat], 'event_name' => $name,
                'slug'         => url_title($name, '-', true),
                'description'  => "{$name} hadir di {$city}! Nikmati pengalaman tak terlupakan bersama ribuan peserta lainnya.\n\nRundown lengkap dan informasi tambahan akan dikirim melalui email setelah pembelian tiket.\n\nSyarat & ketentuan:\n- Satu tiket untuk satu orang.\n- Tunjukkan e-ticket (QR Code) di pintu masuk.\n- Tiket yang sudah dipindai tidak dapat digunakan kembali.",
                'event_date'   => date('Y-m-d', strtotime($when)), 'start_time' => $start, 'end_time' => $end,
                'venue'        => $venue, 'address' => $address, 'city' => $city, 'status' => 'published',
                'created_at'   => date('Y-m-d H:i:s', strtotime('-' . (10 - $i) . ' days')), 'updated_at' => $now,
            ]);
            $eventId = (int) $this->db->insertID();
            foreach ($tickets as [$tname, $price, $quota, $max]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $eventId, 'ticket_name' => $tname, 'price' => $price, 'quota' => $quota, 'max_per_order' => $max,
                    'sale_start' => date('Y-m-d H:i:s', strtotime('-7 days')), 'sale_end' => date('Y-m-d 23:59:59', strtotime($when . ' -1 day')),
                    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
                $ticketIds[$eventId][] = (int) $this->db->insertID();
            }
            $this->db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $officer, 'assigned_at' => $now]);
        }

        // Draft event milik organizer 2
        $this->db->table('events')->insert([
            'organizer_id' => $org2, 'category_id' => $cats['seminar-workshop'], 'event_name' => 'Bootcamp UI/UX (Draft)', 'slug' => 'bootcamp-ui-ux-draft',
            'description' => 'Acara masih dalam persiapan.', 'event_date' => date('Y-m-d', strtotime('+60 days')), 'start_time' => '09:00',
            'venue' => 'Co-working Space', 'address' => 'Jl. Riau No. 5', 'city' => 'Bandung', 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Transaksi contoh melalui service (stok, pembayaran, e-ticket konsisten).
        $bookings = new BookingService();
        $payments = new PaymentService();
        $eventIds = array_keys($ticketIds);
        $samples  = [
            [$customer, $eventIds[0], [$ticketIds[$eventIds[0]][1] => 2], true],
            [$customer, $eventIds[2], [$ticketIds[$eventIds[2]][0] => 1], true],
            [$cust2, $eventIds[0], [$ticketIds[$eventIds[0]][2] => 1], true],
            [$cust2, $eventIds[1], [$ticketIds[$eventIds[1]][0] => 3], true],
            [$cust2, $eventIds[3], [$ticketIds[$eventIds[3]][1] => 1], false],
        ];
        foreach ($samples as [$uid, $eid, $qty, $pay]) {
            $u       = $users->find($uid);
            $booking = $bookings->create($uid, $eid, $qty, ['name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone']]);
            if ($pay) {
                $payment = $payments->createPayment($booking, 'va');
                $payments->markPaid((int) $payment['id']);
            }
        }

        $this->call(DemoImageSeeder::class);

        if (is_cli()) {
            \CodeIgniter\CLI\CLI::write('Data demo dibuat. Password semua akun demo: password123', 'green');
        }
    }
}
