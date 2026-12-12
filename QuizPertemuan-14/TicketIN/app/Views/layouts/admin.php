<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <link href="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.css') ?>" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>
<body>
<?php
$u    = current_user();
$role = $u['role_name'];
$path = trim(uri_string(), '/');
$nav  = static function (string $url, string $icon, string $label) use ($path): string {
    $active = $path === $url || str_starts_with($path, $url . '/') ? ' active' : '';

    return '<a class="nav-link' . $active . '" href="' . site_url($url) . '"><i class="bi bi-' . $icon . '"></i> ' . esc($label) . '</a>';
};
?>
<div class="admin-wrapper">
    <aside class="sidebar">
        <div class="brand-area"><a class="wordmark" href="<?= site_url('/') ?>"><span class="mark" aria-hidden="true"></span>TIKETIN</a></div>
        <nav class="nav flex-column pb-4">
            <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
                <?= $nav('admin/dashboard', 'speedometer2', 'Dashboard') ?>
                <div class="nav-section">Acara</div>
                <?= $nav('admin/events', 'calendar-event', 'Data Acara') ?>
                <?php if ($role === 'admin'): ?><?= $nav('admin/event-categories', 'tags', 'Kategori Acara') ?><?= $nav('admin/banners', 'images', 'Banner Beranda') ?><?php endif ?>
                <div class="nav-section">Transaksi</div>
                <?= $nav('admin/bookings', 'cart-check', 'Pemesanan') ?>
                <?= $nav('admin/payments', 'credit-card', 'Pembayaran') ?>
                <?= $nav('admin/e-tickets', 'ticket-detailed', 'E-Ticket') ?>
            <?php endif ?>
            <div class="nav-section">Check-in</div>
            <?= $nav('admin/checkin', 'qr-code-scan', 'Scan Tiket') ?>
            <?= $nav('admin/checkin/history', 'clock-history', 'Riwayat Check-in') ?>
            <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
                <?= $nav('admin/attendance', 'people', 'Rekap Kehadiran') ?>
                <div class="nav-section">Laporan</div>
                <?= $nav('admin/reports', 'file-earmark-bar-graph', 'Laporan') ?>
            <?php endif ?>
            <?php if ($role === 'admin'): ?>
                <div class="nav-section">Sistem</div>
                <?= $nav('admin/users', 'people-fill', 'Pengguna') ?>
                <?= $nav('admin/activity-logs', 'journal-text', 'Log Aktivitas') ?>
                <?= $nav('admin/payment-logs', 'broadcast', 'Log Callback') ?>
                <?= $nav('admin/settings', 'gear', 'Pengaturan') ?>
            <?php endif ?>
            <div class="nav-section">Akun</div>
            <?= $nav('profile', 'person', 'Profil') ?>
            <a class="nav-link" href="<?= site_url('/') ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Lihat Situs</a>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" aria-label="Menu"><i class="bi bi-list"></i></button>
                <h1 class="h5 mb-0 fw-semibold"><?= esc($title ?? '') ?></h1>
            </div>
            <div class="dropdown">
                <a class="text-decoration-none text-reset dropdown-toggle" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <span class="d-none d-sm-inline"><?= esc($u['name']) ?></span>
                    <span class="badge text-bg-light border ms-1"><?= esc(role_label($role)) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person"></i> Profil</a></li>
                    <li><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</button></form></li>
                </ul>
            </div>
        </header>
        <div class="p-3 p-lg-4">
            <?= $this->include('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/vendor/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
