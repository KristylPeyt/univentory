<?php
$total = $report['total'];
$rate = static fn (array $stats): int => $stats['registered'] > 0
    ? (int) round(100 * $stats['registered_present'] / $stats['registered']) : 0;
$average = static fn (array $stats): string => $stats['feedback_count'] > 0
    ? number_format($stats['rating_total'] / $stats['feedback_count'], 1) . ' / 5' : '—';
?>
<?php if ($report['unavailable']): ?>
  <p class="faculty-row">This event is unavailable. Choose another event or activity to view its analytics.</p>
<?php elseif ($report['visible'] === []): ?>
  <p class="faculty-row">No approved events or activities to report on yet.</p>
<?php else: ?>
  <?php if ($report['selected'] !== ''): ?>
    <h3 class="analytics-event-heading"><?= esc($report['visible'][$report['selected']]['title']) ?></h3>
  <?php endif ?>
  <dl class="analytics-metrics">
    <div><dt>Events and activities</dt><dd><?= number_format(count($report['visible'])) ?></dd></div>
    <div><dt>Registrations</dt><dd><?= number_format($total['registered']) ?></dd></div>
    <div><dt>Recorded check-ins</dt><dd><?= number_format($total['checked_in']) ?></dd></div>
    <div><dt>Registered attendance</dt><dd><?= $total['registered'] > 0 ? $rate($total) . '%' : '—' ?></dd>
      <?php if ($total['registered'] > 0): ?>
        <progress aria-label="Registered attendance" value="<?= $rate($total) ?>" max="100"><?= $rate($total) ?>%</progress>
      <?php endif ?>
      <small><?= number_format($total['registered_present']) ?> of <?= number_format($total['registered']) ?> checked in</small>
    </div>
    <div><dt>Paid-event registrations</dt><dd><?= number_format($total['paid']) ?></dd></div>
    <div><dt>Verified payments</dt><dd><?= number_format($total['verified']) ?></dd></div>
    <div><dt>Verified revenue</dt><dd>₱<?= number_format($total['verified_amount'], 2) ?></dd></div>
    <div><dt>Pending receipt verification</dt><dd><?= number_format($total['pending']) ?></dd></div>
    <div><dt>Unpaid registrations</dt><dd><?= number_format($total['unpaid']) ?></dd></div>
    <div><dt>Rejected receipts</dt><dd><?= number_format($total['rejected']) ?></dd></div>
    <div><dt>Outstanding payments</dt><dd>₱<?= number_format($total['pending_amount'], 2) ?></dd></div>
    <div><dt>Average feedback rating</dt><dd><?= esc($average($total)) ?></dd><small><?= number_format($total['feedback_count']) ?> <?= $total['feedback_count'] === 1 ? 'response' : 'responses' ?></small></div>
  </dl>

  <?php if ($report['selected'] === ''): ?>
    <div class="analytics-table-wrap">
      <table class="analytics-table">
        <caption>Event and activity breakdown</caption>
        <thead><tr><th scope="col">Event or activity</th><th scope="col">Registered</th><th scope="col">Checked in</th><th scope="col">Attendance rate</th><th scope="col">Pending verification</th><th scope="col">Feedback rating</th></tr></thead>
        <tbody>
          <?php foreach ($report['visible'] as $event): ?>
            <?php $stats = $event['stats']; ?>
            <tr>
              <th scope="row">
                <a href="<?= esc(site_url($role . '/manage?tab=analytics&event=' . (int) $event['id']), 'attr') ?>"><?= esc($event['title']) ?></a>
                <small><?= esc(date('M j, Y', strtotime($event['starts_at']))) ?></small>
              </th>
              <td><?= number_format($stats['registered']) ?></td><td><?= number_format($stats['checked_in']) ?></td>
              <td><?= $stats['registered'] > 0 ? $rate($stats) . '%' : '—' ?></td>
              <td><?= number_format($stats['pending']) ?></td><td><?= esc($average($stats)) ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php elseif ($report['roster'] === []): ?>
    <p class="faculty-row">No student registrations yet.</p>
  <?php else: ?>
    <div class="analytics-table-wrap">
      <table class="analytics-table">
        <caption>Attendance by department</caption>
        <thead><tr><th scope="col">Department</th><th scope="col">Registered</th><th scope="col">Checked in</th><th scope="col">Attendance rate</th></tr></thead>
        <tbody>
          <?php foreach ($report['departments'] as $name => $counts): ?>
            <?php $percent = $counts['registered'] > 0 ? (int) round(100 * $counts['present'] / $counts['registered']) : 0; ?>
            <tr>
              <th scope="row"><?= esc($name) ?></th><td><?= number_format($counts['registered']) ?></td><td><?= number_format($counts['present']) ?></td>
              <td><span class="analytics-rate"><progress aria-label="<?= esc('Attendance rate for ' . $name, 'attr') ?>" max="100" value="<?= $percent ?>"></progress><?= $percent ?>%</span></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <div class="analytics-table-wrap">
      <table class="analytics-table">
        <caption>Student registrations</caption>
        <thead><tr><th scope="col">Student</th><th scope="col">Department</th><th scope="col">Payment status</th><th scope="col">Check-in time</th></tr></thead>
        <tbody>
          <?php foreach ($report['roster'] as $row): ?>
            <tr>
              <th scope="row"><?= esc($row['full_name']) ?></th>
              <td><?= esc(trim($row['department'] ?? '') ?: '—') ?></td>
              <td><?= esc(\App\Models\PaymentReceipts::LABELS[$row['payment_status']]) ?></td>
              <td><?= $row['checked_in_at'] === null ? 'Not checked in' : esc(date('M j, g:i A', strtotime($row['checked_in_at']))) ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php endif ?>
<?php endif ?>
