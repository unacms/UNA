/** Keep the block's original event, profile or context scope. A day is a civil date,
 * so sending Unix seconds would move it across midnight for some visitors. */
export function calendarDayRequest(endpoint: unknown, day: string): string | null {
    if (typeof endpoint !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(day)) return null;
    const date = new Date(day);
    if (!Number.isFinite(date.getTime()) || date.toISOString().slice(0, 10) !== day) return null;
    const parts = /^([a-z0-9_]+\/calendar_data)&params\[\]=(.+)$/i.exec(endpoint);
    if (!parts?.[1] || !parts[2]) return null;
    try {
        const payload: unknown = JSON.parse(parts[2]);
        if (!payload || typeof payload !== 'object' || !('params' in payload)) return null;
        const params = payload.params;
        if (!params || typeof params !== 'object' || !('type' in params) || typeof params.type !== 'string' || !params.type) return null;
        date.setUTCDate(date.getUTCDate() + 1);
        const next = date.toISOString().slice(0, 10);
        const request = { ...payload, params: { ...params, start: day, end: next } };
        return '/api.php?r=' + parts[1] + '&params[]=' + encodeURIComponent(JSON.stringify(request));
    } catch {
        return null;
    }
}

type CalendarLink = { title: string; url: string };

/** The service includes neighbouring days for timezone offsets. Use each occurrence's
 * start/end (not the original series timestamps) and exclude the end at midnight. */
export function calendarDayLinks(response: unknown, day: string): CalendarLink[] | null {
    if (!response || typeof response !== 'object' || !('status' in response) || response.status !== 200
        || 'error' in response || !('data' in response)) return null;
    // Joined, followed and context calendars can return [] without the range wrapper.
    const result = response.data;
    const rows = result && typeof result === 'object' && 'data' in result ? result.data : result;
    if (!Array.isArray(rows)) return null;
    const from = new Date(day + 'T00:00:00');
    if (!Number.isFinite(from.getTime())) return null;
    const until = new Date(from);
    until.setDate(until.getDate() + 1);
    const links: CalendarLink[] = [];
    for (const row of rows) {
        if (!row || typeof row.title !== 'string' || !row.title.trim() || typeof row.url !== 'string'
            || !/^\/(?![\/\\])/.test(row.url) || /[\\\s]/.test(row.url) || typeof row.start !== 'string') continue;
        const start = Date.parse(row.start);
        if (!Number.isFinite(start) || start >= until.getTime()) continue;
        const end = typeof row.end === 'string' ? Date.parse(row.end) : NaN;
        if (start < from.getTime() && !(end > from.getTime())) continue;
        links.push({ title: row.title, url: row.url });
    }
    return links;
}
