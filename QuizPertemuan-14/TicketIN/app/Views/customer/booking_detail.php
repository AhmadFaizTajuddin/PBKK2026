<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-3">
    <a href="<?= site_url('customer/bookings') ?>" class="small"><i class="bi bi-arrow-left"></i> Riwayat pemesanan</a>
    <div class="d-flex flex-wrap justify-content-between align-items-center my-2 gap-2">
        <h1 class="h3 fw-bold mb-0">Booking <?= esc($booking['booking_code']) ?></h1>
        <div class="fs-5"><?= status_badge($booking['status']) ?></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <?php if ($booking['status'] === 'pending'): ?>
                <div class="card mb-4 border-start border-warning border-4"><div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Pilih Metode Pembayaran</h2>
                        <div class="text-end"><div class="small text-muted">Bayar sebelum</div><div class="fs-4 fw-bold text-danger" data-countdown="<?= date('c', strtotime($booking['expired_at'])) ?>" data-reload="1">--:--</div></div>
                    </div>
                    <form action="<?= site_url('customer/payments') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code']) ?>">
                        <div class="row g-2">
                            <?php $icons = ['va' => 'bank', 'qris' => 'qr-code', 'ewallet' => 'phone', 'bank_transfer' => 'arrow-left-right']; $first = true; ?>
                            <?php foreach ($methods as $key => $label): ?>
                                <div class="col-sm-6">
                                    <input type="radio" class="btn-check" name="payment_method" id="pm-<?= $key ?>" value="<?= $key ?>" <?= $first ? 'checked' : '' ?> required>
                                    <label class="btn btn-outline-primary w-100 text-start py-3" for="pm-<?= $key ?>"><i class="bi bi-<?= $icons[$key] ?? 'credit-card' ?> me-2"></i><?= esc($label) ?></label>
                                </div>
                            <?php $first = false; endforeach ?>
                        </div>
                        <button class="btn btn-accent w-100 mt-3 py-2">Bayar <?= rupiah($booking['total_amount']) ?></button>
                    </form>
                    <form action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post" class="text-center mt-2" data-confirm="Batalkan booking ini? Stok tiket akan dilepas.">
                        <?= csrf_field() ?><button class="btn btn-link btn-sm text-danger">Batalkan pesanan</button>
                    </form>
                </div></div>
            <?php elseif ($booking['status'] === 'expired'): ?>
                <div class="alert alert-secondary">Batas waktu pembayaran telah lewat dan booking dibatalkan otomatis. Silakan pesan ulang.</div>
            <?php endif ?>

            <?php if ($tickets): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 fw-bold mb-0">E-Ticket (<?= count($tickets) ?>)</h2>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/receipt') ?>" target="_blank"><i class="bi bi-receipt"></i> Bukti Transaksi</a>
                        <a class="btn btn-sm btn-primary" href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/tickets.pdf?print=1') ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Cetak semua</a>
                        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/tickets.pdf') ?>"><i class="bi bi-download"></i> Unduh semua</a>
                    </div>
                </div>
                <div class="card mb-4"><div class="list-group list-group-flush">
                    <?php foreach ($tickets as $t): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div><div class="fw-semibold"><?= esc($t['attendee_name']) ?></div><div class="small text-muted"><?= esc($t['ticket_code']) ?> · <?= esc($t['ticket_name']) ?></div></div>
                            <div class="d-flex align-items-center gap-2"><?= status_badge($t['status']) ?><?php if ($t['status'] !== 'cancelled'): ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>">PDF</a><?php endif ?></div>
                        </div>
                    <?php endforeach ?>
                </div></div>
            <?php endif ?>

            <?php if ($payments): ?>
                <h2 class="h6 fw-bold">Riwayat Pembayaran</h2>
                <div class="card"><div class="table-responsive"><table class="table table-sm mb-0 align-middle">
                    <thead class="table-light"><tr><th>Referensi</th><th>Metode</th><th>Status</th><th>Waktu</th></tr></thead>
                    <tbody><?php foreach ($payments as $p): ?>
                        <tr><td class="small"><?= esc($p['payment_reference']) ?></td><td class="small"><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></td><td><?= status_badge($p['payment_status']) ?></td><td class="small"><?= date('d/m/Y H:i', strtotime($p['paid_at'] ?? $p['created_at'])) ?></td></tr>
                    <?php endforeach ?></tbody>
                </table></div></div>
            <?php endif ?>
        </div>

        <div class="col-lg-5">
            <div class="card"><div class="card-body p-4">
                <h2 class="h5 fw-bold"><?= esc($booking['event_name']) ?></h2>
                <div class="small text-muted mb-3"><i class="bi bi-calendar3"></i> <?= tanggal($booking['event_date'], true) ?>, <?= jam($booking['start_time']) ?> WIB<br><i class="bi bi-geo-alt"></i> <?= esc($booking['venue']) ?></div>
                <?php foreach ($items as $i): ?>
                    <div class="d-flex justify-content-between small mb-1"><span><?= esc($i['ticket_name']) ?> × <?= (int) $i['quantity'] ?> <span class="text-muted">@<?= rupiah($i['unit_price']) ?></span></span><span><?= rupiah($i['subtotal']) ?></span></div>
                <?php endforeach ?>
                <hr>
                <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= rupiah($booking['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($booking['admin_fee']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Diskon</span><span>-<?= rupiah($booking['discount']) ?></span></div>
                <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>Total</span><span class="text-primary"><?= rupiah($booking['total_amount']) ?></span></div>
                <hr>
                <div class="small"><span class="text-muted">Pemesan:</span> <?= esc($booking['customer_name']) ?> · <?= esc($booking['customer_email']) ?> · <?= esc($booking['customer_phone']) ?></div>
                <div class="small"><span class="text-muted">Dipesan:</span> <?= tanggal($booking['booking_date'], false, true) ?></div>
                <?php if ($booking['paid_at']): ?><div class="small"><span class="text-muted">Dibayar:</span> <?= tanggal($booking['paid_at'], false, true) ?></div><?php endif ?>
            </div></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
