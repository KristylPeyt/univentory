<script src="<?= esc(base_url('assets/csrf.js'), 'attr') ?>"
  data-csrf-url="<?= esc(site_url('security/form-token'), 'attr') ?>"
  data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
  data-form-context="<?= esc(\App\Libraries\FormContext::current(true), 'attr') ?>" defer></script>
