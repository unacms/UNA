const ZERO_DATE_PATTERN = /^0000-00-00(?:\s+00:00:00Z?)?$/;

export type DatetimeInitialValueInput = {
    type?: string;
    value?: unknown;
    required?: boolean | number;
};

/**
 * Initial form value for `datetime` and `datepicker` fields.
 *
 * - Normalizes Unix timestamps to `'YYYY-MM-DD HH:MM:SSZ'` (or `'YYYY-MM-DD'` for `datepicker`).
 * - Treats zero timestamps (`0` / `'0'`) and MySQL zero dates (`0000-00-00`, `0000-00-00 00:00:00Z`) as empty.
 * - Only required `datetime` pickers default to today at midnight; empty `datepicker` fields
 *   (such as `Birthday *`) stay empty so the user explicitly chooses a date.
 */
export function datetimeInitialValue(input: DatetimeInitialValueInput): string {
    const withTime = input.type === 'datetime';
    let value: unknown = input.value ?? '';

    if (typeof value === 'number' || /^\d+$/.test(String(value))) {
        const ts = Number(value);
        if (ts > 0) {
            const date = new Date(ts * 1000);
            date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
            value = date.toISOString().replace('T', ' ').substring(0, 19) + 'Z';
        } else {
            value = '';
        }
    }

    if (typeof value === 'string' && ZERO_DATE_PATTERN.test(value.trim())) {
        value = '';
    }

    if (withTime && value === '' && input.required == true) {
        const date = new Date();
        date.setHours(0, 0, 0, 0);
        date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
        value = date.toISOString().replace('T', ' ').substring(0, 19) + 'Z';
    }

    const str = String(value);
    return withTime ? str : str.substring(0, 10);
}
