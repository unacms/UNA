/**
 * Analytics and Mass Mailer receive a pair of local calendar dates from PHP.
 * Keep the last complete interval while a new end date is being chosen.
 * @license MIT
 */
function bx_report_range(input, onChange) {
    if (!input)
        return { start: '-', end: '-' };

    let dates = input.value.split(' - ').map(function(value) {
        return flatpickr.parseDate(value, 'd/m/Y');
    });
    const range = {};

    function remember(pair) {
        range.start = flatpickr.formatDate(pair[0], 'Y-m-d');
        range.end = flatpickr.formatDate(pair[1], 'Y-m-d');
    }

    if (dates.length !== 2 || !dates.every(Boolean))
        dates = [new Date(), new Date()];
    remember(dates);
    flatpickr(input, {
        mode: 'range',
        dateFormat: 'd/m/Y',
        defaultDate: dates,
        locale: flatpickr.l10ns[window.sLang] || flatpickr.l10ns.default,
        onChange: function(selected) {
            if (selected.length === 2) {
                remember(selected);
                onChange();
            }
        },
        onClose: function(selected, value, picker) {
            if (selected.length !== 2)
                picker.setDate([range.start, range.end], false, 'Y-m-d');
        }
    });

    return range;
}
