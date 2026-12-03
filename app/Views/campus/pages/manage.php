<?php if ($role === 'faculty'): ?>
  <?= view('campus/pages/faculty-workflows', [], ['saveData' => false]) ?>
<?php else: ?>
  <?= view('campus/pages/admin-workflows', ['catalogEvents' => $events], ['saveData' => false]) ?>
<?php endif ?>
