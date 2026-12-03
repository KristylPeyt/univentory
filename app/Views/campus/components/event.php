<?php
$kind = ($event['request_type'] ?? strtolower($event['category'])) === 'activity' ? 'activity' : 'event';
$department = array_key_exists('audience_department', $event) ? ($event['audience_department'] ?? '') : ($event['department'] ?? '');
$registration = ! empty($registered) ? 'registered' : (! empty($registrationOpen) ? 'open' : 'unavailable');
?>
<article class="<?= empty($hero) ? 'event-card' : 'feature' ?>" data-event-card data-category="<?= esc($event['category'], 'attr') ?>"
  data-kind="<?= $kind ?>" data-department="<?= esc($department ?: ($event['department'] ?? ''), 'attr') ?>"
  data-date="<?= esc(substr($event['starts_at'], 0, 10), 'attr') ?>"
  data-registration="<?= $registration ?>"
  data-fee="<?= (float) $event['fee'] > 0 ? 'paid' : 'free' ?>" data-timing="<?= isset($now) && $event['starts_at'] <= $now ? 'ongoing' : 'upcoming' ?>">
  <?= view('campus/components/poster', ['event' => $event, 'role' => $role], ['saveData' => false]) ?>
  <div class="feature-copy">
    <?php if (! empty($directory) || ! empty($featured)): ?><span class="schedule-badge" data-kind="<?= $kind ?>"><?= ucfirst($kind) ?></span><?php endif ?>
    <?php if (! empty($directory)): ?><span class="schedule-badge"><?= $event['starts_at'] <= $now ? 'Ongoing' : 'Upcoming' ?></span><?php endif ?>
    <?php if ($event['category'] !== ''): ?><p class="eyebrow"><?= esc($event['category']) ?></p><?php endif ?>
    <h3><?= esc($event['title']) ?></h3>
    <?php if (empty($featured)): ?><p class="feature-description"><?= esc($event['description']) ?></p><?php endif ?>
    <?= view('campus/components/meta', ['event' => $event], ['saveData' => false]) ?>
    <?php if (! empty($directory)): ?>
      <?php if (! empty($event['ends_at'])): ?><p>Ends <?= esc(date('M j, g:i A', strtotime($event['ends_at']))) ?></p><?php endif ?>
      <p><?= esc($department ?: 'All departments') ?><?= ! empty($event['department']) && $event['department'] !== $department && $event['department'] !== 'All departments' ? ' · Hosted by ' . esc($event['department']) : '' ?></p>
      <?php if ($role === 'student'): ?>
        <p><?= ! empty($registered) ? 'Registered' : (! empty($registrationOpen) ? 'Registration open' : 'Registration unavailable') ?></p>
      <?php endif ?>
    <?php endif ?>
    <a class="button" href="<?= site_url($role . '/events/' . (int) $event['id']) ?>">View details</a>
  </div>
</article>
