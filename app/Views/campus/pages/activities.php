<?php
$upcomingEvents = array_values(array_filter($events, static fn ($event) => ($event['ends_at'] ?? $event['starts_at']) >= $now));
$previousEvents = array_reverse(array_values(array_filter($events, static fn ($event) => ($event['ends_at'] ?? $event['starts_at']) < $now)));
?>
<div class="campus-activities-page">
  <header class="activities-hero">
    <div><span class="activities-eyebrow">DISCOVER · PARTICIPATE · CONNECT</span><h1>Campus Activities</h1><p>Explore upcoming events and revisit previous campus activities.</p></div>
    <svg class="activities-hero-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h2m4 0h2m-8 3h2m4 0h2"/></svg>
  </header>
  <section class="activities-totals" aria-label="Activity totals">
    <?php foreach (['Upcoming events' => count($upcomingEvents), 'Previous events' => count($previousEvents), 'Announcements' => count($announcements)] as $label => $total): ?>
      <div class="activities-total"><span><?= esc($label) ?></span><strong><?= $total ?></strong></div>
    <?php endforeach ?>
  </section>
  <div class="activities-layout">
    <div class="activities activities-main">
      <?php foreach (['Upcoming events' => $upcomingEvents, 'Previous events' => $previousEvents] as $heading => $items): ?>
        <section class="panel activity-group">
          <header class="activity-group-heading"><div><span class="activities-eyebrow"><?= $heading === 'Upcoming events' ? 'WHAT’S NEXT' : 'LOOKING BACK' ?></span><h2><?= esc($heading) ?></h2></div><span class="activity-count"><?= count($items) ?></span></header>
          <?= view('campus/components/events', ['items' => $items, 'role' => $role, 'empty' => $heading === 'Upcoming events' ? 'No upcoming events yet' : 'No previous events yet'], ['saveData' => false]) ?>
        </section>
      <?php endforeach ?>
    </div>
    <aside class="activities-aside" aria-label="Campus announcements">
      <?= view('campus/components/announcements', ['announcements' => $announcements], ['saveData' => false]) ?>
    </aside>
  </div>
  <footer class="activities-footer">UniVentory · University Event Management System</footer>
</div>
