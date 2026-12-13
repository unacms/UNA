<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * For scripts/release/fold.sh: runs the baselines that fold.php wrote under <dir> on the database
 * UNA_DB_NAME names (a fold_* copy), with BxDolMigrations, twice, so that a second run shows
 * that they change nothing more. Every folder counts as an enabled module with sync_app on.
 *
 *   UNA_DB_NAME=fold_check UNA_DB_USER=root UNA_DB_PWD=root php scripts/release/fold-apply.php <dir>
 */

if (PHP_SAPI !== 'cli' || !preg_match('/^fold_\w+$/', (string)getenv('UNA_DB_NAME')))
{
    fwrite(STDERR, "fold-apply.php: run it from the command line on a fold_* database\n");
    exit(1);
}

$sDir = rtrim($argv[1] ?? '', '/');
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';

// The database has the modules' alert handlers without the modules being set up: none while UNA starts.
$oPdo = new PDO((getenv('FOLD_DSN') ?: 'mysql:host=mysql') . ';dbname=' . getenv('UNA_DB_NAME'), getenv('UNA_DB_USER') ?: 'root', getenv('UNA_DB_PWD') ?: 'root');
// Hide the alert registrations with their handlers. Otherwise startup dispatches to missing IDs.
$oPdo->exec('RENAME TABLE `sys_alerts_handlers` TO `fold_held_handlers`, `sys_alerts` TO `fold_held_alerts`');
try {
    $oPdo->exec('CREATE TABLE `sys_alerts_handlers` LIKE `fold_held_handlers`');
    $oPdo->exec('CREATE TABLE `sys_alerts` LIKE `fold_held_alerts`');
    require_once __DIR__ . '/../../inc/header.inc.php';
}
finally {
    $oPdo->exec('DROP TABLE IF EXISTS `sys_alerts_handlers`, `sys_alerts`');
    $oPdo->exec('RENAME TABLE `fold_held_handlers` TO `sys_alerts_handlers`, `fold_held_alerts` TO `sys_alerts`');
}

$aSources = [];
if (is_dir("$sDir/migrations"))
    $aSources[] = ['scope' => 'common', 'module' => '', 'dir' => "$sDir/migrations", 'lang_category' => '', 'enabled' => true, 'sync_app' => true];
foreach (glob("$sDir/modules/*/*/migrations") as $sFolder) {
    $sConfig = BX_DIRECTORY_PATH_ROOT . substr(dirname($sFolder), strlen($sDir) + 1) . '/install/config.php';
    if (!is_file($sConfig) || !preg_match("/'name'\s*=>\s*'([^']+)'/", (string)file_get_contents($sConfig), $m))
    {
        fwrite(STDERR, "fold-apply.php: no module name for $sFolder\n");
        exit(1);
    }
    $aSources[] = ['scope' => 'module', 'module' => $m[1], 'dir' => $sFolder, 'lang_category' => '', 'enabled' => true, 'sync_app' => true];
}

$oDb = BxDolDb::getInstance();
$oDb->query('DROP TABLE IF EXISTS `fold_ledger`');
$oDb->query('CREATE TABLE `fold_ledger` LIKE `sys_migrations`');
$oQuery = new BxDolMigrationsQuery('fold_ledger');
foreach ([1, 2] as $iRun) {
    $oMigrations = new BxDolMigrations($oQuery, $aSources, function (string $s) {
        if (!preg_match('/ (applied|recorded: .*)$|does not exist; nothing to change$/', $s))
            fwrite(STDERR, "  $s\n");
    }, '99.0.0', 'dev');
    $aResult = $oMigrations->run(function () { return ''; });
    echo "run $iRun: " . count($aResult['applied']) . " applied\n";
    if ($aResult['failed'] !== '' || $aResult['problems']) {
        fwrite(STDERR, "fold-apply.php: {$aResult['failed']} failed: {$aResult['error']}" . implode("\n", $aResult['problems']) . "\n");
        exit(1);
    }
    $oDb->query('TRUNCATE `fold_ledger`');
}
$oDb->query('DROP TABLE `fold_ledger`');
