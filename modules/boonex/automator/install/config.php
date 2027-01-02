<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

$aConfig = array(
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_automator',
    'title' => 'Automator',
    'note' => 'Send scheduled email to newsletter subscribers',
    'preview' => true,
    'version' => '15.0.0.DEV',
    'vendor' => 'UNA INC',
    'help_url' => '',
    'compatible_with' => array('15.0.x'),
    'home_dir' => 'boonex/automator/',
    'home_uri' => 'automator',
    'db_prefix' => 'bx_automator_',
    'class_prefix' => 'BxAutomator',
    'language_category' => 'Automator',
    'install' => array('execute_sql' => 1, 'update_languages' => 1, 'clear_db_cache' => 1),
    'uninstall' => array('execute_sql' => 1, 'update_languages' => 1, 'clear_db_cache' => 1),
    'enable' => array('execute_sql' => 1, 'clear_db_cache' => 1),
    'enable_success' => array('clear_db_cache' => 1),
    'disable' => array('execute_sql' => 1, 'clear_db_cache' => 1),
    'disable_failed' => array('clear_db_cache' => 1),
);
