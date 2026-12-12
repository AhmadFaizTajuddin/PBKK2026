<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container-fluid px-0" style="margin-top:-1rem">
    <div class="row g-0 auth-wrap">
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 px-4 py-5 mx-auto" style="max-width: 440px">
                <h1 class="h3 fw-bold mb-1">Buat akun</h1>
                <p class="text-muted mb-4">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
                <form action="<?= site_url('auth/register') ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3"><label for="name" class="form-label">Nama lengkap</label><input class="form-control" id="name" name="name" value="<?= esc(old('name')) ?>" required autocomplete="name"></div>
                    <div class="mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" required autocomplete="email"><div class="form-text">E-ticket dikirim ke alamat ini.</div></div>
                    <div class="mb-3"><label for="phone" class="form-label">No. HP <span class="text-muted fw-normal">(opsional)</span></label><input class="form-control" id="phone" name="phone" value="<?= esc(old('phone')) ?>" autocomplete="tel"></div>
                    <div class="row g-2 mb-1">
                        <div class="col-sm-6"><label for="password" class="form-label">Password</label><input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
                        <div class="col-sm-6"><label for="password_confirm" class="form-label">Ulangi password</label><input type="password" class="form-control" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
                    </div>
                    <div class="form-text mb-3">Minimal 8 karakter.</div>
                    <button class="btn btn-primary btn-lg w-100">Daftar</button>
                </form>
            </div>
        </div>
        <?= view('auth/_side', ['side' => $side]) ?>
    </div>
</div>
<?= $this->endSection() ?>
