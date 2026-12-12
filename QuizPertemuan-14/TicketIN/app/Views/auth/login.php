<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container-fluid px-0" style="margin-top:-1rem">
    <div class="row g-0 auth-wrap">
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 px-4 py-5 mx-auto" style="max-width: 440px">
                <h1 class="h3 fw-bold mb-1">Masuk</h1>
                <p class="text-muted mb-4">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar gratis</a></p>
                <form action="<?= site_url('auth/login') ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus autocomplete="email"></div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between"><label for="password" class="form-label">Password</label><a href="<?= site_url('forgot-password') ?>" class="small">Lupa password?</a></div>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" required autocomplete="current-password">
                    </div>
                    <button class="btn btn-primary btn-lg w-100 mt-3">Masuk</button>
                </form>
            </div>
        </div>
        <?= view('auth/_side', ['side' => $side]) ?>
    </div>
</div>
<?= $this->endSection() ?>
