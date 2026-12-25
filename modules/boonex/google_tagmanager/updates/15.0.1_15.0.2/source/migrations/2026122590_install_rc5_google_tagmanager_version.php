<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 *
 * The version of the module, as its update pack (15.0.1 to 15.0.2) leaves it. Database only: only a module that has
 * the old version gets the new one, and files come with git or with the pack.
 */

// An update pack sets the version itself once all of it went through; written here, a pack that then failed
// could not be run again (its version_from would no longer match).
if (method_exists('BxDolMigrations', 'isUpdatePack') && BxDolMigrations::isUpdatePack())
    return;

BxDolMigrationsHelper::moduleUpdated('google_tagmanager', '15.0.1', '15.0.2');
