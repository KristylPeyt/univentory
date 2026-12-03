<?php
use App\Models\FacultyPreview;

$tabs = [
    'approvals' => ['Event approvals', 'Review venue requests and check room availability.'],
    'posts' => ['Announcements', 'Publish announcements and moderate event posts.'],
    'reports' => ['Reports', 'Review concerns submitted by students.'],
    'analytics' => ['Analytics', 'Track registrations, attendance, pending payments, and feedback across campus events.'],
    'payments' => ['Payment Verification', 'Review submitted receipts for campus events.'],
    'calendar' => ['Calendar', 'View approved events by date.'],
    'students' => ['Students', 'Review uploaded school IDs and approve student accounts.'],
    'faculty' => ['Faculty Members', 'Create faculty logins and view faculty accounts.'],
];
$requested = service('request')->getGet('tab');
$tab = is_string($requested) && isset($tabs[$requested]) ? $requested : 'approvals';
$workflow = new FacultyPreview(session());
$state = $workflow->state();
$requests = $state['requests'];
$department = \Config\CampusDepartments::selected(service('request')->getGet('department'));
$approved = array_filter($requests, static fn ($event) => $event['status'] === 'approved');
$pending = array_filter($requests, static fn ($event) => $event['status'] === 'pending');
$reports = array_reverse((new \App\Models\EventPosts())->reports() + ($state['reports'] ?? []), true);
$openReports = count(array_filter($reports, static fn ($report) => $report['status'] === 'open'));
$empty = static fn (string $heading) => view('campus/components/empty', ['heading' => $heading], ['saveData' => false]);
$fields = require __DIR__ . '/../components/request-fields.php';
$dialog = static fn (array $data) => view('campus/components/faculty-form', $data + [
    'workflowRole' => 'admin', 'tab' => $tab, 'id' => '', 'action' => '', 'fields' => [],
], ['saveData' => false]);
?>
<link rel="stylesheet" href="<?= base_url('assets/faculty.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/announcement-composer.css') ?>">
<script src="<?= base_url('assets/faculty.js') ?>" defer></script>
<header class="faculty-page-heading">
  <div><h1 class="faculty-title">Admin management</h1><p class="muted">Review campus events, announcements, and reports.</p></div>
  <button type="button" class="button faculty-guide-button" data-open="admin-guide">System guide</button>
</header>
<nav class="faculty-tabs" aria-label="Admin management">
  <?php foreach (array_diff_key($tabs, ['calendar' => true, 'reports' => true]) as $key => [$label]): ?>
    <a class="button<?= $tab === $key ? ' primary' : '' ?>" href="<?= site_url('admin/manage?tab=' . $key) ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
  <?php endforeach ?>
