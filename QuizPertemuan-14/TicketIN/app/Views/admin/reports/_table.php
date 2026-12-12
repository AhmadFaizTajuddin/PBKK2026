<div class="card"><div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover table-sm align-middle datatable w-100">
        <thead class="table-light"><tr><?php foreach ($report['columns'] as $k => $label): ?><th class="<?= in_array($k, $report['money'], true) || isset($report['totals'][$k]) ? 'text-end' : '' ?>"><?= esc($label) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($report['rows'] as $r): ?>
            <tr><?php foreach ($report['columns'] as $k => $label): $v = $r[$k]; ?>
                <?php if (in_array($k, $report['money'], true)): ?><td class="text-end" data-order="<?= (float) $v ?>"><?= rupiah($v) ?></td>
                <?php elseif ($k === 'status' || $k === 'payment_status'): ?><td><?= status_badge($v) ?></td>
                <?php elseif (isset($report['totals'][$k])): ?><td class="text-end"><?= number_format((float) $v, 0, ',', '.') ?></td>
                <?php else: ?><td><?= esc($v ?? '-') ?></td><?php endif ?>
            <?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
        <?php if ($report['totals']): ?>
            <tfoot class="table-light fw-bold"><tr><?php $first = true; foreach ($report['columns'] as $k => $label): ?>
                <td class="<?= isset($report['totals'][$k]) ? 'text-end' : '' ?>"><?php if (isset($report['totals'][$k])): ?><?= in_array($k, $report['money'], true) ? rupiah($report['totals'][$k]) : number_format($report['totals'][$k], 0, ',', '.') ?><?php elseif ($first): ?>TOTAL<?php endif ?></td>
            <?php $first = false; endforeach ?></tr></tfoot>
        <?php endif ?>
    </table>
    </div>
    <?php if (! empty($report['note'])): ?><div class="small text-muted mt-2"><?= esc($report['note']) ?></div><?php endif ?>
</div></div>
