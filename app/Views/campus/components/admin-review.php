<?php
$conflict = false;
foreach ($bookings as $booking) {
    $conflict = $conflict || ($booking['start'] < $event['end'] && $booking['end'] > $event['start']);
}
?>
<dialog class="panel faculty-dialog venue-review-dialog" id="review-<?= esc($id, 'attr') ?>" aria-labelledby="review-heading-<?= esc($id, 'attr') ?>">
  <div class="faculty-toolbar vr-header">
    <div><span class="vr-eyebrow">ADMINISTRATION · VENUE MANAGEMENT</span><h2 id="review-heading-<?= esc($id, 'attr') ?>">Review Venue Request</h2><p>Review event details and confirm venue availability.</p></div>
    <button type="button" class="dialog-icon-close dialog-icon-close-light" data-close aria-label="Close dialog"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
  </div>
  <div class="vr-body">
    <section class="vr-overview">
      <span class="vr-eyebrow">EVENT OVERVIEW</span>
      <h3><?= esc($event['title']) ?></h3>
      <div class="vr-meta">
        <div><span>Venue</span><strong><?= esc($event['venue']) ?></strong></div>
        <div><span>Date</span><strong><?= esc($event['date']) ?></strong></div>
        <div><span>Time</span><strong><?= esc($event['start'] . '–' . $event['end']) ?></strong></div>
      </div>
      <p class="vr-description"><?= nl2br(esc($event['description'])) ?></p>
    </section>
    <dl class="faculty-row vr-metrics">
      <div><dt>Expected attendance</dt><dd><?= esc($event['headcount'] ?? 'Unspecified') ?></dd></div>
      <div><dt>Technology and equipment</dt><dd><?= esc(($event['equipment'] ?? '') ?: 'Unspecified') ?></dd></div>
      <?php if (($event['payment'] ?? '') === 'paid'): ?><div><dt>Payment required</dt><dd>₱<?= esc($event['amount']) ?></dd></div><?php endif ?>
    </dl>
    <section class="vr-bookings">
      <h3>Approved room bookings</h3>
      <?php if ($bookings === []): ?>
        <p class="vr-notice vr-clear">No approved bookings for this room on this date.</p>
      <?php else: ?>
        <ul class="vr-booking-list">
          <?php foreach ($bookings as $booking): ?>
            <?php $overlap = $booking['start'] < $event['end'] && $booking['end'] > $event['start']; ?>
            <li><div><strong><?= esc($booking['title']) ?></strong><span><?= esc($booking['start'] . '–' . $booking['end']) ?></span></div><span class="vr-booking-status <?= $overlap ? 'vr-overlap' : '' ?>"><?= $overlap ? 'Overlaps' : 'No overlap' ?></span></li>
          <?php endforeach ?>
        </ul>
        <?php if (!$conflict): ?><p class="vr-notice vr-clear">No scheduling overlaps detected.</p><?php endif ?>
      <?php endif ?>
      <?php if ($conflict): ?><p class="vr-notice vr-warning" role="status">This request overlaps an approved room booking. Change its room or time before approval.</p><?php endif ?>
    </section>
    <section class="venue-decisions" aria-labelledby="decision-<?= esc($id, 'attr') ?>">
      <h3 id="decision-<?= esc($id, 'attr') ?>">Make a decision</h3>
      <details class="venue-decision" name="decision-<?= esc($id, 'attr') ?>">
        <summary><strong>Approve request</strong><span>Confirm room availability and event eligibility.</span></summary>
        <form method="post" class="faculty-fields" action="<?= site_url('admin/workflow/review') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= esc($id, 'attr') ?>">
          <input type="hidden" name="decision" value="approved">
          <fieldset><legend>Approval checks</legend>
            <p><label><input type="checkbox" name="checks[]" value="room" required> I confirmed the room is available.</label></p>
            <p><label><input type="checkbox" name="checks[]" value="capacity" required> The room can accommodate the attendance and equipment.</label></p>
            <p><label><input type="checkbox" name="checks[]" value="students" required> The event is open to students.</label></p>
          </fieldset>
          <button type="submit" class="button primary vr-approve" <?= $conflict ? 'disabled' : '' ?>>Confirm approval</button>
        </form>
      </details>
      <details class="venue-decision venue-decision-decline" name="decision-<?= esc($id, 'attr') ?>">
        <summary><strong>Decline request</strong><span>Tell the requester what needs to change.</span></summary>
        <form method="post" class="faculty-fields" action="<?= site_url('admin/workflow/review') ?>" data-venue-decline>
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= esc($id, 'attr') ?>">
          <input type="hidden" name="decision" value="declined">
          <fieldset class="venue-decline-reasons"><legend>Common reasons</legend>
            <?php foreach (\App\Models\FacultyPreview::DECLINE_REASONS as $key => $reason): ?>
              <label><input type="checkbox" name="decline_reasons[]" value="<?= esc($key, 'attr') ?>"> <?= esc($reason) ?></label>
            <?php endforeach ?>
          </fieldset>
          <label>Written explanation <textarea name="decline_note" rows="4" maxlength="1000" placeholder="Example: The gym is booked. Please choose another date."></textarea></label>
          <p class="muted">Select a reason or write an explanation. The requester will see what you submit.</p>
          <p class="venue-decline-error" role="alert" hidden data-venue-decline-error>Select a reason or write an explanation before confirming.</p>
          <button type="submit" class="button venue-decline-submit">Confirm decline</button>
        </form>
      </details>
    </section>
    <footer class="vr-footer"><button type="button" class="button" data-close>Close review</button></footer>
  </div>
</dialog>
