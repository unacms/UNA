# UNA public posts for Zapier

This private integration reads one UNA site through the [preview API v2](../../docs/api-v2.md). It makes guest requests without an account, token or cookies. It supports two operations.

| Operation | Result |
| --- | --- |
| New Public Post | Polls the newest posts. Zapier uses the post ID to [recognize previously seen items](https://docs.zapier.com/integrations/build/deduplication). Editing an existing post keeps its ID. |
| Find Public Post | Looks up one positive post ID. A missing, forbidden or unpublished post returns no matches. The detail endpoint can count a view. |

Both return only the ID, title, summary, post URL and publication date. Posts must be published with a public audience. Private and context-only posts stay out even when a guest can view the context. An unexpected payload or a generic error page fails the request. Neither operation edits content.

## Configure a private version

1. On the target site, enable Posts, the API and API v2 in Studio. Confirm that a signed-out visit to `/api/v2/posts` on the site returns a JSON list.
2. From this directory, use Node.js 22 and run the local checks below. Keep the integration private. Follow the [Zapier CLI guide](https://docs.zapier.com/integrations/build-cli/overview) to register an integration in your own account when ready.
3. Set the version's environment variable `UNA_SITE_URL` to the public HTTPS site root, including any installation subdirectory. For example, use `https://example.org/community/`. Use the canonical host without credentials, query parameters, fragments or redirects. The site address belongs to the operator. Zap inputs cannot change it.
4. Use a separate integration for each site so that IDs from different sites never share a polling history. Check that the newest public post appears in a test poll, then try its ID and a private post ID in the search.

## Local checks

```sh
npm ci --ignore-scripts
npm test
npx --package=zapier-platform-cli@19.4.0 zapier-platform validate --without-style
```

The tests use simulated responses. These checks do not register, upload or publish an integration. The SDK dependency override pins the patched semver release until the SDK updates its pin.

## Limits

Each poll returns up to 50 distinct posts and reads at most three API pages, including empty pages with a continuation cursor. A burst larger than this window can miss posts between polls. This integration is unsuitable for a full archive. HTTP errors such as a disabled API, rate limit or outage fail the request so operators can distinguish them from an empty feed.
