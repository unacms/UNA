import { AppState, Platform } from 'react-native';
import { fetcher } from 'app/lib/fetcher';
import { patchObjectState, socialObjectKey } from 'app/lib/object-state';
import { viewRecorder, type ViewCounted, type ViewRecordItem } from 'app/lib/view-recorder';

/**
 * Plugs the app's recorder into UNA: batches go to `system/record/TemplViewServices` as a POST, the totals UNA
 * answers with go to the views counters on screen (sockets bring the others' views), and what waits is sent when
 * the app goes to the background or the tab is hidden.
 */
let installed = false;

async function send(items: ViewRecordItem[], { unload }: { unload: boolean }): Promise<ViewCounted[]> {
    const body = new FormData();
    body.append('params[]', JSON.stringify({ items }));
    const response = await fetcher(['/api.php?r=system/record/TemplViewServices', null, body], false, {
        keepalive: unload,
        silent: true,
        maxAttempts: 1,
    });
    const counted = response?.data?.counted;
    return Array.isArray(counted) ? counted : [];
}

function onCounted(counted: ViewCounted[]) {
    const ts = Date.now() / 1000;
    for (const item of counted)
        patchObjectState(socialObjectKey('views', item.system, item.object_id), { counter: { count: Number(item.count) || 0 }, ts });
}

export function installViewRecorder() {
    if (installed) return;
    if (Platform.OS === 'web' && typeof window === 'undefined') return;
    installed = true;

    viewRecorder.setOnCounted(onCounted);
    viewRecorder.setTransport(send);

    if (Platform.OS === 'web') {
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') viewRecorder.flush(true);
        });
        window.addEventListener('pagehide', () => viewRecorder.flush(true));
    } else {
        AppState.addEventListener('change', (state) => {
            if (state !== 'active') viewRecorder.flush(true);
        });
    }
}
