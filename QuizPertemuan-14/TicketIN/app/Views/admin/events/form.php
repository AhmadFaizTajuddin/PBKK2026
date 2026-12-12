<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $isEdit = isset($event['id']); $v = static fn ($k, $d = '') => old($k, $event[$k] ?? $d); ?>
<form action="<?= site_url($isEdit ? 'admin/events/' . $event['id'] : 'admin/events') ?>" method="post" enctype="multipart/form-data" class="row g-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="col-lg-8"><div class="card"><div class="card-body p-4">
        <div class="mb-3"><label class="form-label" for="event_name">Nama acara</label><input class="form-control" id="event_name" name="event_name" value="<?= esc($v('event_name')) ?>" required maxlength="200"></div>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label" for="category_id">Kategori</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">— pilih —</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $v('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <?php if ($organizers): ?>
                <div class="col-md-6"><label class="form-label" for="organizer_id">Organizer</label>
                    <select class="form-select" id="organizer_id" name="organizer_id" required>
                        <option value="<?= current_user()['id'] ?>">Saya (<?= esc(current_user()['name']) ?>)</option>
                        <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) $v('organizer_id') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?> — <?= esc($o['email']) ?></option><?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>
        </div>
        <div class="mb-3"><label class="form-label" for="description">Deskripsi</label><textarea class="form-control" id="description" name="description" rows="7"><?= esc($v('description')) ?></textarea></div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label class="form-label" for="event_date">Tanggal</label><input type="date" class="form-control" id="event_date" name="event_date" value="<?= esc($v('event_date')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="start_time">Jam mulai</label><input type="time" class="form-control" id="start_time" name="start_time" value="<?= esc(jam($v('start_time'))) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="end_time">Jam selesai</label><input type="time" class="form-control" id="end_time" name="end_time" value="<?= esc(jam($v('end_time'))) ?>"></div>
        </div>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="venue">Nama tempat</label><input class="form-control" id="venue" name="venue" value="<?= esc($v('venue')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="city">Kota</label><input class="form-control" id="city" name="city" value="<?= esc($v('city')) ?>"></div>
            <div class="col-12"><label class="form-label" for="address">Alamat lengkap</label><input class="form-control" id="address" name="address" value="<?= esc($v('address')) ?>" required></div>
        </div>
    </div></div></div>
    <div class="col-lg-4">
        <div class="card mb-4"><div class="card-body p-4">
            <label class="form-label" for="poster">Poster</label>
            <img src="<?= poster_url($event['poster'] ?? null) ?>" class="w-100 rounded mb-2" alt="Poster" id="posterPreview" style="aspect-ratio:16/9;object-fit:cover">
            <input type="file" class="form-control" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG/PNG/WEBP, maks <?= (int) (config('Tiketin')->posterMaxSizeKb / 1024) ?> MB. Rasio 16:9 disarankan.</div>
        </div></div>
        <div class="card"><div class="card-body p-4">
            <label class="form-label" for="status">Status publikasi</label>
            <select class="form-select" id="status" name="status">
                <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Diarsipkan'] as $k => $l): ?><option value="<?= $k ?>" <?= $v('status', 'draft') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
                <?php if ($v('status') === 'pending'): ?><option value="pending" selected>Menunggu persetujuan</option><?php endif ?>
            </select>
            <?php if (config('Tiketin')->requireEventApproval && current_user()['role_name'] !== 'admin'): ?><div class="form-text">Publikasi memerlukan persetujuan admin.</div><?php endif ?>
            <button class="btn btn-primary w-100 mt-3"><i class="bi bi-save"></i> Simpan</button>
            <a href="<?= site_url($isEdit ? 'admin/events/' . $event['id'] : 'admin/events') ?>" class="btn btn-light w-100 mt-2">Batal</a>
        </div></div>
    </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('poster').addEventListener('change', e => { const f = e.target.files[0]; if (f) document.getElementById('posterPreview').src = URL.createObjectURL(f); });
</script>
<?= $this->endSection() ?>
