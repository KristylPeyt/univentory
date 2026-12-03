'use strict';

document.querySelectorAll('[data-announcement-form]').forEach((form) => {
  const preview = form.querySelector('[data-announcement-preview]');
  const update = () => {
    const title = form.elements.namedItem('title').value.trim();
    const body = form.elements.namedItem('body').value.trim();
    const audience = form.elements.namedItem('audience').selectedOptions[0].textContent;
    const department = form.elements.namedItem('audience_department').selectedOptions[0].textContent;
    preview.hidden = !title && !body;
    preview.querySelector('[data-announcement-title]').textContent = title;
    preview.querySelector('[data-announcement-body]').textContent = body;
    preview.querySelector('[data-announcement-meta]').textContent = audience + ' · ' + department + ' · Publishes immediately';
  };
  form.addEventListener('input', update);
  form.addEventListener('submit', (event) => {
    if (!window.confirm('Publish this announcement to the selected audience?')) event.preventDefault();
  });
  update();
});

document.querySelectorAll('[data-open]').forEach((button) => {
  button.addEventListener('click', () => document.getElementById(button.dataset.open)?.showModal());
});
document.querySelectorAll('.faculty-dialog [data-close]').forEach((button) => {
  button.addEventListener('click', () => button.closest('dialog').close());
});
document.querySelectorAll('[data-scanner]').forEach((scanner) => {
  const pass = scanner.elements.namedItem('pass');
  const selectedEvent = scanner.elements.namedItem('id').value;
  const picker = document.querySelector('[data-attendance-picker] select');
  const controls = scanner.querySelector('fieldset');
  const eventHint = scanner.querySelector('[data-attendance-switch]');
  const camera = scanner.querySelector('[data-camera]');
  const stopCamera = scanner.querySelector('[data-stop-camera]');
  const switchCamera = scanner.querySelector('[data-switch-camera]');
  let devices = [];
  let deviceId = '';
  const image = scanner.querySelector('[data-qr-image]');
  const video = scanner.querySelector('video');
  const status = scanner.querySelector('[data-scan-status]');
  let stream;
  let frame;
  let generation = 0;

  function stop() {
    generation++;
    cancelAnimationFrame(frame);
    stream?.getTracks().forEach((track) => track.stop());
    stream = undefined;
    video.srcObject = null;
    video.hidden = true;
    stopCamera.hidden = true;
    if (switchCamera) switchCamera.hidden = true;
    camera.disabled = !navigator.mediaDevices?.getUserMedia;
  }
  const syncSelection = () => {
    controls.disabled = picker.value !== selectedEvent;
    eventHint.hidden = !controls.disabled;
    if (controls.disabled) {
      stop();
      pass.value = '';
      image.value = '';
      status.textContent = 'Scan the student\'s QR code or enter their manual code.';
    }
  };
  picker.addEventListener('change', syncSelection);
  syncSelection();
  function read(codes) {
    if (!codes.length) return false;
    const code = codes[0].rawValue;
    if (!/^UVS-[1-9][0-9]{0,9}-[a-f0-9]{40}$/.test(code)) {
      status.textContent = 'This is not a personal student QR code. Try again or enter the student code.';
      return true;
    }
    pass.value = code;
    const submit = scanner.querySelector('button[type="submit"]');
    status.textContent = 'Student code read. Select ' + submit.textContent.trim() + ' to continue.';
    submit.focus();
    return true;
  }
  let detector;
  try {
    if ('BarcodeDetector' in window) detector = new BarcodeDetector({formats: ['qr_code']});
  } catch {
    // Fall back to the bundled decoder.
  }
  if (!detector && typeof jsQR !== 'function') {
    camera.disabled = true;
    image.disabled = true;
    status.textContent = 'QR scanning is unavailable in this browser. Enter the pass code below.';
    return;
  }
  if (!navigator.mediaDevices?.getUserMedia) {
    camera.disabled = true;
    status.textContent = 'Camera access requires a supported browser on HTTPS or localhost. You can scan an image or enter the student code.';
  }
  const canvas = document.createElement('canvas');
  const context = canvas.getContext('2d', {willReadFrequently: true});
  async function detect(source) {
    if (detector) {
      try {
        return await detector.detect(source);
      } catch (error) {
        if (typeof jsQR !== 'function') throw error;
      }
    }
    const width = source.videoWidth || source.width;
    const height = source.videoHeight || source.height;
    if (!width || !height) return [];
    const scale = Math.min(1, 960 / Math.max(width, height));
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    context.drawImage(source, 0, 0, canvas.width, canvas.height);
    const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
    const decoded = jsQR(pixels.data, pixels.width, pixels.height);
    return decoded ? [{rawValue: decoded.data}] : [];
  }
  window.addEventListener('pagehide', stop);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && !stopCamera.hidden) {
      stop();
      status.textContent = 'Camera stopped. Select Start Camera to resume.';
    }
  });
  scanner.addEventListener('submit', stop);
  stopCamera.addEventListener('click', () => {
    stop();
    status.textContent = 'Camera stopped. You can scan an image or enter the pass code.';
  });
  switchCamera?.addEventListener('click', () => {
    const current = devices.findIndex((device) => device.deviceId === deviceId);
    start(devices[(current + 1) % devices.length]?.deviceId);
  });
  camera.addEventListener('click', () => start(deviceId));
  async function start(requestedDevice) {
    stop();
    pass.value = '';
    const attempt = generation;
    camera.disabled = true;
    stopCamera.hidden = false;
    status.textContent = 'Opening camera…';
    try {
      const opened = await navigator.mediaDevices.getUserMedia({
        video: requestedDevice ? {deviceId: {exact: requestedDevice}} : {facingMode: {ideal: 'environment'}},
        audio: false,
      });
      if (attempt !== generation) {
        opened.getTracks().forEach((track) => track.stop());
        return;
      }
      stream = opened;
      deviceId = opened.getVideoTracks()[0]?.getSettings().deviceId || requestedDevice || '';
      video.srcObject = stream;
      video.hidden = false;
      await video.play();
      if (attempt !== generation) return;
      status.textContent = 'Point the camera at the QR code.';
      if (switchCamera) {
        const available = await navigator.mediaDevices.enumerateDevices?.().catch(() => []) ?? [];
        if (attempt !== generation) return;
        devices = available.filter((device) => device.kind === 'videoinput' && device.deviceId);
        switchCamera.hidden = devices.length < 2;
      }
      async function scan() {
        if (attempt !== generation) return;
        try {
          const codes = await detect(video);
          if (attempt !== generation) return;
          if (read(codes)) return stop();
          frame = requestAnimationFrame(scan);
        } catch {
          stop();
          status.textContent = 'Camera scanning failed. Try a QR image or enter the pass code.';
        }
      }
      frame = requestAnimationFrame(scan);
    } catch (error) {
      if (attempt === generation) {
        deviceId = '';
        stop();
        status.textContent = error.name === 'NotAllowedError'
          ? 'Camera permission was denied. Use an image or enter the student code.'
          : 'Camera access is unavailable. Try a QR image or enter the pass code.';
      }
    }
  }
  image.addEventListener('change', async () => {
    if (!image.files.length) return;
    stop();
    const attempt = generation;
    pass.value = '';
    try {
      const bitmap = await createImageBitmap(image.files[0]);
      try {
        if (attempt !== generation) return;
        const codes = await detect(bitmap);
        if (attempt === generation && !read(codes)) status.textContent = 'No QR code was found in this image.';
      } finally {
        bitmap.close();
      }
    } catch {
      if (attempt === generation) status.textContent = 'The image could not be scanned.';
    } finally {
      if (attempt === generation) image.value = '';
    }
  });
});

