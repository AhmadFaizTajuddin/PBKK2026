<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <div class="row justify-content-center"><div class="col-md-8 col-lg-6">
        <div class="alert alert-warning small"><i class="bi bi-cone-striped"></i> <strong>Mode Sandbox.</strong> Halaman ini mensimulasikan payment gateway. Tombol di bawah mengirim webhook bertanda tangan HMAC ke <code>/webhooks/payment</code>.</div>
        <div class="card"><div class="card-body p-4 text-center">
            <div class="text-muted small"><?= esc($methods[$payment['payment_method']] ?? $payment['payment_method']) ?></div>
            <div class="display-6 fw-bold text-primary my-2"><?= rupiah($payment['amount']) ?></div>
            <div class="small mb-3">Ref: <code><?= esc($payment['payment_reference']) ?></code> · Booking <?= esc($booking['booking_code']) ?></div>
            <?php if ($payment['payment_method'] === 'va'): ?>
                <div class="border rounded p-3 mb-3"><div class="small text-muted">Nomor Virtual Account (simulasi)</div><div class="fs-4 fw-bold font-monospace">8808 <?= esc(substr(preg_replace('/\D/', '', $payment['payment_reference'] . '0000000000'), 0, 12)) ?></div></div>
            <?php elseif ($payment['payment_method'] === 'qris'): ?>
                <div class="border rounded p-3 mb-3"><i class="bi bi-qr-code" style="font-size:8rem"></i><div class="small text-muted">Scan QRIS (simulasi)</div></div>
            <?php endif ?>
            <div class="small text-muted mb-3">Status: <?= status_badge($payment['payment_status']) ?> · Batas waktu <?= date('H:i', strtotime($booking['expired_at'])) ?> WIB</div>
            <?php if ($payment['payment_status'] === 'pending'): ?>
                <form method="post" class="d-flex gap-2 justify-content-center">
                    <?= csrf_field() ?>
                    <button name="result" value="paid" class="btn btn-success"><i class="bi bi-check-circle"></i> Simulasikan Bayar Berhasil</button>
                    <button name="result" value="failed" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Gagal</button>
                </form>
            <?php endif ?>
            <a href="<?= site_url('customer/bookings/' . $booking['booking_code']) ?>" class="d-block mt-3 small">Kembali ke detail booking</a>
        </div></div>
    </div></div>
</div>
<?= $this->endSection() ?>
