<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-3">
    <h1 class="h3 fw-bold mb-3">Tiket Saya</h1>
    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link <?= $filter !== 'past' ? 'active' : '' ?>" href="<?= site_url('customer/tickets') ?>">Akan Datang</a></li>
        <li class="nav-item"><a class="nav-link <?= $filter === 'past' ? 'active' : '' ?>" href="<?= site_url('customer/tickets?filter=past') ?>">Sudah Lewat</a></li>
    </ul>
    <div class="row g-4">
        <?php foreach ($tickets as $t): ?>
            <div class="col-lg-6">
                <div class="eticket h-100">
                    <div class="head d-flex justify-content-between align-items-center">
                        <div><div class="small opacity-75">E-TICKET · <?= esc($t['ticket_name']) ?></div><div class="fw-bold"><?= esc($t['event_name']) ?></div></div>
                        <?= status_badge($t['status']) ?>
                    </div>
                    <div class="d-flex flex-column flex-sm-row">
                        <div class="p-3 flex-grow-1 small">
                            <div class="text-muted">Peserta</div><div class="fw-semibold mb-2"><?= esc($t['attendee_name']) ?></div>
                            <div class="text-muted">Tanggal &amp; Waktu</div><div class="fw-semibold mb-2"><?= tanggal($t['event_date'], true) ?>, <?= jam($t['start_time']) ?> WIB</div>
                            <div class="text-muted">Lokasi</div><div class="fw-semibold mb-2"><?= esc($t['venue']) ?></div>
                            <div class="text-muted">No. Tiket / Booking</div><div class="font-monospace"><?= esc($t['ticket_code']) ?> / <?= esc($t['booking_code']) ?></div>
                            <?php if ($t['status'] !== 'cancelled'): ?>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf?print=1') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="bi bi-printer"></i> Cetak</a>
                                    <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> Unduh PDF</a>
                                </div>
                            <?php endif ?>
                        </div>
                        <div class="qr p-3 d-flex flex-column align-items-center justify-content-center divider">
                            <?php if ($t['qr']): ?>
                                <img src="<?= $t['qr'] ?>" alt="QR Code tiket <?= esc($t['ticket_code']) ?>">
                                <div class="small text-muted mt-1">Tunjukkan saat check-in</div>
                            <?php elseif ($t['status'] === 'used'): ?>
                                <i class="bi bi-check2-circle text-primary" style="font-size:4rem"></i><div class="small">Check-in <?= date('d/m H:i', strtotime($t['used_at'])) ?></div>
                            <?php else: ?>
                                <i class="bi bi-x-octagon text-danger" style="font-size:4rem"></i><div class="small">Tiket dibatalkan</div>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
        <?php if (! $tickets): ?>
            <div class="col-12"><div class="card card-body text-center text-muted py-5"><i class="bi bi-ticket-perforated fs-1"></i>Belum ada tiket. <a href="<?= site_url('events') ?>">Cari acara</a></div></div>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
