<?php
// Read through stdin from the root of the installed release. Do not expose site data over HTTP.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$GLOBALS['bx_profiler_disable'] = true;
require 'inc/header.inc.php';

$oRunner = BxDolMigrations::getInstance();
$aStatus = $oRunner->status();
foreach (['pending', 'waiting', 'failures', 'problems'] as $sState) {
    if (!empty($aStatus[$sState])) {
        file_put_contents('php://stderr', "Migration check stopped at $sState. Inspect periodic/migration.php --status.\n");
        exit(1);
    }
}
if ($oRunner->getFailures() || $oRunner->isRefreshPending()) {
    file_put_contents('php://stderr', "Resolve migration failures and pending cache refreshes first.\n");
    exit(1);
}

$aModules = [];
foreach ((new BxDolMigrationsQuery())->getInstalledModules() as $aModule) {
    $aModules[$aModule['name']] = [
        'version' => $aModule['version'],
        'enabled' => (bool)$aModule['enabled'],
        'sync_app' => (bool)$aModule['sync_app'],
    ];
}

$aLedger = $oRunner->getRecorded();
$aFiles = [];
foreach ($oRunner->listMigrations() as $aFile) {
    $sModule = $aFile['module'];
    $sId = $aFile['id'];
    $aRow = $aLedger[$sModule][$sId] ?? [];
    if (($aRow['checksum'] ?? null) !== $aFile['checksum']) {
        file_put_contents('php://stderr', "Missing or changed migration $sModule/$sId\n");
        exit(1);
    }
    $aFiles[] = [
        'module' => $sModule === '' ? 'system' : $sModule,
        'id' => $sId,
        'kind' => $aFile['kind'],
        'checksum' => $aFile['checksum'],
        'status' => $aRow['status'],
        'applied' => $aRow['applied'],
        'attempted' => $aRow['attempted'],
    ];
}

echo json_encode(['modules' => $aModules, 'files' => $aFiles], JSON_THROW_ON_ERROR), "\n";
