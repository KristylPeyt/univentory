<?php
use App\Models\FacultyPreview;

$tab = FacultyPreview::tab(service('request')->getGet('tab'));
$state = (new FacultyPreview(session()))->state();
$requests = $state['requests'];
$totalRequests = count($requests);
$department = \Config\CampusDepartments::selected(service('request')->getGet('department'));
$approved = array_filter($requests, static fn ($event) => $event['status'] === 'approved');
$pending = array_filter($requests, static fn ($event) => $event['status'] === 'pending');
$activePosts = $tab === 'posts'
    ? (new \App\Models\EventPosts())->posts((int) session()->get('campus_account')['id'])
        + array_filter($state['posts'], static fn ($post) => $post['status'] === 'published')
    : [];
$eventParam = service('request')->getGet('event');
$selected = is_string($eventParam) && isset($approved[$eventParam]) ? $eventParam : null;
$empty = static fn (string $heading) => view('campus/components/empty', ['heading' => $heading], ['saveData' => false]);
$dialog = static fn (array $data) => view('campus/components/faculty-form', $data + [
    'tab' => $tab, 'id' => '', 'fields' => [], 'options' => [], 'action' => '',
], ['saveData' => false]);
$requestFields = require __DIR__ . '/../components/request-fields.php';
?>
<link rel="stylesheet" href="<?= base_url('assets/faculty.css') ?>">
<?php if ($tab === 'attendance'): ?><script src="<?= base_url('assets/jsQR.js') ?>" defer></script><?php endif ?>
<script src="<?= base_url('assets/faculty.js') ?>" defer></script>
<header class="faculty-page-heading">
  <div>
    <span class="eyebrow">Faculty workspace</span>
    <h1 class="faculty-title">Faculty Management</h1>
    <p class="muted">Manage venue requests, share campus event updates, and monitor student participation in one place.</p>
  </div>
  <button type="button" class="button faculty-guide-button" data-open="faculty-guide">System guide</button>
</header>
<nav class="faculty-tabs" aria-label="Faculty management">
  <?php foreach (array_diff_key(FacultyPreview::TABS, ['notifications' => true]) as $key => $label): ?>
    <a class="button<?= $tab === $key ? ' primary' : '' ?>" href="<?= site_url('faculty/manage?tab=' . $key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
  <?php endforeach ?>
