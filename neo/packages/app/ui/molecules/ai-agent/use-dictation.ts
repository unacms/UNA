'use client';

import { useCallback, useEffect, useRef, useState, useSyncExternalStore } from 'react';
import { getRecognition, startDictation, type DictationHandlers, type DictationSession } from './dictation';

const subscribeNever = () => () => {};
const isSupported = () => !!getRecognition();
const isSupportedOnServer = () => false;

/** Voice typing for the composer (see dictation.ts). Native: use-dictation.native.ts. */
export function useDictation() {
    const sessionRef = useRef<DictationSession | null>(null);
    const [listening, setListening] = useState(false);
    // Known only in the browser: the server's markup has no button.
    const supported = useSyncExternalStore(subscribeNever, isSupported, isSupportedOnServer);

    /** Stop at once and drop what has not arrived yet. */
    const cancel = useCallback(() => sessionRef.current?.cancel(), []);
    const stop = useCallback(() => sessionRef.current?.stop(), []);

    const start = useCallback((handlers: DictationHandlers) => {
        const RecognitionClass = getRecognition();
        if (!RecognitionClass)
            return;

        sessionRef.current?.cancel();
        const session = startDictation(RecognitionClass, {
            ...handlers,
            onEnd: () => {
                if (sessionRef.current !== session)
                    return;
                sessionRef.current = null;
                setListening(false);
            },
        });
        sessionRef.current = session;
        setListening(true);
    }, []);

    useEffect(() => cancel, [cancel]);

    return { supported, listening, start, stop, cancel };
}
