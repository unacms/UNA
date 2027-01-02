# Custom OAuth Connect

[Issue #2538](https://github.com/unacms/UNA/issues/2538) asks an operator to connect a trusted community that has no dedicated UNA app. This preview adds a web sign-in method for members who already have a UNA account. The other Connect apps keep their own settings.

## Configure a partner

1. Install and enable Custom OAuth Connect. Open the sign-in method on an HTTPS site. Local development also works on localhost.
2. Choose a short name for this partner, for example `community`. Use lowercase letters, digits and underscores, start with a letter and keep it within 32 characters. Register an OAuth authorization code client at the partner. It must support S256 PKCE, a client secret in the token POST body, and a JSON profile endpoint accepting a Bearer token.
3. Register the exact callback URL on that provider. With standard permalinks this is `https://your-site.example/m/custom_oauth/callback/community`. With permalinks disabled use `https://your-site.example/modules/?r=custom_oauth/callback/community`. Include the installation subdirectory, if any. Each partner needs its own callback.
4. Set `UNA_CUSTOM_OAUTH_COMMUNITY` in the PHP worker environment. The suffix is the uppercase partner name. Its JSON value has three string fields, `origin` (for example `https://community.example` with no trailing slash), `client_id` and `client_secret`. Use the partner's actual credentials. Keep the value in the server's secret store. Reload PHP workers after changing it.
5. In Studio open Custom OAuth Connect and save the provider definitions. For a service that returns a permanent member number at `member.id`, the settings could look like this.

```json
{
  "community": {
    "title": "Community",
    "authorize": "/oauth/authorize",
    "token": "/oauth/token",
    "profile": "/api/me",
    "subject": "member.id",
    "scope": "profile"
  }
}
```

Use the paths supplied by the partner under the trusted origin. Paths are absolute, without a query or fragment. Use a permanent, unique ID that the member cannot edit or reassign. Avoid email addresses and display names. Request only the scopes needed to read that ID. Scope is optional. Add another object key and server variable for each additional provider, up to 32. Saving `{}` hides the sign-in method.

## Link and sign in

1. Sign in to UNA in the usual way and open **Account settings → Linked sign-in methods**. Confirm the current UNA password for the chosen provider. Complete authorization on the provider site.
2. Return to the settings page and verify that **Unlink account** is available for that provider. Sign out. Choose **Sign in with a linked account** and select the same service. UNA keeps account locks and two-factor checks.
3. To revoke access, use **Unlink account** and confirm the UNA password. Removing a provider from Studio stops sign-in but leaves existing links available for removal. Changing the UNA password invalidates the link. Unlink it and link again.

The callback accepts only the account, provider and browser session that started the request. Each new authorization replaces the previous pending request and expires after five minutes. UNA exchanges the code on the server and keeps a provider-specific identity hash. Changes to the provider name, origin, client ID, paths, scope or subject require relinking. Rotating the client secret and editing the title leave identity matching unchanged.

The preview has no automatic registration, no matching by email and no native app handoff. Live partner compatibility requires a test with the partner's OAuth server. Providers with separate authorization, token and profile hosts need a dedicated integration.
