<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(

    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_guides',
    'title' => 'Guides',
    'note' => 'Step-by-step guides with a table of contents and reading progress',
    'version' => '15.0.0.DEV',
    'preview' => true,
    'vendor' => 'UNA INC',
    'help_url' => '',

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/guides/',
    'home_uri' => 'guides',

    'db_prefix' => 'bx_guides_',
    'class_prefix' => 'BxGuides',

    /**
     * Category for language keys.
     */
    'language_category' => 'Guides',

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
        'bx_guides_covers',
        'bx_guides_photos',
        'bx_guides_videos',
        'bx_guides_sounds',
        'bx_guides_files'
    ),

    /**
     * Transcoders.
     */
    'transcoders' => array(
        'bx_guides_preview',
        'bx_guides_miniature',
        'bx_guides_gallery',
        'bx_guides_cover',

        'bx_guides_preview_photos',
        'bx_guides_miniature_photos',
        'bx_guides_gallery_photos',
        'bx_guides_view_photos',

        'bx_guides_videos_poster',
        'bx_guides_videos_poster_preview',
        'bx_guides_videos_mp4',
        'bx_guides_videos_mp4_hd',

        'bx_guides_sounds_mp3',

        'bx_guides_preview_files',
        'bx_guides_gallery_files'
    ),

    /**
     * Extended Search Forms.
     */
    'esearches' => array(
        'bx_guides',
        'bx_guides_cmts'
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
     * Relations Section
     */
    'relations' => array(
        'bx_timeline',
        'bx_notifications'
    ),

);

/** @} */
