<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><title>Bukti Transaksi <?= esc($booking['booking_code']) ?></title>
    <link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <style>@media print {.no-print{display:none}} body{background:#fff}</style>
</head>
<body class="p-4">
<div class="mx-auto" style="max-width:720px">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div><h1 class="h3 fw-bold mb-0" style="color:#123B72">TIKETIN</h1><div class="small text-muted">Bukti Transaksi</div></div>
        <div class="text-end small"><div class="fw-bold"><?= esc($booking['booking_code']) ?></div><div>Status: <?= strtoupper(esc($booking['status'])) ?></div></div>
    </div>
    <table class="table table-sm small">
        <tr><th style="width:30%">Pemesan</th><td><?= esc($booking['customer_name']) ?> (<?= esc($booking['customer_email']) ?>)</td></tr>
        <tr><th>Acara</th><td><?= esc($booking['event_name']) ?> — <?= tanggal($booking['event_date'], true) ?>, <?= jam($booking['start_time']) ?> WIB</td></tr>
        <tr><th>Tanggal pesan</th><td><?= tanggal($booking['booking_date'], false, true) ?></td></tr>
        <?php if ($payment): ?>
            <tr><th>Pembayaran</th><td><?= esc(config('Tiketin')->paymentMethods[$payment['payment_method']] ?? $payment['payment_method']) ?> · Ref <?= esc($payment['payment_reference']) ?></td></tr>
            <tr><th>Dibayar</th><td><?= tanggal($payment['paid_at'], false, true) ?></td></tr>
        <?php endif ?>
    </table>
    <table class="table table-bordered small">
        <thead class="table-light"><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?><tr><td><?= esc($i['ticket_name']) ?></td><td class="text-center"><?= (int) $i['quantity'] ?></td><td class="text-end"><?= rupiah($i['unit_price']) ?></td><td class="text-end"><?= rupiah($i['subtotal']) ?></td></tr><?php endforeach ?>
        <tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= rupiah($booking['admin_fee']) ?></td></tr>
        <tr><td colspan="3" class="text-end">Diskon</td><td class="text-end">-<?= rupiah($booking['discount']) ?></td></tr>
        <tr class="fw-bold"><td colspan="3" class="text-end">TOTAL</td><td class="text-end"><?= rupiah($booking['total_amount']) ?></td></tr>
        </tbody>
    </table>
    <button class="btn btn-primary no-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
</body>
</html>
