<?php
// Local delivery only. Never accept an HTTP body or read a sender from mail headers.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$sInput = stream_get_contents(STDIN, 65537);
if (!$sInput || mb_strlen($sInput, '8bit') > 65536 || !is_array($aMail = json_decode($sInput, true, 4))) {
    exit(1);
}

require_once dirname(__DIR__, 3) . '/inc/header.inc.php';
require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';
BxDolLanguages::getInstance();

if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_convos')) {
    exit(1);
}

$oModule = BxDolModule::getInstance('bx_convos');
bx_import('EmailReply', $oModule->_aModule);
exit((new BxCnvEmailReply($oModule))->receive($aMail) ? 0 : 1);
