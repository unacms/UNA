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
