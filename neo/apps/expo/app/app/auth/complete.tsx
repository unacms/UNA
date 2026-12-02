import { useState } from 'react';
import { Redirect, useLocalSearchParams } from 'app/lib/hooks/router';
import { View } from 'app/design/view';
import AuthComplete from 'app/ui/molecules/auth/auth-complete';

/**
 * `neo://app/auth/complete?code=...`: the end of a sign-in on UNA's pages (`app/lib/auth-handoff`). iOS hands that
 * address to the auth session only; Android also opens it as a link, and then this screen or the session's button,
 * whichever comes first, exchanges the code. Without it the link went to the catch-all as a UNA page.
 */
export default function AuthCompleteScreen() {
    const { code } = useLocalSearchParams<{ code?: string }>();
    const [done, setDone] = useState(false);

    if (done) return <Redirect href="/tab0" />;

    return (
        <View className="flex-1 bg-background">
            <AuthComplete
                code={typeof code === 'string' ? code : ''}
                onNothingToDo={() => setDone(true)}
                go={() => setDone(true)}
            />
        </View>
    );
}
