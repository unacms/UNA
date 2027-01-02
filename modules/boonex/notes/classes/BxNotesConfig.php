<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

class BxNotesConfig extends BxBaseModTextConfig
{
    public function __construct($aModule)
    {
        parent::__construct($aModule);

        $aMenuItems2Methods = array (
            'approve' => 'checkAllowedApprove',
            'edit-note' => 'checkAllowedEdit',
            'delete-note' => 'checkAllowedDelete',
        );

        $this->CNF = array_merge($this->CNF, array (

            // module icon
            'ICON' => 'file-alt',

            // database tables
            'TABLE_ENTRIES' => $aModule['db_prefix'] . 'notes',
            'TABLE_ENTRIES_FULLTEXT' => 'title_text',

            // database fields
            'FIELD_ID' => 'id',
            'FIELD_AUTHOR' => 'author',
            'FIELD_ADDED' => 'added',
            'FIELD_CHANGED' => 'changed',
            'FIELD_PUBLISHED' => 'published',
            'FIELD_TITLE' => 'title',
            'FIELD_ABSTRACT' => 'abstract',
            'FIELD_TEXT' => 'text',
            'FIELD_TEXT_ID' => 'note-text',
            'FIELD_CATEGORY' => 'cat',
            'FIELD_MULTICAT' => 'multicat',
            'FIELD_ALLOW_VIEW_TO' => 'allow_view_to',
            'FIELD_CF' => 'cf',
            'FIELD_COVER' => 'covers',
            'FIELD_PHOTO' => 'pictures',
            'FIELD_VIDEO' => 'videos',
            'FIELD_SOUND' => 'sounds',
            'FIELD_FILE' => 'files',
            'FIELD_POLL' => 'polls',
            'FIELD_THUMB' => 'thumb',
            'FIELD_THUMB_POSITION' => 'thumb_data',
            'FIELD_LINK' => 'link',
            'FIELD_ATTACHMENTS' => 'attachments',
            'FIELD_VIEWS' => 'views',
            'FIELD_COMMENTS' => 'comments',
            'FIELD_STATUS' => 'status',
            'FIELD_STATUS_ADMIN' => 'status_admin',
            'FIELD_LOCATION' => 'location',
            'FIELD_LOCATION_PREFIX' => 'location',
            'FIELD_LABELS' => 'labels',
            'FIELD_ANONYMOUS' => 'anonymous',
            'FIELD_ALLOW_COMMENTS' => 'allow_comments',
            'FIELDS_WITH_KEYWORDS' => 'auto', // can be 'auto', array of fields or comma separated string of field names, works only when OBJECT_METATAGS is specified
            'FIELDS_DELAYED_PROCESSING' => 'videos', // can be array of fields or comma separated string of field names

            // page URIs
            'URI_VIEW_ENTRY' => 'view-note',
            'URI_AUTHOR_ENTRIES' => 'notes-author',
            'URI_ENTRIES_BY_CONTEXT' => 'notes-context',
            'URI_ADD_ENTRY' => 'create-note',
            'URI_EDIT_ENTRY' => 'edit-note',
            'URI_MANAGE_COMMON' => 'notes-manage',
            'URI_FAVORITES_LIST' => 'notes-favorites',

            'URL_HOME' => 'page.php?i=notes-home',
            'URL_POPULAR' => 'page.php?i=notes-popular',
            'URL_TOP' => 'page.php?i=notes-top',
            'URL_UPDATED' => 'page.php?i=notes-updated',
            'URL_MANAGE_COMMON' => 'page.php?i=notes-manage',
            'URL_MANAGE_ADMINISTRATION' => 'page.php?i=notes-administration',

            // some params
            'PARAM_AUTO_APPROVE' => 'bx_notes_enable_auto_approve',
            'PARAM_CHARS_SUMMARY' => 'bx_notes_summary_chars',
            'PARAM_CHARS_SUMMARY_PLAIN' => 'bx_notes_plain_summary_chars',
            'PARAM_NUM_RSS' => 'bx_notes_rss_num',
            'PARAM_SEARCHABLE_FIELDS' => 'bx_notes_searchable_fields',
            'PARAM_PER_PAGE_BROWSE_SHOWCASE' => 'bx_notes_per_page_browse_showcase',
            'PARAM_PER_PAGE_FOR_FAVORITES_LISTS' => 'bx_notes_per_page_for_favorites_lists',
            'PARAM_VISIBLE_CATEGORIES' => 'bx_notes_visible_categories',

            'PARAM_MULTICAT_ENABLED' => true,
            'PARAM_LINKS_ENABLED' => true,
            'PARAM_MULTICAT_AUTO_ACTIVATION_FOR_CATEGORIES' => 'bx_notes_auto_activation_for_categories',

            // objects
            'OBJECT_STORAGE' => 'bx_notes_covers',
            'OBJECT_STORAGE_FILES' => 'bx_notes_files',
            'OBJECT_STORAGE_PHOTOS' => 'bx_notes_photos',
            'OBJECT_STORAGE_VIDEOS' => 'bx_notes_videos',
            'OBJECT_STORAGE_SOUNDS' => 'bx_notes_sounds',
            'OBJECT_IMAGES_TRANSCODER_PREVIEW' => 'bx_notes_preview',
            'OBJECT_IMAGES_TRANSCODER_MINIATURE' => 'bx_notes_miniature',
            'OBJECT_IMAGES_TRANSCODER_GALLERY' => 'bx_notes_gallery',
            'OBJECT_IMAGES_TRANSCODER_COVER' => 'bx_notes_cover',
            'OBJECT_IMAGES_TRANSCODER_PREVIEW_FILES' => 'bx_notes_preview_files',
            'OBJECT_IMAGES_TRANSCODER_GALLERY_FILES' => 'bx_notes_gallery_files',
            'OBJECT_IMAGES_TRANSCODER_PREVIEW_PHOTOS' => 'bx_notes_preview_photos',
            'OBJECT_IMAGES_TRANSCODER_MINIATURE_PHOTOS' => 'bx_notes_miniature_photos',
            'OBJECT_IMAGES_TRANSCODER_GALLERY_PHOTOS' => 'bx_notes_gallery_photos',
            'OBJECT_IMAGES_TRANSCODER_VIEW_PHOTOS' => 'bx_notes_view_photos',
            'OBJECT_SOUNDS_TRANSCODER' => 'bx_notes_sounds_mp3',
            'OBJECT_VIDEOS_TRANSCODERS' => array(
                'poster' => 'bx_notes_videos_poster',
                'poster_preview' => 'bx_notes_videos_poster_preview',
                'mp4' => 'bx_notes_videos_mp4',
                'mp4_hd' => 'bx_notes_videos_mp4_hd'
            ),
            'OBJECT_VIDEO_TRANSCODER_HEIGHT' => '480px',
            'OBJECT_REPORTS' => 'bx_notes',
            'OBJECT_VIEWS' => 'bx_notes',
            'OBJECT_VOTES' => 'bx_notes',
            'OBJECT_REACTIONS' => 'bx_notes_reactions',
            'OBJECT_SCORES' => 'bx_notes',
            'OBJECT_FAVORITES' => 'bx_notes',
            'OBJECT_FEATURED' => 'bx_notes',
            'OBJECT_METATAGS' => 'bx_notes',
            'OBJECT_COMMENTS' => 'bx_notes',
            'OBJECT_NOTES' => 'bx_notes_notes',
            'OBJECT_CATEGORY' => 'bx_notes_cats',
            'OBJECT_PRIVACY_VIEW' => 'bx_notes_allow_view_to',
            'OBJECT_PRIVACY_LIST_VIEW' => 'bx_notes_allow_view_favorite_list',
            'OBJECT_FORM_ENTRY' => 'bx_notes',
            'OBJECT_FORM_ENTRY_DISPLAY_VIEW' => 'bx_notes_entry_view',
            'OBJECT_FORM_ENTRY_DISPLAY_ADD' => 'bx_notes_entry_add',
            'OBJECT_FORM_ENTRY_DISPLAY_EDIT' => 'bx_notes_entry_edit',
            'OBJECT_FORM_ENTRY_DISPLAY_DELETE' => 'bx_notes_entry_delete',
            'OBJECT_FORM_POLL' => 'bx_notes_poll',
            'OBJECT_FORM_POLL_DISPLAY_ADD' => 'bx_notes_poll_add',
            'OBJECT_MENU_ENTRY_ATTACHMENTS' => 'bx_notes_entry_attachments', // attachments menu in create/edit forms
            'OBJECT_MENU_ACTIONS_VIEW_ENTRY' => 'bx_notes_view', // actions menu on view entry page
            'OBJECT_MENU_ACTIONS_VIEW_ENTRY_ALL' => 'bx_notes_view_actions', // all actions menu on view entry page
            'OBJECT_MENU_ACTIONS_MY_ENTRIES' => 'bx_notes_my', // actions menu on my entries page
            'OBJECT_MENU_SUBMENU' => 'bx_notes_submenu', // main module submenu
            'OBJECT_MENU_SUBMENU_VIEW_ENTRY' => 'bx_notes_view_submenu', // view entry submenu
            'OBJECT_MENU_SUBMENU_VIEW_ENTRY_MAIN_SELECTION' => 'notes-home', // first item in view entry submenu from main module submenu
            'OBJECT_MENU_SNIPPET_META' => 'bx_notes_snippet_meta', // menu for snippet meta info
            'OBJECT_MENU_MANAGE_TOOLS' => 'bx_notes_menu_manage_tools', //manage menu in content administration tools
            'OBJECT_GRID_ADMINISTRATION' => 'bx_notes_administration',
            'OBJECT_GRID_COMMON' => 'bx_notes_common',
            'OBJECT_GRID_CATEGORIES' => 'bx_notes_categories',
            'OBJECT_UPLOADERS' => array('bx_notes_html5'),
            'OBJECT_CONTENT_INFO' => 'bx_notes',
            'OBJECT_CMTS_CONTENT_INFO' => 'bx_notes_cmts',

            'BADGES_AVALIABLE' => true,

            // menu items which visibility depends on custom visibility checking
            'MENU_ITEM_TO_METHOD' => array (
                'bx_notes_my' => array (
                    'create-note' => 'checkAllowedAdd',
                ),
                'bx_notes_view' => $aMenuItems2Methods,
            ),

            // informer messages
            'INFORMERS' => array (
                'approving' => array (
                    'name' => 'bx-notes-approving',
                    'map' => array (
                        'pending' => array('msg' => '_bx_notes_txt_msg_status_pending', 'type' => BX_INFORMER_ALERT),
                        'hidden' => array('msg' => '_bx_notes_txt_msg_status_hidden', 'type' => BX_INFORMER_ERROR),
                    ),
                ),
                'processing' => array (
                    'name' => 'bx-notes-processing',
                    'map' => array (
                        'awaiting' => array('msg' => '_bx_notes_txt_processing_awaiting', 'type' => BX_INFORMER_ALERT),
                        'failed' => array('msg' => '_bx_notes_txt_processing_failed', 'type' => BX_INFORMER_ERROR)
                    ),
                ),
                'scheduled' => array (
                    'name' => 'bx-notes-scheduled',
                    'map' => array (
                        'awaiting' => array('msg' => '_bx_notes_txt_scheduled_awaiting', 'type' => BX_INFORMER_ALERT),
                    ),
                ),
            ),

            // some language keys
            'T' => array (
                'txt_sample_single' => '_bx_notes_txt_sample_single',
                'txt_sample_single_with_article' => '_bx_notes_txt_sample_single_with_article',
                'txt_sample_comment_single' => '_bx_notes_txt_sample_comment_single',
                'txt_sample_vote_single' => '_bx_notes_txt_sample_vote_single',
                'txt_sample_reaction_single' => '_bx_notes_txt_sample_reaction_single',
                'txt_sample_score_up_single' => '_bx_notes_txt_sample_score_up_single',
                'txt_sample_score_down_single' => '_bx_notes_txt_sample_score_down_single',
                'form_field_author' => '_bx_notes_form_entry_input_author',
                'form_field_covers_uploader_simple' => '_bx_notes_form_entry_input_covers_uploader_simple_title',
                'form_field_covers_uploader_html5' => '_bx_notes_form_entry_input_covers_uploader_html5_title',
                'grid_action_err_delete' => '_bx_notes_grid_action_err_delete',
                'grid_txt_account_manager' => '_bx_notes_grid_txt_account_manager',
                'filter_item_active' => '_bx_notes_grid_filter_item_title_adm_active',
                'filter_item_hidden' => '_bx_notes_grid_filter_item_title_adm_hidden',
                'filter_item_pending' => '_bx_notes_grid_filter_item_title_adm_pending',
                'filter_item_select_one_filter1' => '_bx_notes_grid_filter_item_title_adm_select_one_filter1',
                'filter_item_select_one_filter2' => '_bx_notes_grid_filter_item_title_adm_select_one_filter2',
                'menu_item_manage_my' => '_bx_notes_menu_item_title_manage_my',
                'menu_item_manage_all' => '_bx_notes_menu_item_title_manage_all',
                'txt_all_entries_by' => '_bx_notes_txt_all_entries_by',
                'txt_all_entries_in' => '_bx_notes_txt_all_entries_in',
                'txt_all_entries_by_author' => '_bx_notes_page_title_browse_by_author',
                'txt_all_entries_by_context' => '_bx_notes_page_title_browse_by_context',
                'txt_all_categories' => '_bx_notes_txt_all_categories',
                'txt_err_cannot_perform_action' => '_bx_notes_txt_err_cannot_perform_action',
                'txt_poll_form_answers_add' => '_bx_notes_form_poll_input_answers_add',
                'txt_poll_menu_view_answers' => '_bx_notes_txt_poll_view_answers',
                'txt_poll_menu_view_results' => '_bx_notes_txt_poll_view_results',
                'txt_poll_menu_view_' => '_bx_notes_txt_poll_view_',
                'txt_poll_answer_vote_do_by' => '_bx_notes_txt_poll_answer_vote_do_by',
                'txt_poll_answer_vote_counter' => '_bx_notes_txt_poll_answer_vote_counter',
                'txt_poll_answer_vote_percent' => '_bx_notes_txt_poll_answer_vote_percent'
            ),
        ));

        $this->_aPrefixes = array(
            'style' => 'bx-notes',
        );

        $this->_aJsClasses = array_merge($this->_aJsClasses, [
            'manage_tools' => 'BxNotesManageTools',
            'categories' => 'BxDolCategories'
        ]);

        $this->_aJsObjects = array_merge($this->_aJsObjects, [
            'manage_tools' => 'oBxNotesManageTools',
            'categories' => 'oBxDolCategories'
        ]);

        $this->_aGridObjects = array(
            'common' => $this->CNF['OBJECT_GRID_COMMON'],
            'administration' => $this->CNF['OBJECT_GRID_ADMINISTRATION'],
        );

        $this->_bAttachmentsInTimeline = true;
    }
}

/** @} */
