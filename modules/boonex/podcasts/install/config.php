<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(

    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_podcasts',
    'title' => 'Podcasts',
    'note' => 'Podcasts, audio and video episodes',
    'version' => '15.0.0.DEV',
    'vendor' => 'UNA INC',
    'help_url' => '',
    'preview' => true,

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/podcasts/',
    'home_uri' => 'podcasts',

    'db_prefix' => 'bx_podcasts_',
    'class_prefix' => 'BxPodcasts',

    /**
     * Category for language keys.
     */
    'language_category' => 'Podcasts',

    /**
     * List of page triggers.
     */
    'page_triggers' => array (
    	'trigger_page_profile_view_entry',
    ),

    /**
     * Menu triggers.
     */
    'menu_triggers' => array(
    	'trigger_profile_view_submenu',
        'trigger_group_view_submenu',
    ),

	/**
     * Storage objects to automatically delete files from upon module uninstallation.
     * Note. Don't add storage objects used in transcoder objects.
     */
    'storages' => array(
    	'bx_podcasts_files'
    ),

    /**
     * Transcoders.
     */
    'transcoders' => array(
        'bx_podcasts_preview',
        'bx_podcasts_browse',
        'bx_podcasts_big',
        'bx_podcasts_video_poster_browse',
        'bx_podcasts_video_poster_preview',
        'bx_podcasts_video_poster_big',
        'bx_podcasts_video_mp4',
        'bx_podcasts_video_mp4_hd',
        'bx_podcasts_sounds_mp3',
    ),

    /**
     * Extended Search Forms.
     */
    'esearches' => array(
        'bx_podcasts',
    	'bx_podcasts_media',
    	'bx_podcasts_cmts',
        'bx_podcasts_media_cmts'
    ),

    /**
     * Installation/Uninstallation Section.
     */
    'install' => array(
        'execute_sql' => 1,
        'update_languages' => 1,
        'clear_db_cache' => 1,
    ),
    'uninstall' => array (
    	'process_esearches' => 1,
        'execute_sql' => 1,
        'update_languages' => 1,
    	'update_relations' => 1,
        'clear_db_cache' => 1,
    ),
    'enable' => array(
        'execute_sql' => 1,
    	'update_relations' => 1,
        'clear_db_cache' => 1,
    ),
    'enable_success' => array(
        'process_menu_triggers' => 1,
        'process_page_triggers' => 1,
    	'process_esearches' => 1,
    	'register_transcoders' => 1,
        'clear_db_cache' => 1,
    ),
    'disable' => array (
        'execute_sql' => 1,
    	'update_relations' => 1,
    	'unregister_transcoders' => 1,
        'clear_db_cache' => 1,
    ),
    'disable_failed' => array (
    	'register_transcoders' => 1,
    	'clear_db_cache' => 1,
    ),

    /**
     * Dependencies Section
     */
    'dependencies' => array(),

    /**
     * Connections Section
     */
    'relations' => array(
    	'bx_timeline',
    	'bx_notifications'
    ),

);

/** @} */
