import { createContext, Suspense, useContext, type ComponentType } from 'react';

/** On the explicit no-script document, a streamed Suspense replacement would
 * stay hidden forever. Keep its navigation links in the initial HTML instead. */
export const FullDocument = createContext(false);

/** A layout that reloaded its own page now handles screen changes for that document. */
export const TakeOverDeferredPage = createContext<(() => boolean) | null>(null);

export function documentMenu<Props extends object>(Component: ComponentType<Props>) {
    return function DocumentMenu(props: Props) {
        const menu = <Component {...props} />;
        return useContext(FullDocument) ? menu : <Suspense fallback={null}>{menu}</Suspense>;
    };
}
