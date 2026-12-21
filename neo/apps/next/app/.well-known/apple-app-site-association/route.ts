import { appleAppSiteAssociationResponse } from '../../../lib/app-links';

// The runtime env (APPLE_TEAM_ID) must win over the build's values.
export const dynamic = 'force-dynamic';

export function GET() {
    return appleAppSiteAssociationResponse();
}
