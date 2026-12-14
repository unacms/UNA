// UNA can replace a configured preview with a message, including an empty state
// or an access notice. The preview renderer expects a list and drops that message.
export function blockElementType(item: { type?: string; content_type?: string }): string {
    if (item.type === 'msg') return 'msg';
    return item.content_type || item.type || '';
}

// A block can enable empty states with a boolean. Only the message payload describes one.
export function hasMessageState(value: unknown): boolean {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}
