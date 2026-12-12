<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
    <table class="table table-sm table-hover datatable w-100">
        <thead><tr><th>Waktu</th><th>Referensi</th><th>Event ID</th><th>Signature</th><th>Hasil</th><th>IP</th><th>Payload</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td class="small text-nowrap" data-order="<?= $l['id'] ?>"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
                <td class="small"><?= esc($l['payment_reference'] ?? '-') ?></td>
                <td class="small font-monospace"><?= esc($l['gateway_event_id']) ?></td>
                <td><?= $l['signature_valid'] ? '<span class="badge text-bg-success">valid</span>' : '<span class="badge text-bg-danger">invalid</span>' ?></td>
                <td><code class="small"><?= esc($l['result']) ?></code></td>
                <td class="small"><?= esc($l['ip_address']) ?></td>
                <td><details><summary class="small">lihat</summary><pre class="small mb-0" style="max-width:420px;white-space:pre-wrap"><?= esc($l['payload']) ?></pre></details></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div></div>
<?= $this->endSection() ?>
