// ---------- Motion helpers (tanpa dependensi) ----------
// Animasi hanya aktif bila <html> punya class "motion" (diset di partials/head.php,
// mati otomatis saat pengguna memilih "kurangi gerakan"). Nilai akhir selalu
// langsung benar; animasi hanya tampilan.
window.TIKETIN = (function () {
  const motion = () => document.documentElement.classList.contains('motion');
  const easeOut = t => 1 - Math.pow(1 - t, 3);

  function stop(el) {
    if (el && el._raf) cancelAnimationFrame(el._raf);
    if (el) { el._raf = 0; el._val = undefined; }
  }

  // Hitung naik/turun angka (subtotal) dari nilai terakhir ke nilai baru.
  function countTo(el, to, fmt) {
    if (!el) return;
    const from = el._val ?? 0;
    if (el._raf) cancelAnimationFrame(el._raf);
    el._val = to;
    if (!motion() || from === to) { el.textContent = fmt(to); return; }
    const start = performance.now(), dur = 380;
    const step = now => {
      const p = Math.min(1, (now - start) / dur);
      el.textContent = fmt(Math.round(from + (to - from) * easeOut(p)));
      el._raf = p < 1 ? requestAnimationFrame(step) : 0;
    };
    el._raf = requestAnimationFrame(step);
  }

  // Putar ulang animasi CSS satu kali (mis. "bump" pada input jumlah).
  function pulse(el, cls) {
    if (!motion() || !el) return;
    el.classList.remove(cls);
    void el.offsetWidth;
    el.classList.add(cls);
    el.addEventListener('animationend', () => el.classList.remove(cls), { once: true });
  }

  return { countTo, stop, pulse, motion };
})();

document.addEventListener('DOMContentLoaded', function () {
  const motion = TIKETIN.motion();

  // Muncul bertahap saat elemen masuk layar; elemen yang masuk bersamaan diberi jeda berurutan.
  const reveals = document.querySelectorAll('[data-reveal]');
  if (motion && reveals.length) {
    const io = new IntersectionObserver(entries => {
      let n = 0;
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        en.target.style.setProperty('--i', Math.min(n++, 6));
        en.target.classList.add('is-in');
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    reveals.forEach(el => io.observe(el));
  } else {
    reveals.forEach(el => el.classList.add('is-in'));
  }

  // Header mendapat bayangan setelah halaman digulir.
  const header = document.querySelector('.site-header');
  if (header) {
    let ticking = false;
    const onScroll = () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => { header.classList.toggle('is-scrolled', window.scrollY > 8); ticking = false; });
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Gambar poster memudar masuk setelah selesai dimuat (shimmer selama memuat).
  document.querySelectorAll('.ev-media img, .rank-list .thumb img').forEach(img => {
    const done = () => { img.classList.add('is-loaded'); img.parentElement.classList.add('is-loaded'); };
    if (img.complete) done();
    else { img.addEventListener('load', done, { once: true }); img.addEventListener('error', done, { once: true }); }
  });

  // Garis aktif tab kategori yang bergeser mengikuti hover/fokus.
  document.querySelectorAll('.cat-tabs').forEach(nav => {
    const active = nav.querySelector('a.active');
    if (!active) return;
    const ink = document.createElement('span');
    ink.className = 'tab-ink';
    ink.setAttribute('aria-hidden', 'true');
    nav.appendChild(ink);
    nav.classList.add('has-ink');
    const move = a => { ink.style.transform = 'translateX(' + a.offsetLeft + 'px) scaleX(' + a.offsetWidth + ')'; };
    move(active);
    requestAnimationFrame(() => nav.classList.add('ink-ready'));
    if (document.fonts) document.fonts.ready.then(() => move(active));
    nav.addEventListener('pointerover', e => { const a = e.target.closest('a'); if (a) move(a); });
    nav.addEventListener('pointerleave', () => move(active));
    nav.addEventListener('focusin', e => { const a = e.target.closest('a'); if (a) move(a); });
    nav.addEventListener('focusout', () => move(active));
    window.addEventListener('resize', () => move(active));
    // Di ponsel, pastikan tab aktif terlihat di jalur yang bisa digeser.
    if (nav.scrollWidth > nav.clientWidth) nav.scrollLeft = active.offsetLeft - (nav.clientWidth - active.offsetWidth) / 2;
  });
});

// Konfirmasi aksi berisiko.
document.addEventListener('submit', function (e) {
  const form = e.target;
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    e.preventDefault();
  }
});

// DataTables untuk tabel dengan class .datatable
document.addEventListener('DOMContentLoaded', function () {
  if (window.DataTable) {
    document.querySelectorAll('table.datatable').forEach(function (t) {
      new DataTable(t, {
        pageLength: 25,
        order: [],
        language: {
          search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data', info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
          infoEmpty: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan', emptyTable: 'Belum ada data',
          paginate: { first: '«', last: '»', next: '›', previous: '‹' }, infoFiltered: '(disaring dari _MAX_ data)'
        }
      });
    });
  }

  // Sidebar mobile
  const toggler = document.getElementById('sidebarToggle');
  if (toggler) toggler.addEventListener('click', () => document.querySelector('.sidebar').classList.toggle('show'));

  // Countdown batas pembayaran
  document.querySelectorAll('[data-countdown]').forEach(function (el) {
    const end = new Date(el.dataset.countdown).getTime();
    const tick = function () {
      const diff = Math.max(0, Math.floor((end - Date.now()) / 1000));
      const m = String(Math.floor(diff / 60)).padStart(2, '0');
      const s = String(diff % 60).padStart(2, '0');
      el.textContent = m + ':' + s;
      if (diff === 0) { clearInterval(timer); if (el.dataset.reload) setTimeout(() => location.reload(), 1500); }
    };
    const timer = setInterval(tick, 1000);
    tick();
  });
});
