import { appleAppSiteAssociationResponse } from '../../lib/app-links';

// iOS also asks for the file at the root (proxy.js passes it through).
export const dynamic = 'force-dynamic';

export function GET() {
    return appleAppSiteAssociationResponse();
}
