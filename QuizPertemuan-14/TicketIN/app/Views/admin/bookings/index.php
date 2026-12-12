<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card card-body mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-5"><select name="event_id" class="form-select" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $filters['event_id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><select name="status" class="form-select" aria-label="Status"><option value="">Semua status</option><?php foreach (['pending', 'paid', 'expired', 'cancelled', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
    </div>
</form>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>No. Booking</th><th>Pemesan</th><th>Acara</th><th>Tanggal</th><th class="text-end">Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>" class="fw-semibold"><?= esc($b['booking_code']) ?></a></td>
                <td><?= esc($b['customer_name']) ?><div class="small text-muted"><?= esc($b['customer_email']) ?></div></td>
                <td class="small"><?= esc($b['event_name']) ?></td>
                <td class="small" data-order="<?= esc($b['booking_date']) ?>"><?= date('d/m/Y H:i', strtotime($b['booking_date'])) ?></td>
                <td class="text-end" data-order="<?= (float) $b['total_amount'] ?>"><?= rupiah($b['total_amount']) ?></td>
                <td><?= status_badge($b['status']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
