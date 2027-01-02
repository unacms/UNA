<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

$aConfig = array(
    'preview' => true,

    /**
     * Main Section.
     */
    'type' => BX_DOL_MODULE_TYPE_MODULE,
    'name' => 'bx_notes',
    'title' => 'Notes',
    'note' => 'Publish notes with photos, links and attachments',
    'version' => '15.0.0.DEV',
    'vendor' => 'UNA INC',
    'help_url' => '',

    'compatible_with' => array(
        '15.0.x'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => 'boonex/notes/',
    'home_uri' => 'notes',

    'db_prefix' => 'bx_notes_',
    'class_prefix' => 'BxNotes',

    /**
     * Category for language keys.
     */
    'language_category' => 'Notes',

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
        'bx_notes_covers',
        'bx_notes_photos',
        'bx_notes_videos',
        'bx_notes_sounds',
        'bx_notes_files'
    ),

    /**
     * Transcoders.
     */
    'transcoders' => array(
        'bx_notes_preview',
        'bx_notes_miniature',
        'bx_notes_gallery',
        'bx_notes_cover',

        'bx_notes_preview_photos',
        'bx_notes_miniature_photos',
        'bx_notes_gallery_photos',
        'bx_notes_view_photos',

        'bx_notes_videos_poster',
        'bx_notes_videos_poster_preview',
        'bx_notes_videos_mp4',
        'bx_notes_videos_mp4_hd',

        'bx_notes_sounds_mp3',

        'bx_notes_preview_files',
        'bx_notes_gallery_files'
    ),

    /**
     * Extended Search Forms.
     */
    'esearches' => array(
        'bx_notes',
        'bx_notes_cmts'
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
