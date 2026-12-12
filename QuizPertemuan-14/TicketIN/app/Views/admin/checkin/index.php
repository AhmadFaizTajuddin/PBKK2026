<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card"><div class="card-body">
            <label class="form-label fw-semibold" for="eventSelect">Acara yang dijaga</label>
            <select id="eventSelect" class="form-select mb-3" onchange="location.href='?event_id='+this.value">
                <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $selected == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?> — <?= tanggal($e['event_date']) ?></option><?php endforeach ?>
                <?php if (! $events): ?><option value="">Tidak ada acara yang ditugaskan</option><?php endif ?>
            </select>
            <div id="reader" class="mb-3"></div>
            <div class="d-flex gap-2 mb-3">
                <button id="btnStart" class="btn btn-primary flex-fill" type="button"><i class="bi bi-camera"></i> Mulai Kamera</button>
                <button id="btnStop" class="btn btn-outline-secondary flex-fill d-none" type="button"><i class="bi bi-stop-circle"></i> Hentikan</button>
            </div>
            <form id="manualForm" class="input-group">
                <input id="manualInput" class="form-control" placeholder="Ketik kode tiket (TIX-…) atau token QR" aria-label="Kode tiket" autocomplete="off">
                <button class="btn btn-accent">Validasi</button>
            </form>
            <div class="form-text">Gunakan input manual jika kamera tidak tersedia atau scanner USB (keyboard).</div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div id="result" class="scan-result bg-white border mb-4 text-center text-muted">
            <i class="bi bi-qr-code-scan fs-1"></i><div>Arahkan kamera ke QR Code pada e-ticket.</div>
        </div>
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between"><h2 class="h6 fw-bold">Riwayat Terakhir</h2><a class="small" href="<?= site_url('admin/checkin/history' . ($selected ? '?event_id=' . $selected : '')) ?>">Semua</a></div>
            <ul class="list-group list-group-flush small" id="recentList">
                <?php foreach ($recent as $r): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span><?= status_badge($r['status']) ?> <?= esc($r['attendee_name']) ?> <span class="text-muted"><?= esc($r['ticket_code']) ?></span></span><span class="text-muted"><?= date('H:i:s', strtotime($r['checkin_time'])) ?></span></li>
                <?php endforeach ?>
            </ul>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/html5-qrcode.min.js') ?>"></script>
<script>
(function () {
  const endpoint = <?= json_encode(site_url('admin/checkin/validate')) ?>;
  const eventId = <?= json_encode((string) ($selected ?: '')) ?>;
  const csrfName = <?= json_encode(csrf_token()) ?>;
  let csrfHash = document.querySelector('meta[name="csrf-token"]').content;
  const resultEl = document.getElementById('result');
  const recent = document.getElementById('recentList');
  let busy = false, lastToken = '', lastAt = 0, scanner = null;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  async function validate(token) {
    token = token.trim();
    if (!token || busy) return;
    if (token === lastToken && Date.now() - lastAt < 4000) return; // hindari scan ganda beruntun
    busy = true; lastToken = token; lastAt = Date.now();
    resultEl.className = 'scan-result bg-white border mb-4 text-center';
    resultEl.innerHTML = '<div class="spinner-border text-primary"></div><div>Memvalidasi…</div>';
    try {
      const body = new URLSearchParams({ token, event_id: eventId, [csrfName]: csrfHash });
      const res = await fetch(endpoint, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const data = await res.json();
      if (data.csrf) csrfHash = data.csrf;
      render(data);
    } catch (e) {
      resultEl.className = 'scan-result fail mb-4';
      resultEl.innerHTML = '<strong>Gagal terhubung ke server.</strong> Periksa koneksi internet.';
    } finally { busy = false; }
  }

  function render(d) {
    const t = d.ticket || {};
    resultEl.className = 'scan-result mb-4 ' + (d.ok ? 'ok' : 'fail');
    resultEl.innerHTML = `
      <div class="d-flex align-items-center gap-3">
        <i class="bi bi-${d.ok ? 'check-circle-fill text-success' : 'x-octagon-fill text-danger'}" style="font-size:3rem"></i>
        <div><div class="fs-5 fw-bold">${d.ok ? 'VALID' : 'DITOLAK'}</div><div>${esc(d.message)}</div></div>
      </div>
      ${t.ticket_code ? `<hr><div class="row small">
        <div class="col-6"><div class="text-muted">Peserta</div><div class="fw-semibold">${esc(t.attendee_name)}</div></div>
        <div class="col-6"><div class="text-muted">Kategori</div><div class="fw-semibold">${esc(t.ticket_name)}</div></div>
        <div class="col-6 mt-2"><div class="text-muted">Kode Tiket</div><div class="font-monospace">${esc(t.ticket_code)}</div></div>
        <div class="col-6 mt-2"><div class="text-muted">Booking</div><div class="font-monospace">${esc(t.booking_code)}</div></div>
        <div class="col-12 mt-2"><div class="text-muted">Acara</div><div>${esc(t.event_name)}</div></div></div>` : ''}`;
    if (t.ticket_code) {
      const li = document.createElement('li');
      li.className = 'list-group-item px-0 d-flex justify-content-between';
      li.innerHTML = `<span><span class="badge text-bg-${d.ok ? 'success' : 'danger'}">${d.ok ? 'Berhasil' : 'Ditolak'}</span> ${esc(t.attendee_name)} <span class="text-muted">${esc(t.ticket_code)}</span></span><span class="text-muted">${new Date().toLocaleTimeString('id-ID')}</span>`;
      recent.prepend(li);
    }
    if (navigator.vibrate) navigator.vibrate(d.ok ? 100 : [100, 80, 100]);
  }

  document.getElementById('manualForm').addEventListener('submit', e => {
    e.preventDefault();
    const input = document.getElementById('manualInput');
    lastToken = ''; validate(input.value); input.value = ''; input.focus();
  });

  const btnStart = document.getElementById('btnStart'), btnStop = document.getElementById('btnStop');
  btnStart.addEventListener('click', async () => {
    try {
      scanner = scanner || new Html5Qrcode('reader');
      await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 250 }, txt => validate(txt));
      btnStart.classList.add('d-none'); btnStop.classList.remove('d-none');
    } catch (err) {
      resultEl.className = 'scan-result fail mb-4';
      resultEl.textContent = 'Kamera tidak dapat diakses (' + err + '). Gunakan input manual. Kamera memerlukan HTTPS.';
    }
  });
  btnStop.addEventListener('click', async () => { if (scanner) await scanner.stop(); btnStop.classList.add('d-none'); btnStart.classList.remove('d-none'); });
})();
</script>
<?= $this->endSection() ?>