</nav>
<?php if ($message = session()->getFlashdata('faculty_message')): ?><p class="faculty-note" role="status"><?= esc($message) ?></p><?php endif ?>
<?php if ($error = session()->getFlashdata('faculty_error')): ?><p class="faculty-note" role="alert"><?= esc($error) ?></p><?php endif ?>
<div class="faculty-management-grid<?= $tab === 'analytics' ? ' analytics-management' : '' ?>">
  <section class="panel faculty-panel" aria-labelledby="faculty-section">
    <div class="faculty-toolbar">
      <div>
        <h2 id="faculty-section"><?= esc(FacultyPreview::TABS[$tab]) ?></h2>
        <p class="muted"><?= esc(match ($tab) {
            'requests' => 'Request a venue and follow its approval status.',
            'posts' => 'Publish announcements and photos for approved events.',
            'attendance' => 'Select an approved event to check in attendees.',
            'analytics' => 'Track registrations, attendance, pending payments, and feedback for your events.',
            'payments' => 'Review submitted receipts for events you manage.',
            'notifications' => 'Set when reminders should appear.',
            'profile' => 'Keep your staff details up to date.',
        }) ?></p>
      </div>
      <?php if ($tab === 'requests'): ?><button class="button primary" data-open="request-new">Request a venue</button><?php endif ?>
      <?php if ($tab === 'posts' && $approved !== []): ?><button class="button primary" data-open="post-new">New event post</button><?php endif ?>
      <?php if ($tab === 'profile'): ?><button type="button" class="button primary" data-open="profile-editor">Edit faculty profile</button><?php endif ?>
    </div>
    <?php if ($tab === 'requests'): ?>
      <?= view('campus/components/department-filter', compact('department', 'tab') + ['role' => 'faculty'], ['saveData' => false]) ?>
      <?php if ($department !== ''): ?>
        <?php $requests = array_filter($requests, static fn ($event) => \Config\CampusDepartments::matches($event['department'], $department)); ?>
      <?php endif ?>
      <?= $dialog(['dialogId' => 'request-new', 'heading' => 'Request a venue', 'action' => 'request', 'fields' => $requestFields(), 'submit' => 'Submit request']) ?>
      <?php if ($requests === []): ?><?= $empty('No venue requests yet') ?><?php endif ?>
      <?php foreach (array_reverse($requests, true) as $id => $event): ?>
        <article class="faculty-row" id="venue-request-<?= esc($id, 'attr') ?>">
          <div class="faculty-toolbar"><h3><?= esc($event['title']) ?></h3><span class="faculty-status" data-status="<?= esc($event['status'], 'attr') ?>"><?= esc(ucfirst($event['status'])) ?></span></div>
          <p class="muted"><?= esc(implode(' · ', array_filter([FacultyPreview::REQUEST_TYPES[$event['request_type'] ?? ''] ?? '', $event['date'], $event['venue']]))) ?></p>
          <p><?= nl2br(esc($event['description'])) ?></p>
          <?php if ($event['status'] === 'declined' && ! empty($event['review_note'])): ?>
            <div class="venue-decline-callout">
              <strong>Why this request was declined</strong>
              <p><?= nl2br(esc($event['review_note'])) ?></p>
            </div>
          <?php endif ?>
          <?php if (isset($event['payment'])): ?><p class="muted"><?= $event['payment'] === 'paid' ? 'Payment required · ₱' . esc(number_format((float) $event['amount'], 2)) : 'No payment required' ?></p><?php endif ?>
          <div class="actions">
            <?php if (in_array($event['status'], ['pending', 'declined'], true)): ?>
              <button class="button" data-open="request-<?= esc($id, 'attr') ?>">Edit and resubmit</button>
              <?= $dialog(['dialogId' => 'request-' . $id, 'heading' => 'Edit and resubmit request', 'action' => 'request', 'id' => $id, 'fields' => $requestFields($event), 'hasPoster' => $event['has_poster'], 'submit' => 'Resubmit request']) ?>
            <?php endif ?>
            <?php if ($event['status'] === 'approved'): ?>
              <button type="button" class="button" data-open="poster-<?= esc($id, 'attr') ?>"><?= $event['has_poster'] ? 'Edit poster' : 'Add poster' ?></button>
              <?= $dialog(['dialogId' => 'poster-' . $id, 'heading' => 'Event poster', 'action' => 'poster', 'id' => $id, 'hasPoster' => $event['has_poster'], 'submit' => 'Save poster']) ?>
              <button class="button" data-open="post-<?= esc($id, 'attr') ?>">New event post</button>
              <?= $dialog(['dialogId' => 'post-' . $id, 'heading' => 'New event post', 'action' => 'publish', 'id' => $id, 'fields' => [
                  ['title', 'Title', 'text', 200, true, ''], ['body', 'Update', 'textarea', 4000, true, ''], ['photo', 'Photo URL (optional)', 'url', 2048, false, ''],
              ], 'submit' => 'Submit for review']) ?>
            <?php endif ?>
            <?php if (in_array($event['status'], ['pending', 'approved'], true)): ?>
              <button class="button faculty-danger-action" data-open="cancel-<?= esc($id, 'attr') ?>">Cancel event</button>
              <?= $dialog(['dialogId' => 'cancel-' . $id, 'heading' => 'Cancel ' . $event['title'] . '?', 'action' => 'cancel', 'id' => $id, 'submit' => 'Confirm cancellation']) ?>
            <?php endif ?>
          </div>
        </article>
      <?php endforeach ?>
    <?php elseif ($tab === 'posts'): ?>
      <?php if ($approved !== []): ?>
        <?= $dialog(['dialogId' => 'post-new', 'heading' => 'New event post', 'action' => 'publish', 'options' => $approved, 'fields' => [
            ['title', 'Title', 'text', 200, true, ''], ['body', 'Update', 'textarea', 4000, true, ''], ['photo', 'Photo URL (optional)', 'url', 2048, false, ''],
        ], 'submit' => 'Submit for review']) ?>
      <?php endif ?>
      <?php if ($activePosts === []): ?><?= $empty($approved === [] ? 'Posts become available after a venue request is approved' : 'No event posts yet') ?><?php endif ?>
      <?php foreach (array_reverse($activePosts, true) as $id => $post): ?>
        <article class="faculty-row">
          <div class="faculty-toolbar"><h3><?= esc($post['title']) ?></h3><span class="faculty-status" data-status="<?= esc($post['status'], 'attr') ?>"><?= esc($post['status'] === 'pending' ? 'Pending review' : ucfirst($post['status'])) ?></span></div>
          <p class="muted"><?= esc($post['event_title'] ?? $requests[$post['event']]['title'] ?? '') ?></p>
          <p><?= nl2br(esc($post['body'])) ?></p>
          <?php if ($post['photo'] !== ''): ?><img class="faculty-photo" src="<?= esc($post['photo'], 'attr') ?>" alt="Event photo" loading="lazy" referrerpolicy="no-referrer"><?php endif ?>
          <button class="button faculty-danger-action" data-open="withdraw-<?= esc($id, 'attr') ?>">Withdraw post</button>
          <?= $dialog(['dialogId' => 'withdraw-' . $id, 'heading' => 'Withdraw this post?', 'action' => 'withdraw', 'id' => $id, 'submit' => 'Confirm withdrawal']) ?>
        </article>
      <?php endforeach ?>
    <?php elseif ($tab === 'attendance'): ?>
      <?php if ($approved === []): ?>
        <?= $empty('No approved events or activities to check in') ?>
      <?php else: ?>
        <form class="faculty-picker" method="get" action="<?= site_url('faculty/manage') ?>" data-attendance-picker>
          <input type="hidden" name="tab" value="attendance">
          <label>Event or activity <select name="event" required>
            <option value="">Choose an approved event or activity</option>
            <?php foreach ($approved as $id => $event): ?><option value="<?= esc($id, 'attr') ?>" <?= $id === $selected ? 'selected' : '' ?>><?= esc($event['title'] . ' · ' . $event['date']) ?></option><?php endforeach ?>
          </select></label>
          <button class="button primary">Show attendance</button>
        </form>
        <?php if ($selected !== null): ?>
          <?php $currentEvent = $approved[$selected]; ?>
          <?php
          $passes = new \App\Models\StudentPasses();
          $roster = $passes->registrations((int) $currentEvent['database_id']);
          $registered = count($roster);
          $present = count(array_filter($roster, static fn ($row) => $row['attendance_id'] !== null));
          ?>
          <div class="attendance-overview">
          <section class="faculty-row attendance-card" aria-labelledby="attendance-scanner-title">
            <span class="faculty-status" data-status="approved"><?= esc(ucfirst($currentEvent['request_type'])) ?> · Approved</span>
            <h3 id="attendance-scanner-title"><?= esc($currentEvent['title']) ?></h3>
            <dl class="attendance-event-details">
              <div><dt>Date</dt><dd><?= esc(date('M j, Y', strtotime($currentEvent['date']))) ?></dd></div>
              <div><dt>Time</dt><dd><?= esc(date('g:i A', strtotime($currentEvent['start'])) . '–' . date('g:i A', strtotime($currentEvent['end']))) ?></dd></div>
              <div><dt>Venue</dt><dd><?= esc($currentEvent['venue']) ?></dd></div>
            </dl>
            <div class="attendance-scan-action">
              <p>Scan the personal QR of a student registered for this event.</p>
              <a class="button primary" href="<?= esc(site_url('faculty/scanner') . '?' . http_build_query(['event' => $selected]), 'attr') ?>">Scan QR</a>
            </div>
          </section>
          <dl class="analytics-metrics">
            <div><dt>Registered students</dt><dd><?= $registered ?></dd></div>
            <div><dt>Students checked in</dt><dd><?= $present ?></dd></div>
            <div><dt>Awaiting check-in</dt><dd><?= $registered - $present ?></dd></div>
            <div><dt>Attendance rate</dt><dd><?= $registered ? round($present * 100 / $registered) . '%' : '—' ?></dd></div>
          </dl>
          <section class="faculty-row attendance-card">
          <h3>Registered Participants</h3>
          <?php if ($roster): ?>
            <div class="analytics-table-wrap"><table class="analytics-table" aria-label="Registered participants and their check-in status">
              <thead><tr><th scope="col">Student</th><th scope="col">Attendance</th></tr></thead>
              <tbody><?php foreach ($roster as $row): ?><tr>
                <th scope="row"><?= esc($row['full_name']) ?></th><td><span class="faculty-status" data-status="<?= $row['attendance_id'] ? 'approved' : 'pending' ?>"><?= $row['attendance_id'] ? 'Checked in' : 'Awaiting check-in' ?></span></td>
              </tr><?php endforeach ?></tbody>
            </table></div>
          <?php else: ?><p class="muted">No students have registered for this event yet.</p><?php endif ?>
          </section>
          <?php $checkins = (new \App\Models\StudentPasses())->attendance((int) $currentEvent['database_id']); ?>
          <?php $facultyCheckins = (new \App\Models\StudentPasses())->facultyAttendance((int) $currentEvent['database_id']); ?>
          <section class="faculty-row attendance-card">
          <h3>Recorded Attendance (<?= count($checkins) + count($facultyCheckins) ?>)</h3>
          <?php if ($checkins === [] && $facultyCheckins === []): ?><?= $empty('No attendees have checked in for this event') ?><?php endif ?>
          <?php if ($checkins || $facultyCheckins): ?>
            <ul class="attendance-records" tabindex="0" aria-label="Recorded check-ins">
              <?php foreach ($checkins as $checkin): ?>
                <li><strong><?= esc($checkin['code']) ?></strong><time datetime="<?= esc(str_replace(' ', 'T', $checkin['time']), 'attr') ?>"><?= esc(date('M j, Y · g:i A', strtotime($checkin['time']))) ?></time></li>
              <?php endforeach ?>
              <?php foreach ($facultyCheckins as $checkin): ?>
                <li><strong><?= esc($checkin['code']) ?> <small>Faculty</small></strong><time datetime="<?= esc(str_replace(' ', 'T', $checkin['time']), 'attr') ?>"><?= esc(date('M j, Y · g:i A', strtotime($checkin['time']))) ?></time></li>
              <?php endforeach ?>
            </ul>
          <?php endif ?>
          </section>
          </div>
        <?php endif ?>
      <?php endif ?>
    <?php elseif ($tab === 'analytics'): ?>
      <?= view('campus/components/analytics-dashboard', ['role' => 'faculty'], ['saveData' => false]) ?>
    <?php elseif ($tab === 'payments'): ?>
      <?= view('campus/components/payment-review', ['role' => 'faculty'], ['saveData' => false]) ?>
    <?php elseif ($tab === 'notifications'): ?>
      <form class="faculty-fields" method="post" action="<?= site_url('faculty/workflow/reminders') ?>">
        <?= csrf_field() ?><input type="hidden" name="tab" value="notifications">
        <fieldset><legend>Reminder timing</legend><div class="actions">
          <?php for ($day = 1; $day <= 7; $day++): ?>
            <label><input type="checkbox" name="days[]" value="<?= $day ?>" <?= in_array($day, $state['days'], true) ? 'checked' : '' ?>> <?= $day ?> <?= $day === 1 ? 'day' : 'days' ?> before</label>
          <?php endfor ?>
        </div></fieldset>
        <button class="button primary">Save reminder timing</button>
      </form>
      <?php $due = []; foreach ($approved as $event) {
          foreach (['date' => 'Event', 'deadline' => 'Payment deadline'] as $key => $label) {
              if ($event[$key] !== '') {
                  $offset = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($event[$key]))->format('%r%a');
                  if (in_array($offset, $state['days'], true)) {
                      $due[] = $event['title'] . ' · ' . $label . ' · ' . $event[$key];
                  }
              }
          }
      } ?>
      <?php if ($due === []): ?><?= $empty('No reminders are due today') ?><?php endif ?>
      <?php foreach ($due as $reminder): ?><p class="faculty-row"><?= esc($reminder) ?></p><?php endforeach ?>
    <?php else: ?>
      <?php $profile = $state['profile']; ?>
      <?php if ($profile === []): ?><?= $empty('No staff information yet') ?><?php else: ?>
        <header class="faculty-page-heading faculty-profile-heading">
          <span class="faculty-profile-initial" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></span>
          <div><h3><?= esc($profile['name']) ?></h3><p>Faculty · <?= esc($profile['department'] ?: 'Department not provided') ?></p></div>
        </header>
        <dl class="faculty-profile-details">
          <div><dt>Full name</dt><dd><?= esc($profile['name']) ?></dd></div>
          <div><dt>Institutional email</dt><dd><?= esc($profile['email']) ?></dd></div>
          <div><dt>Staff ID</dt><dd><?= esc($profile['staff'] ?: 'Not provided') ?></dd></div>
          <div><dt>Department</dt><dd><?= esc($profile['department'] ?: 'Not provided') ?></dd></div>
          <div><dt>Account status</dt><dd><?= esc(ucfirst($profile['status'])) ?></dd></div>
        </dl>
        <dl class="analytics-metrics" aria-label="Faculty activity summary">
          <div><dt>Submitted requests</dt><dd><?= $totalRequests ?></dd></div>
          <div><dt>Pending review</dt><dd><?= count($pending) ?></dd></div>
          <div><dt>Approved requests</dt><dd><?= count($approved) ?></dd></div>
        </dl>
        <div class="actions">
          <a class="button" href="<?= site_url('faculty/manage?tab=notifications') ?>">Notification preferences</a>
          <a class="button" href="<?= site_url('forgot-password') ?>">Password recovery</a>
        </div>
      <?php endif ?>
      <?= $dialog(['dialogId' => 'profile-editor', 'heading' => 'Edit faculty profile', 'action' => 'profile', 'fields' => [
          ['name', 'Full name', 'text', 120, true, $profile['name'] ?? session()->get('campus_account')['name'] ?? ''],
          ['staff', 'Staff ID', 'text', 60, true, $profile['staff'] ?? ''],
          ['department', 'Department', 'text', 120, true, $profile['department'] ?? ''],
      ], 'submit' => 'Save changes']) ?>
    <?php endif ?>
  </section>
  <?php if ($tab !== 'analytics'): ?>
  <aside class="panel faculty-summary" aria-labelledby="faculty-summary-title">
    <h2 id="faculty-summary-title">Request overview</h2>
    <p class="faculty-summary-description">All your venue submissions at a glance.</p>
    <dl>
      <div><dt>My submissions</dt><dd><?= $totalRequests ?></dd></div>
      <div><dt>Pending review</dt><dd><?= count($pending) ?></dd></div>
      <div><dt>Approved</dt><dd><?= count($approved) ?></dd></div>
    </dl>
  </aside>
  <?php endif ?>
</div>

<?php if ($tab !== 'analytics'): ?>
  <p class="muted faculty-preview-note"><?= session()->get('campus_account') ? 'Venue requests and approved events are saved to MySQL.' : 'Preview changes are saved in this browser session. Sign in to save venue requests or events to MySQL.' ?></p>
<?php endif ?>
<?= $dialog(['dialogId' => 'faculty-guide', 'heading' => 'Faculty Officer guide', 'message' => 'Submit a venue request and wait for admin approval. Once approved, you can manage the event poster, submit event updates for review, record student attendance, and review event analytics. Keep your staff information current in Faculty profile.']) ?>
