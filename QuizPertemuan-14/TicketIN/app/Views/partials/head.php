<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#FFFFFF">
<script>
  // Aktifkan animasi hanya bila pengguna tidak memilih "kurangi gerakan". Bila app.js gagal dimuat, matikan lagi agar konten tidak tersembunyi.
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('motion');
    setTimeout(function () { if (!window.TIKETIN) document.documentElement.classList.remove('motion'); }, 3000);
  }
</script>
<meta name="csrf-token" content="<?= csrf_hash() ?>">
<title><?= esc($title ?? 'TIKETIN') ?> · TIKETIN</title>
<link rel="icon" href="<?= base_url('assets/img/poster-placeholder.svg') ?>">
<link href="<?= base_url('assets/vendor/inter/inter.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
