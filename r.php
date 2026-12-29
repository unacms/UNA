<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

require_once('./inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

bx_import('BxDolLanguages');

$sRequest = ltrim($_GET['_q'], '/');
$sPath = parse_url(BX_DOL_URL_ROOT, PHP_URL_PATH);
if ($sPath && '/' != $sPath)
    $sRequest = bx_ltrim_str($sRequest, rtrim($sPath, '/'));

// The MCP server and what its clients read to sign in, on a web server whose config has no rewrites for them
// (an nginx set up before UNA had them): they work without a change there.
if (preg_match('#^/?(?:api/mcp/?|\.well-known/oauth-(protected-resource|authorization-server)(?:/.*)?)$#', $sRequest, $aMatches)) {
    unset($_GET['_q']);
    if (isset($aMatches[1]))
        $_GET['_wk'] = $aMatches[1];
    require_once('./api_mcp.php');
    exit;
}

check_logged();

$aRewriteRules = BxDolRewriteRulesQuery::getActiveRules();
foreach ($aRewriteRules as $a) {
    if (preg_match('#'.$a['preg'].'#i', $sRequest, $aMatches)) {
        BxDolService::callSerialized($a['service'], $aMatches);
        exit;
    }
}

if (!BxDolPage::processSeoLink($sRequest)) {
    BxDolTemplate::getInstance()->displayPageNotFound();
}

/** @} */
