<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-2">
    <h1 class="page-title">Acara</h1>
    <p class="text-muted mb-3" role="status"><?= angka($pager->getTotal()) ?> acara ditemukan<?= $filters['q'] !== '' ? ' untuk “' . esc($filters['q']) . '”' : '' ?></p>

    <nav class="cat-tabs mb-3" aria-label="Kategori">
        <?php $base = array_filter(['q' => $filters['q'], 'city' => $filters['city'], 'from' => $filters['from'], 'to' => $filters['to'], 'sort' => $filters['sort']]); ?>
        <a class="<?= $filters['category'] === '' ? 'active' : '' ?>" href="<?= site_url('events') . ($base ? '?' . http_build_query($base) : '') ?>">Semua</a>
        <?php foreach ($categories as $c): ?>
            <a class="<?= $filters['category'] === $c['slug'] ? 'active' : '' ?>" href="<?= site_url('events') . '?' . http_build_query($base + ['category' => $c['slug']]) ?>"><?= esc($c['category_name']) ?></a>
        <?php endforeach ?>
    </nav>

    <?php $extra = count(array_filter([$filters['city'], $filters['from'], $filters['to'], $filters['sort']])); ?>
    <form class="mb-4" method="get" action="<?= site_url('events') ?>">
        <input type="hidden" name="category" value="<?= esc($filters['category']) ?>">
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small text-muted mb-1" for="f-q">Kata kunci</label><input type="search" id="f-q" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Nama acara atau tempat…" autocomplete="off"></div>
            <div class="col-md-8">
                <div class="collapse d-md-block <?= $extra ? 'show' : '' ?>" id="filterPanel">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3"><label class="form-label small text-muted mb-1" for="f-city">Kota</label><input type="text" id="f-city" name="city" value="<?= esc($filters['city']) ?>" class="form-control" placeholder="Semua kota" autocomplete="address-level2"></div>
                        <div class="col-6 col-md-3"><label class="form-label small text-muted mb-1" for="f-from">Dari</label><input type="date" id="f-from" name="from" value="<?= esc($filters['from']) ?>" class="form-control"></div>
                        <div class="col-6 col-md-3"><label class="form-label small text-muted mb-1" for="f-to">Sampai</label><input type="date" id="f-to" name="to" value="<?= esc($filters['to']) ?>" class="form-control"></div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1" for="f-sort">Urutkan</label>
                            <select id="f-sort" name="sort" class="form-select" onchange="this.form.submit()">
                                <option value="">Tanggal terdekat</option>
                                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Baru ditambahkan</option>
                                <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Harga terendah</option>
                                <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Harga tertinggi</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary d-md-none" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="<?= $extra ? 'true' : 'false' ?>" aria-controls="filterPanel">
                    <i class="bi bi-sliders me-1" aria-hidden="true"></i>Filter<?php if ($extra): ?> <span class="badge rounded-pill bg-primary ms-1"><?= $extra ?></span><?php endif ?>
                </button>
                <button class="btn btn-primary">Terapkan</button>
                <?php if (array_filter($filters)): ?><a href="<?= site_url('events') ?>" class="btn btn-link text-decoration-none">Reset filter</a><?php endif ?>
            </div>
        </div>
    </form>

    <div class="row g-4">
        <?php foreach ($events as $event): ?>
            <div class="col-sm-6 col-lg-3" data-reveal><?= view('partials/event_card', ['event' => $event]) ?></div>
        <?php endforeach ?>
        <?php if (! $events): ?>
            <div class="col-12"><div class="card card-body py-5 text-center">
                <p class="mb-1 fw-semibold">Tidak ada acara yang cocok.</p>
                <p class="text-muted mb-0">Coba kata kunci lain atau <a href="<?= site_url('events') ?>">lihat semua acara</a>.</p>
            </div></div>
        <?php endif ?>
    </div>
    <div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'bootstrap') ?></div>
</div>
<?= $this->endSection() ?>
