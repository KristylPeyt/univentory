'use strict';

document.querySelectorAll('[data-register-event]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm('Register for ' + form.dataset.registerEvent + '?')) event.preventDefault();
  });
});

document.querySelectorAll('[data-report-event]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm('You are about to submit a report for ' + form.dataset.reportEvent + '. Confirm this is the correct event?')) {
      event.preventDefault();
    }
  });
});

document.querySelectorAll('[data-calendar]').forEach((calendar) => {
  const grid = calendar.querySelector('[data-month-grid]');
  const title = calendar.querySelector('[data-month-label]');
  const page = calendar.closest('[data-calendar-page]');
  const results = (page || calendar.parentElement).querySelector('[data-calendar-results]');
  const eventDates = new Set(JSON.parse(calendar.dataset.eventDates));
  const schedule = JSON.parse(calendar.dataset.eventSchedule || '{}');
  const today = calendar.dataset.today;
  const [year, month] = today.split('-').map(Number);
  const monthName = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
  const fullDate = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
  const dateKey = (date) => [date.getFullYear(), date.getMonth() + 1, date.getDate()]
    .map((value) => String(value).padStart(2, '0')).join('-');
  let view = new Date(year, month - 1, 1);
  let selected = today;
  let category = 'all';
  const matches = (kind) => category === 'all' || kind === category;

  function showDate(date) {
    selected = dateKey(date);
    grid.querySelectorAll('button').forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.date === selected));
    });
    if (!results) return;
    results.querySelector('[data-selected-heading]').textContent = fullDate.format(date);
    let count = 0;
    results.querySelectorAll('[data-day-event]').forEach((item) => {
      item.hidden = item.dataset.dayEvent !== selected || !matches(item.dataset.kind);
      if (!item.hidden) count++;
    });
    results.querySelector('[data-day-empty]').hidden = count > 0;
    const list = results.querySelector('[data-day-list]');
    if (list) {
      list.hidden = count === 0;
      list.scrollTop = 0;
    }
  }

  function render() {
    title.textContent = monthName.format(view);
    grid.replaceChildren();
    ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach((name) => {
      const weekday = document.createElement('span');
      weekday.className = 'weekday';
      weekday.textContent = name;
      grid.append(weekday);
    });
    for (let offset = 0; offset < 42; offset++) {
      const date = new Date(view.getFullYear(), view.getMonth(), 1 - view.getDay() + offset);
      const key = dateKey(date);
      const day = document.createElement('button');
      const number = document.createElement('span');
      day.type = 'button';
      day.className = 'day';
      day.dataset.date = key;
      const events = (schedule[key] || []).filter((event) => matches(event.kind));
      const hasEntries = page ? events.length > 0 : eventDates.has(key);
      const descriptions = events.slice(0, 2).map((event) => `${event.title} at ${event.time}`);
      if (events.length > 2) descriptions.push(`${events.length - 2} more`);
      if (descriptions.length === 0 && hasEntries) descriptions.push('has events');
      day.setAttribute('aria-label', [fullDate.format(date), ...descriptions].join(', '));
      day.setAttribute('aria-pressed', String(key === selected));
      if (key === today) day.setAttribute('aria-current', 'date');
      day.classList.toggle('adjacent', date.getMonth() !== view.getMonth());
      day.classList.toggle('has-event', hasEntries);
      number.textContent = date.getDate();
      day.append(number);
      events.slice(0, 2).forEach((event) => {
        const entry = document.createElement('span');
        const time = document.createElement('span');
        const label = document.createElement('span');
        entry.className = 'calendar-event-entry';
        entry.dataset.kind = event.kind;
        time.className = 'calendar-event-time';
        label.className = 'calendar-event-title';
        time.textContent = event.time;
        label.textContent = event.title;
        entry.append(time, label);
        day.append(entry);
      });
      if (events.length > 2) {
        const more = document.createElement('span');
        more.className = 'calendar-more';
        more.textContent = `+${events.length - 2} more`;
        day.append(more);
      }
      day.addEventListener('click', () => showDate(date));
      grid.append(day);
    }
  }

  calendar.querySelectorAll('[data-shift]').forEach((button) => {
    button.addEventListener('click', () => {
      view = new Date(view.getFullYear(), view.getMonth() + Number(button.dataset.shift), 1);
      render();
      showDate(view);
    });
  });
  if (page) {
    const filters = page.querySelectorAll('[data-calendar-filter]');
    const featured = page.querySelectorAll('[data-featured-kind]');
    const count = page.querySelector('[data-calendar-count]');
    const updateCount = () => {
      const prefix = dateKey(view).slice(0, 7);
      const total = Object.entries(schedule).reduce((sum, [date, entries]) =>
        sum + (date.startsWith(prefix) ? entries.filter((entry) => matches(entry.kind)).length : 0), 0);
      count.textContent = `${total} ${total === 1 ? 'entry' : 'entries'} this month`;
    };
    calendar.querySelectorAll('[data-shift]').forEach((button) => button.addEventListener('click', updateCount));
    calendar.querySelector('[data-calendar-today]')?.addEventListener('click', () => {
      view = new Date(year, month - 1, 1);
      render();
      showDate(new Date(today + 'T00:00:00'));
      updateCount();
    });
    filters.forEach((filter) => filter.addEventListener('click', () => {
      category = filter.dataset.calendarFilter;
      filters.forEach((button) => button.setAttribute('aria-pressed', String(button === filter)));
      featured.forEach((item) => { item.hidden = !matches(item.dataset.featuredKind); });
      page.querySelector('[data-featured-empty]').hidden = [...featured].some((item) => !item.hidden);
      const featuredList = page.querySelector('[data-featured-list]');
      if (featuredList) {
        featuredList.hidden = !page.querySelector('[data-featured-empty]').hidden;
        featuredList.scrollTop = 0;
      }
      render();
      showDate(new Date(selected + 'T00:00:00'));
      updateCount();
    }));
    updateCount();
  }
  render();
  showDate(new Date(today + 'T00:00:00'));
});

