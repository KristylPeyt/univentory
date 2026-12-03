<?php
use App\Models\PaymentReceipts;
use Config\CampusDepartments;

$receipts = new PaymentReceipts();
$account = session()->get('campus_account');
$request = service('request');
$param = static fn (string $key): string => is_string($request->getGet($key)) ? trim($request->getGet($key)) : '';
$event = ctype_digit($param('event')) ? $param('event') : '';
$department = CampusDepartments::selected($param('department'));
$statuses = array_diff_key(PaymentReceipts::LABELS, ['free' => true]);
$status = isset($statuses[$param('status')]) ? $param('status') : '';
$search = mb_substr($param('search'), 0, 120);
$rows = $receipts->queue($account, $event, $department, $status, $search);
?>
<section class="receipt-review" aria-label="Payment verification queue">
  <form class="faculty-fields receipt-filters" method="get" action="<?= site_url($role . '/manage') ?>">
    <input type="hidden" name="tab" value="payments">
    <header class="receipt-filter-heading">
      <h3><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 5h16l-6 7v6l-4 2v-8z"/></svg> Filter Payments</h3>
      <p>Find a registration and review its receipt before recording a decision.</p>
    </header>
    <label>Event or activity <select name="event"><option value="">All events</option>
      <?php foreach ($receipts->events($account) as $option): ?>
        <option value="<?= (int) $option['id'] ?>" <?= (string) $option['id'] === $event ? 'selected' : '' ?>><?= esc($option['title'] . ' / ' . date('M j, Y g:i A', strtotime($option['starts_at'])) . ' / ' . $option['venue'] . ' (#' . $option['id'] . ')') ?></option>
      <?php endforeach ?>
    </select></label>
    <label>Department <select name="department"><option value="">All departments</option>
      <?php foreach (CampusDepartments::NAMES as $option): ?>
        <option value="<?= esc($option, 'attr') ?>" <?= $option === $department ? 'selected' : '' ?>><?= esc($option) ?></option>
      <?php endforeach ?>
    </select></label>
    <label>Payment status <select name="status"><option value="">All statuses</option>
      <?php foreach ($statuses as $key => $label): ?>
        <option value="<?= esc($key, 'attr') ?>" <?= $key === $status ? 'selected' : '' ?>><?= esc($label) ?></option>
      <?php endforeach ?>
    </select></label>
    <label>Student name or school ID <input type="search" name="search" maxlength="120" value="<?= esc($search, 'attr') ?>"></label>
    <div class="actions receipt-filter-actions">
      <button class="button primary" type="submit">Apply filters</button>
      <a class="button" href="<?= esc(site_url($role . '/manage?tab=payments'), 'attr') ?>">Clear Filters</a>
    </div>
  </form>
  <?php if ($rows === []): ?>
    <p class="receipt-empty">No paid registrations match these filters.</p>
  <?php else: ?>
    <div class="analytics-table-wrap">
      <table class="analytics-table receipt-table">
        <caption>Paid registrations</caption>
        <thead><tr><th scope="col">Student</th><th scope="col">Event</th><th scope="col">Fee</th><th scope="col">Receipt submitted</th><th scope="col">Status</th><th scope="col">Receipt</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <th scope="row"><?= esc($row['full_name']) ?><small><?= esc($row['student_number'] . ' · ' . $row['department']) ?></small></th>
              <td><?= esc($row['title']) ?></td><td>₱<?= number_format((float) $row['fee_due'], 2) ?></td>
              <td><?= $row['receipt_submitted_at'] ? esc(date('M j, Y g:i A', strtotime($row['receipt_submitted_at']))) : '—' ?></td>
              <td><span class="receipt-status is-<?= esc($row['receipt_status'], 'attr') ?>"><?= esc($statuses[$row['receipt_status']]) ?></span></td>
              <td><?php if ($row['receipt_path']): ?>
                <button type="button" class="button" data-open="receipt-<?= (int) $row['id'] ?>" aria-haspopup="dialog">View receipt</button>
              <?php else: ?>—<?php endif ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php foreach ($rows as $row): ?>
      <?php if (! $row['receipt_path']) continue; ?>
      <?php $id = (int) $row['id']; $url = site_url($role . '/payments/' . $id . '/receipt'); ?>
      <dialog class="panel faculty-dialog receipt-dialog" id="receipt-<?= $id ?>" aria-labelledby="receipt-title-<?= $id ?>">
        <div class="faculty-toolbar">
          <h2 id="receipt-title-<?= $id ?>">Review payment receipt</h2>
          <button type="button" class="dialog-icon-close dialog-icon-close-light" data-close aria-label="Close dialog"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </div>
        <p><strong><?= esc($row['full_name']) ?></strong> · <?= esc($row['student_number'] . ' · ' . $row['department']) ?></p>
        <p><?= esc($row['title']) ?> · ₱<?= number_format((float) $row['fee_due'], 2) ?> · <?= esc($statuses[$row['receipt_status']]) ?></p>
        <a class="button" href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener"><?= str_ends_with($row['receipt_path'], '.pdf') ? 'Download PDF receipt' : 'Open receipt image' ?></a>
        <?php if (! str_ends_with($row['receipt_path'], '.pdf')): ?>
          <img class="receipt-preview" data-receipt-src="<?= esc($url, 'attr') ?>" alt="Submitted payment receipt">
        <?php endif ?>
        <?php if ($row['payment_rejection_reason']): ?><p class="receipt-error"><?= esc($row['payment_rejection_reason']) ?></p><?php endif ?>
        <?php if ($row['receipt_status'] === 'pending'): ?>
          <form class="faculty-fields receipt-decision" method="post" action="<?= site_url($role . '/payments/' . $id . '/review') ?>" data-receipt-decision>
            <?= csrf_field() ?>
            <input type="hidden" name="version" value="<?= hash('sha256', $row['receipt_path']) ?>">
            <label>Rejection reason <textarea name="reason" rows="3" maxlength="1000"></textarea></label>
            <div class="actions">
              <button class="button primary" name="decision" value="verified">Approve payment</button>
              <button class="button" name="decision" value="rejected">Reject payment</button>
            </div>
          </form>
        <?php endif ?>
      </dialog>
    <?php endforeach ?>
  <?php endif ?>
</section>
