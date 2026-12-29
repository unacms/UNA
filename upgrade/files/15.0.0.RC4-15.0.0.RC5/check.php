<?php

if (PHP_VERSION_ID < 80300)
    return 'This update requires PHP 8.3 or later. The server runs PHP ' . PHP_VERSION . '.';

$mixCheckResult = 'Update can not be applied';

$sVer = $this->oDb->getOne("SELECT `version` FROM `sys_modules` WHERE `name` = 'system'");
if ('15.0.0.RC4' == $sVer || '15.0.0-RC4' == $sVer)
    $mixCheckResult = true;

return $mixCheckResult;
