import * as StoreReview from 'expo-store-review';
import { Linking, Platform } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { appSetting } from 'app/lib/util';

/**
 * Native in-app store rating, configured in `store_review` settings (settings/configs.js).
 * Counts events and requests the system dialog once any threshold is reached and the cooldown
 * passed. The OS decides whether the dialog is actually shown and never reports the rating.
 */
export type StoreReviewEvent = 'session' | 'post' | 'notification';

const STORAGE_KEY = 'store_review:v1';
/** Let the UI settle (post sent, screen opened) before the system sheet appears. */
const PROMPT_DELAY_MS = 1500;
const DAY_MS = 24 * 60 * 60 * 1000;

const KEYS = ['ios_app_id', 'android_package', 'thresholds', 'cooldown_days', 'session_gap_min', 'notifications'] as const;
/** The `store_review` settings (appSetting reads one key at a time). */
const settings = (): Record<string, any> =>
    Object.fromEntries(KEYS.map((key) => [key, appSetting('store_review', key)]));

/** The store ids for this platform are set. */
export function isStoreReviewEnabled(): boolean {
    const s = settings();
    if (Platform.OS === 'ios') return !!s.ios_app_id;
    if (Platform.OS === 'android') return !!s.android_package;
    return false;
}

/** Background longer than this counts as a new session when the app returns. */
export function storeReviewSessionGapMs(): number {
    return (Number(settings().session_gap_min) || 30) * 60 * 1000;
}

const emptyState = () => ({ counters: {} as Record<string, number>, lastPromptAt: 0 });

async function readState() {
    try {
        const raw = await AsyncStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : null;
        return parsed && typeof parsed === 'object' ? { ...emptyState(), ...parsed } : emptyState();
    } catch {
        return emptyState();
    }
}

async function writeState(state: ReturnType<typeof emptyState>) {
    try {
        await AsyncStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch { }
}

// serialize updates so quick consecutive events don't overwrite each other
let queue: Promise<unknown> = Promise.resolve();

/** Count an event and request the review dialog once its threshold is reached. */
export function trackReviewEvent(type: StoreReviewEvent): Promise<unknown> {
    const threshold = Number(settings().thresholds?.[type]) || 0;
    if (!threshold || !isStoreReviewEnabled()) return Promise.resolve();

    queue = queue.then(async () => {
        const state = await readState();
        state.counters[type] = (Number(state.counters[type]) || 0) + 1;

        const reached = state.counters[type] >= threshold;
        const cooldownMs = (Number(settings().cooldown_days) || 0) * DAY_MS;
        const cooledDown = Date.now() - (Number(state.lastPromptAt) || 0) > cooldownMs;

        if (reached && cooledDown && await StoreReview.hasAction()) {
            // start over: the next attempt needs a threshold reached again after the cooldown
            await writeState({ counters: {}, lastPromptAt: Date.now() });
            setTimeout(() => {
                StoreReview.requestReview().catch(() => { });
            }, PROMPT_DELAY_MS);
            return;
        }

        await writeState(state);
    }).catch(() => { });

    return queue;
}

/** Open the store page on the "write a review" form (the {rate_app} menu item). */
export async function openStoreReviewPage(): Promise<void> {
    const s = settings();
    if (Platform.OS === 'ios') {
        if (s.ios_app_id) await Linking.openURL(`https://apps.apple.com/app/id${s.ios_app_id}?action=write-review`);
        return;
    }
    if (!s.android_package) return;
    try {
        await Linking.openURL(`market://details?id=${s.android_package}&showAllReviews=true`);
    } catch {
        await Linking.openURL(`https://play.google.com/store/apps/details?id=${s.android_package}&showAllReviews=true`);
    }
}

/** A notification that counts toward the rating prompt (`store_review.notifications`). */
export function isReviewNotification(data: any): boolean {
    const rules = settings().notifications;
    if (!Array.isArray(rules) || !rules.length || !data) return false;
    const urls = [data?.content?.entry_url_api, data?.content?.entry_url].filter((u) => typeof u === 'string');
    return rules.some((rule: any) =>
        (!rule?.type || rule.type === data.type) &&
        (!rule?.url_contains || urls.some((url: string) => url.includes(rule.url_contains)))
    );
}
