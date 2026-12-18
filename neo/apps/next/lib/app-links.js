import digitalAssetLinks from 'app/customization/config/digital-asset-links';

/**
 * The association files of App Links (Android) and Universal Links (iOS), from
 * `customization/config/digital-asset-links.js`. Read on every request: the runtime env
 * (ANDROID_APP_SIGNING_SHA256, APPLE_TEAM_ID) wins over what the build had.
 */

const HEADERS = {
    'Content-Type': 'application/json',
    'Cache-Control': 'public, max-age=3600',
};

const list = (value) => String(value || '').split(',').map((s) => s.trim()).filter(Boolean);

/** /.well-known/assetlinks.json: [] until the package and a fingerprint are set. */
export function assetLinksResponse() {
    const android = digitalAssetLinks?.android || {};
    const fromEnv = list(process.env.ANDROID_APP_SIGNING_SHA256);
    const fingerprints = fromEnv.length ? fromEnv : (android.sha256CertFingerprints || []).filter(Boolean);
    const body = android.packageName && fingerprints.length
        ? [{
            relation: ['delegate_permission/common.handle_all_urls'],
            target: {
                namespace: 'android_app',
                package_name: android.packageName,
                sha256_cert_fingerprints: fingerprints,
            },
        }]
        : [];
    return new Response(JSON.stringify(body), { headers: HEADERS });
}

/** apple-app-site-association: no `details` until the bundle id is set. */
export function appleAppSiteAssociationResponse() {
    const ios = digitalAssetLinks?.ios || {};
    const team = String(process.env.APPLE_TEAM_ID || ios.teamId || '').trim();
    const details = ios.bundleId
        ? [{ appID: team ? `${team}.${ios.bundleId}` : ios.bundleId, paths: ios.paths || ['*'] }]
        : [];
    return new Response(JSON.stringify({ applinks: { apps: [], details } }), { headers: HEADERS });
}
