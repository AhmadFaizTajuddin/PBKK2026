<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-3">
    <h1 class="h3 fw-bold mb-1">Halo, <?= esc(current_user()["name"]) ?></h1>
    <p class="text-muted">Kelola pemesanan dan e-ticket Anda di sini.</p>

    <div class="row g-3 mb-4">
        <?php foreach ([['Total Booking', $stats['bookings'], 'cart', 'primary'], ['Booking Lunas', $stats['paid'], 'check2-circle', 'success'], ['E-Ticket', $stats['tickets'], 'ticket-perforated', 'warning'], ['Total Belanja', rupiah($stats['spent']), 'wallet2', 'info']] as [$label, $value, $icon, $color]): ?>
            <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body d-flex align-items-center gap-3">
                <div class="icon bg-<?= $color ?>-subtle text-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></div>
                <div><div class="small text-muted"><?= $label ?></div><div class="value"><?= $value ?></div></div>
            </div></div></div>
        <?php endforeach ?>
    </div>

    <?php if ($pending): ?>
        <div class="card mb-4 border-start border-warning border-4"><div class="card-body">
            <h2 class="h6 fw-bold"><i class="bi bi-hourglass-split text-warning"></i> Menunggu Pembayaran</h2>
            <?php foreach ($pending as $b): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center py-2 border-top">
                    <div><div class="fw-semibold"><?= esc($b['event_name']) ?></div><div class="small text-muted"><?= esc($b['booking_code']) ?> · <?= rupiah($b['total_amount']) ?> · sisa waktu <span data-countdown="<?= date('c', strtotime($b['expired_at'])) ?>"></span></div></div>
                    <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-accent btn-sm">Bayar Sekarang</a>
                </div>
            <?php endforeach ?>
        </div></div>
    <?php endif ?>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 fw-bold mb-0">Acara Mendatang</h2>
        <a href="<?= site_url('customer/tickets') ?>" class="small">Semua tiket <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="card"><div class="list-group list-group-flush">
        <?php foreach ($upcoming as $t): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div><div class="fw-semibold"><?= esc($t['event_name']) ?></div><div class="small text-muted"><?= tanggal($t['event_date'], true) ?> · <?= jam($t['start_time']) ?> · <?= esc($t['ticket_name']) ?> · <?= esc($t['attendee_name']) ?></div></div>
                <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-download"></i> PDF</a>
            </div>
        <?php endforeach ?>
        <?php if (! $upcoming): ?>
            <div class="list-group-item text-center text-muted py-4">Belum ada tiket untuk acara mendatang. <a href="<?= site_url('events') ?>">Cari acara</a></div>
        <?php endif ?>
    </div></div>
</div>
<?= $this->endSection() ?>
