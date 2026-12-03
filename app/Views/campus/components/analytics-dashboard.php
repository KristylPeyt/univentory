<?php
$report = (new \App\Models\EventAnalytics())->report(session()->get('campus_account'), service('request')->getGet('event'));
$snapshot = site_url($role . '/analytics/snapshot');
if ($report['selected'] !== '') {
    $snapshot .= '?' . http_build_query(['event' => $report['selected']]);
}
?>
<script src="<?= base_url('assets/analytics.js') ?>" defer></script>
<div class="analytics-dashboard" data-analytics-url="<?= esc($snapshot, 'attr') ?>">
  <form method="get" action="<?= site_url($role . '/manage') ?>" class="faculty-picker analytics-filter-toolbar">
    <input type="hidden" name="tab" value="analytics">
    <label>Event or activity
      <select name="event">
        <option value="">All approved events and activities</option>
        <?php foreach ($report['events'] as $event): ?>
          <option value="<?= (int) $event['id'] ?>" <?= (string) $event['id'] === $report['selected'] ? 'selected' : '' ?>><?= esc($event['title'] . ' · ' . date('M j, Y', strtotime($event['starts_at']))) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <button class="button primary">Show analytics</button>
  </form>
  <div class="analytics-sync">
    <span class="muted">Last synced <time data-analytics-updated><?= esc(date('g:i:s A')) ?></time></span>
    <button class="button" type="button" data-analytics-refresh hidden>Refresh now</button>
    <p class="muted" role="status" data-analytics-status></p>
  </div>
  <div data-analytics-results>
    <?= view('campus/components/analytics-results', compact('report', 'role'), ['saveData' => false]) ?>
  </div>
</div>
