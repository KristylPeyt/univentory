<fieldset class="faculty-fields">
  <legend>Who can see this?</legend>
  <label>Audience
    <select name="audience" required>
      <?php foreach (\App\Models\PublicationAudience::ROLES as $value => $label): ?>
        <option value="<?= esc($value, 'attr') ?>" <?= ($audience ?? 'all') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <label>Audience department
    <select name="audience_department">
      <option value="">All departments</option>
      <?php foreach (\Config\CampusDepartments::NAMES as $department): ?>
        <option value="<?= esc($department, 'attr') ?>" <?= ($audienceDepartment ?? '') === $department ? 'selected' : '' ?>><?= esc($department) ?></option>
      <?php endforeach ?>
      <?php if (! empty($legacyDepartment) && ! in_array($legacyDepartment, \Config\CampusDepartments::NAMES, true)): ?>
        <option value="<?= esc($legacyDepartment, 'attr') ?>" selected><?= esc($legacyDepartment) ?> (saved)</option>
      <?php endif ?>
    </select>
  </label>
</fieldset>
