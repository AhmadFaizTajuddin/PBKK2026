<?php
/**
 * Poster acara, atau placeholder tipografis bila belum ada poster.
 * @var array $event
 * @var bool  $large
 */
$large ??= false;
?>
<?php if (! empty($event['poster'])): ?>
    <img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>" loading="lazy">
<?php else: ?>
    <div class="poster-type <?= $large ? 'lg' : '' ?>" style="background: <?= tone_for($event['category_name'] ?? $event['event_name']) ?>">
        <span class="cat"><?= esc($event['category_name'] ?? 'Acara') ?></span>
        <span class="name"><?= esc($event['event_name']) ?></span>
        <span class="when"><?= tanggal_singkat($event['event_date']) ?><?= ! empty($event['city']) ? ' · ' . esc($event['city']) : '' ?></span>
    </div>
<?php endif ?>
