/** A field of the view form as `entity-info.tsx` reads it. */
type TimeField = { name?: string; type?: string; value?: unknown }

/** Start and end describe a scheduled interval, and a task's claim ends at a set time. Activity timestamps still use elapsed time. */
export function infoTimeFormat(field: TimeField) {
    return field.type === 'datetime' && ['date_start', 'date_end', 'start_date', 'end_date', 'lease_until'].includes(field.name ?? '')
        ? 'datetime'
        : undefined
}

/**
 * The zone to read a start or end in. An event's form (`BxEventsFormEntry::fixTimezone`) sends them as the clock in the
 * event's own time zone marked as UTC ("2026-12-14 18:00:00Z" for 18:00 in Bucharest), and shows that zone beside them.
 * Read as UTC they show the event's clock, as the site does; turned into the viewer's zone they would not match it.
 */
export function infoTimeZone(field: TimeField, inputs: TimeField[]) {
    if (!infoTimeFormat(field))
        return undefined

    const zone = inputs.find((input) => input?.name === 'timezone')?.value
    return typeof zone === 'string' && zone !== '' ? 'UTC' : undefined
}
