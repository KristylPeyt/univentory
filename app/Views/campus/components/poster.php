<?php
$url = $event['image_url'] ?? '';
$url = ! empty($event['has_poster']) ? site_url($role . '/events/' . (int) $event['id'] . '/poster')
    : (filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : '');
?>
<?php if ($url !== ''): ?>
  <?php if (! empty($openPoster)): ?><a class="schedule-poster-link" href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener" aria-label="<?= esc('View full poster for ' . $event['title'], 'attr') ?>"><?php endif ?>
  <img class="poster<?= ! empty($event['has_poster']) ? ' poster-upload' : '' ?>" src="<?= esc($url, 'attr') ?>" alt="<?= esc('Poster for ' . $event['title'], 'attr') ?>" loading="lazy">
  <?php if (! empty($openPoster)): ?></a><?php endif ?>
<?php else: ?>
  <div class="poster poster-fallback" aria-hidden="true">▦</div>
<?php endif ?>
