<?php

/**
 * Create the accounts the UI tests log in as (the installer makes only the administrator).
 * Run after the install, from the repository root:
 *
 *   php tests/ui/seed.php <password> <email> [<email> ...]
 *
 * The accounts are confirmed members with the account profile only; the tests create the person profiles.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$aArgs = array_slice($argv, 1);
if (count($aArgs) < 2) {
    fwrite(STDERR, "Usage: php tests/ui/seed.php <password> <email> [<email> ...]\n");
    exit(1);
}
$sPassword = array_shift($aArgs);

ob_start();

if (empty($_SERVER['HTTP_HOST']))
    $_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$GLOBALS['bx_profiler_disable'] = true;

// Confirmation mail has nowhere to go in CI. Treat a send as done.
ini_set('sendmail_path', '/bin/true');

define('BX_SKIP_INSTALL_CHECK', 1);
require_once dirname(__DIR__, 2) . '/inc/header.inc.php';

bx_import('BxDolLanguages');

foreach (array_unique($aArgs) as $sEmail) {
    $oAccount = BxDolAccount::getInstance($sEmail);
    if (!$oAccount) {
        $aResult = bx_instance('BxTemplAccountForms')->createAccount([
            'name' => strstr($sEmail, '@', true),
            'email' => $sEmail,
            'password' => $sPassword,
        ], BX_PROFILE_ACTION_AUTO, false);

        if (empty($aResult['account_id'])) {
            fwrite(STDERR, "Account {$sEmail} was not created: " . ($aResult['error'] ?? 'unknown') . "\n");
            exit(1);
        }

        $oAccount = BxDolAccount::getInstance((int)$aResult['account_id'], true);
    }

    if ($oAccount && !$oAccount->isConfirmedEmail())
        $oAccount->updateEmailConfirmed(true, false);

    if (!$oAccount || !$oAccount->isConfirmedEmail()) {
        fwrite(STDERR, "Account {$sEmail} is not confirmed.\n");
        exit(1);
    }

    fwrite(STDOUT, "Seeded {$sEmail}.\n");
}