document.querySelectorAll('[data-program-filter]').forEach((section) => {
  const search = section.querySelector('[data-search]');
  if (!search) return;
  const filters = [...section.querySelectorAll('[data-filter]')];
  const cards = [...section.querySelectorAll('[data-event-card]')];
  const empty = section.querySelector('[data-filter-empty]');
  const normalize = (value) => (value || '').trim().toLocaleLowerCase();
  function filter() {
    const term = normalize(search.value);
    cards.forEach((card) => {
      card.hidden = !normalize(card.textContent).includes(term)
        || filters.some((input) => input.value && normalize(card.dataset[input.dataset.filter]) !== normalize(input.value));
    });
    empty.hidden = cards.length === 0 || cards.some((card) => !card.hidden);
  }
  search.addEventListener('input', filter);
  filters.forEach((input) => input.addEventListener('change', filter));
  filter();
});

document.querySelectorAll('[data-explorer]').forEach((explorer) => {
  const search = explorer.querySelector('[data-search]');
  const category = explorer.querySelector('[data-category-filter]');
  const cards = explorer.querySelectorAll('[data-event-card]');
  const empty = explorer.querySelector('[data-no-results]');
  function filter() {
    const term = search.value.trim().toLowerCase();
    let count = 0;
    cards.forEach((card) => {
      card.hidden = !card.textContent.toLowerCase().includes(term)
        || (category.value !== '' && category.value !== card.dataset.category);
      if (!card.hidden) count++;
    });
    explorer.querySelector('[data-count]').textContent = count + ' shown';
    if (empty) empty.hidden = count !== 0;
  }
  search.addEventListener('input', filter);
  category.addEventListener('change', filter);
});
