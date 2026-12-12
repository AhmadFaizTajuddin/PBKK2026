<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-3">
    <h1 class="h3 fw-bold mb-3">Riwayat Pemesanan</h1>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach (['' => 'Semua', 'pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'] as $k => $label): ?>
            <a class="category-pill <?= $status === $k ? 'active' : '' ?>" href="<?= site_url('customer/bookings' . ($k ? '?status=' . $k : '')) ?>"><?= $label ?></a>
        <?php endforeach ?>
    </div>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>No. Booking</th><th>Acara</th><th>Tanggal Pesan</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($b['booking_code']) ?></td>
                    <td><?= esc($b['event_name']) ?><div class="small text-muted"><?= tanggal($b['event_date']) ?></div></td>
                    <td class="small"><?= date('d/m/Y H:i', strtotime($b['booking_date'])) ?></td>
                    <td class="text-end"><?= rupiah($b['total_amount']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $bookings): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div></div>
    <div class="mt-3 d-flex justify-content-center"><?= $pager->links('default', 'bootstrap') ?></div>
</div>
<?= $this->endSection() ?>
