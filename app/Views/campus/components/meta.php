<div class="meta">
  <?php if (! empty($event['program_label'])): ?><span><?= esc($event['program_label']) ?></span><?php endif; ?>
  <time datetime="<?= esc(str_replace(' ', 'T', $event['starts_at']), 'attr') ?>"><?= esc(date('M j, Y · g:i A', strtotime($event['starts_at']))) ?></time>
  <?php if ($event['venue'] !== ''): ?><span><?= esc($event['venue']) ?></span><?php endif ?>
  <strong><?= (float) $event['fee'] === 0.0 ? 'Free' : '₱' . number_format((float) $event['fee'], 2) ?></strong>
</div>
