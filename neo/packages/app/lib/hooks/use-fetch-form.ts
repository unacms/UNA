import { useState, useEffect, useEffectEvent, useRef } from 'react';
import { fetcher } from 'app/lib/fetcher';

export type FormFetchOutcome = {
    id: number;
    kind: 'data' | 'error' | 'aborted';
};

/** POST `postData` to `url` whenever it changes; aborts on endpoint change / unmount. */
export default function useFetchForm(url: string | null | undefined, postData: BodyInit | null | undefined) {
    const [data, setData] = useState<any>(null);
    const [error, setError] = useState<unknown>(null);
    const [outcome, setOutcome] = useState<FormFetchOutcome | null>(null);
    const request = useRef<AbortController | null>(null);
    const outcomeSeq = useRef(0);

    const recordOutcome = (kind: FormFetchOutcome['kind']) => {
        outcomeSeq.current += 1;
        setOutcome({ id: outcomeSeq.current, kind });
    };

    const submit = useEffectEvent(async (body: BodyInit, signal: AbortSignal) => {
        if (!url) return null;
        return fetcher([url, '', body], false, { signal });
    });

    // Changing endpoints cancels old work without replaying a submitted POST.
    useEffect(() => {
        return () => {
            if (request.current && !request.current.signal.aborted) {
                request.current.abort();
                recordOutcome('aborted');
            }
        };
    }, [url]);

    useEffect(() => {
        if (!postData) return;
        const controller = new AbortController();
        request.current = controller;
        submit(postData, controller.signal).then((response) => {
            if (controller.signal.aborted) return;
            if (request.current === controller) request.current = null;
            if (response) {
                setError(null);
                setData(response);
                recordOutcome('data');
            } else {
                setError(new Error('Empty response'));
                recordOutcome('error');
            }
        }).catch((err) => {
            if (controller.signal.aborted) return;
            if (request.current === controller) request.current = null;
            setError(err instanceof Error ? err : new Error(String(err || 'Request failed')));
            recordOutcome('error');
        });
        return () => {
            if (request.current === controller) request.current = null;
            controller.abort();
        };
    }, [postData]);

    return { data, error, outcome };
}
