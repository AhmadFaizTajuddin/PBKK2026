<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$isAdmin = current_user()['role_name'] === 'admin';
$dt      = static fn (?string $v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="<?= site_url('admin/events') ?>" class="small"><i class="bi bi-arrow-left"></i> Data acara</a>
        <div class="d-flex align-items-center gap-2 mt-1"><?= status_badge($event['status']) ?><span class="text-muted small"><?= esc($event['category_name']) ?> · oleh <?= esc($event['organizer_name']) ?></span></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($event['status'] === 'published'): ?>
            <a href="<?= site_url('events/' . esc($event['slug'], 'url')) ?>" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right"></i> Lihat publik</a>
        <?php endif ?>
        <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/status') ?>" class="d-flex gap-1">
            <?= csrf_field() ?>
            <?php if ($event['status'] !== 'published'): ?>
                <button name="status" value="published" class="btn btn-success"><i class="bi bi-megaphone"></i> <?= ! $isAdmin && config('Tiketin')->requireEventApproval ? 'Ajukan Publikasi' : 'Publikasikan' ?></button>
            <?php else: ?>
                <button name="status" value="draft" class="btn btn-outline-secondary">Jadikan Draft</button>
            <?php endif ?>
            <?php if ($event['status'] !== 'archived'): ?><button name="status" value="archived" class="btn btn-outline-dark">Arsipkan</button><?php endif ?>
        </form>
        <a href="<?= site_url('admin/events/' . $event['id'] . '/edit') ?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
        <form method="post" action="<?= site_url('admin/events/' . $event['id']) ?>" data-confirm="Hapus acara ini? Acara dengan transaksi hanya akan diarsipkan.">
            <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4"><img src="<?= poster_url($event['poster']) ?>" class="w-100 rounded-4" style="aspect-ratio:16/9;object-fit:cover" alt="Poster"></div>
    <div class="col-lg-8"><div class="card h-100"><div class="card-body">
        <div class="row g-3 small">
            <div class="col-sm-6"><div class="text-muted">Tanggal &amp; waktu</div><div class="fw-semibold"><?= tanggal($event['event_date'], true) ?>, <?= jam($event['start_time']) ?><?= $event['end_time'] ? '–' . jam($event['end_time']) : '' ?></div></div>
            <div class="col-sm-6"><div class="text-muted">Lokasi</div><div class="fw-semibold"><?= esc($event['venue']) ?></div><div><?= esc($event['address']) ?> <?= esc($event['city']) ?></div></div>
            <div class="col-6 col-sm-3"><div class="text-muted">Terjual</div><div class="fs-5 fw-bold"><?= angka($event['sold_qty']) ?></div></div>
            <div class="col-6 col-sm-3"><div class="text-muted">Tersedia</div><div class="fs-5 fw-bold"><?= angka($event['available_qty']) ?></div></div>
            <div class="col-6 col-sm-3"><div class="text-muted">Booking lunas</div><div class="fs-5 fw-bold"><?= angka($bookings) ?></div></div>
            <div class="col-6 col-sm-3"><div class="text-muted">Check-in</div><div class="fs-5 fw-bold"><?= angka($checkins) ?></div></div>
            <div class="col-12"><div class="text-muted">Pendapatan</div><div class="fs-4 fw-bold text-success"><?= rupiah($revenue) ?></div></div>
        </div>
    </div></div></div>
</div>

<div class="card mb-4"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">Kategori Tiket</h2>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ticketModal-new"><i class="bi bi-plus-lg"></i> Tambah Kategori</button>
    </div>
    <div class="table-responsive"><table class="table align-middle">
        <thead class="table-light"><tr><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Kuota</th><th class="text-end">Reserved</th><th class="text-end">Terjual</th><th class="text-end">Tersedia</th><th>Periode Penjualan</th><th>Maks/order</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td class="fw-semibold"><?= esc($t['ticket_name']) ?><div class="small text-muted fw-normal"><?= esc($t['description']) ?></div></td>
                <td class="text-end"><?= rupiah($t['price']) ?></td>
                <td class="text-end"><?= angka($t['quota']) ?></td>
                <td class="text-end"><?= angka($t['reserved_qty']) ?></td>
                <td class="text-end"><?= angka($t['sold_qty']) ?></td>
                <td class="text-end fw-semibold"><?= angka($t['available']) ?></td>
                <td class="small"><?= date('d/m/Y H:i', strtotime($t['sale_start'])) ?> –<br><?= date('d/m/Y H:i', strtotime($t['sale_end'])) ?></td>
                <td><?= (int) $t['max_per_order'] ?></td>
                <td><?= status_badge($t['state']) ?></td>
                <td class="text-nowrap text-end">
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#ticketModal-<?= $t['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                    <form method="post" action="<?= site_url('admin/tickets/' . $t['id']) ?>" class="d-inline" data-confirm="Hapus kategori tiket ini?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light text-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (! $tickets): ?><tr><td colspan="10" class="text-center text-muted py-3">Belum ada kategori tiket. Contoh: Early Bird, Regular, VIP.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</div></div>

<?php foreach (array_merge([['id' => 'new']], $tickets) as $t): $new = $t['id'] === 'new'; $o = session('ticket_form') === (string) $t['id']; $f = static fn ($k, $d = '') => $o ? old($k, $d) : ($t[$k] ?? $d); ?>
<div class="modal fade" id="ticketModal-<?= $t['id'] ?>" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= site_url($new ? 'admin/events/' . $event['id'] . '/tickets' : 'admin/tickets/' . $t['id']) ?>">
        <?= csrf_field() ?>
        <?php if (! $new): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
        <div class="modal-header"><h5 class="modal-title"><?= $new ? 'Tambah' : 'Edit' ?> Kategori Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body row g-3">
            <div class="col-12"><label class="form-label">Nama kategori</label><input class="form-control" name="ticket_name" value="<?= esc($f('ticket_name')) ?>" placeholder="Early Bird / Regular / VIP" required></div>
            <div class="col-12"><label class="form-label">Keterangan</label><input class="form-control" name="description" value="<?= esc($f('description')) ?>"></div>
            <div class="col-6"><label class="form-label">Harga (Rp)</label><input type="number" min="0" step="1000" class="form-control" name="price" value="<?= esc($f('price') !== '' ? (float) $f('price') : '') ?>" required></div>
            <div class="col-6"><label class="form-label">Kuota</label><input type="number" min="<?= $new ? 1 : max(1, (int) $t['reserved_qty'] + (int) $t['sold_qty']) ?>" class="form-control" name="quota" value="<?= esc($f('quota')) ?>" required></div>
            <div class="col-6"><label class="form-label">Mulai dijual</label><input type="datetime-local" class="form-control" name="sale_start" value="<?= esc($o ? old('sale_start') : $dt($t['sale_start'] ?? date('Y-m-d H:i'))) ?>" required></div>
            <div class="col-6"><label class="form-label">Akhir penjualan</label><input type="datetime-local" class="form-control" name="sale_end" value="<?= esc($o ? old('sale_end') : $dt($t['sale_end'] ?? $event['event_date'] . ' ' . $event['start_time'])) ?>" required></div>
            <div class="col-6"><label class="form-label">Maks. per transaksi</label><input type="number" min="1" max="100" class="form-control" name="max_per_order" value="<?= esc($f('max_per_order', 5)) ?>" required></div>
            <div class="col-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active" <?= $f('status', 'active') === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $f('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
</div></div></div>
<?php endforeach ?>

<div class="card"><div class="card-body">
    <h2 class="h6 fw-bold">Petugas Tiket (Ticket Officer)</h2>
    <p class="small text-muted">Petugas hanya dapat memvalidasi tiket untuk acara yang ditugaskan.</p>
    <ul class="list-group mb-3">
        <?php foreach ($officers as $o): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-badge"></i> <?= esc($o['name']) ?> <span class="text-muted small"><?= esc($o['email']) ?></span></span>
                <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers/' . $o['officer_id']) ?>"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light text-danger">Lepas</button></form>
            </li>
        <?php endforeach ?>
        <?php if (! $officers): ?><li class="list-group-item text-muted small">Belum ada petugas.</li><?php endif ?>
    </ul>
    <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>" class="d-flex gap-2" style="max-width:520px">
        <?= csrf_field() ?>
        <select class="form-select" name="officer_id" required aria-label="Pilih petugas">
            <option value="">— pilih petugas —</option>
            <?php foreach ($allOfficers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?> (<?= esc($o['email']) ?>)</option><?php endforeach ?>
        </select>
        <button class="btn btn-primary text-nowrap">Tugaskan</button>
    </form>
</div></div>
<?= $this->endSection() ?>
<?php if (session('ticket_form')): ?>
<?= $this->section('scripts') ?>
<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('ticketModal-<?= esc(session('ticket_form'), 'js') ?>')).show());</script>
<?= $this->endSection() ?>
<?php endif ?>
