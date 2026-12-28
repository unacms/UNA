# Members Map

## Market description

Show where members have chosen to share their approximate area. Members Map groups nearby profiles into counts and displays them on an interactive map. Members decide when to join and can stop sharing from the same block. The map uses UNA’s bundled Leaflet library and your site’s tile provider.

## Add the map to a page

1. Install Members Map in Studio. In Pages, copy the Members Map service block to a web page that members can revisit to stop sharing.
2. In the app settings, choose the map center, zoom, sharing duration and refresh interval. The existing time window now limits each new share. A duration of zero stops new shares. Existing shares retain the expiry members agreed to. A refresh interval of zero updates the map only on page load.
3. Check the page as a guest and as a member with a city and coordinates in their profile. Guests can see counts. Only the current profile can choose **Share my area** or **Stop sharing**.

## What gets shared

The public data feed returns up to 500 areas with the most participating profiles. It includes only rounded latitude, rounded longitude and a profile count. Treat these counts as public even when the block is on a members-only page. A single participant can appear as a count of one. Someone who knows the community may infer who it is.

Before saving, the app snaps the current profile location to a quarter-degree grid, about 28 km north to south. This represents an approximate area and can fall outside the member’s city. No city name, street, profile name or IP address goes into the feed. The browser requests tiles from the configured provider, which can see the browser’s network address and requested map area.

Sharing ends on withdrawal, a profile edit, profile deletion or expiry. A viewer who already has the page open sees changes at the next refresh. The app stores a profile ID, rounded point and expiry. Expired points leave the feed immediately. Each new share removes up to 100 expired records. A profile can have only one record.

## Upgrading

Old signup coordinates do not count as consent. An upgrade disconnects the signup lookup and leaves the old data table unused. Review your retention policy for those historical records. A fresh installation creates only the new sharing table.

This release provides the UNA web block. It does not add a native app map.
