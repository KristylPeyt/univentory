'use strict';

const canvas = document.querySelector('[data-event-qr]');
if (canvas && typeof qrcode === 'function') {
  const qr = qrcode(0, 'M');
  qr.addData(canvas.dataset.eventQr);
  qr.make();
  const count = qr.getModuleCount();
  const scale = Math.floor(canvas.width / (count + 8));
  const offset = Math.floor((canvas.width - count * scale) / 2);
  const context = canvas.getContext('2d');
  context.fillStyle = '#fff';
  context.fillRect(0, 0, canvas.width, canvas.height);
  context.fillStyle = '#000';
  for (let row = 0; row < count; row++) {
    for (let col = 0; col < count; col++) {
      if (qr.isDark(row, col)) context.fillRect(offset + col * scale, offset + row * scale, scale, scale);
    }
  }
}

const copyButton = document.querySelector('[data-pass-copy]');
const manualCode = document.querySelector('[data-pass-code]');
const copyStatus = document.querySelector('[data-pass-copy-status]');

if (copyButton && manualCode && copyStatus) {
  const label = copyButton.querySelector('span');
  let resetCopy;

  copyButton.hidden = false;
  copyButton.addEventListener('click', async () => {
    window.clearTimeout(resetCopy);
    label.textContent = 'Copy Code';
    copyButton.classList.remove('is-copied');
    copyStatus.textContent = '';

    try {
      await navigator.clipboard.writeText(manualCode.textContent.trim());
      label.textContent = 'Copied!';
      copyButton.classList.add('is-copied');
      copyStatus.textContent = 'Code copied to the clipboard.';
      resetCopy = window.setTimeout(() => {
        label.textContent = 'Copy Code';
        copyButton.classList.remove('is-copied');
        copyStatus.textContent = '';
      }, 2000);
    } catch {
      const selection = window.getSelection();
      if (selection) {
        const range = document.createRange();
        range.selectNodeContents(manualCode);
        selection.removeAllRanges();
        selection.addRange(range);
      }
      copyStatus.textContent = 'Automatic copy is unavailable. Copy the code manually.';
    }
  });
}
