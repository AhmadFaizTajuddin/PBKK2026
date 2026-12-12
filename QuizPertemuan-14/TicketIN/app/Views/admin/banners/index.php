<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $edit = static fn (array $b, string $k) => esc($b[$k] ?? ''); ?>
<div class="row g-4">
    <div class="col-xl-4">
        <div class="card"><div class="card-body">
            <h2 class="h6 fw-bold mb-1">Tambah banner</h2>
            <p class="small text-muted">Foto lanskap minimal 1600×700 px. Banner tampil sebagai slider di halaman depan, urut dari angka terkecil.</p>
            <form method="post" action="<?= site_url('admin/banners') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label small" for="b-title">Judul</label><input class="form-control" id="b-title" name="title" value="<?= esc(old('title')) ?>" maxlength="120" required></div>
                <div class="mb-2"><label class="form-label small" for="b-sub">Subjudul</label><input class="form-control" id="b-sub" name="subtitle" value="<?= esc(old('subtitle')) ?>" maxlength="255"></div>
                <div class="mb-2"><label class="form-label small" for="b-img">Gambar (JPG/PNG/WEBP, maks 4 MB)</label><input type="file" class="form-control" id="b-img" name="image" accept="image/jpeg,image/png,image/webp" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-7"><label class="form-label small" for="b-link">Tautan</label><input class="form-control" id="b-link" name="link_url" value="<?= esc(old('link_url')) ?>" placeholder="/events/konser-senja-di-kota"></div>
                    <div class="col-5"><label class="form-label small" for="b-btn">Label tombol</label><input class="form-control" id="b-btn" name="button_label" value="<?= esc(old('button_label')) ?>" placeholder="Beli tiket"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-8"><label class="form-label small" for="b-credit">Kredit foto</label><input class="form-control" id="b-credit" name="credit" value="<?= esc(old('credit')) ?>" placeholder="Foto: Nama / Unsplash"></div>
                    <div class="col-4"><label class="form-label small" for="b-order">Urutan</label><input type="number" class="form-control" id="b-order" name="sort_order" value="<?= esc(old('sort_order', '0')) ?>"></div>
                </div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="b-active" name="is_active" value="1" checked><label class="form-check-label small" for="b-active">Langsung tampilkan</label></div>
                <button class="btn btn-primary w-100">Simpan banner</button>
            </form>
        </div></div>
    </div>
    <div class="col-xl-8">
        <?php foreach ($banners as $b): ?>
            <div class="card mb-3"><div class="row g-0">
                <div class="col-md-5"><img src="<?= base_url('uploads/banners/' . rawurlencode($b['image'])) ?>" class="w-100 h-100 rounded-start object-fit-cover" style="min-height:160px;max-height:220px" alt=""></div>
                <div class="col-md-7"><div class="card-body">
                    <form method="post" action="<?= site_url('admin/banners/' . $b['id']) ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <input class="form-control form-control-sm fw-semibold" name="title" value="<?= $edit($b, 'title') ?>" aria-label="Judul" required>
                            <?= $b['is_active'] ? '<span class="badge text-bg-success">Tampil</span>' : '<span class="badge text-bg-secondary">Disembunyikan</span>' ?>
                        </div>
                        <input class="form-control form-control-sm mb-2" name="subtitle" value="<?= $edit($b, 'subtitle') ?>" placeholder="Subjudul" aria-label="Subjudul">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input class="form-control form-control-sm" name="link_url" value="<?= $edit($b, 'link_url') ?>" placeholder="Tautan" aria-label="Tautan"></div>
                            <div class="col-4"><input class="form-control form-control-sm" name="button_label" value="<?= $edit($b, 'button_label') ?>" placeholder="Label tombol" aria-label="Label tombol"></div>
                            <div class="col-2"><input type="number" class="form-control form-control-sm" name="sort_order" value="<?= (int) $b['sort_order'] ?>" aria-label="Urutan"></div>
                        </div>
                        <input class="form-control form-control-sm mb-2" name="credit" value="<?= $edit($b, 'credit') ?>" placeholder="Kredit foto" aria-label="Kredit foto">
                        <input type="file" class="form-control form-control-sm mb-2" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Ganti gambar">
                        <input type="hidden" name="is_active" value="<?= (int) $b['is_active'] ?>">
                        <button class="btn btn-sm btn-primary">Simpan</button>
                    </form>
                    <div class="d-flex gap-2 mt-2">
                        <form method="post" action="<?= site_url('admin/banners/' . $b['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= $b['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?></button></form>
                        <form method="post" action="<?= site_url('admin/banners/' . $b['id']) ?>" data-confirm="Hapus banner ini?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light text-danger">Hapus</button></form>
                    </div>
                </div></div>
            </div></div>
        <?php endforeach ?>
        <?php if (! $banners): ?>
            <div class="card card-body text-muted">Belum ada banner. Selama kosong, halaman depan menampilkan poster acara unggulan.</div>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
