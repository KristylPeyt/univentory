<?php $register = $mode === 'register'; ?>
<!doctype html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $register ? 'Create account' : 'Sign in' ?> | UniVentory</title>
  <link rel="stylesheet" href="<?= esc(base_url('assets/styles.css'), 'attr') ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/campus.css'), 'attr') ?>">
</head>
<body>
<main class="shell">
  <section class="panel form-panel auth-panel">
    <a href="<?= site_url('/') ?>">UniVentory Events</a>
    <h1><?= $register ? 'Create student account' : 'Sign in' ?></h1>
    <?php if ($error = session()->getFlashdata('account_error')): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if ($message = session()->getFlashdata('account_message')): ?><p role="status"><?= esc($message) ?></p><?php endif ?>
    <form method="post" action="<?= site_url($register ? 'account/register' : 'account/login') ?>">
      <?= csrf_field() ?>
      <?php if ($register): ?><label>Full name <input name="name" autocomplete="name" maxlength="120" required></label><?php endif ?>
      <label>Email <input name="email" type="email" autocomplete="email" maxlength="254" required></label>
      <label>Password <input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="12"' : '' ?> maxlength="72" required></label>
      <button class="button primary"><?= $register ? 'Create account' : 'Sign in' ?></button>
    </form>
    <p><a href="<?= site_url($register ? 'account/login' : 'account/register') ?>"><?= $register ? 'Already have an account? Sign in' : 'Create a student account' ?></a></p>
  </section>
</main>
</body>
</html>
