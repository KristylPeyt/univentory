<fieldset class="faculty-poster-upload" data-poster-upload>
  <legend>Event poster</legend>
  <label><?= $posterUrl === '' ? 'Upload a poster or thumbnail (optional)' : 'Replace event poster' ?>
    <input name="poster_file" type="file" accept="image/jpeg,image/png,image/webp">
  </label>
  <p class="muted">JPEG, PNG, or WebP, up to 2 MB.</p>
  <img class="faculty-photo" data-poster-preview alt="Event poster preview"
       <?= $posterUrl === '' ? 'hidden' : 'src="' . esc($posterUrl, 'attr') . '"' ?>>
  <?php if ($posterUrl !== ''): ?>
    <label><input type="checkbox" name="remove_poster" value="1"> Remove current poster</label>
  <?php endif ?>
</fieldset>
