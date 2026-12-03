<?php
$registrationOpen = $role === 'student' && \App\Models\StudentPasses::configured();
$registered = $registrationOpen
    ? array_flip((new \App\Models\StudentPasses())->registeredEventIds((int) session()->get('campus_account')['id']))
    : [];
?>
<div class="calendar-page event-directory">
  <?= view('campus/components/schedule-heading', [], ['saveData' => false]) ?>
  <div class="home-layout">
  <div class="home-main">
    <?php if ($message = session()->getFlashdata('board_message')): ?><p role="status"><?= esc($message) ?></p><?php endif ?>
    <?php if ($error = session()->getFlashdata('board_error')): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
    <section class="home-programs" aria-labelledby="board-title" data-program-filter>
      <h2 id="board-title">Upcoming and ongoing events &amp; activities</h2>
      <div class="schedule-filters">
        <label>Search <input type="search" data-search placeholder="Title, keyword, or venue"></label>
        <label>Category <select data-filter="kind"><option value="">All</option><option value="event">Events</option><option value="activity">Activities</option></select></label>
        <label>Timing <select data-filter="timing"><option value="">All</option><option value="upcoming">Upcoming</option><option value="ongoing">Ongoing</option></select></label>
        <label>Event date <input type="date" data-filter="date"></label>
        <label>Department <select data-filter="department"><option value="">All departments</option>
          <?php foreach (\Config\CampusDepartments::NAMES as $name): ?><option><?= esc($name) ?></option><?php endforeach ?>
        </select></label>
        <label>Registration fee <select data-filter="fee"><option value="">All</option><option value="free">Free</option><option value="paid">Paid</option></select></label>
        <?php if ($role === 'student'): ?>
          <label>Registration <select data-filter="registration">
            <option value="">All</option><option value="registered">Registered</option>
            <option value="open">Registration open</option><option value="unavailable">Registration unavailable</option>
          </select></label>
        <?php endif ?>
      </div>
      <?= view('campus/components/events', [
          'items' => array_values(array_filter($events, static fn ($event) => ($event['ends_at'] ?? $event['starts_at']) >= $now)),
          'role' => $role, 'cards' => true, 'directory' => true, 'now' => $now, 'empty' => 'No upcoming events or activities',
          'registrationOpen' => $registrationOpen, 'registered' => $registered,
      ], ['saveData' => false]) ?>
      <p data-filter-empty hidden>No events or activities match these filters.</p>
    </section>
    <h2>Announcements</h2>
    <?php if ($eventPosts === [] && $announcements === []): ?>
      <?= view('campus/components/empty', ['heading' => 'No announcements yet', 'message' => 'Faculty event posts and campus announcements will appear here.', 'hero' => true], ['saveData' => false]) ?>
    <?php endif ?>
    <?php foreach ($eventPosts as $post): ?>
      <article class="panel board-post" id="event-announcement-<?= esc($post['post_id'], 'attr') ?>">
        <?php if ($post['photo'] !== ''): ?>
          <img class="board-photo" src="<?= esc($post['photo'], 'attr') ?>" alt="<?= esc('Event poster for ' . $post['title'], 'attr') ?>" loading="lazy" referrerpolicy="no-referrer">
        <?php endif ?>
        <div class="board-copy">
          <h2><?= esc($post['title']) ?></h2>
          <p class="meta"><span><time datetime="<?= esc($post['date'], 'attr') ?>"><?= esc(date('M j, Y', strtotime($post['date']))) ?></time> · <?= esc($post['venue']) ?></span></p>
          <p><?= nl2br(esc($post['body'])) ?></p>
          <?php if ($role === 'student'): ?>
            <details class="board-action">
              <summary>Report this post</summary>
              <form class="form-panel" method="post" action="<?= site_url('student/workflow/report') ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= esc($post['post_id'], 'attr') ?>">
                <label>Reason <textarea name="reason" rows="2" maxlength="1000" required></textarea></label>
                <button class="button">Submit report</button>
              </form>
            </details>
          <?php endif ?>
        </div>
      </article>
    <?php endforeach ?>
    <?php foreach ($announcements as $announcement): ?>
      <article class="panel board-post" id="campus-announcement-<?= (int) $announcement['id'] ?>">
        <div class="board-copy">
          <h2><?= esc($announcement['title']) ?></h2>
          <p><?= nl2br(esc($announcement['body'])) ?></p>
        </div>
      </article>
    <?php endforeach ?>
  </div>
  </div>
</div>
