<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="btn-group btn-group-sm flex-wrap">
        <?php foreach (['' => 'Semua', 'admin' => 'Admin', 'organizer' => 'Organizer', 'officer' => 'Officer', 'customer' => 'Customer'] as $k => $l): ?>
            <a href="<?= site_url('admin/users' . ($k ? '?role=' . $k : '')) ?>" class="btn btn-outline-primary <?= $role === $k ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>
    <a href="<?= site_url('admin/users/new') ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> Tambah Pengguna</a>
</div>
<div class="card"><div class="card-body">
    <table class="table table-hover datatable w-100">
        <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="fw-semibold"><?= esc($u['name']) ?></td>
                <td><?= esc($u['email']) ?></td>
                <td><?= esc($u['phone']) ?></td>
                <td><?= esc(role_label($u['role_name'])) ?></td>
                <td><?= status_badge($u['status']) ?></td>
                <td class="small" data-order="<?= esc($u['last_login_at']) ?>"><?= $u['last_login_at'] ? date('d/m/Y H:i', strtotime($u['last_login_at'])) : '-' ?></td>
                <td class="text-nowrap text-end">
                    <a href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                    <?php if ((int) $u['id'] !== (int) current_user()['id']): ?>
                        <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="<?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>"><i class="bi bi-<?= $u['status'] === 'active' ? 'toggle-on text-success' : 'toggle-off' ?>"></i></button></form>
                        <form method="post" action="<?= site_url('admin/users/' . $u['id']) ?>" class="d-inline" data-confirm="Hapus pengguna <?= esc($u['email'], 'attr') ?>?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light text-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
