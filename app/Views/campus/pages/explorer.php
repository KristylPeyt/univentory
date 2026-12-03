<?php
$categories = array_values(array_unique(array_filter(array_column($events, 'category'), static fn ($category) => $category !== '')));
sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
?>
<h1 class="page-title">Event Explorer</h1>
<section class="panel explorer" data-explorer>
  <div class="explorer-tools">
    <label>Search events <input type="search" class="search" data-search placeholder="Search by title or venue"></label>
    <label>Category
      <select data-category-filter><option value="">All events</option>
        <?php foreach ($categories as $category): ?><option><?= esc($category) ?></option><?php endforeach ?>
      </select>
    </label>
  </div>
  <div class="explorer-heading"><h2>Campus events</h2><p aria-live="polite" data-count><?= count($events) ?> shown</p></div>
  <?= view('campus/components/events', ['items' => $events, 'role' => $role, 'empty' => 'No events to explore yet', 'cards' => true], ['saveData' => false]) ?>
  <?php if ($events !== []): ?><div data-no-results hidden><?= view('campus/components/empty', ['heading' => 'No matching events'], ['saveData' => false]) ?></div><?php endif ?>
</section>
