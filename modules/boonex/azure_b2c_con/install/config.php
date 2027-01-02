<?php 
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    AzureB2CConnect Azure B2C Connect
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(
    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_azrb2c',
    'title' => 'Azure B2C Connect',
    'note' => 'Azure B2C login, join with an Azure B2C account',
    'version' => '15.0.0',
    'deprecated' => ['replaced_by' => 'bx_azrcon'],
    'vendor' => 'UNA INC',
    'help_url' => '',

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/azure_b2c_con/',
    'home_uri' => 'azrb2c',

    'db_prefix' => 'bx_azrb2c_',
    'class_prefix' => 'BxAzrB2C',

    /**
     * Category for language keys.
     */
    'language_category' => 'Azure B2C Connect',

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

    /**
     * PHP libraries the module needs (class => composer package), installed with UNA's composer.json.
     */
    'php_classes' => array(
        'Alancting\\Microsoft\\JWT\\AzureAd\\AzureAdConfiguration' => 'alancting/php-microsoft-jwt',
    ),
);

/** @} */
