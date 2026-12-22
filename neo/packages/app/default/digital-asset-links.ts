/**
 * App Links (Android) and Universal Links (iOS) for this site: which app may open its links.
 * Served at /.well-known/assetlinks.json and /.well-known/apple-app-site-association
 * (also /apple-app-site-association). Empty values serve empty lists: links open in the browser.
 * A project sets its own in `customization/config/digital-asset-links.js`.
 *
 * - android.packageName: the app's package; sha256CertFingerprints: Play Console > App integrity >
 *   App signing key certificate (SHA-256; add the upload key for builds installed outside Play).
 *   Env ANDROID_APP_SIGNING_SHA256 (comma-separated) wins over the list.
 * - ios.teamId: Apple Developer > Membership (env APPLE_TEAM_ID wins); ios.bundleId; ios.paths.
 *
 * The host must match the app's intentFilters / associatedDomains.
 */
export type DigitalAssetLinks = {
    android: { packageName: string; sha256CertFingerprints: string[] };
    ios: { teamId: string; bundleId: string; paths: string[] };
};

export const digitalAssetLinksDefault: DigitalAssetLinks = {
    android: {
        packageName: '',
        sha256CertFingerprints: [],
    },
    ios: {
        teamId: '',
        bundleId: '',
        paths: ['*'],
    },
};

export default digitalAssetLinksDefault;
