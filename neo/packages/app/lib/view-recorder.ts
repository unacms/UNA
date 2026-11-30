/**
 * Records views of what the app showed, in batches, the way UNA's site does (BxDolViewRecorder.js): a feed card once
 * half of it (or half of the screen, for a tall one) has been on screen for a second, a content page when it opens.
 * UNA gives each object a `key` for this viewer (a feed item's `views_record`, a page's `views`); the batch goes to
 * `TemplViewServices::record`, and UNA counts each person once per object per period. Nothing is written while a
 * page or a feed renders.
 *
 * No app imports, so `node --test packages/app/lib/view-recorder.test.ts` runs it from the NEO root; the app plugs
 * in the request with `setViewRecorderTransport` (`view-recorder-app.ts`).
 */

/** What UNA gives an object to record its view: its view system, id and this viewer's key. */
export type ViewRecord = { system: string; object_id: number | string; key: string };

/** An item of a batch, as `TemplViewServices::record` reads it. */
export type ViewRecordItem = { s: string; o: number; k: string };

/** An object whose views went up, with its new total. */
export type ViewCounted = { system: string; object_id: number; count: number; ts?: number };

export type ViewTransport = (items: ViewRecordItem[], options: { unload: boolean }) => Promise<ViewCounted[] | void> | void;

/** How long a card stays on screen before it counts. */
export const DWELL_MS = 1000;
/** The part of a card (or of the screen, for a tall card) on screen that counts as seen. */
export const VISIBLE_RATIO = 0.5;
/** How long the first view waits for others to go in the same request. */
export const FLUSH_MS = 3000;
/** Views one request sends. */
export const BATCH_MAX = 50;
/**
 * How long an object sent stays sent here. UNA keeps the real period (a day as installed) and counts a view again
 * after it, so an app left open across days sends the object again and lets UNA decide.
 */
export const SENT_TTL_MS = 30 * 60 * 1000;

/** Whether a record from UNA is usable. */
export function isViewRecord(value: unknown): value is ViewRecord {
    const v = value as ViewRecord;
    return !!v && typeof v === 'object' && typeof v.system === 'string' && v.system !== ''
        && Number(v.object_id) > 0 && typeof v.key === 'string' && v.key !== '';
}

export function viewRecordId(record: ViewRecord): string {
    return record.system + ':' + Number(record.object_id);
}

/**
 * Whether a card is seen: half of it on screen, or half of the screen for a card taller than two screens.
 * `top` and `height` are the card's, in the viewport's coordinates.
 */
export function isSeen(top: number, height: number, viewportHeight: number): boolean {
    if (!(height > 0) || !(viewportHeight > 0)) return false;
    const visible = Math.min(top + height, viewportHeight) - Math.max(top, 0);
    if (visible <= 0) return false;
    return visible / height >= VISIBLE_RATIO || visible >= viewportHeight * VISIBLE_RATIO;
}

type Timer = ReturnType<typeof setTimeout>;

export type ViewRecorderOptions = {
    transport?: ViewTransport | null;
    onCounted?: (counted: ViewCounted[]) => void;
    setTimer?: (fn: () => void, ms: number) => Timer;
    clearTimer?: (timer: Timer) => void;
    now?: () => number;
};

/**
 * The queue: each object goes once per recorder (UNA keeps the period); views wait FLUSH_MS for others, a full
 * batch goes at once, and `flush(true)` sends what waits as the app hides.
 */
export function createViewRecorder(options: ViewRecorderOptions = {}) {
    const setTimer = options.setTimer ?? ((fn, ms) => setTimeout(fn, ms));
    const clearTimer = options.clearTimer ?? ((timer) => clearTimeout(timer));
    let transport: ViewTransport | null = options.transport ?? null;
    let onCounted = options.onCounted;

    const now = options.now ?? (() => Date.now());
    // Object id → when it was sent.
    const sent = new Map<string, number>();
    const isSent = (id: string) => {
        const at = sent.get(id);
        if (at === undefined) return false;
        if (now() - at < SENT_TTL_MS) return true;
        sent.delete(id);
        return false;
    };
    let queue: ViewRecordItem[] = [];
    let flushTimer: Timer | null = null;

    function flush(unload = false) {
        if (flushTimer) {
            clearTimer(flushTimer);
            flushTimer = null;
        }
        if (!transport) return;
        while (queue.length) {
            const batch = queue.slice(0, BATCH_MAX);
            queue = queue.slice(BATCH_MAX);
            try {
                const result = transport(batch, { unload });
                if (result && typeof (result as Promise<unknown>).then === 'function')
                    (result as Promise<ViewCounted[] | void>)
                        .then((counted) => { if (counted?.length && onCounted) onCounted(counted); })
                        .catch(() => {});
            } catch {
                // a lost batch is a few views
            }
        }
    }

    /** Queue a view; false when this object was already sent or the record is not usable. */
    function record(value: unknown): boolean {
        if (!isViewRecord(value)) return false;
        const id = viewRecordId(value);
        if (isSent(id)) return false;
        sent.set(id, now());
        queue.push({ s: value.system, o: Number(value.object_id), k: value.key });
        if (queue.length >= BATCH_MAX) flush(false);
        else if (!flushTimer) flushTimer = setTimer(() => flush(false), FLUSH_MS);
        return true;
    }

    /** Whether the object was queued or sent in the last SENT_TTL_MS. */
    function has(value: unknown): boolean {
        return isViewRecord(value) && isSent(viewRecordId(value));
    }

    /** A new viewer (sign-in, sign-out, profile switch): the same object counts again for them. */
    function reset() {
        sent.clear();
        queue = [];
        if (flushTimer) {
            clearTimer(flushTimer);
            flushTimer = null;
        }
    }

    return {
        record,
        has,
        flush,
        reset,
        pending: () => queue.length,
        setTransport(next: ViewTransport | null) {
            transport = next;
            if (next && queue.length && !flushTimer) flushTimer = setTimer(() => flush(false), FLUSH_MS);
        },
        setOnCounted(next: ((counted: ViewCounted[]) => void) | undefined) {
            onCounted = next;
        },
    };
}

/**
 * Seen for a second: `update(seen)` on every check of a card, `onSeen` once it was seen for DWELL_MS without a break.
 */
export function createDwell(onSeen: () => void, options: Pick<ViewRecorderOptions, 'setTimer' | 'clearTimer'> = {}) {
    const setTimer = options.setTimer ?? ((fn, ms) => setTimeout(fn, ms));
    const clearTimer = options.clearTimer ?? ((timer) => clearTimeout(timer));
    let timer: Timer | null = null;
    let done = false;

    return {
        update(seen: boolean) {
            if (done) return;
            if (seen && !timer) {
                timer = setTimer(() => {
                    timer = null;
                    done = true;
                    onSeen();
                }, DWELL_MS);
            } else if (!seen && timer) {
                clearTimer(timer);
                timer = null;
            }
        },
        cancel() {
            if (timer) clearTimer(timer);
            timer = null;
        },
        isDone: () => done,
    };
}

/** The app's recorder. */
export const viewRecorder = createViewRecorder();
