document.addEventListener('click', function (event) {
    const selectedDay = event.target.closest(
        '.calendar-page .month-grid button.day'
    );

    if (!selectedDay || selectedDay.disabled) {
        return;
    }

    const calendar = selectedDay.closest('.month-grid');

    calendar.querySelectorAll('button.day').forEach(day => {
        day.setAttribute('aria-pressed', 'false');
    });

    selectedDay.setAttribute('aria-pressed', 'true');
});