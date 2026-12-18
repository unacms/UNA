// The in-app store rating exists only in the native app (see store-review.ts).
export type StoreReviewEvent = 'session' | 'post' | 'notification';

export function isStoreReviewEnabled(): boolean {
    return false;
}

export function storeReviewSessionGapMs(): number {
    return 0;
}

export function trackReviewEvent(_type: StoreReviewEvent): Promise<unknown> {
    return Promise.resolve();
}

export function openStoreReviewPage(): Promise<void> {
    return Promise.resolve();
}

export function isReviewNotification(_data: any): boolean {
    return false;
}
