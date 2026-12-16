import { createContext, memo, Suspense, useContext, useState } from 'react';
import { useHydrated } from 'app/context/measure';

export const GuestActions = createContext(false);

// The guest gallery renders its controls as one row. Hydrating its buttons
// independently can remove an action and wrap the counters twice.
export function guestAction(Component) {
    return memo(function GuestAction(props) {
        const gallery = useContext(GuestActions);
        const hydrated = useHydrated();
        // A button opened in More after hydration must never suspend the page.
        const [together] = useState(() => gallery && !hydrated);
        const action = <Component {...props} />;
        return together ? action : <Suspense fallback={null}>{action}</Suspense>;
    });
}
