<?php
$eventUrl = site_url('student/events/' . $eventId);
$account = session()->get('campus_account');
$startsAt = strtotime($pass['starts_at']);
$receiptStatus = $pass['receipt_status'];
$paymentLabel = match ($receiptStatus) {
    'free' => 'Free event',
    'unpaid' => 'Payment pending',
    'pending' => 'Pending verification',
    'verified' => 'Payment verified',
    'rejected' => 'Payment rejected',
};
$icons = [
    'arrow' => 'M19 12H5m7-7-7 7 7 7',
    'qr' => 'M3 3h6v6H3zm12 0h6v6h-6zM3 15h6v6H3zm12 0h3v3h-3zm6-2v3m0 3v2h-5m-3-8v-2m-2 10h2',
    'calendar' => 'M8 3v4m8-4v4M4 10h16M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z',
    'clock' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    'pin' => 'M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Zm-5 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    'payment' => 'M3 9h18m-14 6h4M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z',
    'scan' => 'M3 8V4h4m10 0h4v4m0 8v4h-4m-10 0H3v-4m0-4h18',
    'key' => 'M14 10a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm-3 0-8 8v3h3l2-2v-2h2l3-3',
    'shield' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Zm-3-10 2 2 4-4',
    'copy' => 'M8 8h12v13H8zm8-3V3H3v13h2',
];
$icon = static function (string $name) use ($icons): void {
    ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
      stroke-linejoin="round" aria-hidden="true"><path d="<?= esc($icons[$name], 'attr') ?>"></path></svg><?php
};
?>
<!doctype html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Check-in QR | UniVentory</title>
  <link rel="stylesheet" href="<?= base_url('assets/styles.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/campus.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/student-pass.css') ?>">
  <script src="<?= base_url('assets/qrcode.js') ?>" defer></script>
  <script src="<?= base_url('assets/student-pass.js') ?>" defer></script>
  <script src="<?= base_url('assets/app.js') ?>" defer></script>
</head>
<body class="student-pass-screen">
<?= view('campus/components/header', ['account' => $account, 'current' => 'pass'], ['saveData' => false]) ?>
<main class="student-pass-page">
  <header class="sp-heading">
    <div>
      <a class="sp-back" href="<?= esc($eventUrl, 'attr') ?>"><?php $icon('arrow'); ?> Back to Event Details</a>
      <p class="sp-eyebrow">Event attendance</p>
      <h1>Your Check-in QR</h1>
      <p class="sp-heading-description">Present your digital pass at the event entrance for attendance verification.</p>
    </div>
    <span class="sp-heading-icon"><?php $icon('qr'); ?></span>
  </header>

  <article class="sp-pass" aria-labelledby="sp-event-title">
    <header class="sp-pass-header">
      <div class="sp-brand">
        <span class="sp-logo"><img src="<?= esc(base_url('assets/univentory-logo.png'), 'attr') ?>" alt="" width="46" height="46"></span>
        <div><strong>UniVentory</strong><p class="sp-eyebrow">Digital attendance pass</p></div>
      </div>
      <span class="sp-pass-badge">Student pass</span>
    </header>

    <div class="sp-pass-body">
      <section class="sp-event" aria-labelledby="sp-event-title">
        <p class="sp-eyebrow">Registered event</p>
        <h2 id="sp-event-title"><?= esc($pass['title']) ?></h2>
        <dl class="sp-details">
          <div>
            <dt><?php $icon('calendar'); ?> Date</dt>
            <dd><time datetime="<?= esc(date('Y-m-d', $startsAt), 'attr') ?>"><?= esc(date('F j, Y', $startsAt)) ?></time></dd>
          </div>
          <div>
            <dt><?php $icon('clock'); ?> Start time</dt>
            <dd><time datetime="<?= esc(date('H:i', $startsAt), 'attr') ?>"><?= esc(date('g:i A', $startsAt)) ?></time></dd>
          </div>
          <div>
            <dt><?php $icon('pin'); ?> Venue</dt>
            <dd><?= esc($pass['venue']) ?></dd>
          </div>
          <div>
            <dt><?php $icon('payment'); ?> Payment</dt>
            <dd>
              <span class="sp-status sp-status--<?= esc($receiptStatus, 'attr') ?>"><?= esc($paymentLabel) ?></span>
              <?php if ($receiptStatus !== 'free'): ?>
                <a class="sp-payment-link" href="<?= esc($eventUrl . '#event-payment', 'attr') ?>">View Payment Details</a>
              <?php endif ?>
            </dd>
          </div>
        </dl>
        <p class="sp-instructions"><?php $icon('scan'); ?> <span>Show this QR to the attendance staff. If it cannot be scanned, give them your manual check-in code.</span></p>
      </section>

      <section class="sp-qr" aria-labelledby="sp-qr-title">
        <div class="sp-qr-frame">
          <canvas width="240" height="240" aria-label="Personal student check-in QR code" role="img" data-event-qr="<?= esc($pass['token'], 'attr') ?>"></canvas>
        </div>
        <h3 id="sp-qr-title">Personal Check-in QR</h3>
        <p>Scan for attendance verification</p>
      </section>
    </div>

    <section class="sp-manual" aria-labelledby="sp-manual-title">
      <span class="sp-section-icon"><?php $icon('key'); ?></span>
      <div class="sp-manual-value">
        <h3 class="sp-eyebrow" id="sp-manual-title">Manual check-in code</h3>
        <code data-pass-code><?= esc($pass['token']) ?></code>
      </div>
      <div class="sp-copy">
        <button class="sp-copy-button" type="button" data-pass-copy hidden><?php $icon('copy'); ?> <span>Copy Code</span></button>
        <span class="sp-copy-status" role="status" data-pass-copy-status></span>
      </div>
    </section>

    <footer class="sp-security">
      <span class="sp-section-icon"><?php $icon('shield'); ?></span>
      <div>
        <h3>Keep your digital pass secure</h3>
        <p>Your QR code is personal and should not be shared with other students. You can also access your personal check-in QR through <a href="<?= esc(site_url('student/account'), 'attr') ?>">My Account</a>.</p>
      </div>
    </footer>
  </article>
</main>
</body>
</html>
