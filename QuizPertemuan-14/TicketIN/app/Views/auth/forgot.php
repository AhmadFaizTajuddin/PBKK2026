<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container-fluid px-0" style="margin-top:-1rem">
    <div class="row g-0 auth-wrap">
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 px-4 py-5 mx-auto" style="max-width: 440px">
                <h1 class="h3 fw-bold mb-1">Lupa password</h1>
                <p class="text-muted mb-4">Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru, berlaku 1 jam.</p>
                <form action="<?= site_url('auth/forgot-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control form-control-lg" id="email" name="email" autocomplete="email" spellcheck="false" value="<?= esc(old('email')) ?>" required></div>
                    <button class="btn btn-primary btn-lg w-100">Kirim tautan</button>
                </form>
                <p class="mt-4 mb-0"><a href="<?= site_url('login') ?>">Kembali ke halaman masuk</a></p>
            </div>
        </div>
        <?= view('auth/_side', ['side' => $side]) ?>
    </div>
</div>
<?= $this->endSection() ?>
