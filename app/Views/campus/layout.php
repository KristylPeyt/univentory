<!doctype html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title) ?> | UniVentory</title>
  <link rel="stylesheet" href="<?= esc(base_url('assets/styles.css'), 'attr') ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/campus.css'), 'attr') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/feedback.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/notifications.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/event-detail.css') ?>">
  <?php if ($page === 'detail' || ($page === 'manage' && service('request')->getGet('tab') === 'payments')): ?>
    <link rel="stylesheet" href="<?= base_url('assets/payments.css') ?>">
    <script src="<?= base_url('assets/payments.js') ?>" defer></script>
  <?php endif ?>
  <link rel="stylesheet" href="<?= base_url('assets/calendar-page.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/activities.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/admin-review.css') ?>">
  <script src="<?= esc(base_url('assets/app.js'), 'attr') ?>" defer></script>

<?php if ($role === 'admin' && $page === 'account_verification'): ?>

<link rel="stylesheet"
      href="<?= base_url('assets/account-verification.css') ?>">

<script src="<?= base_url('assets/account-verification.js') ?>"
        defer></script>

<?php endif; ?>

</head>
<body>
<?= view('campus/components/header', ['account' => session()->get('campus_account'), 'current' => $page === 'staff-account' ? 'account' : $page, 'unreadCount' => $unreadCount ?? null], ['saveData' => false]) ?>
<main class="shell">

<?php if ($role === 'admin' && $page === 'account_verification'): ?>

    <?= view('campus/components/account_verification', [
        'accounts' => $accounts,
        'counts' => $counts,
    ], ['saveData' => false]) ?>

<?php elseif ($page === 'notifications'): ?>

    <?= view('campus/pages/notifications', compact('role', 'items', 'unreadCount'), ['saveData' => false]) ?>

<?php else: ?>

    <?= view(
        'campus/pages/' . $page,
        $page === 'staff-account' ? compact('role', 'details') : ($page === 'detail'
            ? compact('role', 'event')
            : compact(
                'role',
                'events',
                'announcements',
                'eventPosts',
                'today',
                'now'
            )),
        ['saveData' => false]
    ) ?>

<?php endif; ?>

</main>
</body>
</html>
