<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body class="d-flex flex-column min-vh-100">
<a class="skip-link visually-hidden-focusable" href="#main">Langsung ke konten utama</a>
<?php $u = current_user(); $path = trim(uri_string(), '/'); ?>
<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="wordmark me-4" href="<?= site_url('/') ?>"><span class="mark" aria-hidden="true"></span>TIKETIN</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="nav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link <?= str_starts_with($path, 'events') ? 'active' : '' ?>" href="<?= site_url('events') ?>">Acara</a></li>
                    <?php if ($u && $u['role_name'] === 'customer'): ?>
                        <li class="nav-item"><a class="nav-link <?= str_starts_with($path, 'customer/tickets') ? 'active' : '' ?>" href="<?= site_url('customer/tickets') ?>">Tiket saya</a></li>
                        <li class="nav-item"><a class="nav-link <?= str_starts_with($path, 'customer/bookings') ? 'active' : '' ?>" href="<?= site_url('customer/bookings') ?>">Pesanan</a></li>
                    <?php endif ?>
                </ul>
                <form class="header-search me-lg-3 my-2 my-lg-0" action="<?= site_url('events') ?>" method="get" role="search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control form-control-sm" type="search" name="q" placeholder="Cari acara atau tempat…" aria-label="Cari acara" autocomplete="off">
                </form>
                <?php if ($u): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><?= esc(explode(' ', $u['name'])[0]) ?></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= home_url_for($u) ?>">Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= site_url('profile') ?>">Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="dropdown-item text-danger">Keluar</button></form></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-sm btn-link text-decoration-none me-1" href="<?= site_url('login') ?>">Masuk</a>
                    <a class="btn btn-sm btn-primary" href="<?= site_url('register') ?>">Daftar</a>
                <?php endif ?>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1" id="main" tabindex="-1">
    <div class="container pt-3"><?= $this->include('partials/flash') ?></div>
    <?= $this->renderSection('content') ?>
</main>

<footer class="site-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-5">
                <a class="wordmark mb-2" href="<?= site_url('/') ?>"><span class="mark" aria-hidden="true"></span>TIKETIN</a>
                <p class="mt-2 mb-0" style="max-width: 34ch">Pesan tiket seminar, konser, festival, kegiatan pendidikan, dan komunitas. E-ticket ber-QR langsung terbit setelah pembayaran.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h3>Jelajahi</h3>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= site_url('events') ?>">Semua acara</a></li>
                    <li><a href="<?= site_url('events?sort=newest') ?>">Acara terbaru</a></li>
                    <li><a href="<?= site_url('events?sort=price_asc') ?>">Harga termurah</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h3>Akun</h3>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <?php if ($u): ?>
                        <li><a href="<?= home_url_for($u) ?>">Dashboard</a></li>
                        <li><a href="<?= site_url('profile') ?>">Profil</a></li>
                    <?php else: ?>
                        <li><a href="<?= site_url('login') ?>">Masuk</a></li>
                        <li><a href="<?= site_url('register') ?>">Daftar akun</a></li>
                        <li><a href="<?= site_url('forgot-password') ?>">Lupa password</a></li>
                    <?php endif ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="bottom"><div class="container py-3 small">&copy; <?= date('Y') ?> TIKETIN</div></div>
</footer>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
