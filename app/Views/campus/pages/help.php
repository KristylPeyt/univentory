<?php
$suggestions = match ($role) {
    'student' => ['What events are happening today?', 'Where is my QR code?', 'How do I register?', 'How do I upload my receipt?', 'View my attendance history.'],
    'faculty' => ['How do I scan student QR codes?', 'How do I publish an event?', 'How do I verify payments?', 'How do I request a venue?', 'Where can I view analytics?'],
    'admin' => ['How do I verify accounts?', 'How do I approve venue requests?', 'How do I publish announcements?', 'How do I review event reports?'],
};
?>
<!doctype html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Campus Help | UniVentory</title>
  <link rel="stylesheet" href="<?= base_url('assets/styles.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/campus.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/campus-help.css') ?>">
  <script src="<?= base_url('assets/campus-help.js') ?>" defer></script>
</head>
<body>
<?= view('campus/components/header', ['account' => session()->get('campus_account'), 'current' => 'help'], ['saveData' => false]) ?>
<main class="shell campus-help">
  <header class="help-hero">
    <div><h1>UniVentory Campus Assistant</h1><p>Ask about campus events, your account, or how to use UniVentory.</p></div>
  </header>
  <div class="help-layout">
    <section class="panel help-card help-chat" aria-label="Campus Assistant">
      <div class="help-chat-log" role="log" aria-label="Conversation" tabindex="0">
        <p class="help-bubble" data-help-welcome><strong>Campus Assistant</strong><span>Hi! Choose a suggested question or ask your own.</span></p>
        <?php if ($result['lines']): ?>
          <p class="help-bubble help-bubble-question"><strong>You</strong><span><?= esc($question) ?></span></p>
          <div class="help-bubble">
            <strong>Campus Assistant &middot; <?= $result['mode'] === 'model-assisted' ? 'Model-assisted topic selection' : 'Local help' ?></strong>
            <?php foreach ($result['lines'] as $line): ?><p><?= esc($line) ?></p><?php endforeach ?>
            <?php foreach ($result['links'] as $link): ?><a href="<?= esc($link['href'], 'attr') ?>"><?= esc($link['label']) ?></a><?php endforeach ?>
          </div>
        <?php endif ?>
      </div>
      <form class="help-question" method="post" action="<?= site_url('campus-help') ?>">
        <?= csrf_field() ?>
        <label for="help-question">Your question</label>
        <div class="help-question-row">
          <textarea id="help-question" name="question" maxlength="500" rows="2" required placeholder="Ask about UniVentory"></textarea>
          <button class="button primary" type="submit" data-help-send>Send</button>
        </div>
        <div class="actions">
          <button class="button" type="submit" name="clear" value="1" formnovalidate>Clear Conversation</button>
        </div>
        <p class="help-privacy">Keep passwords, personal QR codes, and other private details out of the chat.</p>
      </form>
    </section>
    <aside class="panel help-card" aria-labelledby="topics-title">
      <h2 id="topics-title">Suggested questions</h2>
      <form class="help-topics" method="post" action="<?= site_url('campus-help') ?>">
        <?= csrf_field() ?>
        <?php foreach ($suggestions as $prompt): ?>
          <button class="help-topic" type="submit" name="question" value="<?= esc($prompt, 'attr') ?>">
            <?= esc($prompt) ?> <span aria-hidden="true">&rarr;</span>
          </button>
        <?php endforeach ?>
      </form>
    </aside>
  </div>
</main>
</body>
</html>
