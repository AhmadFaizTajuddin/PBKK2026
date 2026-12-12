<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#0f172a">
    <h2 style="color:#123B72">TIKETIN</h2>
    <p>Halo <?= esc($booking['customer_name']) ?>,</p>
    <p>Pembayaran untuk booking <strong><?= esc($booking['booking_code']) ?></strong> telah terverifikasi. E-ticket Anda terlampir dalam file PDF.</p>
    <table cellpadding="6" style="border-collapse:collapse;width:100%;font-size:14px">
        <tr><td style="color:#64748b">Acara</td><td><strong><?= esc($tickets[0]['event_name']) ?></strong></td></tr>
        <tr><td style="color:#64748b">Tanggal</td><td><?= tanggal($tickets[0]['event_date'], true) ?>, <?= jam($tickets[0]['start_time']) ?> WIB</td></tr>
        <tr><td style="color:#64748b">Lokasi</td><td><?= esc($tickets[0]['venue']) ?>, <?= esc($tickets[0]['address']) ?></td></tr>
        <tr><td style="color:#64748b">Jumlah tiket</td><td><?= count($tickets) ?></td></tr>
    </table>
    <p>Tunjukkan QR Code pada e-ticket kepada petugas saat check-in. Setiap tiket hanya berlaku untuk satu kali masuk.</p>
    <p><a href="<?= site_url('customer/tickets') ?>" style="background:#123B72;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">Lihat Tiket Saya</a></p>
</div>
