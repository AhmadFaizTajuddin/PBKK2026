<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card card-body mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-5"><select name="event_id" class="form-select" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $filters['event_id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><select name="status" class="form-select" aria-label="Status"><option value="">Semua status</option><?php foreach (['valid' => 'Valid', 'used' => 'Used', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
    </div>
</form>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>Kode Tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Terbit</th><th>Status</th><th>Check-in</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td class="font-monospace small"><?= esc($t['ticket_code']) ?></td>
                <td><?= esc($t['attendee_name']) ?><div class="small text-muted"><?= esc($t['attendee_email']) ?></div></td>
                <td class="small"><?= esc($t['event_name']) ?></td>
                <td class="small"><?= esc($t['ticket_name']) ?></td>
                <td><a href="<?= site_url('admin/bookings/' . $t['booking_code']) ?>" class="small"><?= esc($t['booking_code']) ?></a></td>
                <td class="small" data-order="<?= esc($t['issued_at']) ?>"><?= date('d/m/Y H:i', strtotime($t['issued_at'])) ?></td>
                <td><?= status_badge($t['status']) ?></td>
                <td class="small"><?= $t['used_at'] ? date('d/m/Y H:i', strtotime($t['used_at'])) : '-' ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