document.querySelectorAll('[data-poster-upload]').forEach((upload) => {
  const input = upload.querySelector('[name=poster_file]');
  const preview = upload.querySelector('[data-poster-preview]');
  const savedUrl = preview.getAttribute('src');
  let previewUrl;

  input.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = input.files[0];
    previewUrl = file ? URL.createObjectURL(file) : undefined;
    const source = previewUrl || savedUrl;
    preview.hidden = !source;
    if (source) {
      preview.src = source;
    } else {
      preview.removeAttribute('src');
    }
  });
});

document.querySelectorAll('[data-single-choice]').forEach((group) => {
  const choices = [...group.querySelectorAll('input[type=checkbox]')];
  const form = group.closest('form');
  const details = form.querySelector('[data-request-details]');
  const legend = form.querySelector('[data-request-legend]');
  const name = form.querySelector('[data-request-name]');
  const payment = form.querySelector('[data-payment-details]');
  const amount = form.elements.namedItem('amount');

  function showPayment() {
    const paid = form.elements.namedItem('payment').value === 'paid';
    payment.hidden = !paid;
    payment.disabled = !paid;
    amount.required = paid;
  }

  form.querySelectorAll('[name=payment]').forEach((choice) => choice.addEventListener('change', showPayment));
  showPayment();
  function updateValidation() {
    const choice = choices.find((option) => option.checked);
    choices[0].setCustomValidity(choice ? '' : 'Choose Activity or Event.');
    details.hidden = !choice;
    details.disabled = !choice;
    if (choice) {
      const type = choice.value === 'activity' ? 'Activity' : 'Event';
      legend.textContent = type + ' details';
      name.textContent = type + ' name';
    }
  }
  choices.forEach((choice) => {
    choice.addEventListener('change', () => {
      if (choice.checked) {
        choices.filter((other) => other !== choice).forEach((other) => { other.checked = false; });
      }
      updateValidation();
    });
  });
  updateValidation();
});

document.querySelectorAll('[data-venue-decline]').forEach((form) => {
  const note = form.elements.decline_note;
  const error = form.querySelector('[data-venue-decline-error]');
  const hasReason = () => note.value.trim() !== '' || Boolean(form.querySelector('input[type="checkbox"]:checked'));

  form.addEventListener('submit', (event) => {
    if (hasReason()) return;
    event.preventDefault();
    error.hidden = false;
    form.querySelector('input[type="checkbox"]').focus();
  });

  form.addEventListener('input', () => {
    if (hasReason()) error.hidden = true;
  });
});
