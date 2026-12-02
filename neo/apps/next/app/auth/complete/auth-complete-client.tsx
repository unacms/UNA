'use client';

import { useEffect, useState } from 'react';
import AuthComplete from 'app/ui/molecules/auth/auth-complete';

/**
 * Reads the code from the address and takes it out of the address bar and history before anything else runs, so it
 * isn't left in the history or sent on as a referrer.
 */
export default function AuthCompleteClient() {
    const [code, setCode] = useState<string | null>(null);

    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        window.history.replaceState(null, '', window.location.pathname);
        // eslint-disable-next-line react-hooks/set-state-in-effect -- the address is only known in the browser
        setCode(params.get('code') ?? '');
    }, []);

    return (
        <main className="flex min-h-dvh w-full items-center justify-center bg-background">
            {code === null ? null : <AuthComplete code={code} />}
        </main>
    );
}
