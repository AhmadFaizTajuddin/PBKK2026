<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $q = static fn (array $extra) => site_url('admin/reports') . '?' . http_build_query(array_filter(['type' => $type, 'event_id' => $filters['event_id'], 'from' => $filters['from'], 'to' => $filters['to']] + $extra)); ?>
<ul class="nav nav-pills mb-3 flex-wrap">
    <?php foreach ($types as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $type === $k ? 'active' : '' ?>" href="<?= site_url('admin/reports?type=' . $k) ?>"><?= esc($l) ?></a></li><?php endforeach ?>
</ul>
<form class="card card-body mb-3" method="get">
    <input type="hidden" name="type" value="<?= esc($type) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small" for="event_id">Acara</label><select id="event_id" name="event_id" class="form-select"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $filters['event_id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="from">Dari</label><input type="date" id="from" name="from" class="form-control" value="<?= esc($filters['from']) ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="to">Sampai</label><input type="date" id="to" name="to" class="form-control" value="<?= esc($filters['to']) ?>"></div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-outline-danger" href="<?= $q(['format' => 'pdf']) ?>"><i class="bi bi-filetype-pdf"></i> PDF</a>
            <a class="btn btn-outline-success" href="<?= $q(['format' => 'xlsx']) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        </div>
    </div>
</form>
<h2 class="h6 fw-bold"><?= esc($report['title']) ?> <span class="text-muted fw-normal">(<?= count($report['rows']) ?> baris)</span></h2>
<?= view('admin/reports/_table', ['report' => $report]) ?>
<?= $this->endSection() ?>
