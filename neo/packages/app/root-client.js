'use client'
import { Root } from 'app/root'
import { appStatic } from 'app/lib/app-static'

export function UnavailablePage() {
    return <main id="main-content">{appStatic('page_error', { reset: () => window.location.reload() })}</main>
}

// SSR enabled for faster initial page load - server pre-renders the HTML
// The loading fallback only shows during client-side navigation while chunk loads
/*const RootDyn = dynamic(() => import('app/root').then(m => m.Root), {
    ssr: false,
    loading: () => <Loading />,
})*/
export default function RootClient(props) {
    //return <RootDyn {...props} />
    return <Root {...props} />
}