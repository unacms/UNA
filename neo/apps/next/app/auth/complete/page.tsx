import AuthCompleteClient from './auth-complete-client';

/** Where UNA sends the browser back after a sign-in on its pages (`app/lib/auth-handoff`). */
export const metadata = {
    title: 'Sign in',
    robots: { index: false, follow: false },
    referrer: 'no-referrer',
};

export default function AuthCompletePage() {
    return <AuthCompleteClient />;
}
