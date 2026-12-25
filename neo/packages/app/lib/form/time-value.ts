/**
 * The hours and minutes of UNA's `time` field ("HH:MM", or "HH:MM:SS" from the database), empty strings when it has
 * none. No app imports, so `node --test packages/app/lib/form/time-value.test.ts` runs it from the NEO root.
 */
export function timeParts(value: unknown): [string, string] {
    const match = /^(\d{1,2}):(\d{2})(?::\d{2})?$/.exec(typeof value === 'string' ? value.trim() : '');
    if (!match || Number(match[1]) > 23 || Number(match[2]) > 59) return ['', ''];
    return [String(match[1]).padStart(2, '0'), String(match[2])];
}

/** The field's value after one part changes: a time needs both, so the other one starts at 00; clearing one clears it. */
export function withTimePart(value: unknown, part: 'h' | 'm', next: string): string {
    if (next === '') return '';
    const [hours, minutes] = timeParts(value);
    return part === 'h' ? `${next}:${minutes || '00'}` : `${hours || '00'}:${next}`;
}
