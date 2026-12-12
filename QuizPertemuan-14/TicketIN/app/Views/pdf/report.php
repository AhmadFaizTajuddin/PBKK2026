<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 24px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #0f172a; }
    h1 { font-size: 16px; color: #123B72; margin: 0; }
    .meta { color: #64748b; margin: 4px 0 12px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #123B72; color: #fff; padding: 5px; text-align: left; font-size: 8.5px; }
    td { padding: 4px 5px; border-bottom: 1px solid #e2e8f0; }
    tr:nth-child(even) td { background: #f8fafc; }
    .r { text-align: right; }
    tfoot td { font-weight: bold; background: #e2e8f0 !important; }
</style>
</head>
<body>
<h1>TIKETIN · <?= esc($report['title']) ?></h1>
<div class="meta">Periode: <?= esc($period) ?> · Dicetak: <?= date('d/m/Y H:i') ?> oleh <?= esc($printed) ?> · <?= count($report['rows']) ?> baris</div>
<table>
    <thead><tr><?php foreach ($report['columns'] as $k => $l): ?><th class="<?= in_array($k, $report['money'], true) || isset($report['totals'][$k]) ? 'r' : '' ?>"><?= esc($l) ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($report['rows'] as $r): ?>
        <tr><?php foreach ($report['columns'] as $k => $l): $v = $r[$k]; ?>
            <?php if (in_array($k, $report['money'], true)): ?><td class="r"><?= rupiah($v) ?></td>
            <?php elseif (isset($report['totals'][$k])): ?><td class="r"><?= number_format((float) $v, 0, ',', '.') ?></td>
            <?php else: ?><td><?= esc($v ?? '-') ?></td><?php endif ?>
        <?php endforeach ?></tr>
    <?php endforeach ?>
    <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) ?>">Tidak ada data.</td></tr><?php endif ?>
    </tbody>
    <?php if ($report['totals']): ?>
        <tfoot><tr><?php $first = true; foreach ($report['columns'] as $k => $l): ?>
            <td class="<?= isset($report['totals'][$k]) ? 'r' : '' ?>"><?php if (isset($report['totals'][$k])): ?><?= in_array($k, $report['money'], true) ? rupiah($report['totals'][$k]) : number_format($report['totals'][$k], 0, ',', '.') ?><?php elseif ($first): ?>TOTAL<?php endif ?></td>
        <?php $first = false; endforeach ?></tr></tfoot>
    <?php endif ?>
</table>
<?php if (! empty($report['note'])): ?><p class="meta"><?= esc($report['note']) ?></p><?php endif ?>
</body>
</html>
