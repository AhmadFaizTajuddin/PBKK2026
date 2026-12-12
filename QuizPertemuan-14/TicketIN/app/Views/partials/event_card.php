<?php
/** @var array $event */
$soldOut = $event['min_price'] !== null && (int) $event['available_qty'] <= 0;
$ts      = strtotime($event['event_date']);
$day     = explode(',', tanggal_singkat($event['event_date']))[0];
?>
<a class="ev-card" href="<?= site_url('events/' . esc($event['slug'], 'url')) ?>">
    <div class="ev-media" style="view-transition-name: poster-<?= (int) $event['id'] ?>">
        <?= view('partials/poster', ['event' => $event]) ?>
        <?php if ($soldOut): ?><span class="ev-flag">Habis terjual</span><?php endif ?>
    </div>
    <div class="perf" aria-hidden="true"></div>
    <div class="ev-stub">
        <div class="ev-when" aria-hidden="true">
            <span class="d num"><?= date('j', $ts) ?></span>
            <span class="m"><?= bulan_singkat($event['event_date']) ?></span>
            <span class="w"><?= $day ?> <?= jam($event['start_time']) ?></span>
        </div>
        <div class="ev-body">
            <span class="visually-hidden"><?= tanggal_singkat($event['event_date']) ?>, pukul <?= jam($event['start_time']) ?>.</span>
            <div class="ev-title"><?= esc($event['event_name']) ?></div>
            <div class="ev-place"><?= esc($event['venue']) ?><?= $event['city'] ? ', ' . esc($event['city']) : '' ?></div>
            <div class="ev-price num">
                <?php if ($event['min_price'] === null): ?><span class="text-muted">Tiket belum tersedia</span>
                <?php elseif ((float) $event['min_price'] == 0): ?><b>Gratis</b>
                <?php else: ?><span class="text-muted">Mulai</span> <b><?= rupiah($event['min_price']) ?></b><?php endif ?>
            </div>
        </div>
    </div>
</a>
