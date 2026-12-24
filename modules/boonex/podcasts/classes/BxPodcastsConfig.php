<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

class BxPodcastsConfig extends BxBaseModTextConfig
{
    // how the episodes of a podcast are added
    const SOURCE_MANUAL = 'manual';
    const SOURCE_EXTERNAL = 'external';

    // how many of the newest episodes of a feed a podcast takes when it is not told, and the most it may be told
    const EPISODES_LIMIT_DEFAULT = 10;
    const EPISODES_LIMIT_MAX = 1000;

    // the status of a podcast whose episodes come from a feed: it is shown to the viewers once they are imported
    const STATUS_ACTIVE = 'active';
    const STATUS_AWAITING = 'awaiting';
    const STATUS_FAILED = 'failed';

    function __construct($aModule)
    {
        parent::__construct($aModule);

        $aMenuItems2Methods = array (
            'approve' => 'checkAllowedApprove',
            'add-episodes-to-podcast' => 'checkAllowedEdit',
            'edit-podcast' => 'checkAllowedEdit',
            'edit-episode' => 'checkAllowedEdit',
            'move-episode' => 'checkAllowedEdit',
            'delete-podcast' => 'checkAllowedDelete',
            'delete-episode' => 'checkAllowedDelete',
        );

        $this->CNF = array (

            // module icon
            'ICON' => 'far image',

            // database tables
            'TABLE_ENTRIES' => $aModule['db_prefix'] . 'podcasts',
            'TABLE_ENTRIES_FULLTEXT' => 'title_text',
            'TABLE_FILES2ENTRIES' => $aModule['db_prefix'] . 'files2podcasts',
            'TABLE_FILES' => $aModule['db_prefix'] . 'files',

            // database fields
            'FIELD_ID' => 'id',
            'FIELD_AUTHOR' => 'author',
            'FIELD_ADDED' => 'added',
            'FIELD_CHANGED' => 'changed',
            'FIELD_TITLE' => 'title',
            'FIELD_TEXT' => 'text',
            'FIELD_TEXT_ID' => 'podcast-desc',
            'FIELD_ALLOW_VIEW_TO' => 'allow_view_to',
            'FIELD_CF' => 'cf',
            'FIELD_PHOTO' => 'pictures',
            'FIELD_THUMB' => 'thumb',
            'FIELD_VIEWS' => 'views',
            'FIELD_COMMENTS' => 'comments',
            'FIELD_STATUS' => 'status',
            'FIELD_STATUS_ADMIN' => 'status_admin',
            'FIELD_LOCATION' => 'location',
            'FIELD_LOCATION_PREFIX' => 'location',
            'FIELD_LABELS' => 'labels',
            'FIELD_SOURCE' => 'source',
            'FIELD_EXTERNAL_URL' => 'external_url',
            'FIELD_EPISODES_LIMIT' => 'episodes_limit',
            'FIELDS_WITH_KEYWORDS' => 'auto', // can be 'auto', array of fields or comma separated string of field names, works only when OBJECT_METATAGS is specified
            'FIELDS_DELAYED_PROCESSING' => 'pictures', // can be array of fields or comma separated string of field names

            // page URIs
            'URI_VIEW_ENTRY' => 'view-podcast',
            'URI_VIEW_MEDIA' => 'view-podcast-media',
            'URI_AUTHOR_ENTRIES' => 'podcasts-author',
            'URI_ENTRIES_BY_CONTEXT' => 'podcasts-context',
            'URI_ADD_ENTRY' => 'create-podcast',
            'URI_EDIT_ENTRY' => 'edit-podcast',
            'URI_MANAGE_COMMON' => 'podcasts-manage',
            'URI_FAVORITES_LIST' => 'podcasts-favorites',
            'URI_EDIT_MEDIA' => 'edit-episode',
            'URI_MOVE_MEDIA' => 'move-episode',
            'URI_DELETE_MEDIA' => 'delete-episode',

            'URL_HOME' => 'page.php?i=podcasts-home',
            'URL_POPULAR' => 'page.php?i=podcasts-popular',
            'URL_TOP' => 'page.php?i=podcasts-top',
            'URL_UPDATED' => 'page.php?i=podcasts-home',
            'URL_POPULAR_MEDIA' => 'page.php?i=podcasts-popular-media',
            'URL_TOP_MEDIA' => 'page.php?i=podcasts-top-media',
            'URL_RECENT_MEDIA' => 'page.php?i=podcasts-recent-media', // TODO: add page
            'URL_MANAGE_COMMON' => 'page.php?i=podcasts-manage',
            'URL_MANAGE_ADMINISTRATION' => 'page.php?i=podcasts-administration',

            // some params
            'PARAM_AUTO_APPROVE' => 'bx_podcasts_enable_auto_approve',
            'PARAM_CHARS_SUMMARY' => 'bx_podcasts_summary_chars',
            'PARAM_CHARS_SUMMARY_PLAIN' => 'bx_podcasts_plain_summary_chars',
            'PARAM_NUM_RSS' => 'bx_podcasts_rss_num',
            'PARAM_SEARCHABLE_FIELDS' => 'bx_podcasts_searchable_fields',
            'PARAM_PER_PAGE_FOR_FAVORITES_LISTS' => 'bx_podcasts_per_page_for_favorites_lists',
            'PARAM_ORDER_BY_GHOSTS' => false,

            // objects
            'OBJECT_STORAGE' => 'bx_podcasts_files',
            'OBJECT_IMAGES_TRANSCODER_PREVIEW' => 'bx_podcasts_proxy_preview',
            'OBJECT_IMAGES_TRANSCODER_GALLERY' => '',
            'OBJECT_IMAGES_TRANSCODER_BIG' => 'bx_podcasts_big',
            'OBJECT_VIDEOS_TRANSCODERS' => array(
                'poster' => 'bx_podcasts_video_poster_big', 
                'poster_preview' => 'bx_podcasts_video_poster_preview', 
                'mp4' => 'bx_podcasts_video_mp4', 
                'mp4_hd' => 'bx_podcasts_video_mp4_hd'
            ),
            'OBJECT_VIDEO_TRANSCODER_HEIGHT' => '480px',
            'OBJECT_SOUNDS_TRANSCODER' => 'bx_podcasts_sounds_mp3',
            'OBJECT_TRANSCODER_BROWSE' => 'bx_podcasts_proxy_browse',
            'OBJECT_TRANSCODER_COVER' => 'bx_podcasts_proxy_cover',
            'OBJECT_REPORTS' => 'bx_podcasts',
            'OBJECT_REPORTS_MEDIA' => 'bx_podcasts_media',
            'OBJECT_VIEWS' => 'bx_podcasts',
            'OBJECT_VIEWS_MEDIA' => 'bx_podcasts_media',
            'OBJECT_VOTES' => 'bx_podcasts',
            'OBJECT_VOTES_MEDIA' => 'bx_podcasts_media',
            'OBJECT_REACTIONS' => 'bx_podcasts_reactions',
            'OBJECT_SCORES' => 'bx_podcasts',
            'OBJECT_SCORES_MEDIA' => 'bx_podcasts_media',
            'OBJECT_FAVORITES' => 'bx_podcasts',
            'OBJECT_FAVORITES_MEDIA' => 'bx_podcasts_media',
            'OBJECT_FEATURED' => 'bx_podcasts',
            'OBJECT_FEATURED_MEDIA' => 'bx_podcasts_media',
            'OBJECT_METATAGS' => 'bx_podcasts',
            'OBJECT_METATAGS_MEDIA' => 'bx_podcasts_media',
            'OBJECT_METATAGS_MEDIA_CAMERA' => 'bx_podcasts_media_camera',
            'OBJECT_COMMENTS' => 'bx_podcasts',
            'OBJECT_NOTES' => 'bx_podcasts_notes',
            'OBJECT_COMMENTS_MEDIA' => 'bx_podcasts_media',
            'OBJECT_PRIVACY_VIEW' => 'bx_podcasts_allow_view_to',
            'OBJECT_PRIVACY_LIST_VIEW' => 'bx_podcasts_allow_view_favorite_list',
            'OBJECT_FORM_ENTRY' => 'bx_podcasts',
            'OBJECT_FORM_ENTRY_DISPLAY_VIEW' => 'bx_podcasts_entry_view',
            'OBJECT_FORM_ENTRY_DISPLAY_ADD' => 'bx_podcasts_entry_add',
            'OBJECT_FORM_ENTRY_DISPLAY_EDIT' => 'bx_podcasts_entry_edit',
            'OBJECT_FORM_ENTRY_DISPLAY_DELETE' => 'bx_podcasts_entry_delete',
            'OBJECT_FORM_MEDIA' => 'bx_podcasts_media',
            'OBJECT_FORM_MEDIA_DISPLAY_EDIT' => 'bx_podcasts_media_edit',
            'OBJECT_FORM_MEDIA_DISPLAY_MOVE' => 'bx_podcasts_media_move',
            'OBJECT_FORM_MEDIA_DISPLAY_DELETE' => 'bx_podcasts_media_delete',
            'OBJECT_MENU_ACTIONS_VIEW_ENTRY' => 'bx_podcasts_view', // actions menu on view entry page
            'OBJECT_MENU_ACTIONS_VIEW_ENTRY_ALL' => 'bx_podcasts_view_actions', // all actions menu on view entry page
            'OBJECT_MENU_ACTIONS_VIEW_MEDIA' => 'bx_podcasts_view_media', // actions menu on view media page
            'OBJECT_MENU_ACTIONS_VIEW_MEDIA_ALL' => 'bx_podcasts_view_actions_media', // all actions menu on view media page
            'OBJECT_MENU_ACTIONS_VIEW_MEDIA_UNIT' => 'bx_podcasts_view_actions_media_unit', // actions menu on media unit
            'OBJECT_MENU_ACTIONS_MY_ENTRIES' => 'bx_podcasts_my', // actions menu on my entries page
            'OBJECT_MENU_SUBMENU' => 'bx_podcasts_submenu', // main module submenu
            'OBJECT_MENU_SUBMENU_VIEW_ENTRY' => 'bx_podcasts_view_submenu', // view entry submenu
            'OBJECT_MENU_SUBMENU_VIEW_ENTRY_MAIN_SELECTION' => 'podcasts-home', // first item in view entry submenu from main module submenu
            'OBJECT_MENU_SNIPPET_META' => 'bx_podcasts_snippet_meta', // menu for snippet meta info
            'OBJECT_MENU_MANAGE_TOOLS' => 'bx_podcasts_menu_manage_tools', //manage menu in content administration tools
            'OBJECT_GRID_ADMINISTRATION' => 'bx_podcasts_administration',
            'OBJECT_GRID_COMMON' => 'bx_podcasts_common',
            'OBJECT_UPLOADERS' => array('bx_podcasts_html5'),
            'PRE_LIST_CATEGORIES' => 'bx_podcasts_cats',

            'FUNCTION_FOR_GET_ITEM_INFO' => 'getMediaInfoById',

            'BADGES_AVALIABLE' => true,

            // menu items which visibility depends on custom visibility checking
            'MENU_ITEM_TO_METHOD' => array (
                'bx_podcasts_my' => array (
                    'create-podcast' => 'checkAllowedAdd',
                ),
                'bx_podcasts_view' => $aMenuItems2Methods,
                'bx_podcasts_view_media' => $aMenuItems2Methods,
            ),

            // informer messages
            'INFORMERS' => array (
                'approving' => array (
                    'name' => 'bx-podcasts-approving',
                    'map' => array (
                        'pending' => array('msg' => '_bx_podcasts_txt_msg_status_pending', 'type' => BX_INFORMER_ALERT),
                        'hidden' => array('msg' => '_bx_podcasts_txt_msg_status_hidden', 'type' => BX_INFORMER_ERROR),
                    ),
                ),
                'processing' => array (
                    'name' => 'bx_podcasts-processing',
                    'map' => array (
                        'awaiting' => array('msg' => '_bx_podcasts_txt_import_awaiting', 'type' => BX_INFORMER_ALERT),
                        'failed' => array('msg' => '_bx_podcasts_txt_import_failed', 'type' => BX_INFORMER_ERROR)
                    ),
                ),
            ),

            // some language keys
            'T' => array (
                'txt_sample_single' => '_bx_podcasts_txt_sample_single',
            	'txt_sample_single_with_article' => '_bx_podcasts_txt_sample_single_with_article',
            	'txt_sample_comment_single' => '_bx_podcasts_txt_sample_comment_single',
            	'txt_sample_vote_single' => '_bx_podcasts_txt_sample_vote_single',
                'txt_sample_reaction_single' => '_bx_podcasts_txt_sample_reaction_single',
                'txt_sample_score_up_single' => '_bx_podcasts_txt_sample_score_up_single',
                'txt_sample_score_down_single' => '_bx_podcasts_txt_sample_score_down_single',
                'txt_sample_action_changed' => '_bx_podcasts_txt_sample_action_changed',
                'txt_media_single' => '_bx_podcasts_txt_media_single',
                'txt_media_comment_single' => '_bx_podcasts_txt_media_comment_single',
            	'txt_media_vote_single' => '_bx_podcasts_txt_media_vote_single',
                'txt_media_score_up_single' => '_bx_podcasts_txt_media_score_up_single',
                'txt_media_score_down_single' => '_bx_podcasts_txt_media_score_down_single',
            	'form_field_author' => '_bx_podcasts_form_entry_input_author',
            	'grid_action_err_delete' => '_bx_podcasts_grid_action_err_delete',
            	'grid_txt_account_manager' => '_bx_podcasts_grid_txt_account_manager',
                'filter_item_active' => '_bx_podcasts_grid_filter_item_title_adm_active',
            	'filter_item_hidden' => '_bx_podcasts_grid_filter_item_title_adm_hidden',
                'filter_item_pending' => '_bx_podcasts_grid_filter_item_title_adm_pending',
            	'filter_item_select_one_filter1' => '_bx_podcasts_grid_filter_item_title_adm_select_one_filter1',
                'filter_item_select_one_filter2' => '_bx_podcasts_grid_filter_item_title_adm_select_one_filter2',
            	'menu_item_manage_my' => '_bx_podcasts_menu_item_title_manage_my',
            	'menu_item_manage_all' => '_bx_podcasts_menu_item_title_manage_all',
                'txt_all_entries_by' => '_bx_podcasts_txt_all_entries_by',
                'txt_all_entries_in' => '_bx_podcasts_txt_all_entries_in',
            	'txt_all_entries_by_author' => '_bx_podcasts_page_title_browse_by_author',
                'txt_all_entries_by_context' => '_bx_podcasts_page_title_browse_by_context',
                'txt_media_exif_camera' => '_bx_podcasts_txt_media_podcast_camera',
                'txt_media_exif_focal_length' => '_bx_podcasts_txt_media_podcast_focal_length',
                'txt_media_exif_focal_length_value' => '_bx_podcasts_txt_media_podcast_focal_length_value',
                'txt_media_exif_aperture' => '_bx_podcasts_txt_media_podcast_aperture',
                'txt_media_exif_shutter_speed' => '_bx_podcasts_txt_media_podcast_shutter_speed',
                'txt_media_exif_shutter_speed_value' => '_bx_podcasts_txt_media_podcast_shutter_speed_value',
                'txt_media_exif_iso' => '_bx_podcasts_txt_media_podcast_iso',
            ),
        );

        $this->_aJsClasses = array(
        	'main' => 'BxPodcastsMain',
        	'manage_tools' => 'BxPodcastsManageTools',
            'entry_form' => 'BxPodcastsEntryForm'
        );

        $this->_aJsObjects = array(
        	'main' => 'oBxPodcastsMain',
        	'manage_tools' => 'oBxPodcastsManageTools',
            'entry_form' => 'oBxPodcastsEntryForm'
        );

        $this->_aGridObjects = array(
        	'common' => $this->CNF['OBJECT_GRID_COMMON'],
        	'administration' => $this->CNF['OBJECT_GRID_ADMINISTRATION'],
        	
        );
    }

    public function getPodcastUrl($iId)
    {
        $sUrl = BxDolPermalinks::getInstance()->permalink('page.php?i=' . $this->CNF['URI_VIEW_ENTRY'] . '&id=' . $iId);

        return bx_absolute_url($sUrl);
    }

    public function getMediaUrl($iId, $sContext = '')
    {
        $sUrl = BxDolPermalinks::getInstance()->permalink('page.php?i=' . $this->CNF['URI_VIEW_MEDIA'] . '&id=' . $iId);
        if($sContext)
            $sUrl = bx_append_url_params($sUrl, [
                'context' => $sContext
            ]);

        return bx_absolute_url($sUrl);
    }

    /**
     * The public RSS feed of a podcast: the module's feed action, open to guests.
     */
    public function getFeedUrl($iId)
    {
        return bx_absolute_url($this->getBaseUri() . 'feed/' . (int)$iId);
    }
}

/** @} */
