(() => {
  const settings = document.currentScript.dataset;
  const ajaxHeaders = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
  const expired = 'Reload the page and try again. If your session has ended, sign in first.';
  let submitting = false;
  let pending = Promise.resolve();
  let submitterField;

  function serialize(action) {
    // Keep token refresh and the POST together across tabs on this origin.
    if (navigator.locks) return navigator.locks.request('univentory-csrf', action);

    const result = pending.then(action);
    pending = result.catch(() => {});
    return result;
  }

  function synchronize(hash) {
    document.querySelectorAll('input[type="hidden"]').forEach((field) => {
      if (field.name === settings.csrfName) field.value = hash;
    });
  }

  async function refresh() {
    const response = await fetch(settings.csrfUrl, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { ...ajaxHeaders, 'X-Form-Context': settings.formContext },
    });
    if (!response.ok || response.redirected) throw new Error(expired);

    const token = await response.json();
    if (token.name !== settings.csrfName || !token.hash) throw new Error(expired);
    synchronize(token.hash);
    return token;
  }

  function showError(form) {
    let alert = form.querySelector('[data-csrf-error]');
    if (!alert) {
      alert = document.createElement('p');
      alert.dataset.csrfError = '';
      alert.setAttribute('role', 'alert');
      const reload = document.createElement('button');
      reload.type = 'button';
      reload.className = 'button';
      reload.textContent = 'Reload page';
      reload.addEventListener('click', () => window.location.reload());
      alert.append(expired + ' ', reload);
      form.prepend(alert);
    }
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method !== 'post' || !form.elements.namedItem(settings.csrfName)
      || new URL(form.action).origin !== window.location.origin) return;

    event.preventDefault();
    if (submitting) return;
    submitting = true;
    form.setAttribute('aria-busy', 'true');
    const submitter = event.submitter;
    if (submitter) submitter.disabled = true;
    const restoreForm = () => {
      form.removeAttribute('aria-busy');
      if (submitter) submitter.disabled = false;
    };

    serialize(async () => {
      await refresh();
      form.querySelector('[data-csrf-error]')?.remove();
      if (submitter?.name) {
        submitterField = document.createElement('input');
        submitterField.type = 'hidden';
        submitterField.name = submitter.name;
        submitterField.value = submitter.value;
        form.append(submitterField);
      }

      // The original submit event already ran native validation and confirmations.
      await new Promise((resolve, reject) => {
        const release = () => {
          clearTimeout(timer);
          window.removeEventListener('pagehide', release);
          restoreForm();
          resolve();
        };
        const timer = window.setTimeout(() => {
          window.removeEventListener('pagehide', release);
          reject(new Error(expired));
        }, 60000);
        window.addEventListener('pagehide', release);
        try {
          HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
          clearTimeout(timer);
          window.removeEventListener('pagehide', release);
          reject(error);
        }
      });
    }).catch(() => {
      submitterField?.remove();
      submitting = false;
      restoreForm();
      showError(form);
    });
  });

  document.addEventListener('submit', (event) => {
    if (!submitting || event.target.method !== 'post') return;
    event.preventDefault();
    event.stopImmediatePropagation();
  }, true);

  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    submitting = false;
    submitterField?.remove();
  });

  window.campusCsrf = {
    post(url, body) {
      const destination = new URL(url, window.location.href);
      if (destination.origin !== window.location.origin) return Promise.reject(new Error(expired));

      return serialize(async () => {
        const token = await refresh();
        body.set(token.name, token.hash);
        const response = await fetch(destination, {
          method: 'POST',
          credentials: 'same-origin',
          cache: 'no-store',
          headers: ajaxHeaders,
          body,
        });
        const updatedHash = response.headers.get('X-CSRF-Token');
        if (updatedHash && !response.redirected) synchronize(updatedHash);
        return response;
      });
    },
  };
})();
