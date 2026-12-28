<?php 
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    AzureConnect Azure Connect
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(
    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_azrcon',
    'title' => 'Microsoft Entra',
    'note' => 'Sign in with Microsoft Entra ID or External ID',
    'version' => '15.0.0',
    'vendor' => 'UNA INC',
    'help_url' => 'https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app',

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/azure_connect/',
    'home_uri' => 'azrcon',

    'db_prefix' => 'bx_azrcon_',
    'class_prefix' => 'BxAzrCon',

    /**
     * Category for language keys.
     */
    'language_category' => 'Azure Connect',

    /**
     * Installation/Uninstallation Section.
     */
    'install' => array(
        'execute_sql' => 1,
        'update_languages' => 1,
    ),
    'uninstall' => array (
        'execute_sql' => 1,
        'update_languages' => 1,
    ),
    'enable' => array(
        'execute_sql' => 1,
        'clear_db_cache' => 1,
    ),
    'disable' => array (
        'execute_sql' => 1,
        'clear_db_cache' => 1,
    ),

    /**
     * Dependencies Section
     */
    'dependencies' => array(),
);

/** @} */
