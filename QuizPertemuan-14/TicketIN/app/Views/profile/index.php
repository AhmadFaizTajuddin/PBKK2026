<?= $this->extend(current_user()['role_name'] === 'customer' ? 'layouts/public' : 'layouts/admin') ?>
<?= $this->section('content') ?>
<?php $u = current_user(); ?>
<div class="<?= $u['role_name'] === 'customer' ? 'container py-3' : '' ?>">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card mb-4"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Data Akun</h2>
                <form action="<?= site_url('profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" autocomplete="name" value="<?= esc(old('name', $u['name'])) ?>" required></div>
                    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= esc($u['email']) ?>" disabled></div>
                    <div class="mb-3"><label class="form-label" for="phone">No. HP</label><input type="tel" inputmode="tel" class="form-control" id="phone" name="phone" autocomplete="tel" value="<?= esc(old('phone', $u['phone'])) ?>"></div>
                    <div class="mb-3 small text-muted">Role: <strong><?= esc(role_label($u['role_name'])) ?></strong> · Terdaftar <?= tanggal($u['created_at']) ?></div>
                    <button class="btn btn-primary">Simpan</button>
                </form>
            </div></div>
            <div class="card"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Ubah Password</h2>
                <form action="<?= site_url('profile/password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label" for="current_password">Password saat ini</label><input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password"></div>
                    <div class="mb-3"><label class="form-label" for="password">Password baru</label><input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
                    <div class="mb-3"><label class="form-label" for="password_confirm">Ulangi password baru</label><input type="password" class="form-control" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
                    <button class="btn btn-outline-primary">Ubah Password</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Riwayat Aktivitas</h2>
                <ul class="list-group list-group-flush">
                    <?php foreach ($activities as $a): ?>
                        <li class="list-group-item px-0">
                            <div class="d-flex justify-content-between"><span class="fw-semibold small"><?= esc($a['description'] ?: $a['activity']) ?></span><span class="small text-muted text-nowrap ms-2"><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></span></div>
                            <div class="small text-muted"><?= esc($a['activity']) ?> · <?= esc($a['ip_address']) ?></div>
                        </li>
                    <?php endforeach ?>
                    <?php if (! $activities): ?><li class="list-group-item px-0 text-muted small">Belum ada aktivitas.</li><?php endif ?>
                </ul>
            </div></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
