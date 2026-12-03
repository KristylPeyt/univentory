<?php
$role = $account['role'];
$home = $role === 'faculty' ? 'faculty/home' : $role;
$links = $role === 'admin' ? [] : ['landing' => ['/', 'Home']];
$links += [
    'home' => [$home, 'Events & Activities'],
    'calendar' => [$role . '/calendar', 'Calendar'],
];
if ($role !== 'student') {
    $links['manage'] = [$role . '/manage', 'Management'];
}
$links['feedback'] = [$role . '/feedback', 'Event Feedback and Report'];
if ($role === 'admin') {
    $links['account_verification'] = ['admin/account-verification', 'Account Verification'];
}
$links['help'] = ['campus-help', 'Campus Help'];
$activeNav = in_array($current, ['detail', 'pass'], true) ? 'home' : $current;
?>
<header class="header campus-header">
  <div class="campus-header-inner">
    <a class="campus-brand" href="<?= site_url($role === 'admin' ? 'admin/manage' : '/') ?>" aria-label="<?= $role === 'admin' ? 'UniVentory management' : 'UniVentory home' ?>">
      <img src="<?= base_url('assets/univentory-logo.png') ?>" alt="">
    </a>
    <nav class="campus-nav" aria-label="Main navigation">
      <?php foreach ($links as $key => [$path, $label]): ?>
        <a href="<?= esc(site_url($path), 'attr') ?>"<?= $activeNav === $key ? ' aria-current="' . ($current === $key ? 'page' : 'location') . '"' : '' ?>><?= esc($label) ?></a>
      <?php endforeach ?>
    </nav>
    <div class="campus-header-actions">
      <?php if ($role === 'faculty'): ?>
        <a class="campus-shortcut" href="<?= site_url('faculty/scanner') ?>"<?= $current === 'scanner' ? ' aria-current="page"' : '' ?>>Scan QR</a>
      <?php endif ?>
        <?php
        if (! isset($unreadCount)) {
            $notifications = (new \App\Models\CampusNotifications())->items($account);
            $unreadCount = count(array_filter(array_column($notifications, 'unread')));
        }
        $notificationLabel = $unreadCount > 0 ? 'Notifications, ' . $unreadCount . ' unread' : 'Notifications';
        ?>
        <a class="campus-shortcut campus-icon-button campus-notifications" href="<?= site_url($role . '/notifications') ?>"
           aria-label="<?= esc($notificationLabel, 'attr') ?>" title="Notifications"<?= $current === 'notifications' ? ' aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0" />
          </svg>
          <?php if ($unreadCount > 0): ?><span class="campus-notification-count" aria-hidden="true"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span><?php endif ?>
        </a>
      <a class="campus-shortcut campus-icon-button" href="<?= site_url($role . '/account') ?>" aria-label="My Account" title="My Account"<?= $current === 'account' ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <circle cx="12" cy="8" r="3.5" />
          <path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1" />
        </svg>
      </a>
      <form method="post" action="<?= site_url('account/logout') ?>">
        <?= csrf_field() ?>
        <button class="campus-shortcut campus-icon-button" type="submit" aria-label="Sign out" title="Sign out">
          <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5M9 12h11m-4-4 4 4-4 4" />
          </svg>
        </button>
      </form>
    </div>
  </div>
</header>
