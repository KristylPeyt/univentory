'use strict';

document.querySelectorAll('[data-analytics-url]').forEach((dashboard) => {
  const results = dashboard.querySelector('[data-analytics-results]');
  const picker = dashboard.querySelector('select[name="event"]');
  const refresh = dashboard.querySelector('[data-analytics-refresh]');
  const updated = dashboard.querySelector('[data-analytics-updated]');
  const status = dashboard.querySelector('[data-analytics-status]');
  let syncing = false;
  let previousHtml = results.innerHTML.trim();
  let previousOptions = JSON.stringify([...picker.options].slice(1).map((option) => ({
    id: Number(option.value), label: option.textContent,
  })));

  async function sync() {
    if (syncing || document.hidden) return;
    syncing = true;
    refresh.disabled = true;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch(dashboard.dataset.analyticsUrl, {
        headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal,
      });
      if (!response.ok || response.redirected) throw new Error('Analytics unavailable');
      const data = await response.json();
      const options = JSON.stringify(data.events);
      if (options !== previousOptions) {
        const selection = picker.value;
        picker.replaceChildren(picker.options[0], ...data.events.map((event) => new Option(event.label, event.id)));
        picker.value = data.events.some((event) => String(event.id) === selection) ? selection : '';
        previousOptions = options;
      }
      const html = data.html.trim();
      if (html !== previousHtml) {
        const scrollPositions = [...results.querySelectorAll('.analytics-table-wrap')].map((table) => table.scrollLeft);
        const activeLink = results.contains(document.activeElement) ? document.activeElement.getAttribute('href') : null;
        results.innerHTML = html;
        results.querySelectorAll('.analytics-table-wrap').forEach((table, index) => {
          table.scrollLeft = scrollPositions[index] || 0;
        });
        if (activeLink) {
          [...results.querySelectorAll('a')].find((link) => link.getAttribute('href') === activeLink)?.focus({ preventScroll: true });
        }
        previousHtml = html;
      }
      updated.textContent = data.updated;
      status.textContent = '';
    } catch {
      status.textContent = 'Could not sync. The last loaded totals are still shown.';
    } finally {
      window.clearTimeout(timeout);
      refresh.disabled = false;
      syncing = false;
    }
  }

  refresh.hidden = false;
  refresh.addEventListener('click', sync);
  document.addEventListener('visibilitychange', sync);
  window.setInterval(sync, 10000);
});
