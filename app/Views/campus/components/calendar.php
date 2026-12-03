<?php
$schedule = [];
if ($large) {
    foreach ($events as $event) {
        $schedule[substr($event['starts_at'], 0, 10)][] = [
            'title' => $event['title'],
            'time' => date('g:i A', strtotime($event['starts_at'])),
            'kind' => $event['kind'] ?? 'event',
        ];
    }
}
?>
<section class="calendar-panel panel<?= $large ? ' full-calendar' : '' ?>" data-calendar
  data-event-schedule="<?= esc(json_encode((object) $schedule, JSON_INVALID_UTF8_SUBSTITUTE), 'attr') ?>"
  data-today="<?= esc($today, 'attr') ?>" data-event-dates="<?= esc(json_encode(array_values(array_unique(array_map(static fn ($event) => substr($event['starts_at'], 0, 10), $events)))), 'attr') ?>" aria-label="Campus calendar">
  <div class="month-head">
    <button type="button" data-shift="-1" aria-label="Previous month">‹</button>
    <h2 data-month-label aria-live="polite"></h2>
    <button type="button" data-shift="1" aria-label="Next month">›</button>
  </div>
  <?php if ($large): ?><button type="button" class="button calendar-today" data-calendar-today>Today</button><?php endif ?>
  <div class="month-grid" data-month-grid></div>
  <noscript><p>Enable JavaScript to browse the calendar.</p></noscript>
</section>
