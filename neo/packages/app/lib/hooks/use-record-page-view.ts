import { useEffect } from 'react';
import { isViewRecord, viewRecorder } from 'app/lib/view-recorder';
import { installViewRecorder } from 'app/lib/view-recorder-app';
import { useIsFocused } from 'app/lib/hooks/router';

/**
 * Records the view of a page's own content (the page's `views` from UNA) once the page shows, as UNA's site does
 * after the page loaded: never while UNA builds the page. A native page under another one waits until it is focused.
 */
export function useRecordPageView(record: unknown) {
    const focused = useIsFocused();
    const usable = isViewRecord(record);
    const id = usable ? record.system + ':' + record.object_id : '';

    useEffect(() => {
        if (!usable || !focused) return;
        installViewRecorder();
        viewRecorder.record(record);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- the object, not the record's identity
    }, [id, focused]);
}
