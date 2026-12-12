<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$u        = current_user();
$buyable  = array_filter($tickets, static fn ($t) => $t['state'] === 'on_sale' && ! $isPast);
$fromCost = $buyable ? min(array_map(static fn ($t) => (float) $t['price'], $buyable)) : null;
?>
<div class="container py-2">
    <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-3">
        <li class="breadcrumb-item"><a href="<?= site_url('events') ?>">Acara</a></li>
        <li class="breadcrumb-item"><a href="<?= site_url('events?category=' . esc($event['category_slug'], 'url')) ?>"><?= esc($event['category_name']) ?></a></li>
        <li class="breadcrumb-item active text-truncate" aria-current="page"><?= esc($event['event_name']) ?></li>
    </ol></nav>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <?php if ($event['poster']): ?><div class="detail-media mb-4" style="view-transition-name: poster-<?= (int) $event['id'] ?>"><img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>" width="1024" height="576" fetchpriority="high"></div><?php endif ?>
            <h1 class="detail-title"><?= esc($event['event_name']) ?></h1>

            <dl class="facts">
                <div class="row-fact"><dt>Tanggal</dt><dd><?= tanggal($event['event_date'], true) ?></dd></div>
                <div class="row-fact"><dt>Waktu</dt><dd class="num"><?= jam($event['start_time']) ?><?= $event['end_time'] ? '–' . jam($event['end_time']) : '' ?> WIB</dd></div>
                <div class="row-fact"><dt>Lokasi</dt><dd><?= esc($event['venue']) ?><div class="text-muted small"><?= esc($event['address']) ?><?= $event['city'] ? ', ' . esc($event['city']) : '' ?></div></dd></div>
                <div class="row-fact"><dt>Penyelenggara</dt><dd><?= esc($event['organizer_name']) ?></dd></div>
            </dl>

            <h2 class="h5 fw-bold">Tentang acara</h2>
            <div class="prose"><?= esc($event['description'] ?: 'Penyelenggara belum menambahkan deskripsi.') ?></div>
        </div>

        <div class="col-lg-4">
            <form class="ticket-panel" method="get" action="<?= site_url('customer/checkout/' . esc($event['slug'], 'url')) ?>" id="ticketForm" aria-labelledby="ticketHead">
                <div class="head d-flex justify-content-between align-items-baseline" id="tiket">
                    <h2 class="h6 fw-bold mb-0" id="ticketHead">Tiket</h2>
                    <span class="small text-muted"><?= tanggal_singkat($event['event_date']) ?></span>
                </div>
                <?php if ($isPast): ?><div class="ticket-row text-muted small">Acara ini sudah berlangsung.</div><?php endif ?>
                <?php foreach ($tickets as $t): $on = $t['state'] === 'on_sale' && ! $isPast; $max = min((int) $t['max_per_order'], $t['available']); ?>
                    <div class="ticket-row <?= $on ? '' : 'off' ?>">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <div class="fw-semibold"><?= esc($t['ticket_name']) ?></div>
                                <?php if ($t['description']): ?><div class="small text-muted"><?= esc($t['description']) ?></div><?php endif ?>
                                <div class="price num mt-1"><?= (float) $t['price'] == 0 ? 'Gratis' : rupiah($t['price']) ?></div>
                            </div>
                            <div class="text-end">
                                <?php if ($on): ?>
                                    <div class="stepper" data-max="<?= $max ?>">
                                        <button type="button" data-step="-1" aria-label="Kurangi <?= esc($t['ticket_name']) ?>">−</button>
                                        <input type="number" class="ticket-qty" name="qty[<?= (int) $t['id'] ?>]" value="0" min="0" max="<?= $max ?>" data-price="<?= (float) $t['price'] ?>" aria-label="Jumlah <?= esc($t['ticket_name']) ?>">
                                        <button type="button" data-step="1" aria-label="Tambah <?= esc($t['ticket_name']) ?>">+</button>
                                    </div>
                                <?php else: ?>
                                    <span class="small fw-semibold"><?= ['sold_out' => 'Habis', 'not_started' => 'Belum dibuka', 'ended' => 'Penjualan ditutup', 'inactive' => 'Tidak tersedia'][$t['state']] ?? 'Tidak tersedia' ?></span>
                                <?php endif ?>
                            </div>
                        </div>
                        <div class="small text-muted mt-1">
                            <?php if ($t['state'] === 'not_started'): ?>Dibuka <?= tanggal($t['sale_start'], false, true) ?>
                            <?php elseif ($on && $t['available'] <= 20): ?><span class="text-danger low-stock">Sisa <?= angka($t['available']) ?> tiket</span> · maks <?= (int) $t['max_per_order'] ?> per pesanan
                            <?php elseif ($on): ?>Maks <?= (int) $t['max_per_order'] ?> per pesanan
                            <?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
                <?php if (! $tickets): ?><div class="ticket-row text-muted small">Penyelenggara belum membuka penjualan tiket.</div><?php endif ?>

                <div class="perf" aria-hidden="true"></div>
                <div class="foot">
                    <div class="d-flex justify-content-between align-items-baseline mb-3" role="status" aria-live="polite" aria-atomic="true">
                        <span class="text-muted" id="qtyLabel">Belum ada tiket dipilih</span>
                        <strong class="fs-5 num" id="subtotal">Rp0</strong>
                    </div>
                    <?php if ($u === null): ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-accent w-100 py-2">Masuk untuk membeli</a>
                    <?php elseif ($u['role_name'] !== 'customer'): ?>
                        <p class="small text-muted mb-0">Pembelian hanya untuk akun customer.</p>
                    <?php else: ?>
                        <button class="btn btn-accent w-100 py-2" id="btnOrder" disabled>Lanjut ke pembayaran</button>
                    <?php endif ?>
                    <p class="small text-muted mt-2 mb-0">Belum termasuk biaya layanan <?= rupiah(config('Tiketin')->adminFee) ?> per pesanan.</p>
                </div>
            </form>
        </div>
    </div>

    <?php if ($buyable): ?>
        <div class="buy-bar d-lg-none" id="buyBar">
            <div class="min-w-0">
                <div class="small text-muted" id="barLabel">Mulai dari</div>
                <strong class="num fs-5" id="barTotal"><?= $fromCost == 0 ? 'Gratis' : rupiah($fromCost) ?></strong>
            </div>
            <a href="#tiket" class="btn btn-accent px-4" id="barBtn">Pilih tiket</a>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  const inputs = document.querySelectorAll('.ticket-qty');
  const fmt = n => 'Rp' + n.toLocaleString('id-ID');
  const update = () => {
    let total = 0, qty = 0;
    inputs.forEach(i => {
      const max = parseInt(i.max, 10);
      let q = parseInt(i.value || '0', 10); if (isNaN(q) || q < 0) q = 0; if (q > max) q = max; i.value = q;
      if (i.dataset.prev !== undefined && i.dataset.prev !== String(q)) TIKETIN.pulse(i, 'bump');
      i.dataset.prev = q;
      total += q * parseFloat(i.dataset.price); qty += q;
      const st = i.closest('.stepper');
      st.querySelector('[data-step="-1"]').disabled = q <= 0;
      st.querySelector('[data-step="1"]').disabled = q >= max;
    });
    TIKETIN.countTo(document.getElementById('subtotal'), total, fmt);
    document.getElementById('qtyLabel').textContent = qty ? qty + ' tiket' : 'Belum ada tiket dipilih';
    const btn = document.getElementById('btnOrder'); if (btn) btn.disabled = qty === 0;
    // Bar beli (mobile): tampilkan subtotal setelah tiket dipilih.
    if (barBtn) {
      const ready = qty > 0 && btn;
      barLabel.textContent = qty ? qty + ' tiket' : 'Mulai dari';
      if (qty) TIKETIN.countTo(barTotal, total, fmt); else { TIKETIN.stop(barTotal); barTotal.textContent = barTotal.dataset.from; }
      barBtn.textContent = ready ? 'Lanjut bayar' : 'Pilih tiket';
      barBtn.dataset.submit = ready ? '1' : '';
    }
  };
  const bar = document.getElementById('buyBar');
  const barBtn = document.getElementById('barBtn'), barLabel = document.getElementById('barLabel'), barTotal = document.getElementById('barTotal');
  if (barTotal) barTotal.dataset.from = barTotal.textContent;
  if (barBtn) barBtn.addEventListener('click', (e) => {
    if (!barBtn.dataset.submit) return;
    e.preventDefault();
    document.getElementById('ticketForm').requestSubmit(document.getElementById('btnOrder'));
  });
  // Sembunyikan bar saat panel tiket sudah terlihat agar tidak ada dua tombol beli.
  if (bar && 'IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => bar.classList.toggle('is-hidden', en.isIntersecting), { threshold: 0.25 })
      .observe(document.getElementById('ticketForm'));
  }
  document.querySelectorAll('.stepper button').forEach(b => b.addEventListener('click', () => {
    const input = b.parentElement.querySelector('input');
    input.value = (parseInt(input.value || '0', 10) + parseInt(b.dataset.step, 10)); update();
  }));
  inputs.forEach(i => i.addEventListener('input', update));
  update();
})();
</script>
<?= $this->endSection() ?>
