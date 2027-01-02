<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

$aConfig = array(
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_rooms',
    'title' => 'Rooms',
    'note' => 'Member video rooms using Messenger and LiveKit',
    'preview' => true,
    'version' => '15.0.0.DEV',
    'vendor' => 'UNA INC',
    'help_url' => '',
    'compatible_with' => array('15.0.x'),
    'home_dir' => 'boonex/rooms/',
    'home_uri' => 'rooms',
    'db_prefix' => 'bx_rooms_',
    'class_prefix' => 'BxRooms',
    'language_category' => 'Rooms',
    'install' => array('execute_sql' => 1, 'update_languages' => 1, 'clear_db_cache' => 1),
    'uninstall' => array('execute_sql' => 1, 'update_languages' => 1, 'clear_db_cache' => 1),
    'enable' => array('execute_sql' => 1, 'clear_db_cache' => 1),
    'enable_success' => array('clear_db_cache' => 1),
    'disable' => array('execute_sql' => 1, 'clear_db_cache' => 1),
    'disable_failed' => array('clear_db_cache' => 1),
    'dependencies' => array('messenger' => 'Messenger'),
);
