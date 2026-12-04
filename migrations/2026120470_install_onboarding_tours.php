<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Onboarding: the checklist that replaces the setup one (2026112083_onboarding_checklist.sql) takes over the state
 * accounts have of the old "home" tour (hidden or done), and the old rows go. The release fold carries .php files
 * only for a table that install SQL does not fill (sys_accounts_tours holds the accounts' own data), so the two
 * statements are repeated here. Run twice, it changes nothing: no row of the old tour is left.
 */

$oDb = BxDolDb::getInstance();

$oDb->query("UPDATE IGNORE `sys_accounts_tours` SET `tour` = 'sys_onboarding_operator' WHERE `tour` = 'home'");
$oDb->query("DELETE FROM `sys_accounts_tours` WHERE `tour` = 'home'");
