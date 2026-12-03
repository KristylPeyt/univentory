<?php
$labels = ['event' => 'Event', 'activity' => 'Activity', 'announcement' => 'Announcement'];
$entries = $featured = [];
foreach ($events as $event) {
    $event['kind'] = ($event['request_type'] ?? strtolower($event['category'])) === 'activity' ? 'activity' : 'event';
    $entries[] = $event;
    if ($event['featured'] && ($event['ends_at'] ?? $event['starts_at']) >= $now) $featured[] = $event;
}
foreach (array_merge($announcements, $eventPosts) as $announcement) {
    $entries[] = ['kind' => 'announcement', 'starts_at' => $announcement['published_at'],
        'title' => $announcement['title'], 'body' => $announcement['body'], 'photo' => $announcement['photo'] ?? ''];
}
usort($entries, static fn ($a, $b) => strcmp($a['starts_at'], $b['starts_at']));
$history = $role === 'admin' ? [] : (new \App\Models\StudentPasses())->history(session()->get('campus_account'), $events);
?>
<div class="calendar-page" data-calendar-page>
  <?= view('campus/components/schedule-heading', [], ['saveData' => false]) ?>
  <div class="calendar-layout">
    <div class="calendar-main">
      <section class="panel calendar-filters" aria-label="Calendar filters">
        <div class="actions">
          <?php foreach (['all' => 'All', 'event' => 'Events', 'activity' => 'Activities', 'announcement' => 'Announcements'] as $key => $label): ?>
            <button type="button" class="button" data-calendar-filter="<?= $key ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= esc($label) ?></button>
          <?php endforeach ?>
        </div>
        <div class="calendar-legend" aria-label="Category legend">
          <?php foreach ($labels as $key => $label): ?><span class="schedule-badge" data-kind="<?= $key ?>"><?= esc($label) ?></span><?php endforeach ?>
          <span data-calendar-count aria-live="polite"><?= count($entries) ?> entries</span>
        </div>
      </section>
      <?= view('campus/components/calendar', ['large' => true, 'today' => $today, 'events' => $entries], ['saveData' => false]) ?>
      <?php if ($role !== 'admin'): ?>
        <?= view('campus/components/attendance-history', compact('history', 'role', 'now'), ['saveData' => false]) ?>
      <?php endif ?>
    </div>
    <aside class="calendar-aside">
      <section class="panel calendar-featured">
        <h2>Featured Events &amp; Activities</h2>
        <p data-featured-empty<?= $featured ? ' hidden' : '' ?>>No featured events or activities match this filter.</p>
        <div class="calendar-sidebar-list" role="region" aria-label="Featured programs" tabindex="0" data-featured-list<?= $featured ? '' : ' hidden' ?>>
        <?php foreach ($featured as $event): ?>
          <div data-featured-kind="<?= $event['kind'] ?>">
            <?= view('campus/components/event', ['event' => $event, 'role' => $role, 'featured' => true], ['saveData' => false]) ?>
          </div>
        <?php endforeach ?>
        </div>
      </section>
      <section class="panel calendar-day" data-calendar-results>
        <h2>Daily Schedule</h2>
        <p data-selected-heading aria-live="polite">Select a date</p>
        <p class="calendar-empty" data-day-empty>No entries on this date.</p>
        <div class="calendar-sidebar-list" role="region" aria-label="Scheduled entries" tabindex="0" data-day-list hidden>
        <?php foreach ($entries as $entry): ?>
          <article class="schedule-item" data-day-event="<?= esc(substr($entry['starts_at'], 0, 10), 'attr') ?>" data-kind="<?= $entry['kind'] ?>" hidden>
            <div class="schedule-thumb">
              <?php if ($entry['kind'] !== 'announcement'): ?>
                <?= view('campus/components/poster', ['event' => $entry, 'role' => $role], ['saveData' => false]) ?>
              <?php elseif ($entry['photo'] !== ''): ?>
                <img src="<?= esc($entry['photo'], 'attr') ?>" alt="" loading="lazy">
              <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 9h5l9-4v14l-9-4H4zm3 6 2 5m12-10v4"/></svg>
              <?php endif ?>
            </div>
            <div class="schedule-copy">
            <span class="schedule-badge" data-kind="<?= $entry['kind'] ?>"><?= esc($labels[$entry['kind']]) ?></span>
            <?php if ($entry['kind'] === 'announcement'): ?>
              <details>
                <summary><?= esc($entry['title']) ?></summary>
                <p><?= nl2br(esc($entry['body'])) ?></p>

              </details>
              <p>Published <?= esc(date('M j, Y \a\t g:i A', strtotime($entry['starts_at']))) ?></p>
            <?php else: ?>

              <h3><a href="<?= site_url($role . '/events/' . (int) $entry['id']) ?>"><?= esc($entry['title']) ?></a></h3>
              <p><?= esc(date('g:i A', strtotime($entry['starts_at']))) ?><?php if (! empty($entry['ends_at'])): ?> to <?= esc(date('M j, g:i A', strtotime($entry['ends_at']))) ?><?php endif ?></p>
              <?php if (! empty($entry['venue'])): ?><p><?= esc($entry['venue']) ?></p><?php endif ?>
            <?php endif ?>
            </div>
          </article>
        <?php endforeach ?>
      </div>
      </section>
    </aside>
  </div>
</div>
