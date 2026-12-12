<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $isEdit = isset($account['id']); $self = $isEdit && (int) $account['id'] === (int) current_user()['id']; $v = static fn ($k, $d = '') => old($k, $account[$k] ?? $d); ?>
<div class="card" style="max-width:720px"><div class="card-body p-4">
    <form method="post" action="<?= site_url($isEdit ? 'admin/users/' . $account['id'] : 'admin/users') ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= esc($v('name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" value="<?= esc($v('email')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="phone">No. HP</label><input class="form-control" id="phone" name="phone" value="<?= esc($v('phone')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="role_id">Role</label>
                <select class="form-select" id="role_id" name="role_id" <?= $self ? 'disabled' : '' ?>>
                    <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) $v('role_id') === (string) $r['id'] ? 'selected' : '' ?>><?= esc(role_label($r['role_name'])) ?></option><?php endforeach ?>
                </select>
                <?php if ($self): ?><input type="hidden" name="role_id" value="<?= esc($account['role_id']) ?>"><?php endif ?>
            </div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status" <?= $self ? 'disabled' : '' ?>>
                    <option value="active" <?= $v('status') === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= $v('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
                <?php if ($self): ?><input type="hidden" name="status" value="active"><?php endif ?>
            </div>
            <div class="col-md-6"><label class="form-label" for="password">Password <?= $isEdit ? '<span class="text-muted">(kosongkan jika tidak diubah)</span>' : '' ?></label><input type="password" class="form-control" id="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password"></div>
        </div>
        <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a href="<?= site_url('admin/users') ?>" class="btn btn-light">Batal</a></div>
    </form>
</div></div>
<?= $this->endSection() ?>
