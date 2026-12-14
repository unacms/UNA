# Let the web server answer known misses

On a busy UNA site, a request for a missing file can still start PHP, open a
database connection and check a session. If access logs show two specific
unused paths receiving repeated traffic, the web server can answer them
directly. This is optional. The default UNA configuration stays unchanged.

These examples assume UNA is installed at the domain root. Use them only
after confirming that the site has no handler, redirect, alias or planned
integration for either path. Remove any name you cannot rule out. Leave
existing access restrictions in place. If your host sends 404 errors to PHP,
configure a static error response for these misses before using this recipe.

## Apache

In the site's [root .htaccess](../.htaccess), insert this rule immediately
after the existing file and directory bypass and before the catch-all that
rewrites to `r.php`. Keep the existing special routes ahead of it.

```apache
RewriteRule ^(?:wp-login|xmlrpc)\.php$ - [R=404,L]
```

The 404 status ends the request without a browser redirect. Apache's default
error body needs no file. Check any inherited `ErrorDocument 404` as well.

## nginx

In the [example nginx server](../scripts/docker-compose/nginx.conf), PHP
paths use a separate location. Insert this block **inside** the existing
`location ~ \.php$`, before the FastCGI directives. Keep its root, access
controls and PHP handler intact. A rule in `location /` alone will miss these
requests. If your host already returns a local 404 for missing scripts, no
change is needed.

```nginx
set $una_missing_script "";
if (!-e $request_filename) {
    set $una_missing_script $uri;
}
if ($una_missing_script ~ ^/(?:wp-login|xmlrpc)\.php$) {
    return 404;
}
```

This adds a filesystem check to PHP requests. Check any inherited `error_page`
and measure the effect on your server. Keep the expressions case-sensitive
and anchored. Broad rules for dots can intercept Wiki paths, robots and
sitemap requests or discovery endpoints.

## Verify on staging

1. Save the original configuration. Validate the server configuration and
   reload it as appropriate. Apache reads per-directory rules on request,
   so a configuration syntax check alone is insufficient.
2. Request each missing path with and without a query string. Expect HTTP 404,
   no redirect and no matching request in the PHP or upstream log, including
   any error handler.
3. Compare the home page, a custom URL, a Wiki link, an existing PHP file,
   OAuth discovery, `/ROBOTS.TXT`, `/SITEMAP.XML` and an ordinary unknown page
   with their previous behaviour. Check both guest and signed-in navigation.
4. Compare matching requests reaching PHP per hour and CPU time under similar
   traffic. Remove the snippet and reload if a valid path changes or the
   extra checks outweigh the savings.
