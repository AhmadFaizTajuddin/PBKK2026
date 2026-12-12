<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card card-body mb-3" method="get"><div class="row g-2">
    <div class="col-md-6"><select name="event_id" class="form-select" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $selected == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    <div class="col-md-4 text-md-end"><a class="btn btn-outline-primary" href="<?= site_url('admin/reports?type=attendees' . ($selected ? '&event_id=' . $selected : '')) ?>"><i class="bi bi-people"></i> Daftar peserta</a></div>
</div></form>
<?= view('admin/reports/_table', ['report' => $report]) ?>
<?= $this->endSection() ?>
