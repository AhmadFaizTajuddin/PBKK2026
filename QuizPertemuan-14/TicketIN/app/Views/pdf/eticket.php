<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 24px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
    .ticket { border: 1px solid #cbd5e1; border-radius: 10px; margin-bottom: 18px; page-break-inside: avoid; }
    .head { background: #123B72; color: #fff; padding: 12px 16px; border-radius: 10px 10px 0 0; }
    .brand { font-size: 18px; font-weight: bold; } .brand span { color: #F59E0B; }
    table.layout { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; }
    .label { color: #64748b; font-size: 9px; text-transform: uppercase; }
    .value { font-weight: bold; margin-bottom: 8px; font-size: 12px; }
    .qr { text-align: center; border-left: 2px dashed #cbd5e1; width: 200px; padding: 12px; }
    .status { display: inline-block; padding: 2px 8px; border-radius: 8px; background: #dcfce7; color: #166534; font-weight: bold; }
    .status.used { background: #dbeafe; color: #1e40af; } .status.cancelled { background: #fee2e2; color: #991b1b; }
    .foot { padding: 8px 16px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; }
</style>
</head>
<body>
<?php foreach ($tickets as $t): ?>
<div class="ticket">
    <div class="head">
        <table class="layout"><tr>
            <td><div class="brand">TIKET<span>IN</span></div><div>E-TICKET · <?= esc($t['ticket_name']) ?></div></td>
            <td style="text-align:right"><div style="font-size:9px">No. Tiket</div><div style="font-size:14px;font-weight:bold"><?= esc($t['ticket_code']) ?></div></td>
        </tr></table>
    </div>
    <table class="layout"><tr>
        <td style="padding:14px 16px">
            <div class="label">Acara</div><div class="value" style="font-size:15px"><?= esc($t['event_name']) ?></div>
            <div class="label">Tanggal &amp; Waktu</div><div class="value"><?= tanggal($t['event_date'], true) ?>, <?= jam($t['start_time']) ?><?= $t['end_time'] ? ' – ' . jam($t['end_time']) : '' ?> WIB</div>
            <div class="label">Lokasi</div><div class="value"><?= esc($t['venue']) ?><br><span style="font-weight:normal"><?= esc($t['address']) ?><?= $t['city'] ? ', ' . esc($t['city']) : '' ?></span></div>
            <table class="layout"><tr>
                <td><div class="label">Nama Peserta</div><div class="value"><?= esc($t['attendee_name']) ?></div></td>
                <td><div class="label">Kategori</div><div class="value"><?= esc($t['ticket_name']) ?></div></td>
            </tr><tr>
                <td><div class="label">No. Booking</div><div class="value"><?= esc($t['booking_code']) ?></div></td>
                <td><div class="label">Status</div><div class="value"><span class="status <?= esc($t['status']) ?>"><?= strtoupper(esc($t['status'])) ?></span></div></td>
            </tr></table>
        </td>
        <td class="qr">
            <img src="<?= $t['qr'] ?>" width="170" height="170" alt="QR">
            <div style="font-size:9px;color:#64748b">Tunjukkan QR Code ini kepada petugas.<br>Berlaku untuk 1 orang, 1 kali check-in.</div>
        </td>
    </tr></table>
    <div class="foot">Diterbitkan <?= tanggal($t['issued_at'], false, true) ?> · Jangan bagikan QR Code ini kepada orang lain. Tiket yang sudah dipindai tidak dapat digunakan kembali.</div>
</div>
<?php endforeach ?>
</body>
</html>
