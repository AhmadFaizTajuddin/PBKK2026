# TIKETIN

| | |
| :-- | :-- |
| Nama | Andie Azril Alfrianto |
| NRP | 5025241054 |
| Kelas | PBKK D |

Proyek ini merupakan implementasi CodeIgniter dari mata kuliah **Pemrograman Berbasis Kerangka Kerja (PBKK)**.

TIKETIN adalah aplikasi web untuk memesan dan mengelola tiket acara, dibangun dengan **CodeIgniter 4** dan **MySQL**. Pengunjung bisa mencari seminar, konser, festival, kegiatan pendidikan, dan acara komunitas, lalu membayar dan langsung menerima e-ticket ber-QR. Di pintu masuk, petugas memindai QR tersebut untuk check-in.

Aplikasi ini punya empat jenis pengguna:

- **Customer**: mencari acara, memesan tiket, membayar, dan menyimpan e-ticket.
- **Event Organizer**: membuat acara dan kategori tiket, memantau penjualan, dan melihat laporan acaranya sendiri.
- **Ticket Officer**: memindai QR e-ticket di pintu masuk untuk acara yang ditugaskan kepadanya.
- **Super Admin**: mengelola seluruh data, pengguna, banner beranda, dan pengaturan.

![Beranda TIKETIN](docs/screenshots/01-beranda.jpg)

## Daftar isi

