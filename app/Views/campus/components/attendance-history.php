<?php
$submitted = array_flip((new \App\Models\EventFeedback())->submittedEventIds(session()->get('campus_account'), array_column($history, 'id')));
$historyIcon = static function (): void {
    ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M3 12a9 9 0 1 1 3 6.7M3 6v6h6m3-5v5l3 2"/>
    </svg><?php
};
?>
<section class="panel attendance-history" aria-labelledby="attendance-history-title" data-program-filter>
  <header class="history-heading">
    <span class="history-icon"><?php $historyIcon(); ?></span>
    <div>
      <h2 id="attendance-history-title">Attendance History</h2>
      <p>View the campus events and activities you have attended.</p>
    </div>
    <span class="schedule-attended"><?= count($history) ?> attended</span>
  </header>
  <?php if ($history === []): ?>
    <div class="calendar-empty history-empty">
      <span class="history-icon"><?php $historyIcon(); ?></span>
      <h3>No attendance history yet</h3>
      <p>Your attended campus events and activities will appear here after a successful check-in.</p>
      <a class="button" href="<?= esc(site_url($role === 'faculty' ? 'faculty/home' : $role), 'attr') ?>">Explore Events &amp; Activities</a>
    </div>
  <?php else: ?>
    <div class="schedule-filters">
      <label>Search <input type="search" data-search placeholder="Title, department, or venue"></label>
      <label>Category <select data-filter="kind"><option value="">All</option><option value="event">Events</option><option value="activity">Activities</option></select></label>
      <label>Check-in month <input type="month" data-filter="month"></label>
    </div>
    <div class="history-grid" role="region" aria-label="Attendance records" tabindex="0">
      <?php foreach ($history as $event): ?>
        <?php $kind = ($event['request_type'] ?? strtolower($event['category'])) === 'activity' ? 'activity' : 'event'; ?>
        <article class="schedule-item history-record" data-event-card data-kind="<?= $kind ?>" data-month="<?= esc(substr($event['checked_in_at'], 0, 7), 'attr') ?>">
          <div class="history-poster">
            <?= view('campus/components/poster', ['event' => $event, 'role' => $role, 'openPoster' => true], ['saveData' => false]) ?>
          </div>
          <div class="history-copy">
            <div><span class="schedule-badge" data-kind="<?= $kind ?>"><?= ucfirst($kind) ?></span> <span class="schedule-attended">Attended</span></div>
            <h3><?= esc($event['title']) ?></h3>
            <p><time datetime="<?= esc(str_replace(' ', 'T', $event['starts_at']), 'attr') ?>"><?= esc(date('M j, Y', strtotime($event['starts_at']))) ?></time><?php if ($event['venue'] !== ''): ?> &middot; <?= esc($event['venue']) ?><?php endif ?></p>
            <p><?= esc($event['department'] ?? 'All departments') ?></p>
            <p>Checked in <time datetime="<?= esc(str_replace(' ', 'T', $event['checked_in_at']), 'attr') ?>"><?= esc(date('M j, Y \a\t g:i A', strtotime($event['checked_in_at']))) ?></time></p>
            <div class="actions">
              <a class="button" href="<?= esc(site_url($role . '/events/' . (int) $event['id']), 'attr') ?>">View Event Details</a>
              <?php if (isset($submitted[$event['id']])): ?>
                <span class="schedule-attended">Feedback submitted</span>
              <?php elseif (($event['ends_at'] ?? $event['starts_at']) < $now): ?>
                <a class="button" href="<?= esc(site_url($role . '/feedback?event=' . (int) $event['id']), 'attr') ?>">Leave Feedback</a>
              <?php endif ?>
            </div>
          </div>
        </article>
      <?php endforeach ?>
    </div>
    <p data-filter-empty role="status" hidden>No attendance records match these filters.</p>
  <?php endif ?>
</section>
