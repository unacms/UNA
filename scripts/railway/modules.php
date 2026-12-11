<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Railway: install and enable every module of the image that the database doesn't have yet.
 * Runs from entrypoint.sh on every container start, after the migrations. A site installed
 * before a module was added to the repository (or with a shorter module list) would otherwise
 * never get it: migrations only change modules that are installed.
 *
 * Left out, as the web installer leaves them out: deprecated and discontinued modules
 * (BxDolInstallSiteConfig::$aHiddenModules), and modules with their own composer.json whose
 * vendor folder is missing. Also left out: the modules in UNA_SKIP_MODULES (names or URIs,
 * comma separated), by default those that call an outside service on every change of content
 * and need it configured first. Set UNA_SKIP_MODULES to "-" to skip none.
 *
 * Studio's installer does the work, so each module's migrations are recorded as done. A module
 * that fails is logged and the others go on; the next start tries it again.
 */

$_SERVER['HTTP_HOST'] = getenv('RAILWAY_PUBLIC_DOMAIN') ?: 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$GLOBALS['bx_profiler_disable'] = true;
define('BX_DOL_CRON_EXECUTE', '1'); // Studio's installer runs operations directly, not as a scheduled job

$sRoot = rtrim(getenv('UNA_ROOT_DIR') ?: '/var/www/html/', '/') . '/';

// UNA_HEADER: another install's header, for running this outside the image.
require_once(getenv('UNA_HEADER') ?: $sRoot . 'inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php'); // MsgBox() and the like, which some installers call, as the installer loads it

// Not BX_DOL_INSTALL: with it, BxDolDb::error() ends the process on the first failed query of a
// module's SQL, which would stop every module after it.
define('BX_INSTALL_DIR_MODULES', BX_DIRECTORY_PATH_MODULES);
require_once($sRoot . 'install/classes/BxDolInstallSiteConfig.php');
require_once($sRoot . 'install/classes/BxDolInstallModulesTools.php');

function modulesLog(string $s): void
{
    fwrite(STDERR, "[modules] $s\n");
}

// Read every time, not from BxDolModuleQuery's memory cache: installing a module's dependency
// adds a row that the cache would not show.
function isInstalled(string $sName): bool
{
    $oDb = BxDolDb::getInstance();
    return (int)$oDb->getOne($oDb->prepare("SELECT `id` FROM `sys_modules` WHERE `name` = ? LIMIT 1", $sName)) > 0;
}

// Left out as the web installer leaves it out, or by UNA_SKIP_MODULES.
function isLeftOut(array $aConfig, array $aSkip, BxDolInstallModulesTools $oTools): bool
{
    if (BxDolInstallSiteConfig::isHiddenModule($aConfig) || in_array($aConfig['name'], $aSkip, true) || in_array($aConfig['home_uri'], $aSkip, true))
        return true;
    if (!$oTools->hasDependencies($aConfig)) {
        modulesLog($aConfig['name'] . ': its vendor folder is missing; left out');
        return true;
    }
    return false;
}

// A dependency is given by module name or by URI.
function nameOf(array $aAll, string $sNameOrUri): string
{
    if (isset($aAll[$sNameOrUri]))
        return $sNameOrUri;
    foreach ($aAll as $sName => $aConfig)
        if ($aConfig['home_uri'] === $sNameOrUri)
            return $sName;
    return $sNameOrUri;
}

$sSkip = getenv('UNA_SKIP_MODULES');
$aSkip = $sSkip === false ? ['bx_elasticsearch', 'bx_opencv'] : array_filter(array_map('trim', explode(',', $sSkip)), fn($s) => $s !== '' && $s !== '-');

$oTools = new BxDolInstallModulesTools();

$aAll = $oTools->getModules();
$aWanted = [];
foreach ($aAll as $sName => $aConfig) {
    if (isLeftOut($aConfig, $aSkip, $oTools) || isInstalled($sName))
        continue;
    $aWanted[] = $aConfig['home_uri'];
}

if (!$aWanted) {
    modulesLog('nothing missing');
    exit(0);
}

BxDolLanguages::getInstance();
$oUtils = BxDolStudioInstallerUtils::getInstance();
$oDb = BxDolDb::getInstance();
$iInstalled = $iFailed = 0;
// Dependencies come first. A dependency that is left out, or failed, is not installed, and
// neither is a module that needs it: the installer would refuse it anyway.
foreach ($oTools->getInstallOrder($aAll, $aWanted, BX_INSTALL_FIRST_MODULE) as $aConfig) {
    if (isInstalled($aConfig['name']) || !in_array($aConfig['home_uri'], $aWanted, true) && isLeftOut($aConfig, $aSkip, $oTools))
        continue;

    $sMissing = '';
    foreach (array_keys($aConfig['dependencies'] ?? []) as $sDependency)
        if (!isInstalled(nameOf($aAll, $sDependency))) {
            $sMissing = $sDependency;
            break;
        }
    if ($sMissing !== '') {
        modulesLog($aConfig['name'] . " left out: it needs $sMissing, which is not installed");
        continue;
    }

    // One commit per module, as the installer does: a module adds thousands of language strings.
    // A failed one is rolled back, as far as its table changes (which commit at once) allow.
    $oDb->query("SET autocommit = 0");
    try {
        $a = $oUtils->perform($aConfig['home_dir'], 'install', ['auto_enable' => true, 'html_response' => false]);
    }
    catch (Throwable $e) {
        $a = ['message' => $e->getMessage()];
    }
    $bOk = isset($a['code']) && $a['code'] === BX_DOL_STUDIO_IU_RC_SUCCESS;
    $oDb->query($bOk ? "COMMIT" : "ROLLBACK");
    $oDb->query("SET autocommit = 1");

    if ($bOk) {
        modulesLog($aConfig['name'] . ' installed');
        $iInstalled++;
    } else {
        modulesLog($aConfig['name'] . ' failed: ' . trim(strip_tags(html_entity_decode($a['message'] ?? 'unknown error'))));
        $iFailed++;
    }
}

modulesLog("$iInstalled installed, $iFailed failed");
exit($iFailed ? 1 : 0);
