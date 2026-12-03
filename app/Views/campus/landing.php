<?php
$role = $account['role'] ?? 'student';
$eventsPath = $role === 'faculty' ? 'faculty/home' : $role;
?>
<!doctype html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Home | UniVentory</title>
  <link rel="stylesheet" href="<?= base_url('assets/styles.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/campus.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/landing.css') ?>">
</head>
<body>
<?php if ($account !== null): ?>
  <?= view('campus/components/header', ['account' => $account, 'current' => 'landing'], ['saveData' => false]) ?>
<?php else: ?>
  <header class="header campus-header">
    <div class="campus-header-inner landing-guest-header">
      <a class="campus-brand" href="<?= site_url('/') ?>" aria-label="UniVentory home">
        <img src="<?= base_url('assets/univentory-logo.png') ?>" alt="UniVentory">
      </a>
    </div>
  </header>
<?php endif ?>
<main class="shell landing-page">
  <section class="landing-hero" aria-labelledby="landing-title">
    <div class="landing-copy">
      <span class="landing-eyebrow">YOUR CAMPUS, CONNECTED.</span>
      <?php if ($account !== null): ?>
        <h1 id="landing-title">Hello, <span><?= esc($account['name']) ?></span></h1>
        <p class="landing-lead">Your next campus experience awaits.</p>
      <?php else: ?>
        <h1 id="landing-title">Discover. Connect. <span>Experience.</span></h1>
        <p class="landing-lead">Your campus starts here.</p>
      <?php endif ?>
      <p class="landing-description">Discover upcoming events, explore campus activities, and make the most of your university experience.</p>
      <div class="landing-actions">
        <a class="button landing-explore" href="<?= site_url($eventsPath) ?>">Explore events <span aria-hidden="true">&rarr;</span></a>
        <?php if ($account !== null): ?>
          <a class="button landing-calendar" href="<?= site_url($role . '/calendar') ?>">View calendar</a>
        <?php endif ?>
      </div>
      <?php if ($account === null): ?><p class="landing-sign-in-note">Sign in to browse events available to your account.</p><?php endif ?>
    </div>
    <figure class="landing-photo">
      <img src="<?= base_url('assets/landing-campus.jpg') ?>" alt="Students spending time together in a sunny campus courtyard" width="1586" height="992" fetchpriority="high">
      <figcaption class="landing-photo-caption"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m5 5-4 4-2-2"/></svg><div><strong>Campus life, simplified.</strong><span>Stay informed. Stay involved.</span></div></figcaption>
    </figure>
  </section>
  <section class="landing-features" aria-label="Platform features">
    <?php foreach ([
      ['Discover events', 'Explore campus activities in one place.', 'M3 10h18M7 3v4m10-4v4M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z'],
      ['Stay updated', 'Keep track of upcoming campus events.', 'M12 3a6 6 0 0 0-6 6c0 5-3 6-3 8h18c0-2-3-3-3-8a6 6 0 0 0-6-6zm-2 18h4'],
      ['Get involved', 'Connect with your university community.', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-4M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm7 0a4 4 0 0 1 0 8']
    ] as [$title, $description, $path]): ?>
      <article class="landing-feature"><span class="landing-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= esc($path, 'attr') ?>"/></svg></span><div><h2><?= esc($title) ?></h2><p><?= esc($description) ?></p></div></article>
    <?php endforeach ?>
  </section>
  <?php if ($account !== null): ?>
    <section class="home-programs landing-programs" aria-labelledby="landing-programs-title">
      <header class="landing-section-heading"><div><span class="landing-section-eyebrow">WHAT'S NEXT</span><h2 id="landing-programs-title">Upcoming on campus</h2><p>Explore what's happening around your university.</p></div><a class="landing-section-link" href="<?= site_url($eventsPath) ?>">View events &rarr;</a></header>
      <?= view('campus/components/events', ['items' => $upcoming, 'role' => $role, 'cards' => true, 'empty' => 'No upcoming events or activities'], ['saveData' => false]) ?>
    </section>
  <?php endif ?>
  <footer class="landing-footer">UniVentory · University Event Management System</footer>
</main>
</body>
</html>
