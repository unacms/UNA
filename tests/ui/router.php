<?php

/**
 * Router for `php -S` that serves UNA the way scripts/docker-compose/nginx.conf does, so the UI tests
 * can run in CI without a web server of their own:
 *
 *   PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . tests/ui/router.php
 *
 * Several workers are needed because UNA requests its own URLs (image transcoding and the like).
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    exit;
}

$sRoot = dirname(__DIR__, 2);
$sUri = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$sQuery = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);

// Folders that only PHP reads. nginx.conf answers 404 for them.
if (preg_match('#^/(storage|logs|tmp|cache|plugins|periodic|samples|template/scripts|modules/boonex/files/data)/#i', $sUri) || preg_match('#^/inc/(?!js/)#i', $sUri)) {
    http_response_code(404);
    exit;
}

if ($sUri === '/favicon.ico')
    $sTarget = '/favicon.php';
elseif (preg_match('#^/api/v2(/(.*))?$#', $sUri, $a))
    $sTarget = '/api_v2.php?_q=' . urlencode($a[2] ?? '');
elseif (preg_match('#^/api/mcp/?$#', $sUri))
    $sTarget = '/api_mcp.php';
elseif (preg_match('#^/\.well-known/oauth-protected-resource(/.*)?$#', $sUri))
    $sTarget = '/api_mcp.php?_wk=protected-resource';
elseif (preg_match('#^/\.well-known/oauth-authorization-server(/.*)?$#', $sUri))
    $sTarget = '/api_mcp.php?_wk=authorization-server';
elseif (preg_match('#^/page/(.*)$#', $sUri, $a))
    $sTarget = '/page.php?i=' . urlencode($a[1]);
elseif (preg_match('#^/m/(.*)$#', $sUri, $a))
    $sTarget = '/modules/index.php?r=' . urlencode($a[1]);
elseif (preg_match('#^/s/([a-zA-Z0-9_]+)/([a-zA-Z0-9.]+)#', $sUri, $a))
    $sTarget = '/storage.php?o=' . $a[1] . '&f=' . $a[2];
elseif ($sUri === '/' || is_file($sRoot . $sUri) || is_dir($sRoot . $sUri))
    return false; // a real file, a directory index or the home page: the built-in server handles it
else
    $sTarget = '/r.php?_q=' . urlencode(ltrim($sUri, '/'));

// Hand the rewritten request to the target script, keeping the original query string.
list($sScript, $sRewriteQuery) = array_pad(explode('?', $sTarget, 2), 2, '');
$sFull = trim($sRewriteQuery . ($sQuery !== '' ? '&' . $sQuery : ''), '&');
parse_str($sFull, $aGet);
$_GET = $aGet + $_GET;
$_REQUEST = $aGet + $_REQUEST;
$_SERVER['QUERY_STRING'] = $sFull;
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $sScript;
$_SERVER['SCRIPT_FILENAME'] = $sRoot . $sScript;

chdir($sRoot);
require $sRoot . $sScript;
