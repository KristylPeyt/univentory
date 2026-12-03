<div class="empty-state<?= empty($hero) ? '' : ' empty-hero' ?>">
  <span class="empty-icon" aria-hidden="true">▦</span>
  <strong><?= esc($heading) ?></strong>
  <?php if (! empty($message)): ?><p><?= esc($message) ?></p><?php endif ?>
</div>
