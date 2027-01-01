import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Voice typing with the browser's own speech recognition (Web Speech API): no LLM and no UNA request.
 * The language is the browser's. NEO has the same code in
 * neo/packages/app/ui/molecules/ai-agent (dictation.ts, use-dictation.ts), change both together.
 */

export type DictationError = 'denied' | 'failed';

type DictationHandlers = {
    /** All the text recognized since the start, called again as it grows and gets corrected. */
    onText: (text: string) => void;
    onError: (error: DictationError) => void;
};

type DictationSession = { stop: () => void; cancel: () => void };

type RecognitionResultEvent = { results: ArrayLike<ArrayLike<{ transcript: string }>> };

// Declared here: TypeScript's DOM types have no constructor for it.
type Recognition = {
    lang: string;
    continuous: boolean;
    interimResults: boolean;
    processLocally?: boolean;
    onresult: ((event: RecognitionResultEvent) => void) | null;
    onerror: ((event: { error: string }) => void) | null;
    onend: (() => void) | null;
    start: () => void;
    stop: () => void;
    abort: () => void;
};

type RecognitionConstructor = {
    new(): Recognition;
    available?: (options: { langs: string[]; processLocally: boolean }) => Promise<string>;
};

function getRecognition(): RecognitionConstructor | undefined
{
    if (typeof window === 'undefined')
        return undefined;

    const scope = window as unknown as Record<string, RecognitionConstructor | undefined>;
    return scope.SpeechRecognition || scope.webkitSpeechRecognition;
}

// Written without spaces between words.
const UNSPACED_END = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}\p{Script=Thai}]$/u;

/** `text` after `base`, with one space between them where the script uses spaces. */
export function appendDictated(base: string, text: string): string
{
    const added = text.trimStart();
    return base && added && !/\s$/.test(base) && !UNSPACED_END.test(base) ? `${base} ${added}` : base + added;
}

export function startDictation(RecognitionClass: RecognitionConstructor, { onText, onError, onEnd }: DictationHandlers & { onEnd: () => void }): DictationSession
{
    const recognition = new RecognitionClass();
    const lang = navigator.language || 'en-US';
    let started = false;
    let over = false;

    const finish = () => {
        if (over)
            return;
        over = true;
        onEnd();
    };

    recognition.lang = lang;
    recognition.interimResults = true;
    // Chrome on Android repeats earlier phrases in continuous mode, so there it is one phrase per press.
    recognition.continuous = !/Android/i.test(navigator.userAgent);
    recognition.onresult = (event) => {
        if (!over)
            // Chrome starts the next phrase with a space, Safari may not.
            onText(Array.from(event.results, (result) => result[0]?.transcript ?? '').reduce((said, phrase) => appendDictated(said, phrase), ''));
    };
    recognition.onerror = ({ error }) => {
        // Silence and our own abort() are not errors for the person.
        if (over || error === 'no-speech' || error === 'aborted')
            return;
        onError(error === 'not-allowed' || error === 'service-not-allowed' ? 'denied' : 'failed');
    };
    recognition.onend = finish;

    const begin = () => {
        if (over)
            return;
        try {
            recognition.start();
            started = true;
        }
        catch {
            onError('failed');
            finish();
        }
    };

    if (RecognitionClass.available) {
        // Recognize on the device when the browser has the language pack, else with the browser's service.
        RecognitionClass.available({ langs: [lang], processLocally: true })
            .then((status) => { recognition.processLocally = status === 'available'; })
            .catch(() => {})
            .then(begin)
            .catch(finish);
    }
    else {
        // Safari wants start() in the click itself. The microtask is still in it, and lets the caller store the session.
        queueMicrotask(begin);
    }

    const cancel = () => {
        finish();
        if (started)
            recognition.abort();
    };

    return {
        cancel,
        // The last words still arrive after stop().
        stop: () => (started ? recognition.stop() : cancel()),
    };
}

export function useDictation()
{
    const sessionRef = useRef<DictationSession | null>(null);
    const [listening, setListening] = useState(false);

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

    return { supported: !!getRecognition(), listening, start, stop, cancel };
}
