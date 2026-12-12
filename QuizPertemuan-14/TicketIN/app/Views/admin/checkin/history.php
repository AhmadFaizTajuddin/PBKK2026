<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card card-body mb-3" method="get"><div class="row g-2">
    <div class="col-md-6"><select name="event_id" class="form-select" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $selected == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
</div></form>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>Waktu</th><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Acara</th><th>Petugas</th><th>Hasil</th><th>Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="small" data-order="<?= esc($r['checkin_time']) ?>"><?= date('d/m/Y H:i:s', strtotime($r['checkin_time'])) ?></td>
                <td class="font-monospace small"><?= esc($r['ticket_code']) ?></td>
                <td><?= esc($r['attendee_name']) ?></td>
                <td class="small"><?= esc($r['ticket_name']) ?></td>
                <td class="small"><?= esc($r['event_name']) ?></td>
                <td class="small"><?= esc($r['officer_name']) ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td class="small text-muted"><?= esc($r['message']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
