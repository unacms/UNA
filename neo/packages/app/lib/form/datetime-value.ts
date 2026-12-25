const pad = (part: number) => String(part).padStart(2, '0');

const DATE_PASSES = new Set(['Date', 'DateTs', 'DateUtc']);

/**
 * The value a date field sends: "YYYY-MM-DD", with the time only for a `datetime`. UNA refuses a date with a time in a
 * date-only field (BX_DATA_DATE*, checkDate). No app imports, so
 * `node --test packages/app/lib/form/datetime-value.test.ts` runs it from the NEO root.
 */
export function datetimeFieldValue(date: Date, { type, pass }: { type?: string; pass?: string }): string {
    const day = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    if (type !== 'datetime' || DATE_PASSES.has(String(pass))) return day;
    return `${day} ${pad(date.getHours())}:${pad(date.getMinutes())}:00Z`;
}
