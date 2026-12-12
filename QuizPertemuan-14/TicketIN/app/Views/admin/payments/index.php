<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="btn-group btn-group-sm flex-wrap mb-3">
    <?php foreach (['' => 'Semua', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'expired' => 'Expired', 'refunded' => 'Refunded'] as $k => $l): ?>
        <a href="<?= site_url('admin/payments' . ($k ? '?status=' . $k : '')) ?>" class="btn btn-outline-primary <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a>
    <?php endforeach ?>
</div>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>Referensi</th><th>Booking</th><th>Acara</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Dibayar</th><th>Catatan</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td class="small"><?= esc($p['payment_reference']) ?><div class="text-muted"><?= esc($p['gateway']) ?></div></td>
                <td><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a><div class="small text-muted"><?= esc($p['customer_name']) ?></div></td>
                <td class="small"><?= esc($p['event_name']) ?></td>
                <td class="small"><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></td>
                <td class="text-end" data-order="<?= (float) $p['amount'] ?>"><?= rupiah($p['amount']) ?></td>
                <td><?= status_badge($p['payment_status']) ?></td>
                <td class="small" data-order="<?= esc($p['paid_at']) ?>"><?= $p['paid_at'] ? date('d/m/Y H:i', strtotime($p['paid_at'])) : '-' ?><?= $p['verifier'] ? '<div class="text-muted">manual: ' . esc($p['verifier']) . '</div>' : '' ?></td>
                <td class="small text-muted"><?= esc($p['notes']) ?></td>
                <td><?php if (in_array($p['payment_status'], ['pending', 'failed', 'expired'], true) && $p['booking_status'] !== 'paid' && $p['booking_status'] !== 'refunded'): ?>
                    <form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" data-confirm="Verifikasi pembayaran ini secara manual?"><?= csrf_field() ?><button class="btn btn-sm btn-success">Verifikasi</button></form>
                <?php endif ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
