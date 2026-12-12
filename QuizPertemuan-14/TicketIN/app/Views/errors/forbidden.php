<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-5 text-center">
    <div class="display-1 text-accent"><i class="bi bi-shield-lock"></i></div>
    <h1 class="h3 fw-bold">403 · Akses Ditolak</h1>
    <p class="text-muted">Anda tidak memiliki hak akses ke halaman ini.</p>
    <a href="<?= home_url_for(current_user()) ?>" class="btn btn-primary">Kembali ke Dashboard</a>
</div>
<?= $this->endSection() ?>
