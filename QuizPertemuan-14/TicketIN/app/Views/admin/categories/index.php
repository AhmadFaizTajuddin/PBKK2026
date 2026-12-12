<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card"><div class="card-body">
        <h2 class="h6 fw-bold">Tambah Kategori</h2>
        <form method="post" action="<?= site_url('admin/event-categories') ?>">
            <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label" for="category_name">Nama</label><input class="form-control" id="category_name" name="category_name" required></div>
            <div class="mb-3"><label class="form-label" for="description">Deskripsi</label><input class="form-control" id="description" name="description"></div>
            <button class="btn btn-primary w-100">Simpan</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-body">
        <?php foreach ($categories as $c): ?>
            <form method="post" action="<?= site_url('admin/event-categories/' . $c['id']) ?>" id="cat-<?= $c['id'] ?>" class="d-none"><?= csrf_field() ?><input type="hidden" name="_method" value="PUT"></form>
        <?php endforeach ?>
        <table class="table align-middle">
            <thead><tr><th>Nama</th><th>Deskripsi</th><th class="text-end">Acara</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><input class="form-control form-control-sm" name="category_name" value="<?= esc($c['category_name']) ?>" form="cat-<?= $c['id'] ?>" aria-label="Nama"></td>
                    <td><input class="form-control form-control-sm" name="description" value="<?= esc($c['description']) ?>" form="cat-<?= $c['id'] ?>" aria-label="Deskripsi"></td>
                    <td class="text-end"><?= (int) $c['event_count'] ?></td>
                    <td class="text-nowrap text-end">
                        <button class="btn btn-sm btn-light" form="cat-<?= $c['id'] ?>" title="Simpan"><i class="bi bi-check-lg"></i></button>
                        <form method="post" action="<?= site_url('admin/event-categories/' . $c['id']) ?>" class="d-inline" data-confirm="Hapus kategori?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light text-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
