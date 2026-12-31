# Optional country hints in the Antispam block log

Administrators can see an approximate two-letter country code beside each known IP address in the web block log. The log stores IPv4 addresses. The lookup uses the current local database, so the result may change after an update. A code describes the network and cannot establish where a member lives.

1. Make the [MaxMind DB reader](https://github.com/maxmind/MaxMind-DB-Reader-php) available to the PHP process serving UNA. For example, use Composer in a separate directory outside the web root to install `maxmind-db/reader:^1.15` and load that directory's `vendor/autoload.php` from the site's PHP bootstrap. Keep the reader and database outside the release tree.
2. Install a [GeoLite2 Country or GeoIP2 Country database](https://dev.maxmind.com/geoip/docs/databases/city-and-country/) as a read-only `.mmdb` file outside the web root. Set the PHP worker environment variable `UNA_MAXMIND_COUNTRY_DB` to its absolute local path. Use [GeoIP Update](https://dev.maxmind.com/geoip/updating-databases/) on the host to keep it current. Keep the download credentials on the host.
3. Enable the country option under **Studio → Antispam → Settings → IP table**. Open the block log and check a known public address. If the log reports that lookup is unavailable, check the reader, the worker environment, the database type and file permissions.

This option starts off. Clearing it stops lookups. The lookup sends no IP addresses to MaxMind, writes no location data and leaves sign-in and registration rules unchanged. Private addresses and missing records keep their plain IP display.
