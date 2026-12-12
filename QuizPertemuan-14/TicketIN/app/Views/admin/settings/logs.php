<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
    <table class="table table-sm table-hover datatable w-100">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr><td class="small text-nowrap" data-order="<?= $l['id'] ?>"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td><td class="small"><?= esc($l['name'] ?? 'Sistem') ?><div class="text-muted"><?= esc($l['email']) ?></div></td><td><code class="small"><?= esc($l['activity']) ?></code></td><td class="small"><?= esc($l['description']) ?></td><td class="small"><?= esc($l['ip_address']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
