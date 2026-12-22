import { assetLinksResponse } from '../../../lib/app-links';

// The runtime env (ANDROID_APP_SIGNING_SHA256) must win over the build's values.
export const dynamic = 'force-dynamic';

export function GET() {
    return assetLinksResponse();
}
