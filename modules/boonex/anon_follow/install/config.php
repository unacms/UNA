<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    AnonymousFollow Anonymous Follow
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(
    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_anon_follow',
    'title' => 'Guest follow',
    'note' => 'Replaced by private follows for signed-in members in the system settings.',
    'version' => '9.0.2.DEV',
    'deprecated' => array('replaced_by' => 'system'),
    'vendor' => 'UNA INC',
    'help_url' => '',

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/anon_follow/',
    'home_uri' => 'anon_follow',

    'db_prefix' => 'bx_anon_follow_',
    'class_prefix' => 'BxAnonFollow',

    /**
     * Category for language keys.
     */
    'language_category' => 'Anonymous Follow',

    
    /**
      * Menu triggers.
      */
    'menu_triggers' => array(
        'trigger_profile_view_actions',
        'trigger_profile_snippet_meta',
    ),
    
    /**
     * Installation/Uninstallation Section.
     */
    'install' => array(
        'check_dependencies' => 1,
        'execute_sql' => 1,
        'update_languages' => 1,
    ),
    'uninstall' => array (
        'execute_sql' => 1,
        'update_languages' => 1,
    ),
    'enable' => array(
        'check_dependencies' => 1,
        'execute_sql' => 1,
        'clear_db_cache' => 1,
    ),
    'enable_success' => array(
        'process_menu_triggers' => 1,
        'clear_db_cache' => 1,
    ),
    'disable' => array(
        'execute_sql' => 1,
        'clear_db_cache' => 1,
    ),
);

/** @} */
