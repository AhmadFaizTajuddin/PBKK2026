<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $isAdmin = current_user()['role_name'] === 'admin'; ?>
<div class="row g-3 mb-4">
    <?php foreach ([
        [$isAdmin ? 'Total Acara' : 'Acara Dikelola', angka($stats['events']), 'calendar-event', 'primary'],
        ['Tiket Terjual', angka($stats['sold']) . ' <small class="text-muted fs-6">/ ' . angka($stats['quota']) . '</small>', 'ticket-perforated', 'warning'],
        ['Transaksi Lunas', angka($stats['paid_count']) . ' <small class="text-muted fs-6">(' . $stats['pending'] . ' pending)</small>', 'receipt', 'info'],
        ['Pendapatan', rupiah($stats['revenue']), 'cash-stack', 'success'],
    ] as [$label, $value, $icon, $color]): ?>
        <div class="col-sm-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="icon bg-<?= $color ?>-subtle text-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></div>
            <div><div class="small text-muted"><?= $label ?></div><div class="value"><?= $value ?></div></div>
        </div></div></div>
    <?php endforeach ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8"><div class="card h-100"><div class="card-body">
        <h2 class="h6 fw-bold">Grafik Penjualan 30 Hari Terakhir</h2>
        <canvas id="salesChart" height="110" aria-label="Grafik penjualan" role="img"></canvas>
    </div></div></div>
    <div class="col-xl-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6 fw-bold">Ketersediaan &amp; Kehadiran</h2>
        <canvas id="stockChart" height="180" aria-label="Grafik stok" role="img"></canvas>
        <div class="d-flex justify-content-between small mt-3"><span>Tiket tersedia</span><strong><?= angka($stats['available']) ?></strong></div>
        <div class="d-flex justify-content-between small"><span>Rekap check-in</span><strong><?= angka($stats['checked_in']) ?> / <?= angka($stats['issued']) ?></strong></div>
        <div class="progress mt-1" style="height:8px"><div class="progress-bar bg-success" style="width: <?= $stats['issued'] ? round($stats['checked_in'] / $stats['issued'] * 100) : 0 ?>%"></div></div>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-7"><div class="card h-100"><div class="card-body">
        <div class="d-flex justify-content-between"><h2 class="h6 fw-bold">Transaksi Terbaru</h2><a href="<?= site_url('admin/bookings') ?>" class="small">Lihat semua</a></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Booking</th><th>Acara</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($stats['recent'] as $b): ?>
                <tr><td><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a><div class="small text-muted"><?= esc($b['customer_name']) ?></div></td><td class="small"><?= esc($b['event_name']) ?></td><td class="text-end small"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td></tr>
            <?php endforeach ?>
            <?php if (! $stats['recent']): ?><tr><td colspan="4" class="text-muted text-center py-3">Belum ada transaksi.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </div></div></div>
    <div class="col-xl-5"><div class="card h-100"><div class="card-body">
        <h2 class="h6 fw-bold">Acara Populer</h2>
        <?php foreach ($stats['popular'] as $e): $pct = $e['quota'] ? round($e['sold'] / $e['quota'] * 100) : 0; ?>
            <div class="mb-3">
                <div class="d-flex justify-content-between small"><span class="fw-semibold text-truncate me-2"><?= esc($e['event_name']) ?></span><span class="text-nowrap"><?= angka($e['sold']) ?>/<?= angka($e['quota']) ?></span></div>
                <div class="progress" style="height:6px"><div class="progress-bar" style="width: <?= $pct ?>%"></div></div>
            </div>
        <?php endforeach ?>
        <?php if (! $stats['popular']): ?><div class="text-muted small">Belum ada acara.</div><?php endif ?>
    </div></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chart.umd.min.js') ?>"></script>
<script>
const chartData = <?= json_encode($stats['chart'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
new Chart(document.getElementById('salesChart'), {
  data: { labels: chartData.labels, datasets: [
    { type: 'bar', label: 'Pendapatan (Rp)', data: chartData.revenue, backgroundColor: '#2563EB', borderRadius: 4, yAxisID: 'y' },
    { type: 'line', label: 'Jumlah transaksi', data: chartData.count, borderColor: '#F59E0B', backgroundColor: '#F59E0B', tension: .3, yAxisID: 'y1' }
  ]},
  options: { responsive: true, interaction: { mode: 'index', intersect: false },
    scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp' + Number(v).toLocaleString('id-ID') } }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } },
    plugins: { tooltip: { callbacks: { label: c => c.dataset.yAxisID === 'y' ? ' Rp' + c.raw.toLocaleString('id-ID') : ' ' + c.raw + ' transaksi' } } } }
});
new Chart(document.getElementById('stockChart'), {
  type: 'doughnut',
  data: { labels: ['Terjual', 'Tersedia', 'Direservasi'], datasets: [{ data: [<?= $stats['sold'] ?>, <?= $stats['available'] ?>, <?= max(0, $stats['quota'] - $stats['sold'] - $stats['available']) ?>], backgroundColor: ['#123B72', '#CBD5E1', '#F59E0B'] }] },
  options: { plugins: { legend: { position: 'bottom' } }, cutout: '65%' }
});
</script>
<?= $this->endSection() ?>
