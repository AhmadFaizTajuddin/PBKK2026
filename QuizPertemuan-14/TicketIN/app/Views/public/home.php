<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container">

    <?php if ($banners || $featured): ?>
        <?php $slides = $banners ?: array_map(static fn ($e) => [
            'title' => $e['event_name'], 'subtitle' => $e['venue'] . ($e['city'] ? ', ' . $e['city'] : ''),
            'image_url' => poster_url($e['poster']), 'link' => site_url('events/' . $e['slug']), 'button_label' => 'Lihat tiket',
            'eyebrow' => tanggal_singkat($e['event_date']) . ' · ' . jam($e['start_time']), 'credit' => null,
        ], $featured); ?>
        <h1 class="visually-hidden">TIKETIN: pesan tiket seminar, konser, festival, dan acara komunitas</h1>
        <section id="heroSlider" class="carousel slide hero-slider" <?= count($slides) > 1 ? 'data-bs-ride="carousel" data-bs-interval="6000"' : '' ?> aria-roledescription="carousel" aria-label="Sorotan acara">
            <?php if (count($slides) > 1): ?>
                <button type="button" class="hero-toggle" id="heroToggle" aria-label="Jeda slide" aria-pressed="false"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>
                <div class="carousel-indicators">
                    <?php foreach ($slides as $i => $s): ?><button type="button" data-bs-target="#heroSlider" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach ?>
                </div>
            <?php endif ?>
            <div class="carousel-inner">
                <?php foreach ($slides as $i => $s): $link = $s['link'] ?? safe_link($s['link_url'] ?? null); ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> dari <?= count($slides) ?>">
                        <div class="hero-slide">
                            <img src="<?= esc($s['image_url'] ?? banner_url($s['image']), 'attr') ?>" alt="" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
                            <div class="hero-copy">
                                <?php if (! empty($s['eyebrow'])): ?><div class="eyebrow"><?= esc($s['eyebrow']) ?></div><?php endif ?>
                                <h2><?= esc($s['title']) ?></h2>
                                <?php if (! empty($s['subtitle'])): ?><p><?= esc($s['subtitle']) ?></p><?php endif ?>
                                <?php if ($link): ?><a href="<?= esc($link, 'attr') ?>" class="btn btn-accent px-4"><?= esc($s['button_label'] ?: 'Lihat detail') ?></a><?php endif ?>
                            </div>
                            <?php if (! empty($s['credit'])): ?><div class="hero-credit"><?= esc($s['credit']) ?></div><?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </section>
    <?php else: ?>
        <section class="hero-plain">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-6">
                    <h1>Tiket acara di kotamu, dari seminar sampai konser.</h1>
                    <p class="lead mt-3 mb-4">Pilih kategori tiket, bayar lewat VA, QRIS, atau e-wallet, lalu tunjukkan QR Code di pintu masuk.</p>
                    <a href="<?= site_url('events') ?>" class="btn btn-accent px-4">Lihat semua acara</a>
                </div>
                <div class="col-lg-6">
                    <div class="eyebrow mb-1" style="color:#FCD34D">Segera berlangsung</div>
                    <div class="agenda">
                        <?php foreach (array_slice($upcoming, 0, 4) as $e): ?>
                            <a href="<?= site_url('events/' . esc($e['slug'], 'url')) ?>">
                                <div class="d"><b><?= date('d', strtotime($e['event_date'])) ?></b><small><?= bulan_singkat($e['event_date']) ?></small></div>
                                <div><div class="agenda-title fw-semibold"><?= esc($e['event_name']) ?></div><div class="small opacity-75"><?= esc($e['venue']) ?><?= $e['city'] ? ', ' . esc($e['city']) : '' ?></div></div>
                            </a>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif ?>

    <form class="search-strip d-flex flex-column flex-md-row mt-3" action="<?= site_url('events') ?>" method="get" role="search" aria-label="Cari acara">
        <div class="field flex-grow-1">
            <label for="s-q">Cari acara</label>
            <input type="search" id="s-q" name="q" class="form-control" placeholder="Nama acara, artis, atau tempat…" autocomplete="off">
        </div>
        <span class="divider d-none d-md-block" aria-hidden="true"></span>
        <div class="field field-city">
            <label for="s-city">Kota</label>
            <input type="text" id="s-city" name="city" class="form-control" placeholder="Semua kota" autocomplete="address-level2">
        </div>
        <span class="divider d-none d-md-block" aria-hidden="true"></span>
        <div class="field field-date">
            <label for="s-from">Mulai tanggal</label>
            <input type="date" id="s-from" name="from" class="form-control" min="<?= date('Y-m-d') ?>">
        </div>
        <button class="btn btn-primary btn-lg px-4"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button>
    </form>

    <nav class="cat-tabs mt-5" aria-label="Kategori">
        <a class="active" href="<?= site_url('events') ?>">Semua</a>
        <?php foreach ($categories as $c): ?>
            <a href="<?= site_url('events?category=' . esc($c['slug'], 'url')) ?>"><?= esc($c['category_name']) ?><span><?= (int) $c['total'] ?></span></a>
        <?php endforeach ?>
    </nav>

    <section class="mt-4">
        <div class="section-head">
            <h2>Segera berlangsung</h2>
            <a href="<?= site_url('events') ?>">Lihat semua acara</a>
        </div>
        <div class="row g-4">
            <?php foreach ($upcoming as $event): ?>
                <div class="col-sm-6 col-lg-3" data-reveal><?= view('partials/event_card', ['event' => $event]) ?></div>
            <?php endforeach ?>
            <?php if (! $upcoming): ?>
                <div class="col-12"><p class="text-muted">Belum ada acara yang dipublikasikan.</p></div>
            <?php endif ?>
        </div>
    </section>

    <?php if ($popular): ?>
        <section class="mt-5 pt-2">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="section-head"><h2>Paling banyak dibeli</h2></div>
                    <ol class="rank-list">
                        <?php foreach ($popular as $e): ?>
                            <li>
                                <div class="thumb">
                                    <?php if ($e['poster']): ?><img src="<?= poster_url($e['poster']) ?>" alt="" loading="lazy">
                                    <?php else: ?><div class="thumb-date" style="background: <?= tone_for($e['category_name']) ?>"><b><?= date('d', strtotime($e['event_date'])) ?></b> <?= bulan_singkat($e['event_date']) ?></div><?php endif ?>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <a href="<?= site_url('events/' . esc($e['slug'], 'url')) ?>"><?= esc($e['event_name']) ?></a>
                                    <div class="small text-muted"><?= tanggal_singkat($e['event_date']) ?><span class="d-block"><?= esc($e['venue']) ?></span></div>
                                </div>
                                <div class="text-end small text-muted num text-nowrap"><?= angka($e['sold_qty']) ?> tiket</div>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </div>
                <div class="col-lg-5">
                    <div class="section-head"><h2>Cara pesan</h2></div>
                    <ol class="steps">
                        <li><span class="text-body">Pilih acara dan jumlah tiket</span> per kategori, isi nama peserta.</li>
                        <li><span class="text-body">Bayar dalam <?= (int) config('Tiketin')->paymentTimeoutMinutes ?> menit</span> lewat Virtual Account, QRIS, e-wallet, atau transfer. Stok tiket ditahan selama itu.</li>
                        <li><span class="text-body">E-ticket terbit otomatis</span> di menu Tiket saya dan bisa diunduh sebagai PDF.</li>
                        <li><span class="text-body">Tunjukkan QR Code</span> ke petugas. Satu QR hanya berlaku untuk satu kali masuk.</li>
                    </ol>
                </div>
            </div>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  const el = document.getElementById('heroSlider'), btn = document.getElementById('heroToggle');
  if (!el || !btn || !window.bootstrap) return;
  const c = bootstrap.Carousel.getOrCreateInstance(el, { interval: 6000 });
  const set = (paused) => {
    paused ? c.pause() : c.cycle();
    btn.setAttribute('aria-pressed', paused);
    btn.setAttribute('aria-label', paused ? 'Putar slide' : 'Jeda slide');
    btn.firstElementChild.className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
    el.dataset.paused = paused ? '1' : '';
  };
  btn.addEventListener('click', () => set(!el.dataset.paused));
  // Bootstrap melanjutkan putaran setelah slide manual; tetap jeda bila pengguna memilih jeda.
  el.addEventListener('slid.bs.carousel', () => { if (el.dataset.paused) c.pause(); });
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) set(true);
})();
</script>
<?= $this->endSection() ?>
