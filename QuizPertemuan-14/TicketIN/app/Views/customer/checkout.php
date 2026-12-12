<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $u = current_user(); ?>
<div class="container py-3">
    <h1 class="h3 fw-bold mb-3">Checkout</h1>
    <form action="<?= site_url('customer/bookings') ?>" method="post" class="row g-4">
        <?= csrf_field() ?>
        <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
        <?php foreach ($lines as $l): ?><input type="hidden" name="qty[<?= (int) $l['category']['id'] ?>]" value="<?= (int) $l['quantity'] ?>"><?php endforeach ?>

        <div class="col-lg-8">
            <div class="card mb-4"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Data Pemesan</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="customer_name">Nama lengkap</label><input class="form-control" id="customer_name" name="customer_name" autocomplete="name" value="<?= esc(old('customer_name', $u['name'])) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="customer_email">Email (pengiriman e-ticket)</label><input type="email" class="form-control" id="customer_email" name="customer_email" autocomplete="email" spellcheck="false" value="<?= esc(old('customer_email', $u['email'])) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="customer_phone">No. HP</label><input type="tel" inputmode="tel" class="form-control" id="customer_phone" name="customer_phone" autocomplete="tel" value="<?= esc(old('customer_phone', $u['phone'])) ?>" required></div>
                </div>
            </div></div>

            <div class="card"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1">Data Peserta</h2>
                <p class="small text-muted">Satu tiket berlaku untuk satu peserta. Kosongkan untuk memakai nama pemesan.</p>
                <?php $n = 0; foreach ($lines as $l): for ($i = 0; $i < $l['quantity']; $i++): $n++; ?>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-sm-4"><label class="small fw-semibold" for="att<?= $n ?>">Peserta <?= $n ?> · <?= esc($l['category']['ticket_name']) ?></label></div>
                        <div class="col-sm-8"><input class="form-control form-control-sm" id="att<?= $n ?>" name="attendees[<?= (int) $l['category']['id'] ?>][]" maxlength="100" autocomplete="off" placeholder="Nama peserta (opsional)…" value="<?= esc(old('attendees')[$l['category']['id']][$i] ?? '') ?>"></div>
                    </div>
                <?php endfor; endforeach ?>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-summary"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Ringkasan Pesanan</h2>
                <div class="d-flex gap-3 mb-3">
                    <img src="<?= poster_url($event['poster']) ?>" alt="" style="width:72px;height:72px;object-fit:cover" class="rounded">
                    <div><div class="fw-semibold"><?= esc($event['event_name']) ?></div><div class="small text-muted"><?= tanggal($event['event_date'], true) ?> · <?= jam($event['start_time']) ?></div><div class="small text-muted"><?= esc($event['venue']) ?></div></div>
                </div>
                <?php foreach ($lines as $l): ?>
                    <div class="d-flex justify-content-between small mb-1"><span><?= esc($l['category']['ticket_name']) ?> × <?= (int) $l['quantity'] ?></span><span><?= rupiah($l['price'] * $l['quantity']) ?></span></div>
                <?php endforeach ?>
                <hr>
                <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= rupiah($totals['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($totals['admin_fee']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Diskon</span><span>-<?= rupiah($totals['discount']) ?></span></div>
                <div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><span class="text-primary"><?= rupiah($totals['total_amount']) ?></span></div>
                <div class="form-check mt-3 small">
                    <input class="form-check-input" type="checkbox" value="1" id="agree" name="agree" required>
                    <label class="form-check-label" for="agree">Saya menyetujui syarat &amp; ketentuan serta memahami tiket tidak dapat dipindahtangankan setelah check-in.</label>
                </div>
                <button class="btn btn-accent w-100 mt-3">Buat Pesanan</button>
                <p class="small text-muted mt-2 mb-0"><i class="bi bi-clock"></i> Selesaikan pembayaran dalam <?= (int) $timeout ?> menit setelah pesanan dibuat.</p>
            </div></div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
