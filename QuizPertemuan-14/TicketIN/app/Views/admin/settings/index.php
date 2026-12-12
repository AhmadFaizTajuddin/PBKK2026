<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h6 fw-bold">Konfigurasi Bisnis</h2>
        <p class="small text-muted">Nilai diatur melalui file <code>.env</code> (prefix <code>tiketin.</code>) agar rahasia tidak tersimpan di database atau version control.</p>
        <table class="table table-sm small">
            <tr><th>Biaya admin</th><td><?= rupiah($config->adminFee) ?> <code>tiketin.adminFee</code></td></tr>
            <tr><th>Batas waktu pembayaran</th><td><?= (int) $config->paymentTimeoutMinutes ?> menit <code>tiketin.paymentTimeoutMinutes</code></td></tr>
            <tr><th>Payment gateway</th><td><?= esc($config->paymentGateway) ?> <code>tiketin.paymentGateway</code></td></tr>
            <tr><th>Persetujuan acara</th><td><?= $config->requireEventApproval ? 'Wajib persetujuan admin' : 'Tidak' ?> <code>tiketin.requireEventApproval</code></td></tr>
            <tr><th>Kirim e-ticket via email</th><td><?= $config->emailTickets ? 'Ya' : 'Tidak' ?> <code>tiketin.emailTickets</code></td></tr>
            <tr><th>Metode pembayaran</th><td><?= esc(implode(', ', $config->paymentMethods)) ?></td></tr>
            <tr><th>URL Webhook</th><td><code><?= esc($webhook) ?></code></td></tr>
        </table>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h6 fw-bold">Informasi Sistem</h2>
        <table class="table table-sm small">
            <tr><th>Environment</th><td><?= esc($env) ?></td></tr>
            <tr><th>CodeIgniter</th><td><?= esc($ci) ?></td></tr>
            <tr><th>PHP</th><td><?= esc($php) ?></td></tr>
            <tr><th>Database</th><td><?= esc($db) ?></td></tr>
            <tr><th>Zona waktu</th><td><?= esc(date_default_timezone_get()) ?></td></tr>
        </table>
        <h3 class="h6 fw-bold mt-3">Tugas terjadwal (cron)</h3>
        <pre class="small bg-light p-2 rounded mb-0">* * * * * php /path/to/tiketin/spark bookings:expire</pre>
    </div></div></div>
</div>
<?= $this->endSection() ?>
