export type CartQuantity = {
    label: string;
    error: string;
    max: number;
};

// The first parameter is the server's opaque product descriptor. Leave its format to UNA.
export function cartQuantityRequest(request: string, value: string, max: number): string | null {
    if (!request || !/^[1-9][0-9]*$/.test(value) || !Number.isSafeInteger(max) || Number(value) > max)
        return null;

    return request + '&params[]=' + value;
}

// Never fall back to the original one-unit line when the server rejects a selected quantity.
export function isCartQuantityResponse(callback: string, data: unknown): boolean {
    if (Array.isArray(data)) return data[0]?.type === 'msg' && typeof data[0]?.data === 'string' && !!data[0].data;
    if (!data || typeof data !== 'object') return false;
    if (callback === 'redirect') return 'url' in data && typeof data.url === 'string' && !!data.url;
    return callback === 'object' && 'items' in data && Array.isArray(data.items)
        && data.items.length === 1 && typeof data.items[0] === 'string' && !!data.items[0];
}
