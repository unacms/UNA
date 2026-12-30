/**
 * A form value as FormData takes it. A browser turns anything but a file into a string ("1,2" for a list of
 * checkboxes), while Expo's fetch refuses a list, an object or `null`, and the whole form is never sent.
 */
export function formDataValue(value: unknown): string | Blob {
    if (typeof Blob !== 'undefined' && value instanceof Blob) return value;
    // An app's file: `{ uri }`, or Expo's File with `bytes()`.
    if (value && typeof value === 'object' && ('uri' in value || 'bytes' in value)) return value as Blob;
    return String(value);
}
