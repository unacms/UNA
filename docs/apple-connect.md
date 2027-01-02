# Apple Connect

Apple Connect is an optional Preview module for UNA web. Members use an Apple Account as an additional way to sign in. They keep their ordinary UNA password. The module does not register a native or NEO sign-in method.

## Set up the website

1. Enable Apple Connect in Studio on a site with a public HTTPS domain. Keep a working site sign-in method for account recovery.
2. [Configure Sign in with Apple for the web](https://developer.apple.com/help/account/capabilities/configure-sign-in-with-apple-for-the-web/). Associate a Services ID with your primary App ID and register the site's domain and exact return URL. For standard UNA permalinks the path is `/m/apple_connect/callback`. With permalinks off it is `/modules/?r=apple_connect/callback`. Include any site subdirectory. Recheck the registered URL after changing domains or permalink settings.
3. Enter the Services ID in Studio under Apple Connect. Give the PHP worker a current Apple client secret for that ID in `UNA_APPLE_CLIENT_SECRET`. Generate the signed client secret outside UNA. Keep the signing key out of the web root, Studio and source control. Rotate the secret before expiry and restart workers to load it. The site hides this sign-in method if the secret is absent, expired or for a different Services ID.
4. Allow outbound HTTPS to Apple's [token and public key endpoints](https://appleid.apple.com/.well-known/openid-configuration). Exclude callback query strings from access logs. Check the return URL and test the entire flow with a dedicated Apple Account before rollout.

## Link, sign in and unlink

Open **Account settings → Apple Account**. Confirm the password for this site and choose **Link Apple Account**. Finish signing in with Apple in the same browser. Sign out of UNA and choose **Sign in with Apple** to return. The site still applies its account restrictions and two-step verification.

First-time visitors without a link can sign in or sign up through the normal UNA pages. They then link Apple in account settings. This preserves the site's own registration and verification rules. No Apple email or name is requested. The local record holds the account ID, password change time and a digest of the Services ID and Apple subject. Two members cannot link the same Apple identity.

To remove the link, confirm the site password and choose **Unlink Apple Account**. Unlinking removes the local association. Members can separately manage authorizations at Apple. A password change invalidates the old association. Unlink and link again to resume using Apple. Deleting an account removes its association while the module is enabled.

## Verification

The authorization code and session state are valid for one exchange. UNA checks the [identity token](https://developer.apple.com/documentation/signinwithapple/verifying-a-user) against Apple's public keys, issuer, Services ID, timestamps and request nonce. The module does not persist Apple tokens.

The integration cases in `tests/integration/modules/boonex/apple_connect` use a simulated issuer and a temporary signing key. For live acceptance, verify cancellation, a first-time visit, a returning member with two-step verification, unlinking and sign-in after secret rotation. A cancelled or rejected request must never change an account link.