</nav>
<?php if ($message = session()->getFlashdata('faculty_message')): ?><p class="faculty-note" role="status"><?= esc($message) ?></p><?php endif ?>
<?php if ($error = session()->getFlashdata('faculty_error')): ?><p class="faculty-note" role="alert"><?= esc($error) ?></p><?php endif ?>
<div class="faculty-management-grid<?= $tab === 'analytics' ? ' analytics-management' : '' ?>">
  <section class="panel faculty-panel" aria-labelledby="admin-section">
    <div class="faculty-toolbar">
      <div><h2 id="admin-section"><?= esc($tabs[$tab][0]) ?></h2><p class="muted"><?= esc($tabs[$tab][1]) ?></p></div>
      <?php if ($tab === 'approvals'): ?><button type="button" class="button primary" data-open="admin-create">Create event or activity</button><?php endif ?>
      <?php if ($tab === 'faculty'): ?><button type="button" class="button primary" data-open="create-faculty" aria-haspopup="dialog">Create faculty account</button><?php endif ?>
    </div>
    <?php if ($tab === 'approvals'): ?>
      <?= view('campus/components/department-filter', compact('department', 'tab') + ['role' => 'admin'], ['saveData' => false]) ?>
      <?php if ($department !== ''): ?>
        <?php $requests = array_filter($requests, static fn ($event) => \Config\CampusDepartments::matches($event['department'], $department)); ?>
        <?php $pending = array_intersect_key($pending, $requests); ?>
      <?php endif ?>
      <?= $dialog(['dialogId' => 'admin-create', 'heading' => 'Create event or activity', 'action' => 'admin-save', 'fields' => $fields(['request_type' => 'event']), 'submit' => 'Publish']) ?>
      <?php if ($requests === []): ?><?= $empty('No event submissions to review') ?><?php endif ?>
      <?php foreach ($pending + array_reverse($requests, true) as $id => $event): ?>
        <article class="faculty-row" id="request-<?= esc($id, 'attr') ?>">
          <div class="faculty-toolbar"><h3><?= esc($event['title']) ?></h3><span class="faculty-status"><?= esc(ucfirst($event['status'])) ?></span></div>
          <p class="muted"><?= esc(implode(' · ', array_filter([FacultyPreview::REQUEST_TYPES[$event['request_type'] ?? ''] ?? '', $event['date'], $event['venue']]))) ?></p>
          <p class="muted"><?= esc(\App\Models\PublicationAudience::ROLES[$event['audience']] . ' · ' . ($event['audience_department'] ?? 'All departments')) ?></p>
          <p><?= nl2br(esc($event['description'])) ?></p>
          <?php if ($event['has_poster']): ?>
            <img class="faculty-photo" src="<?= site_url('admin/requests/' . $id . '/poster') ?>" alt="<?= esc('Poster for ' . $event['title'], 'attr') ?>" loading="lazy">
          <?php endif ?>
          <?php if ($event['status'] === 'declined' && ! empty($event['review_note'])): ?>
            <div class="venue-decline-callout">
              <strong>Why this request was declined</strong>
              <p><?= nl2br(esc($event['review_note'])) ?></p>
            </div>
          <?php endif ?>
          <div class="actions">
            <?php if ($event['status'] === 'pending'): ?>
              <button type="button" class="button primary" data-open="review-<?= esc($id, 'attr') ?>">Review request</button>
              <?= view('campus/components/admin-review', ['id' => $id, 'event' => $event, 'bookings' => $workflow->roomBookings($state, $event, $id)], ['saveData' => false]) ?>
            <?php endif ?>
            <?php if ($event['status'] !== 'cancelled'): ?>
              <button type="button" class="button" data-open="edit-<?= esc($id, 'attr') ?>">Edit request</button>
              <?= $dialog(['dialogId' => 'edit-' . $id, 'heading' => 'Edit request', 'action' => 'admin-save', 'id' => $id, 'fields' => $fields($event), 'audience' => $event['audience'], 'audienceDepartment' => $event['audience_department'], 'hasPoster' => $event['has_poster'], 'submit' => 'Save changes']) ?>
            <?php endif ?>
            <?php if (in_array($event['status'], ['pending', 'approved'], true)): ?>
              <button type="button" class="button" data-open="cancel-<?= esc($id, 'attr') ?>">Cancel event</button>
              <?= $dialog(['dialogId' => 'cancel-' . $id, 'heading' => 'Cancel ' . $event['title'] . '?', 'action' => 'admin-cancel', 'id' => $id, 'submit' => 'Confirm cancellation']) ?>
            <?php endif ?>
          </div>
        </article>
      <?php endforeach ?>
    <?php elseif ($tab === 'posts'): ?>
      <form method="post" class="faculty-fields faculty-row announcement-form announcement-composer" action="<?= site_url('admin/announcements') ?>" data-announcement-form>
        <?= csrf_field() ?>
        <header class="composer-header">
          <span class="composer-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 19-5v12L3 14v-3zM7 15l2 5h4l-2-6"/></svg></span>
          <div><h3>Publish an Announcement</h3><p>Keep your campus community informed.</p></div>
        </header>
        <div class="composer-body">
          <fieldset class="faculty-fields composer-details">
            <legend>Announcement details</legend>
            <p class="composer-hint">Compose a clear and helpful campus update.</p>
            <label>Announcement title <input name="title" maxlength="200" required placeholder="e.g. Final Examination Schedule" value="<?= esc(is_string(old('title')) ? old('title') : '', 'attr') ?>"><small>Maximum 200 characters</small></label>
            <label>Announcement message <textarea name="body" rows="5" maxlength="4000" required placeholder="Write your announcement here..."><?= esc(is_string(old('body')) ? old('body') : '') ?></textarea><small>Maximum 4,000 characters</small></label>
          </fieldset>
          <section class="composer-audience" aria-label="Publication audience">
            <p class="composer-hint">Choose who can see this announcement.</p>
            <?= view('campus/components/publication-audience', ['audience' => old('audience'), 'audienceDepartment' => is_string(old('audience_department')) ? old('audience_department') : ''], ['saveData' => false]) ?>
          </section>
          <aside class="panel announcement-preview" data-announcement-preview hidden>
            <h4>Announcement preview</h4><strong data-announcement-title></strong>
            <p data-announcement-meta></p><p data-announcement-body></p>
          </aside>
          <div class="composer-note"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7v1"/></svg><div><strong>Before publishing</strong><p>Review your message and selected audience before sharing.</p></div></div>
        </div>
        <div class="actions composer-actions">
          <a class="button" href="<?= site_url('admin/manage?tab=posts') ?>">Cancel</a>
          <button type="submit" class="button primary"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg>Publish Announcement</button>
        </div>
      </form>
      <?php foreach ((new \App\Models\CampusCatalog())->announcements() as $announcement): ?>
        <article class="faculty-row">
          <h3><?= esc($announcement['title']) ?></h3>
          <p class="muted"><?= esc(\App\Models\PublicationAudience::ROLES[$announcement['audience']] . ' · ' . ($announcement['audience_department'] ?? 'All departments')) ?></p>
          <p><?= nl2br(esc($announcement['body'])) ?></p>
        </article>
      <?php endforeach ?>
      <?php $posts = (new \App\Models\EventPosts())->posts() + array_filter($state['posts'], static fn ($post) => in_array($post['status'], ['published', 'hidden'], true)); ?>
      <?php if ($posts === []): ?><?= $empty('No posts to moderate') ?><?php endif ?>
      <?php foreach (array_reverse($posts, true) as $id => $post): ?>
        <article class="faculty-row" id="announcement-<?= esc($id, 'attr') ?>">
          <div class="faculty-toolbar"><h3><?= esc($post['title']) ?></h3><span class="faculty-status"><?= esc($post['status'] === 'pending' ? 'Pending review' : ucfirst($post['status'])) ?></span></div>
          <p><?= nl2br(esc($post['body'])) ?></p>
          <?php if ($post['photo'] !== ''): ?><img class="faculty-photo" src="<?= esc($post['photo'], 'attr') ?>" alt="Event photo" loading="lazy" referrerpolicy="no-referrer"><?php endif ?>
          <form method="post" class="actions" action="<?= site_url('admin/workflow/moderate') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= esc($id, 'attr') ?>">
            <button class="button" name="decision" value="<?= $post['status'] === 'published' ? 'hidden' : 'published' ?>"><?= $post['status'] === 'published' ? 'Hide post' : 'Publish post' ?></button>
            <button class="button" name="decision" value="removed">Remove post</button>
          </form>
        </article>
      <?php endforeach ?>
    <?php elseif ($tab === 'reports'): ?>
      <a class="button" href="<?= site_url('admin/feedback?mode=reports') ?>">Review event reports</a>
      <?php if ($reports === []): ?><?= $empty('No posts have been reported') ?><?php endif ?>
      <?php foreach ($reports as $id => $report): ?>
        <article class="faculty-row">
          <div class="faculty-toolbar"><h3><?= esc($report['post']) ?></h3><span class="faculty-status"><?= esc(ucfirst($report['status'])) ?></span></div>
          <p><?= nl2br(esc($report['message'])) ?></p>
          <?php if ($report['status'] === 'open'): ?>
            <form method="post" action="<?= site_url('admin/workflow/resolve') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= esc($id, 'attr') ?>"><button class="button">Mark resolved</button></form>
          <?php endif ?>
        </article>
      <?php endforeach ?>
    <?php elseif ($tab === 'analytics'): ?>
      <?= view('campus/components/analytics-dashboard', ['role' => 'admin'], ['saveData' => false]) ?>
    <?php elseif ($tab === 'payments'): ?>
      <?= view('campus/components/payment-review', ['role' => 'admin'], ['saveData' => false]) ?>
    <?php elseif ($tab === 'calendar'): ?>
      <?php $previewCalendar = array_filter($approved, static fn ($event) => empty($event['database_id'])); $entries = array_merge($catalogEvents, array_map(static fn ($event) => ['starts_at' => $event['date'] . ' ' . $event['start']], $previewCalendar)); ?>
      <?= view('campus/components/calendar', ['large' => false, 'today' => date('Y-m-d'), 'events' => $entries], ['saveData' => false]) ?>
      <section class="calendar-day" data-calendar-results>
        <h3 data-selected-heading>Events on the selected date</h3><p data-day-empty>No events on this date.</p>
        <?php foreach ($catalogEvents as $event): ?>
          <p data-day-event="<?= esc(substr($event['starts_at'], 0, 10), 'attr') ?>" hidden><a href="<?= site_url('admin/events/' . (int) $event['id']) ?>"><?= esc($event['title']) ?></a></p>
        <?php endforeach ?>
        <?php foreach ($previewCalendar as $event): ?>
          <p data-day-event="<?= esc($event['date'], 'attr') ?>" hidden><?= esc($event['title'] . ' · ' . $event['venue']) ?></p>
        <?php endforeach ?>
      </section>
    <?php elseif ($tab === 'students'): ?>
      <a class="button" href="<?= site_url('admin/account-verification') ?>">Open Account Verification</a>
    <?php else: ?>
      <dialog class="panel faculty-dialog faculty-account-dialog" id="create-faculty" aria-labelledby="create-faculty-title">
        <div class="faculty-toolbar">
          <h2 id="create-faculty-title">Create faculty account</h2>
          <button type="button" class="dialog-icon-close" data-close aria-label="Close dialog"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </div>
        <form class="faculty-fields" method="post" action="<?= site_url('admin/faculty-accounts') ?>">
          <?= csrf_field() ?>
          <fieldset class="faculty-account-fields" aria-label="Faculty login details">
            <label>Full name <input name="name" type="text" autocomplete="off" required autofocus></label>
            <label>Email <input name="email" type="email" autocomplete="off" maxlength="254" required></label>
            <label>Staff ID <input name="staff" type="text" maxlength="60" required></label>
            <label>Initial password (8–72 bytes) <input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
            <label>Confirm password <input name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
            <div class="faculty-account-actions">
              <button class="button" type="button" data-close>Cancel</button>
              <button class="button primary" type="submit">Create faculty account</button>
            </div>
          </fieldset>
        </form>
      </dialog>
      <?php
      $facultyAccounts = (new \App\Models\AccountModel())->facultyAccounts();
      if ($department !== '') {
          $facultyAccounts = array_filter($facultyAccounts, static fn ($faculty) => \Config\CampusDepartments::matches($faculty['department'], $department));
      }
      ?>
      <?= view('campus/components/department-filter', compact('department', 'tab') + ['role' => 'admin'], ['saveData' => false]) ?>
      <?php if ($facultyAccounts === []): ?><?= $empty('No faculty accounts to display') ?><?php endif ?>
      <?php foreach ($facultyAccounts as $faculty): ?>
        <article class="faculty-row">
          <h3><?= esc($faculty['full_name']) ?></h3>
          <p class="muted"><?= esc(implode(' · ', array_filter([$faculty['email'], $faculty['department'], $faculty['staff_number']]))) ?></p>
        </article>
      <?php endforeach ?>
    <?php endif ?>
  </section>
  <?php if ($tab !== 'analytics'): ?>
  <aside class="panel faculty-summary" aria-label="Admin overview">
    <h2>Overview</h2>
    <dl><div><dt>Pending review</dt><dd><?= count($pending) ?></dd></div><div><dt>Approved</dt><dd><?= count($approved) ?></dd></div><div><dt>Open reports</dt><dd><?= $openReports ?></dd></div></dl>
    <?php if ($tab === 'calendar'): ?>
      <h3>Coming up</h3>
      <?php
      $upcoming = array_filter($approved, static fn ($event) => $event['date'] >= date('Y-m-d'));
      uasort($upcoming, static fn ($a, $b) => [$a['date'], $a['start']] <=> [$b['date'], $b['start']]);
      ?>
      <?php if ($upcoming === []): ?><p class="muted">No upcoming approved events.</p><?php endif ?>
      <?php foreach (array_slice($upcoming, 0, 5) as $event): ?><p class="faculty-row"><strong><?= esc($event['title']) ?></strong><span class="muted"><?= esc($event['date'] . ' · ' . $event['venue']) ?></span></p><?php endforeach ?>
    <?php endif ?>
  </aside>
  <?php endif ?>
</div>
<?php if ($tab !== 'analytics'): ?>
  <p class="muted faculty-preview-note"><?= session()->get('campus_account') ? 'Venue requests and approved events are saved to MySQL.' : 'Preview changes are saved in this browser session. Sign in to save venue requests or events to MySQL.' ?></p>
<?php endif ?>
<?= $dialog(['dialogId' => 'admin-guide', 'heading' => 'Admin system guide', 'message' => 'Review venue requests in Event Approvals. Use Announcements to publish campus updates and moderate event posts. Open Analytics or Calendar to review approved events.']) ?>
