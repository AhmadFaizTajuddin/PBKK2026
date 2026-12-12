<div class="col-lg-6 d-none d-lg-block auth-side">
    <?php if (! empty($side)): ?>
        <img src="<?= banner_url($side['image']) ?>" alt="">
        <div class="copy">
            <h2><?= esc($side['title']) ?></h2>
            <?php if ($side['subtitle']): ?><p class="mb-0 opacity-75"><?= esc($side['subtitle']) ?></p><?php endif ?>
        </div>
    <?php else: ?>
        <div class="copy">
            <h2>Satu akun untuk semua tiketmu.</h2>
            <p class="mb-0 opacity-75">Riwayat pesanan, e-ticket ber-QR, dan bukti pembayaran tersimpan di satu tempat.</p>
        </div>
    <?php endif ?>
</div>
