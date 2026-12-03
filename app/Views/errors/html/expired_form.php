<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Form expired | UniVentory</title>
  <link rel="stylesheet" href="<?= esc(base_url('assets/styles.css'), 'attr') ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/campus.css'), 'attr') ?>">
</head>
<body>
<main class="shell">
  <section class="panel form-panel" aria-labelledby="expired-title">
    <h1 id="expired-title">This form has expired</h1>
    <p><?= esc($message) ?></p>
    <a class="button primary" href="<?= esc($returnTo, 'attr') ?>">Return to the page</a>
  </section>
</main>
</body>
</html>
