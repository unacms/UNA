/**
 * A three-part date field. Only the original ISO value is submitted.
 * @license MIT
 */
function bx_date_select(input, minYear, maxYear, language) {
    var group = document.createElement('span');
    group.className = 'combodate';
    group.setAttribute('role', 'group');
    var label = input.getAttribute('aria-label') || input.labels?.[0]?.textContent.trim();
    if (label)
        group.setAttribute('aria-label', label);

    function part(name) {
        var select = document.createElement('select');
        select.className = name + ' bx-def-font-inputs bx-form-input-select block w-full py-2 px-3 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm bg-white dark:bg-gray-900 placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-2 focus:text-gray-900 dark:focus:text-gray-100 focus:ring-blue-500 focus:border-opacity-70 focus:border-blue-500 text-sm text-gray-700 dark:text-gray-300 appearance-none';
        const caption = input.getAttribute('data-' + name) || '';
        select.setAttribute('aria-label', caption);
        select.add(new Option(caption, ''));
        if (input.hasAttribute('aria-describedby'))
            select.setAttribute('aria-describedby', input.getAttribute('aria-describedby'));
        group.appendChild(select);
        return select;
    }

    var day = part('day');
    var month = part('month');
    var year = part('year');
    for (var i = 1; i <= 12; ++i)
        month.add(new Option(bx_date(Date.UTC(2000, i - 1, 1), true, language).format('MMMM'), i));
    for (var y = maxYear; y >= minYear; --y)
        year.add(new Option(y, y));

    function days() {
        // Keep February 29 available until the year is known.
        var count = month.value ? new Date(Date.UTC(year.value || 2000, month.value, 0)).getUTCDate() : 31;
        var current = day.value;
        while (day.length > count + 1)
            day.remove(day.length - 1);
        while (day.length <= count)
            day.add(new Option(day.length, day.length));
        day.value = current ? Math.min(current, count) : '';
    }

    function read() {
        var parts = input.value.split('-');
        year.value = parts[0];
        if (year.selectedIndex < 0)
            year.selectedIndex = 0;
        month.value = Number(parts[1]) || '';
        days();
        day.value = Number(parts[2]) || '';
    }

    function updateState() {
        for (var select of [day, month, year]) {
            select.disabled = input.disabled || input.readOnly;
            select.required = required;
        }
    }

    input.after(group);
    input.hidden = true;
    var required = input.required;
    input.required = false;
    read();
    updateState();
    group.addEventListener('change', function() {
        days();
        var value = year.value && month.value && day.value
            ? [year.value, month.value.padStart(2, '0'), day.value.padStart(2, '0')].join('-') : '';
        if (value !== input.value) {
            input.value = value;
            $(input).trigger('change', [group]);
        }
    });
    $(input).on('change', function(event, source) {
        if (source !== group)
            read();
    });
    if (input.form)
        input.form.addEventListener('reset', function() { setTimeout(read, 0); });
    new MutationObserver(updateState).observe(input, { attributes: true, attributeFilter: ['disabled', 'readonly'] });
}
