'use strict';

document.querySelectorAll('[data-receipt-upload]').forEach((form) => {
  const input = form.elements.receipt;
  const drop = form.querySelector('[data-receipt-drop]');
  const name = form.querySelector('[data-receipt-name]');
  const preview = form.querySelector('[data-receipt-preview]');
  let url;

  function showFile() {
    if (url) URL.revokeObjectURL(url);
    const file = input.files[0];
    const tooLarge = file && file.size > 5 * 1024 * 1024;
    input.setCustomValidity(tooLarge ? 'Choose a file up to 5 MB.' : '');
    name.textContent = tooLarge ? 'Choose a file up to 5 MB.' : file?.name || '';
    url = file && !tooLarge && /\.(?:jpe?g|png|webp)$/i.test(file.name) ? URL.createObjectURL(file) : null;
    preview.hidden = !url;
    if (url) preview.src = url;
    else preview.removeAttribute('src');
  }

  input.addEventListener('change', showFile);
  drop.addEventListener('dragover', (event) => {
    event.preventDefault();
    drop.classList.add('is-dragging');
  });
  drop.addEventListener('dragleave', () => drop.classList.remove('is-dragging'));
  drop.addEventListener('drop', (event) => {
    event.preventDefault();
    drop.classList.remove('is-dragging');
    if (event.dataTransfer.files.length === 1) {
      input.files = event.dataTransfer.files;
      showFile();
    } else {
      name.textContent = 'Choose one receipt file.';
    }
  });
});

document.querySelectorAll('[data-open^="receipt-"]').forEach((button) => {
  button.addEventListener('click', () => {
    const image = document.getElementById(button.dataset.open)?.querySelector('[data-receipt-src]');
    if (image && !image.hasAttribute('src')) image.src = image.dataset.receiptSrc;
  });
});

document.querySelectorAll('[data-receipt-decision]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    const reject = event.submitter?.value === 'rejected';
    if (reject && !form.elements.reason.value.trim()) {
      event.preventDefault();
      form.elements.reason.required = true;
      form.elements.reason.reportValidity();
      form.elements.reason.required = false;
      return;
    }
    if (!window.confirm(reject ? 'Reject this receipt and ask the student to resubmit?' : 'Approve this receipt and mark the payment as verified?')) {
      event.preventDefault();
    }
  });
});
