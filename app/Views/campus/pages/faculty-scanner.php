<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Attendance Scanner | UniVentory</title>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
<?php foreach ([
  'styles',
  'campus',
  'faculty',
  'calendar-page',
  'attendance-scanner'
] as $asset): ?>
    <link rel="stylesheet" href="<?= esc(base_url('assets/' . $asset . '.css'), 'attr') ?>">
  <?php endforeach ?>
  <script src="<?= base_url('assets/jsQR.js') ?>" defer></script>
  <script src="<?= base_url('assets/faculty.js') ?>" defer></script>
</head>
<body>
<?= view('campus/components/header', ['account' => session()->get('campus_account'), 'current' => 'scanner'], ['saveData' => false]) ?>
<main class="shell calendar-page scanner-workspace">
  <header class="calendar-page-hero">
    <div><h1>Student Attendance Scanner</h1><p>Select an event and scan the personal QR code of a registered student.</p></div>
    <a class="button" href="<?= site_url('faculty/manage?tab=attendance' . ($event ? '&event=' . rawurlencode($key) : '')) ?>">Back to Attendance</a>
  </header>

  <section class="panel attendance-filter-panel">

<form method="get"
      class="schedule-filters attendance-filter-form"
      data-attendance-picker>

    <label class="attendance-filter-field">

        <span>Event or activity</span>

        <select name="event" required>
            <option value="">Select an event</option>

            <?php foreach ($events as $id => $option): ?>

                <option value="<?= esc($id, 'attr') ?>"
                    <?= $key === $id ? 'selected' : '' ?>>

                    <?= esc($option['title']) ?>

                </option>

            <?php endforeach ?>

        </select>

    </label>

    <div class="actions attendance-filter-actions">

        <button class="button primary" type="submit">
            Load event
        </button>

    </div>

</form>
    <?php if ($error = session()->getFlashdata('scanner_error')): ?><p class="faculty-note" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if ($result = session()->getFlashdata('scanner_result')): ?><p class="faculty-note" role="status"><?= esc($result) ?></p><?php endif ?>
    <?php if ($event): ?>
      <h2><?= esc($event['title']) ?></h2>
      <p><?= esc(date('M j, Y', strtotime($event['date'])) . ' · '
          . date('g:i A', strtotime($event['start'])) . '–' . date('g:i A', strtotime($event['end']))
          . ' · ' . $event['venue'] . ' · Approved') ?></p>
      <form class="faculty-fields" method="post" action="<?= site_url('faculty/scanner') ?>" data-scanner>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= esc($key, 'attr') ?>">
        <fieldset class="faculty-scan-fields">
          <legend>Check In</legend>
          <div class="actions">
            <button class="button" type="button" data-camera>Start Camera</button>
            <button class="button" type="button" data-stop-camera hidden>Stop Camera</button>
            <button class="button" type="button" data-switch-camera hidden>Switch Camera</button>
          </div>
          <video class="faculty-scan-preview" muted playsinline hidden aria-label="QR camera preview"></video>
          <label>Scan an image <input type="file" accept="image/*" data-qr-image></label>
          <p role="status" data-scan-status>Scan a student QR or enter the manual code.</p>
          <label>Manual student code <input type="password" name="pass" maxlength="128" autocomplete="off" spellcheck="false" required></label>
          <button class="button primary" type="submit">Check In</button>
        </fieldset>
        <p data-attendance-switch hidden>Load the selected event before scanning.</p>
      </form>
    <?php else: ?><p>Select an approved event you manage to start scanning.</p><?php endif ?>
  </section>
  <?php if ($event): ?>
    <section class="panel"><h2>Recent check-ins</h2>
      <?php if (!$recent): ?><p>No student check-ins yet.</p><?php else: ?>
        <ul><?php foreach ($recent as $row): ?><li><?= esc($row['code'] . ' · ' . date('M j, g:i A', strtotime($row['time']))) ?></li><?php endforeach ?></ul>
      <?php endif ?>
    </section>
  <?php endif ?>
</main>
</body>
</html>
