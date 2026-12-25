<?php
// Run in a maintenance window on the upgraded site. Without arguments this only reports.
if(PHP_SAPI !== 'cli')
    exit(1);

require dirname(__DIR__, 3) . '/inc/header.inc.php';
require __DIR__ . '/registrations.lib.php';

$aPlan = RegistrationCheck::scan();
foreach($aPlan as $sKey => $fApply)
    echo ($fApply ? 'Missing ' : 'Partial, review manually '), $sKey, PHP_EOL;

if($argc === 1)
    exit(0);

$aKeys = array_unique(array_slice($argv, 2));
if($argv[1] !== '--apply' || !RegistrationCheck::canApply($aKeys, $aPlan)) {
    fwrite(STDERR, "Use --apply followed by one or more exact missing keys from the current report.\n");
    exit(2);
}

foreach($aKeys as $sKey) {
    // Recheck in case a previous provider also supplied this registration.
    [, $sName] = explode(':', $sKey, 2);
    $aCurrent = RegistrationCheck::scan($sName);
    if(isset($aCurrent[$sKey]))
        $aCurrent[$sKey]();
}

$aRemaining = array_intersect($aKeys, array_keys(RegistrationCheck::scan()));
if($aRemaining) {
    fwrite(STDERR, 'Review incomplete registrations ' . implode(', ', $aRemaining) . PHP_EOL);
    exit(1);
}

echo 'Verified ', count($aKeys), " registrations.\n";
