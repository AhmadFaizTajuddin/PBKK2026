<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $methods = config('Tiketin')->paymentMethods; ?>
<a href="<?= site_url('admin/bookings') ?>" class="small"><i class="bi bi-arrow-left"></i> Data pemesanan</a>
<div class="row g-4 mt-1">
    <div class="col-lg-5">
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between"><h2 class="h5 fw-bold"><?= esc($booking['booking_code']) ?></h2><?= status_badge($booking['status']) ?></div>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted fw-normal">Acara</dt><dd class="col-7"><a href="<?= site_url('admin/events/' . $booking['event_id']) ?>"><?= esc($booking['event_name']) ?></a></dd>
                <dt class="col-5 text-muted fw-normal">Pemesan</dt><dd class="col-7"><?= esc($booking['customer_name']) ?><br><?= esc($booking['customer_email']) ?><br><?= esc($booking['customer_phone']) ?></dd>
                <dt class="col-5 text-muted fw-normal">Tanggal pesan</dt><dd class="col-7"><?= date('d/m/Y H:i', strtotime($booking['booking_date'])) ?></dd>
                <dt class="col-5 text-muted fw-normal">Batas bayar</dt><dd class="col-7"><?= date('d/m/Y H:i', strtotime($booking['expired_at'])) ?></dd>
                <dt class="col-5 text-muted fw-normal">Dibayar</dt><dd class="col-7"><?= $booking['paid_at'] ? date('d/m/Y H:i', strtotime($booking['paid_at'])) : '-' ?></dd>
            </dl>
            <hr>
            <?php foreach ($items as $i): ?><div class="d-flex justify-content-between small"><span><?= esc($i['ticket_name']) ?> × <?= (int) $i['quantity'] ?> @<?= rupiah($i['unit_price']) ?></span><span><?= rupiah($i['subtotal']) ?></span></div><?php endforeach ?>
            <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($booking['admin_fee']) ?></span></div>
            <div class="d-flex justify-content-between small"><span>Diskon</span><span>-<?= rupiah($booking['discount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold mt-1"><span>Total</span><span><?= rupiah($booking['total_amount']) ?></span></div>
        </div></div>

        <?php if ($booking['status'] === 'pending'): ?>
            <form method="post" action="<?= site_url('admin/bookings/' . $booking['booking_code'] . '/cancel') ?>" data-confirm="Batalkan booking dan lepas stok?"><?= csrf_field() ?><button class="btn btn-outline-danger w-100">Batalkan Booking</button></form>
        <?php elseif ($booking['status'] === 'paid'): ?>
            <div class="card border-danger"><div class="card-body">
                <h3 class="h6 fw-bold text-danger">Refund</h3>
                <p class="small text-muted">Menandai booking sebagai refunded: e-ticket dibatalkan dan stok dikembalikan. Pengembalian dana dilakukan di dashboard payment gateway.</p>
                <form method="post" action="<?= site_url('admin/bookings/' . $booking['booking_code'] . '/refund') ?>" data-confirm="Proses refund booking ini?">
                    <?= csrf_field() ?><input class="form-control form-control-sm mb-2" name="reason" placeholder="Alasan refund" required maxlength="200">
                    <button class="btn btn-danger btn-sm w-100">Proses Refund</button>
                </form>
            </div></div>
        <?php endif ?>
    </div>
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-body">
            <h2 class="h6 fw-bold">Pembayaran</h2>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Referensi</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Catatan</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td class="small"><?= esc($p['payment_reference']) ?><div class="text-muted"><?= esc($p['gateway']) ?> · <?= date('d/m H:i', strtotime($p['created_at'])) ?></div></td>
                        <td class="small"><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></td>
                        <td class="text-end small"><?= rupiah($p['amount']) ?></td>
                        <td><?= status_badge($p['payment_status']) ?></td>
                        <td class="small text-muted"><?= esc($p['notes']) ?></td>
                        <td><?php if (in_array($p['payment_status'], ['pending', 'failed', 'expired'], true) && in_array($booking['status'], ['pending', 'expired', 'cancelled'], true)): ?>
                            <form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" data-confirm="Verifikasi pembayaran ini secara manual (dana sudah diterima)?"><?= csrf_field() ?><button class="btn btn-sm btn-success text-nowrap">Verifikasi</button></form>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $payments): ?><tr><td colspan="6" class="text-muted small">Belum ada percobaan pembayaran.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </div></div>
        <div class="card"><div class="card-body">
            <h2 class="h6 fw-bold">E-Ticket</h2>
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead>
                <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr><td class="small font-monospace"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td class="small"><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?></td><td class="small"><?= $t['used_at'] ? date('d/m H:i', strtotime($t['used_at'])) : '-' ?></td></tr>
                <?php endforeach ?>
                <?php if (! $tickets): ?><tr><td colspan="5" class="text-muted small">E-ticket terbit setelah pembayaran terverifikasi.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
