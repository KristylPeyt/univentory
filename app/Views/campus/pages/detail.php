<?php
$eventId = (int) $event['id'];
$paid = (float) $event['fee'] > 0;
$ended = ($event['ends_at'] ?? $event['starts_at']) < date('Y-m-d H:i:s');
$existingPass = null;
?>
<div class="event-detail-page">
  <header class="ed-heading">
    <span>DISCOVER · CONNECT · PARTICIPATE</span>
    <h1>Event Details</h1>
    <p>Explore event information and manage your participation.</p>
  </header>
  <article class="detail ed-card<?= $paid ? ' paid-detail' : '' ?>">
    <div class="ed-poster">
      <?= view('campus/components/poster', ['event' => $event, 'role' => $role, 'openPoster' => true], ['saveData' => false]) ?>
    </div>
    <div class="detail-copy ed-copy">
      <div class="ed-kicker"><span>UNIVERSITY EVENT</span><span class="ed-status"><?= $ended ? 'Event ended' : 'Upcoming / ongoing' ?></span></div>
      <h2><?= esc($event['title']) ?></h2>
      <p class="ed-description"><?= nl2br(esc($event['description'])) ?></p>
      <section class="ed-meta" aria-label="Event information">
        <h3>Event information</h3>
        <?= view('campus/components/meta', ['event' => $event], ['saveData' => false]) ?>
        <p>Organizer: <?= esc($event['organizer'] ?? 'University') ?><br>Department: <?= esc($event['department'] ?? 'All departments') ?></p>
        <div class="ed-fee"><span>Registration fee</span><strong><?= $paid ? '₱' . number_format((float) $event['fee'], 2) : 'Free' ?></strong></div>
      </section>
      <div class="ed-actions">
        <?php if ($role === 'student'): ?>
          <?php if ($message = session()->getFlashdata('board_message')): ?><p class="ed-note" role="status"><?= esc($message) ?></p><?php endif ?>
          <?php if ($error = session()->getFlashdata('board_error')): ?><p class="ed-alert" role="alert"><?= esc($error) ?></p><?php endif ?>
          <?php $existingPass = (new \App\Models\StudentPasses())->pass((int) session()->get('campus_account')['id'], $eventId); ?>
          <?php if ($existingPass !== null): ?>
            <span class="ed-status">Registered</span>
            <a class="button primary" href="<?= site_url('student/pass/' . $eventId) ?>">View check-in QR</a>
          <?php elseif (!\App\Models\StudentPasses::configured()): ?>
            <p class="ed-note">QR registration is awaiting configuration.</p>
          <?php elseif (!$ended): ?>
            <form method="post" action="<?= site_url('student/events/' . $eventId . '/register') ?>" data-register-event="<?= esc($event['title'], 'attr') ?>">
              <p>Register before presenting your personal QR code at check-in.</p>
              <?= csrf_field() ?><button type="submit" class="button primary">Register for <?= ($event['request_type'] ?? '') === 'activity' ? 'Activity' : 'Event' ?></button>
            </form>
          <?php else: ?><p class="ed-note">Registration is closed.</p><?php endif ?>
          <?php if ($ended): ?>
            <a class="button" href="<?= site_url('student/feedback?event=' . $eventId) ?>">Leave event feedback</a>
          <?php endif ?>
        <?php else: ?>
          <?php
          $staffEvents = (new \App\Models\EventWorkflow())->requests(session()->get('campus_account'));
          $workflowKey = array_search($eventId, array_map(static fn ($request) => (int) $request['database_id'], $staffEvents), true);
          ?>
          <?php if ($role === 'admin' || $workflowKey !== false): ?>
            <a class="button primary" href="<?= site_url($role . '/manage?tab=analytics&event=' . $eventId) ?>">View event analytics</a>
            <?php if ($role === 'faculty'): ?>
              <a class="button" href="<?= esc(site_url('faculty/manage?tab=attendance&event=' . $workflowKey), 'attr') ?>">Open attendance</a>
            <?php endif ?>
          <?php endif ?>
          <?php if ($ended && ($role === 'admin' || $workflowKey !== false)): ?>
            <a class="button" href="<?= site_url($role . '/feedback?mode=review&event=' . $eventId) ?>">Review event feedback</a>
          <?php endif ?>
          <?php if ($ended && $role === 'faculty'): ?>
            <a class="button" href="<?= site_url('faculty/feedback?event=' . $eventId) ?>">Leave event feedback</a>
          <?php endif ?>
        <?php endif ?>
        <?php if ($ended && $role !== 'admin'): ?>
          <a class="button ed-report" href="<?= esc(site_url($role . '/feedback?mode=report&event=' . $eventId), 'attr') ?>">Report an event issue</a>
        <?php endif ?>
      </div>
    </div>
    <?php if ($role === 'student' && $paid): ?>
      <aside class="payment-panel ed-payment" id="event-payment">
        <header class="ed-payment-heading"><span>PAYMENT INFORMATION</span><h2>Event payment</h2><p>Review the amount and payment instructions.</p></header>
        <div class="ed-amount"><span>Amount due</span><strong>₱<?= number_format((float) ($existingPass['fee_due'] ?? $event['fee']), 2) ?></strong></div>
        <?php if (!empty($event['payment_deadline'])): ?>
          <p class="ed-note">Payment due <time datetime="<?= esc($event['payment_deadline'], 'attr') ?>"><?= esc(date('M j, Y', strtotime($event['payment_deadline']))) ?></time></p>
        <?php endif ?>
        <?php $method = \App\Models\FacultyPreview::PAYMENT_METHODS[$event['payment_qr_method'] ?? ''] ?? null; ?>
        <?php if ($method !== null && $existingPass !== null): ?>
          <div class="ed-payment-qr"><strong><?= esc($method) ?></strong><img class="payment-qr-image" src="<?= site_url('student/events/' . $eventId . '/payment-qr') ?>" alt="<?= esc($method . ' payment QR code', 'attr') ?>"></div>
        <?php elseif ($method !== null): ?>
          <p class="ed-note">Register for this event to view the <?= esc($method) ?> payment QR.</p>
        <?php else: ?><p class="ed-note">Payment instructions are unavailable.</p><?php endif ?>
        <?= view('campus/components/payment-upload', ['eventId' => $eventId], ['saveData' => false]) ?>
      </aside>
    <?php endif ?>
  </article>
  <footer class="ed-footer"><strong>UniVentory</strong> · University Event Management System</footer>
</div>
