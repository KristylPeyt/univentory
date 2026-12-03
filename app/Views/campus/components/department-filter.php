  <form method="get" action="<?= site_url($role . '/manage') ?>" class="faculty-fields">
    <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
    <label>Filter by department
      <select name="department">
        <option value="">All departments</option>
        <?php foreach (\Config\CampusDepartments::NAMES as $option): ?>
          <option value="<?= esc($option, 'attr') ?>" <?= $option === $department ? 'selected' : '' ?>><?= esc($option) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <button class="button">Apply filter</button>
  </form>
