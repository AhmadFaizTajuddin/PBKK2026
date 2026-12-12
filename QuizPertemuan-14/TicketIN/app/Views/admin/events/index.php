<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="btn-group btn-group-sm flex-wrap">
        <?php foreach (['' => 'Semua', 'draft' => 'Draft', 'pending' => 'Menunggu Persetujuan', 'published' => 'Published', 'archived' => 'Diarsipkan'] as $k => $l): ?>
            <a href="<?= site_url('admin/events' . ($k ? '?status=' . $k : '')) ?>" class="btn btn-outline-primary <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Acara</a>
</div>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>Acara</th><th>Kategori</th><th>Tanggal</th><th>Organizer</th><th class="text-end">Terjual</th><th class="text-end">Tersedia</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($events as $e): ?>
            <tr>
                <td><div class="d-flex align-items-center gap-2"><img src="<?= poster_url($e['poster']) ?>" alt="" width="56" height="32" class="rounded object-fit-cover"><a href="<?= site_url('admin/events/' . $e['id']) ?>" class="fw-semibold"><?= esc($e['event_name']) ?></a></div></td>
                <td><?= esc($e['category_name']) ?></td>
                <td data-order="<?= esc($e['event_date']) ?>"><?= tanggal($e['event_date']) ?></td>
                <td class="small"><?= esc($e['organizer_name']) ?></td>
                <td class="text-end"><?= angka($e['sold_qty']) ?></td>
                <td class="text-end"><?= angka($e['available_qty']) ?></td>
                <td><?= status_badge($e['status']) ?></td>
                <td class="text-end text-nowrap">
                    <a href="<?= site_url('admin/events/' . $e['id']) ?>" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                    <a href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
