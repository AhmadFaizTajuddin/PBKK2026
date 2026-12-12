<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container-fluid px-0" style="margin-top:-1rem">
    <div class="row g-0 auth-wrap">
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 px-4 py-5 mx-auto" style="max-width: 440px">
                <h1 class="h3 fw-bold mb-4">Buat password baru</h1>
                <form action="<?= site_url('auth/reset-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= esc($token) ?>">
                    <div class="mb-3"><label for="password" class="form-label">Password baru</label><input type="password" class="form-control form-control-lg" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
                    <div class="mb-3"><label for="password_confirm" class="form-label">Ulangi password baru</label><input type="password" class="form-control form-control-lg" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
                    <button class="btn btn-primary btn-lg w-100">Simpan password</button>
                </form>
            </div>
        </div>
        <?= view('auth/_side', ['side' => $side]) ?>
    </div>
</div>
<?= $this->endSection() ?>
