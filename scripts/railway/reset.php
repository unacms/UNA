<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Railway: empty the site's database, for a fresh install on request (UNA_DB_RESET in
 * entrypoint.sh, which decides whether to run it). Drops every table and view of the database
 * in DB_NAME; the database itself stays, since the service's user may not be allowed to create
 * one. Reads the connection from the DB_* variables that entrypoint.sh exports, because the
 * site's header may be gone or point at tables that are about to go.
 */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$m = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'), (int)(getenv('DB_PORT') ?: 3306));
$m->query('SET FOREIGN_KEY_CHECKS = 0');

$iTables = $iViews = 0;
foreach ($m->query('SHOW FULL TABLES')->fetch_all() as [$sName, $sType]) {
    $sQuoted = '`' . str_replace('`', '``', $sName) . '`';
    if ($sType === 'VIEW') {
        $m->query("DROP VIEW IF EXISTS $sQuoted");
        $iViews++;
    } else {
        $m->query("DROP TABLE IF EXISTS $sQuoted");
        $iTables++;
    }
}

$m->query('SET FOREIGN_KEY_CHECKS = 1');
fwrite(STDERR, "[reset] dropped $iTables table(s) and $iViews view(s) from " . getenv('DB_NAME') . "\n");