1. [Fitur](#fitur)
2. [Teknologi](#teknologi)
3. [Instalasi](#instalasi)
4. [Akun demo](#akun-demo)
5. [Hak akses per role](#hak-akses-per-role)
6. [Alur pemesanan](#alur-pemesanan)
7. [Pembayaran](#pembayaran)
8. [Struktur project](#struktur-project)
9. [Database](#database)
10. [Keamanan](#keamanan)
11. [Pengujian](#pengujian)
12. [Deployment](#deployment)
13. [Screenshot](#screenshot)

## Fitur

**Customer**
- **Beranda:** slider banner, pencarian acara (kata kunci, kota, tanggal), tab kategori, acara terdekat, dan acara paling banyak dibeli.
- **Daftar acara:** pencarian, filter kategori/kota/rentang tanggal, urutan tanggal atau harga, dan pagination.
- **Detail acara:** poster, jadwal, lokasi, penyelenggara, dan pilihan kategori tiket (Early Bird, Regular, VIP, dan seterusnya) beserta sisa kuota.
- **Registrasi, login, logout, dan lupa password** lewat tautan reset ke email.
- **Checkout:** data pemesan dan nama peserta untuk setiap tiket. Stok tiket langsung ditahan selama batas waktu pembayaran (15 menit).
- **Pembayaran:** Virtual Account, QRIS, e-wallet, atau transfer, dengan hitung mundur batas waktu bayar.
- **E-ticket:** satu tiket per peserta dengan kode tiket dan QR Code. Bisa dicetak, diunduh sebagai PDF, dan dikirim lewat email.
- **Riwayat pesanan** dan bukti transaksi.

**Event Organizer**
- **Dashboard:** total acara, tiket terjual, transaksi lunas, pendapatan, grafik penjualan 30 hari, dan acara terpopuler.
- **CRUD acara:** upload poster, status draft/published/archived, dan persetujuan admin (opsional).
- **Kategori tiket:** harga, kuota, periode penjualan, maksimal tiket per pesanan, dan status aktif/nonaktif.
- **Petugas acara:** menugaskan Ticket Officer ke acara tertentu.
- **Pesanan dan pembayaran:** verifikasi manual, pembatalan, dan refund.
- **Laporan:** 7 laporan dengan filter periode, ekspor PDF dan Excel.

Organizer hanya bisa melihat dan mengubah data acaranya sendiri.

**Ticket Officer**
- **Scan tiket:** kamera (html5-qrcode), input kode manual, atau scanner USB.
- **Riwayat check-in dan rekap kehadiran** per acara.

**Super Admin**
- Semua fitur organizer untuk seluruh acara.
- **Pengguna:** tambah, ubah, aktifkan atau nonaktifkan akun.
- **Kategori acara** dan **banner beranda** (judul, subjudul, tautan, tombol, kredit foto, urutan).
- **Log aktivitas**, **log callback pembayaran**, dan **pengaturan**.

## Teknologi

| Komponen | Teknologi |
| :-- | :-- |
| Framework | CodeIgniter 4.7 |
| Bahasa | PHP 8.2 atau lebih baru |
| Database | MySQL 8 / MariaDB 10.6+ |
| Akses data | CodeIgniter Model, Query Builder, dan Migration |
| Logika transaksi | Service layer (`app/Services`) |
| Tampilan | HTML, CSS, Bootstrap 5.3, Bootstrap Icons, JavaScript, font Inter |
| Grafik dan tabel | Chart.js, DataTables |
| QR Code | chillerlan/php-qrcode (pembuatan), html5-qrcode (pemindaian) |
| PDF dan Excel | Dompdf, PhpSpreadsheet |
| Pengujian | PHPUnit 10 |
| Arsitektur | Model–View–Controller (MVC) + Service layer |

Semua aset front-end (Bootstrap, ikon, Chart.js, DataTables, html5-qrcode, dan font) disimpan di `public/assets/vendor`, jadi aplikasi tetap bisa dibuka tanpa internet.

**Tampilan.** Kartu acara dibuat seperti tiket sungguhan: ada garis sobek dengan takik di kedua sisi dan tanggal besar di bagian sobekan. Di HP, kartunya tampil mendatar. Perpindahan dari kartu ke halaman detail memakai animasi poster (View Transitions API). Animasi lain hanya merespons tindakan pengguna, misalnya subtotal yang berhitung saat jumlah tiket diubah. Semua animasi mati jika pengguna mengaktifkan pengaturan "kurangi gerakan" di sistemnya.

## Instalasi

**Kebutuhan:**
- PHP 8.2+ dengan ekstensi `intl`, `mbstring`, `mysqli`, `gd`, dan `zip`.
- Composer.
- MySQL/MariaDB, misalnya lewat XAMPP atau Laragon.

1. **Pasang dependensi**
   ```bash
   cd tiketin
   composer install
   ```
   Di XAMPP, kalau muncul error soal `intl`, `gd`, atau `zip`, buka `C:\xampp\php\php.ini`. Hapus tanda `;` di depan `extension=intl`, `extension=gd`, dan `extension=zip`, lalu jalankan ulang perintahnya.

2. **Buat database**
   ```sql
   CREATE DATABASE tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Database `tiketin_test` hanya dipakai saat menjalankan pengujian.

3. **Atur `.env`.** Salin `.env.example` menjadi `.env`, sesuaikan bagian database (termasuk `port`), lalu isi `tiketin.sandboxWebhookSecret` dengan teks acak yang panjang.
   ```bash
   cp .env.example .env
   php spark key:generate
   ```

4. **Buat tabel dan data awal**
   ```bash
   php spark migrate
   php spark db:seed DemoSeeder
   ```
   `DemoSeeder` membuat akun demo, 6 acara, transaksi contoh, serta foto poster dan banner. Untuk production, pakai `php spark db:seed DatabaseSeeder`, yang hanya membuat role dan satu akun admin dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`.

5. **Jalankan aplikasi**
   ```bash
   php spark serve
   ```
   Buka <http://localhost:8080>.

**Tugas terjadwal.** Pesanan yang melewati batas waktu bayar juga otomatis kedaluwarsa saat halaman terkait dibuka. Tetap pasang cron supaya stok cepat kembali:

```cron
* * * * * cd /var/www/tiketin && php spark bookings:expire >> /dev/null 2>&1
0 2 * * * mysqldump --single-transaction tiketin | gzip > /backup/tiketin-$(date +\%F).sql.gz
```

## Akun demo

Semua akun memakai password `password123`.

| Role | Email | Keterangan |
| :-- | :-- | :-- |
| Super Admin | admin@tiketin.test | |
| Event Organizer | organizer@tiketin.test | Nusantara Event Organizer (konser, festival, fun run) |
| Event Organizer | organizer2@tiketin.test | Kampus Kreatif (workshop, seminar) |
| Ticket Officer | officer@tiketin.test | Ditugaskan ke semua acara demo |
| Customer | customer@tiketin.test | Budi Santoso, sudah punya beberapa e-ticket |
| Customer | siti@tiketin.test | Siti Aminah |

Akun customer baru bisa dibuat lewat halaman **Daftar**. Akun organizer dan officer dibuat oleh admin di menu **Pengguna**. Semua nama, email, dan nomor telepon di data awal adalah data contoh.

## Hak akses per role

| Fitur | Tamu | Customer | Officer | Organizer | Admin |
| :-- | :-- | :-- | :-- | :-- | :-- |
| Beranda, daftar acara, detail acara | Ya | Ya | Ya | Ya | Ya |
| Checkout, pembayaran, pesanan dan tiket saya | Tidak | Ya | Tidak | Tidak | Tidak |
| Scan tiket, riwayat check-in | Tidak | Tidak | Acara yang ditugaskan | Acara sendiri | Semua |
| Dashboard, kelola acara dan kategori tiket | Tidak | Tidak | Tidak | Acara sendiri | Semua |
| Pesanan, pembayaran, refund, e-ticket, laporan | Tidak | Tidak | Tidak | Acara sendiri | Semua |
| Pengguna, kategori acara, banner, log, pengaturan | Tidak | Tidak | Tidak | Tidak | Ya |

Hak akses dicek di server oleh filter route (`auth`, `guest`, `role:admin,organizer`, dan sebagainya). Kepemilikan data juga dicek di setiap aksi, jadi halaman yang tidak diizinkan tetap ditolak walaupun URL-nya diketik langsung.

## Alur pemesanan

| Langkah | Pelaku | Status pesanan | Status pembayaran | Stok tiket |
| :-- | :-- | :-- | :-- | :-- |
| 1. Pilih tiket dan checkout | Customer | `pending` | – | Ditahan (`reserved_qty`) |
| 2. Pilih metode bayar | Customer | `pending` | `pending` | Ditahan |
| 3a. Pembayaran berhasil (webhook) | Gateway | `paid` | `paid` | Ditahan → terjual (`sold_qty`), e-ticket terbit |
| 3b. Lewat 15 menit tanpa bayar | Sistem | `expired` | `expired` | Dikembalikan |
| 3c. Dibatalkan sebelum bayar | Customer / admin | `cancelled` | – | Dikembalikan |
| 4. Check-in di pintu masuk | Officer | `paid` | `paid` | E-ticket `valid` → `used` |
| Refund (hanya jika belum ada tiket yang dipakai) | Admin / organizer | `refunded` | `refunded` | Dikembalikan, e-ticket dibatalkan |

**Aturan penting:**
- **Anti-overselling:** stok ditahan secara atomik dengan query kondisional, jadi dua pembeli tidak bisa membeli tiket terakhir yang sama.
- **Total pesanan:** dihitung ulang di server dari harga di database, ditambah biaya admin Rp5.000 per pesanan. Contoh dari PRD: 2 × Rp250.000 + Rp5.000 = Rp505.000.
- **Riwayat harga:** `booking_items` menyimpan salinan nama dan harga tiket saat transaksi.
- **Satu QR, satu kali masuk:** check-in berjalan atomik, jadi tiket yang sama tidak bisa dipakai dua kali walaupun dipindai dua petugas bersamaan.
- **Pembayaran terlambat:** jika pembayaran masuk setelah pesanan kedaluwarsa, pesanan dipulihkan bila stok masih ada. Jika stok sudah habis, pesanan ditandai *perlu refund*.

## Pembayaran

- **Sandbox (default):** simulator bawaan. Setelah memilih metode bayar, customer diarahkan ke halaman simulasi. Tombol *Bayar Berhasil* atau *Gagal* mengirim webhook bertanda tangan HMAC-SHA256 yang diproses lewat alur yang sama dengan `/webhooks/payment`. Halaman simulasi otomatis nonaktif di `production`.
  - Header: `X-Tiketin-Signature: hex(hmac_sha256(body, tiketin.sandboxWebhookSecret))`
  - Body: `{"event_id","reference","status":"paid|failed|expired","amount"}`
- **Midtrans Snap:** set `tiketin.paymentGateway = midtrans` dan `tiketin.midtransServerKey`, lalu daftarkan *Payment Notification URL* `https://domain-anda/webhooks/payment` di dashboard Midtrans. Driver ini (`app/Libraries/Payment/MidtransGateway.php`) **belum diuji terhadap Midtrans Sandbox**, jadi lakukan uji integrasi sebelum dipakai di production.
- **Gateway lain:** buat class yang mengimplementasikan `App\Libraries\Payment\GatewayInterface`.

Setiap callback diproses dengan urutan: signature diverifikasi → referensi dan nominal dicocokkan → status berubah hanya dari `pending` ke `paid` → stok berpindah dari ditahan ke terjual → e-ticket diterbitkan, semuanya dalam satu transaksi database. Callback yang dikirim ulang tidak menerbitkan tiket ganda.

## Struktur project

```
app/
├── Commands/ExpireBookings.php     php spark bookings:expire
├── Config/
│   ├── Routes.php                  semua route + filter role
│   └── Tiketin.php                 aturan bisnis (bisa diubah lewat .env)
├── Controllers/
│   ├── HomeController.php          beranda
│   ├── EventController.php         daftar dan detail acara
│   ├── AuthController.php          registrasi, login, logout, lupa password
│   ├── ProfileController.php       profil dan ganti password
│   ├── PaymentController.php       webhook dan simulator sandbox
│   ├── Customer/                   dashboard, booking, pembayaran, e-ticket
│   └── Admin/                      dashboard, acara, tiket, petugas, booking, pembayaran,
│                                   e-ticket, check-in, laporan, pengguna, kategori,
│                                   banner, pengaturan
├── Database/
│   ├── Migrations/                 skema 14 tabel
│   └── Seeds/                      RoleSeeder, DatabaseSeeder, DemoSeeder, DemoImageSeeder
├── Filters/                        auth, guest, role:<roles>, header keamanan
├── Helpers/tiketin_helper.php      format Rupiah, tanggal Indonesia, label status
├── Libraries/Payment/              GatewayInterface, SandboxGateway, MidtransGateway
├── Models/                         13 model
├── Services/                       BookingService, PaymentService, TicketService,
│                                   QRCodeService, CheckInService, ReportService
└── Views/
    ├── layouts/                    layout publik dan admin
    ├── partials/                   kartu acara (bentuk tiket), poster, flash
    ├── public/                     beranda, daftar acara, detail acara
    ├── auth/  customer/  admin/    halaman per modul
    └── pdf/  emails/               template e-ticket dan laporan
docs/
├── ERD.md                          diagram relasi tabel
├── tiketin_schema.sql              skema SQL lengkap
└── screenshots/                    gambar di README ini
public/
├── assets/css/app.css              design system + animasi
├── assets/js/app.js                interaksi dan animasi (tanpa library)
├── assets/vendor/                  Bootstrap, ikon, Chart.js, DataTables, html5-qrcode, Inter
└── uploads/                        poster dan banner (eksekusi script diblokir)
tests/                              45 test unit dan feature
```

Logika transaksi ditaruh di service layer, bukan di controller, supaya bisa diuji dan dipakai ulang.

## Database

Database `tiketin` terdiri dari 14 tabel. Diagram relasi lengkap ada di [`docs/ERD.md`](docs/ERD.md).

| Tabel | Isi |
| :-- | :-- |
| `roles`, `users` | Akun dan 4 role. Mendukung reset password dan soft delete |
| `event_categories` | Kategori acara |
| `events` | Acara: poster, jadwal, lokasi, kota, status |
| `event_officers` | Petugas yang ditugaskan ke setiap acara |
| `ticket_categories` | Kategori tiket: harga, kuota, `reserved_qty`, `sold_qty`, periode penjualan |
| `bookings` | Pesanan: kode booking, data pemesan, subtotal, biaya admin, total, batas waktu |
| `booking_items` | Item pesanan dengan salinan nama dan harga tiket, serta nama peserta |
| `payments` | Pembayaran: gateway, metode, referensi, status |
| `payment_logs` | Setiap callback gateway beserta hasil verifikasi signature |
| `e_tickets` | E-ticket: kode tiket, token QR 256-bit, status, waktu dipakai |
| `check_ins` | Riwayat scan, termasuk scan yang ditolak dan alasannya |
| `activity_logs` | Jejak aktivitas pengguna |
| `banners` | Slider di beranda |

Uang disimpan dengan tipe `DECIMAL`. Email, slug acara, kode booking, referensi pembayaran, kode tiket, dan token QR bersifat unik.

## Keamanan

- **Password:** di-hash dengan bcrypt (`password_hash`). Percobaan login dibatasi, dan ID session dibuat ulang setelah login.
- **CSRF:** aktif di semua form. Webhook pembayaran dikecualikan karena dilindungi signature HMAC.
- **Validasi dan output:** semua input divalidasi di server. Query memakai Query Builder (parameterized), dan output di view di-escape dengan `esc()`.
- **Upload poster dan banner:** jenis file dicek dari isinya (MIME), nama file dibuat acak, dan eksekusi script di `public/uploads` diblokir lewat `.htaccess`.
- **QR e-ticket:** berisi token acak 256-bit, bukan ID yang bisa ditebak.
- **Hak akses:** dicek di setiap route dan setiap aksi. Organizer dan officer hanya bisa mengakses acara miliknya atau yang ditugaskan.
- **Ekspor Excel:** dilindungi dari formula injection.
- **Header keamanan:** `X-Frame-Options`, `X-Content-Type-Options`, dan `Referrer-Policy`.

## Pengujian

```bash
vendor/bin/phpunit
```

Pengujian memakai database `tiketin_test` dari `.env`. Hasil terakhir: **45 dari 45 test lulus** (142 assertion).

| Kelompok | Jumlah test | Contoh skenario |
| :-- | :-- | :-- |
| Booking | 11 | Perhitungan harga (contoh PRD Rp505.000), reservasi stok, anti-overselling, rollback, batas pembelian dan periode penjualan, kedaluwarsa |
| Pembayaran | 9 | Signature salah, nominal tidak cocok, idempotency, gagal lalu bayar ulang, pembayaran terlambat, refund |
| Check-in | 7 | Tiket sekali pakai, petugas yang tidak ditugaskan, tiket yang sudah di-refund |
| Laporan | 5 | Pendapatan hanya dari pesanan lunas, data organizer terbatas pada acaranya, rekap kehadiran, statistik dashboard, semua jenis laporan |
| HTTP (feature) | 13 | Halaman publik, login valid dan salah, akun nonaktif, registrasi, pembatasan role, alur pemesanan customer, PDF e-ticket, webhook dengan signature salah, ekspor PDF dan Excel |

## Deployment

1. Siapkan hosting yang mendukung PHP 8.2+ dan MySQL/MariaDB.
2. Unggah source code, lalu jalankan `composer install --no-dev --optimize-autoloader`.
3. **Atur `.env` untuk production:**
   ```ini
   CI_ENVIRONMENT = production
   app.baseURL = 'https://domain-anda.com/'
   app.forceGlobalSecureRequests = true
   ```
   Isi juga pengaturan database, secret gateway pembayaran, dan SMTP.
4. Jalankan `php spark migrate --all` lalu `php spark db:seed DatabaseSeeder`.
5. Arahkan **document root** ke folder `public/`, supaya `app/`, `writable/`, dan `.env` tidak bisa diakses dari browser.
6. **Atur permission folder:** pastikan `writable/` dan `public/uploads/` bisa ditulis oleh web server.
7. Aktifkan HTTPS, lalu pasang cron `bookings:expire` dan backup database.
8. Uji ulang setelah deployment: login setiap role, pesan tiket, bayar, lalu check-in.

## Screenshot

**Beranda**

![Beranda](docs/screenshots/01-beranda.jpg)

**Daftar acara**

![Daftar acara](docs/screenshots/02-daftar-acara.jpg)

**Detail acara dan pemilihan tiket**

![Detail acara](docs/screenshots/03-detail-acara.jpg)

**Login**

![Login](docs/screenshots/04-login.jpg)

**Checkout**

![Checkout](docs/screenshots/05-checkout.jpg)

**Riwayat pesanan**

![Riwayat pesanan](docs/screenshots/06-pesanan-saya.jpg)

**Detail pesanan dengan e-ticket**

![Detail pesanan](docs/screenshots/07-detail-pesanan.jpg)

**Tiket saya (QR e-ticket)**

![Tiket saya](docs/screenshots/08-tiket-saya.jpg)

**Dashboard admin**

![Dashboard admin](docs/screenshots/09-admin-dashboard.jpg)

**Kelola acara**

![Kelola acara](docs/screenshots/10-admin-acara.jpg)

**Pembayaran**

![Pembayaran](docs/screenshots/11-admin-pembayaran.jpg)

**Scan tiket di pintu masuk**

![Scan tiket](docs/screenshots/12-admin-checkin.jpg)

**Laporan**

![Laporan](docs/screenshots/13-admin-laporan.jpg)

**Tampilan HP**

<table>
  <tr>
    <td align="center"><img src="docs/screenshots/m1-beranda.jpg" width="230" alt="Beranda di HP"><br>Beranda</td>
    <td align="center"><img src="docs/screenshots/m2-daftar-acara.jpg" width="230" alt="Daftar acara di HP"><br>Daftar acara</td>
    <td align="center"><img src="docs/screenshots/m3-detail-acara.jpg" width="230" alt="Detail acara di HP"><br>Detail acara</td>
  </tr>
</table>

---

<sub>Foto poster dan banner demo berlisensi CC0 (domain publik). Sumber dan kredit lengkap ada di [`public/assets/img/demo/CREDITS.md`](public/assets/img/demo/CREDITS.md). Seluruh data akun, pesanan, dan pembayaran adalah data contoh.</sub>
