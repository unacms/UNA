let running = false;

/** A checkout is running in this app run: the return address opened as a link has nothing to do. */
export const isCheckoutRunning = (): boolean => running;

export function setCheckoutRunning(value: boolean): void {
    running = value;
}
