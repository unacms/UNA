<?php defined('BX_DOL') or die('hack attempt');

require_once BX_DIRECTORY_PATH_INC . 'profiles.inc.php';

if (empty($GLOBALS['aModule']['enabled'])) {
    http_response_code(404);
    return;
}

check_logged();
BxDolRequest::processAsAction($GLOBALS['aModule'], $GLOBALS['aRequest']);
