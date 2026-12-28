<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notifications Notifications
 * @ingroup     UnaModules
 *
 * @{
 */

bx_import('BxBaseModNotificationsModule');

define('BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS', 'obj_own_and_con');
define('BX_NTFS_TYPE_DEFAULT', BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS);

/**
 * STYPE - Setting Type:
 * 1. personal - related to you;
 * 2. follow_member - related to members you follow;
 * 3. follow_context - related to contexts you follow;
 * 4. other - others.
 */
define('BX_NTFS_STYPE_PERSONAL', 'personal');
define('BX_NTFS_STYPE_FOLLOW_MEMBER', 'follow_member');
define('BX_NTFS_STYPE_FOLLOW_CONTEXT', 'follow_context');
define('BX_NTFS_STYPE_OTHER', 'other');

/**
 * DTYPE - Delivery Type
 */
define('BX_NTFS_DTYPE_SITE', 'site');
define('BX_NTFS_DTYPE_EMAIL', 'email');
define('BX_NTFS_DTYPE_PUSH', 'push');

/**
 * DIGEST - how often a member gets notification emails (email digests).
 */
define('BX_NTFS_DIGEST_INSTANT', 'instant');
define('BX_NTFS_DIGEST_HOURLY', 'hourly');
define('BX_NTFS_DIGEST_DAILY', 'daily');
define('BX_NTFS_DIGEST_NEVER', 'never');

/**
 * SLTMODE - Silent mode:
 * It is needed for alert sending module to tell that the alert should be ignored 
 * with Notifications module completely or partially. Available values: 
 * 1. disabled (global, value = 0) - all notifications are available;
 * 2. absolute (global, value = 1) - alert isn't registered which means that there is no notifications at all;
 * 3. absolute (for Notifications only, value = 11) - the same as global absolute.
 * 3. on-site only (value = 12) - alert is registered. It means that on-site notification is available while the others are disabled.
 * 4. on-site + email (value = 13) - alert is registered (on-site) and notification via 'email' is enabled.
 * 5. on-site + push (value = 14) - alert is registered (on-site) and notification via 'push' is enabled.
 * 
 * @see BxNtfsResponse::response - 'silent_mode' parameter in Alerts Extras array.
 */
define('BX_NTFS_SLTMODE_ABSOLUTE', 11);
define('BX_NTFS_SLTMODE_SITE', 12);
define('BX_NTFS_SLTMODE_SITE_EMAIL', 13);
define('BX_NTFS_SLTMODE_SITE_PUSH', 14);

class BxNtfsModule extends BxBaseModNotificationsModule
{
    protected $_aLiveUpdatesUnreadNum = []; ///< unread notifications count by owner for the live updates of one request

    /**
     * Constructor
     */
    function __construct($aModule)
    {
        parent::__construct($aModule);

        $this->_iOwnerId = $this->getUserId();
    }

    /**
     * ACTION METHODS
     */
    public function actionGetAction($sType)
    {
        $aActions = $this->_oDb->getHandlerActions($sType);
        if(empty($aActions) || !is_array($aActions))
            return echoJson(['code' => 1]);

        echoJson([
            'code' => 0, 
            'content' => $this->_oTemplate->getSelectActions($aActions)
        ]);
    }

    function actionMarkAsClicked()
    {
        $iId = bx_process_input(bx_get('id'), BX_DATA_INT);
        $aEvent = $this->_oDb->getEvents(['browse' => 'id', 'value' => $iId]);
        if(empty($aEvent) || !is_array($aEvent))
            return echoJson(['code' => 1]);

        $aParams = $this->_prepareParamsGet();
        if($this->_oDb->markAsClicked($aParams['viewer_id'], $iId) === false)
            return echoJson(['code' => 2]);

        echoJson([
            'code' => 0, 
            'id' => $iId
        ]);
    }

    function actionGetPosts()
    {
        $aParams = $this->_prepareParamsGet();
        if(empty($aParams['owner_id']) || (int)$aParams['owner_id'] != $this->_iOwnerId)
            return echoJson([]);

        echoJson([
            'events' => $this->_oTemplate->getPosts($aParams)
        ]);
    }

    /**
     * SERVICE METHODS
     */

    /**
     * The Studio Dashboard's Queues block: the delivery queue, which can be emptied.
     */
    public function serviceGetDashboardQueues()
    {
        $sTable = "`" . $this->_oDb->getPrefix() . "queue`";

        return array(
            'queue' => array(
                'name' => '_bx_ntfs_queue',
                'icon' => 'bell-ring',
                'all' => "SELECT COUNT(*) FROM " . $sTable,
                'action' => "DELETE FROM " . $sTable
            )
        );
    }

    public function serviceGetSafeServices()
    {
        return [
            'GetBlockView' => '',
            'GetData' => '',
            'GetUnreadNotificationsNum' => '',
            'GetUnreadNotificationsNumEx' => '',
            'MarkAsRead' => '',
            'ClearNotifications' => '',
            'EnableSetting' => '',
            'ChangeSetting' => '',
            'SetDigest' => '',
        ];
    }

    /**
     * Values of the default email frequency option in Studio.
     */
    public function serviceGetDigestFrequencies()
    {
        $aResult = [];
        foreach($this->_oConfig->getDigestFrequencies() as $sFrequency)
            $aResult[$sFrequency] = _t('_bx_ntfs_digest_frequency_' . $sFrequency);

        return $aResult;
    }

    /**
     * Values of the daily email hour option in Studio and the member's settings.
     */
    public function serviceGetDigestHours()
    {
        $aResult = [];
        for($i = 0; $i < 24; $i++)
            $aResult[$i] = sprintf('%02d:00', $i);

        return $aResult;
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-set_digest set_digest
     *
     * @code bx_srv('bx_notifications', 'set_digest', [['frequency' => 'daily', 'daily_hour' => 9]]); @endcode
     * @code {{{~bx_notifications:set_digest[{"delivery":"push","frequency":"hourly"}]~}}} @endcode
     *
     * Save how often the logged in member gets notification emails or push notifications. Every parameter is optional.
     * @param $mixedParams array or JSON: delivery (email, the default, or push), frequency (instant, hourly, daily,
     * never), daily_hour (0-23)
     * @return the member's digest settings as the apps show them, @see getDigestApi, or false
     *
     * @see BxNtfsModule::serviceSetDigest
     */
    /**
     * @ref bx_notifications-set_digest "set_digest"
     */
    public function serviceSetDigest($mixedParams)
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        if(!$iProfileId)
            return false;

        if(!is_array($mixedParams))
            $mixedParams = json_decode($mixedParams, true);

        if(!is_array($mixedParams))
            return false;

        $sDelivery = $mixedParams['delivery'] ?? BX_NTFS_DTYPE_EMAIL;
        if(!in_array($sDelivery, $this->_oConfig->getDigestDeliveries(), true))
            return false;

        $aSet = $this->_getDigestSet($mixedParams);
        if(empty($aSet) || !$this->_setDigest($iProfileId, $aSet, $sDelivery))
            return false;

        return $this->getDigestApi($iProfileId, $sDelivery);
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Invitations
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-get_include get_include
     * 
     * @code bx_srv('bx_notifications', 'get_include', [...]); @endcode
     * 
     * Get all necessary CSS and JS files to include in a page.
     *
     * @return string with all necessary CSS and JS files.
     * 
     * @see BxInvModule::serviceGetInclude
     */
    /** 
     * @ref bx_notifications-get_include "get_include"
     */
    public function serviceGetInclude($bIncludeCss = true, $mixedIncludeJs = false)
    {
        return $this->_oTemplate->getInclude($bIncludeCss, $mixedIncludeJs);
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-page_blocks Page Blocks
     * @subsubsection bx_notifications-get_block_settings get_block_settings
     * 
     * @code bx_srv('bx_notifications', 'get_block_settings', [...]); @endcode
     * 
     * Get Settings block for a separate page.
     *
     * @return a string with block content to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxNtfsModule::serviceGetBlockSettings
     */
    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-page_blocks Page Blocks
     * @subsubsection bx_notifications-get_block_digest get_block_digest
     *
     * @code bx_srv('bx_notifications', 'get_block_digest', ['push']); @endcode
     * @code {{{~bx_notifications:get_block_digest["push"]~}}} @endcode
     *
     * The logged in member's frequency of emails or push notifications, on that tab of the notification settings.
     * The apps get it with the settings block.
     * @param $sDelivery email or push
     *
     * @see BxNtfsModule::serviceGetBlockDigest
     */
    /**
     * @ref bx_notifications-get_block_digest "get_block_digest"
     */
    public function serviceGetBlockDigest($sDelivery = BX_NTFS_DTYPE_EMAIL)
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        if(!$iProfileId || bx_is_api() || !in_array($sDelivery, $this->_oConfig->getDigestDeliveries(), true) || bx_get('delivery') !== $sDelivery)
            return '';

        return [
            'content' => $this->getDigestForm($iProfileId, $sDelivery),
        ];
    }

    /** 
     * @ref bx_notifications-get_block_settings "get_block_settings"
     */
    public function serviceGetBlockSettings($sDeliveryType = '', $aParams = array())
    {
        if(!isLogged())
            return '';

        if(empty($sDeliveryType) && bx_get('delivery') !== false)
            $sDeliveryType = bx_process_input(bx_get('delivery'));

        if(empty($sDeliveryType))
            $sDeliveryType = BX_BASE_MOD_NTFS_DTYPE_SITE;

        $iUserId = bx_get_logged_profile_id();
        if(!empty($aParams['user_id']))
            $iUserId = (int)$aParams['user_id'];
        else
            $aParams['user_id'] = $iUserId;

        $this->_oDb->initSettingUser($iUserId);

        return array(
            'content' => $this->getBlockSettings($sDeliveryType, $aParams),
        );
    }

    
    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-page_blocks Page Blocks
     * @subsubsection bx_notifications-get_data get_data
     * 
     * @code bx_srv('bx_notifications', 'get_data', [...]); @endcode
     * 
     * Get data for app
     *
     * @return an array .
     * 
     * @see BxNtfsModule::serviceGetData
     */
     /** 
     * @ref bx_notifications-get_data "get_data"
     * @api @ref bx_notifications-get_data "get_data"
     */
    public function serviceGetData($aParams)
    {
        if(is_string($aParams))
            $aParams = bx_api_get_browse_params($aParams, true);

        return call_user_func_array([$this, 'serviceGetBlockView'], [
            isset($aParams['type']) ? $aParams['type'] : '',
            isset($aParams['start']) ? (int)$aParams['start'] : -1,
            isset($aParams['per_page']) ? (int)$aParams['per_page'] : -1,
            isset($aParams['modules']) ? $aParams['modules'] : [],
        ]);
    }
    
    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-page_blocks Page Blocks
     * @subsubsection bx_notifications-get_block_view get_block_view
     * 
     * @code bx_srv('bx_notifications', 'get_block_view', [...]); @endcode
     * 
     * Get View block for a separate page. Will return a block with "Empty" message if nothing found.
     *
     * @return an array describing a block to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxNtfsModule::serviceGetBlockView
     */
    /** 
     * @ref bx_notifications-get_block_view "get_block_view"
     */
    public function serviceGetBlockView($sType = '', $iStart = -1, $iPerPage = -1, $aModules = [])
    {
    	$aBrowseTypes = [BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS, BX_BASE_MOD_NTFS_TYPE_CONNECTIONS, BX_BASE_MOD_NTFS_TYPE_OBJECT_OWNER];

    	if(empty($sType)) {
            $mixedType = bx_get('type');
            if($mixedType !== false && in_array($mixedType, $aBrowseTypes))
                $sType = $mixedType;

            if(empty($sType))
                $sType = BX_NTFS_TYPE_DEFAULT;
    	}

    	$iOwnerId = $this->getUserId();
        if(!$iOwnerId) {
            $sResult = _t('_bx_ntfs_txt_msg_no_results');
            return $this->_bIsApi ? [bx_api_get_msg($sResult)] : ['content' => MsgBox($sResult)];
        }

        $aParams = $this->_prepareParams($sType, $iOwnerId, $iStart, $iPerPage, $aModules);

        if($this->_bIsApi) {
            $aParams['start_from_item'] = true;

            $aContent = defined('BX_API_PAGE') ? [] : $this->_oTemplate->getPosts($aParams);
            // No events: getPosts gives the site's "Empty" box (HTML), which is no list for an API client.
            if(!is_array($aContent)) {
                $aContent = [];
            }
            if(!empty($aContent)) {
                $iContent = count($aContent);
                if($iContent > $aParams['per_page'])
                    $aContent = array_slice($aContent, 0, -($iContent - $aParams['per_page']));

                $aParams['start'] = end($aContent)['id'];
            }

            //if($aParams['start'] == 0)
            //    $this->markAsRead($iOwnerId, $aParams);

            $aBlockData = [
                'unit' => 'notifications',
                'request_url' => '/api.php?r=bx_notifications/get_data/&params[]=',
                'params' => $aParams,
                'id' => $iOwnerId,
                'data' => $aContent
            ];
            // What the apps show when there are none (BxDolEmptyState): only a first page can be empty.
            if(empty($aContent) && (int)$iStart <= 0) {
                $aBlockData['empty_state'] = BxDolEmptyState::forApi([
                    'icon' => 'bell',
                    'title' => '_bx_ntfs_txt_empty_title',
                    'text' => '_bx_ntfs_txt_empty_text',
                ]);
            }

            return [bx_api_get_block('browse', $aBlockData)];
        }

        $sContent = $this->_oTemplate->getViewBlock($aParams);

        $this->markAsRead($iOwnerId, $aParams);

        return ['content' => $sContent]; 
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-browsing Browsing
     * @subsubsection bx_notifications-get_event_by_id get_event_by_id
     * 
     * @code bx_srv('bx_notifications', 'get_event_by_id', [...]); @endcode
     * 
     * Get event's data by event ID.
     *
     * @return an array with event's data.
     * 
     * @see BxNtfsModule::serviceGetEventById
     */
    /** 
     * @ref bx_notifications-get_event_by_id "get_event_by_id"
     */
    public function serviceGetEventById($iId)
    {
        $aParams = array(
            'browse' => 'id',
            'value' => $iId,
        );
    	return $this->_oDb->getEvents($aParams);
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-get_notifications get_notifications
     * 
     * @code bx_srv('bx_notifications', 'get_notifications', [...]); @endcode
     * 
     * Get notifications by params.
     *
     * @return array with notifications.
     * 
     * @see BxNtfsModule::serviceGetNotifications
     */
    /** 
     * @ref bx_notifications-get_notifications "get_notifications"
     */
    public function serviceGetNotifications($iOwnerId = 0, $aBrowseParams = array())
    {
        if(!$iOwnerId)
            $iOwnerId = $this->getUserId();

        if(!$iOwnerId)
            return 0;

        $aParams = $this->_prepareParams(BX_NTFS_TYPE_DEFAULT, $iOwnerId);
        if(!empty($aBrowseParams) && is_array($aBrowseParams))
            $aParams = array_merge($aParams, $aBrowseParams);

        $aEvents = $this->_oDb->getEvents($aParams);

        if($this->_oConfig->isEventsGrouped())
            $this->groupEvents($aEvents);

        // returns parsed content for React Jot
        if (!is_array($aBrowseParams) && $aBrowseParams === 'return_parsed_content')
            foreach ($aEvents as &$aContent)
                $this->_oTemplate->getPost($aContent, array('return_parsed_content'));

        return $aEvents;
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-get_unread_notifications get_unread_notifications
     * 
     * @code bx_srv('bx_notifications', 'get_unread_notifications', [...]); @endcode
     * 
     * Get unread notifications.
     *
     * @return array with unread notifications.
     * 
     * @see BxNtfsModule::serviceGetUnreadNotifications
     */
    /** 
     * @ref bx_notifications-get_unread_notifications "get_unread_notifications"
     */
    public function serviceGetUnreadNotifications($iOwnerId = 0)
    {
        return $this->serviceGetNotifications($iOwnerId, array('new' => 1));
    }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-get_unread_notifications_num get_unread_notifications_num
     * 
     * @code bx_srv('bx_notifications', 'get_unread_notifications_num', [...]); @endcode
     * 
     * Get number of unread notifications.
     *
     * @return integer value with number of unread notifications.
     * 
     * @see BxNtfsModule::serviceGetUnreadNotificationsNum
     */
    /** 
     * @ref bx_notifications-get_unread_notifications_num "get_unread_notifications_num"
     */
    public function serviceGetUnreadNotificationsNum($iOwnerId = 0)
    {
        $iProfileId = (int)$this->getUserId();
        $iOwnerId = (int)$iOwnerId;
        if(!$iOwnerId)
            $iOwnerId = $iProfileId;

        // outside callers (API, OAuth API, macros) can read other profiles only as administrator;
        // internal callers (push queue, profile info) count for the profile they pass
        if($iOwnerId != $iProfileId && (BxDolService::isExternalCall($this->getName(), 'get_unread_notifications_num') || BxDolService::isExternalCall($this->getName(), 'get_unread_notifications_num_ex')) && !isAdmin())
            return 0;

        if(!$iOwnerId)
            return 0;

        $sModule = $this->_oConfig->getName();
        $aBrowseParams = $this->_prepareParams(BX_NTFS_TYPE_DEFAULT, $iOwnerId, 0, PHP_INT_MAX);

        $sParamCheck = 'perform_privacy_check';
        $sParamCheckFor = 'perform_privacy_check_for';

        $iEvents = 0;
        if($this->_oConfig->isEventsGrouped()) {
            $aEvents = $this->_oDb->getEvents($aBrowseParams);

            $this->groupEvents($aEvents);

            $iCount = 0;
            $iLastRead = $this->_oDb->getLastRead((int)$aBrowseParams['owner_id']);
            foreach($aEvents as $aEvent)
                if($aEvent['id'] > $iLastRead)
                    $iCount++;

            $aEvents = array_slice($aEvents, 0, $iCount);
        }
        else {
            $aBrowseParams = array_merge($aBrowseParams, [
                'new' => 1,
            ]);

            $aEvents = $this->_oDb->getEvents($aBrowseParams);
        }

        foreach($aEvents as $aEvent) {
            if(isset($aBrowseParams[$sParamCheck]) && $aBrowseParams[$sParamCheck] !== true) 
                continue;

            $iViewerId = !empty($aBrowseParams[$sParamCheckFor]) ? (int)$aBrowseParams[$sParamCheckFor] : 0;

            $oPrivacyInt = BxDolPrivacy::getObjectInstance($this->_oConfig->getObject('privacy_view'));
            if(!$oPrivacyInt->check($aEvent['id'], $iViewerId))
                continue;

            $oPrivacyExt = $this->_oConfig->getPrivacyObject($aEvent['type'] . '_' . $aEvent['action']);
            if($oPrivacyExt !== false && !$oPrivacyExt->check($aEvent['id'], $iViewerId))
                continue;

            $iContentObjectId = $this->_getContentObjectId($aEvent, $aBrowseParams);

            $sSrvModule = $this->_oConfig->getContentModule($aEvent);
            $sSrvMethod = 'check_allowed_with_content_for_profile';
            if($sSrvModule && bx_is_srv($sSrvModule, $sSrvMethod) && bx_srv($sSrvModule, $sSrvMethod, ['view', $iContentObjectId, $iViewerId]) !== CHECK_ACTION_RESULT_ALLOWED)
                continue;

            $bEventCanceled = false;
            
            /**
             * @hooks
             * @hookdef hook-bx_notifications-is_notification 'bx_notifications', 'is_notification' - hook to override checking if an event is available or not
             * - $unit_name - equals `bx_notifications`
             * - $action - equals `is_notification`
             * - $object_id - not used
             * - $sender_id - not used
             * - $extra_params - array of additional params with the following array keys:
             *      - `browse_params` - [array] browse params array as key&value pairs
             *      - `event` - [array] by ref, array with event data as key&value pairs, can be overridden in hook processing
             *      - `event_canceled` - [boolean] by ref, if event is canceled (not available) or not, can be overridden in hook processing
             * @hook @ref hook-bx_notifications-is_notification
             */
            bx_alert($sModule, 'is_notification', 0, 0, [
                'browse_params' => $aBrowseParams,
                'event' => &$aEvent, 
                'event_canceled' => &$bEventCanceled,
                'event_ref' => &$aEvent, 
                'event_canceled_ref' => &$bEventCanceled
            ]);

            if($bEventCanceled)
                continue;

            $iEvents++;
        }

        return $iEvents;
    }
    
    public function serviceGetUnreadNotificationsNumEx($iOwnerId, $iCount)
    {
         header('Content-Type: text/event-stream');
         header('Cache-Control: no-cache');
         $iTmp = $this->serviceGetUnreadNotificationsNum($iOwnerId);
         if ($iCount != $iTmp){
             $time = date('r');
             echo "id: " . time() . "\n";
             echo "data: $iTmp\n\n";
             flush();
         }
         exit();
            
     }

    /**
     * @page service Service Calls
     * @section bx_notifications Notifications
     * @subsection bx_notifications-other Other
     * @subsubsection bx_notifications-get_live_updates get_live_updates
     * 
     * @code bx_srv('bx_notifications', 'get_live_updates', [...]); @endcode
     * 
     * Get data for Live Updates system.
     *
     * @return an array with special format.
     * 
     * @see BxNtfsModule::serviceGetLiveUpdates
     */
    /** 
     * @ref bx_notifications-get_live_updates "get_live_updates"
     */
    public function serviceGetLiveUpdates($aMenuItemParent, $aMenuItemChild, $iCount = 0)
    {
        //--- Two live updates (the menu's and the toolbar's) ask for the same owner's count in one poll.
        $iOwnerId = (int)$this->getUserId();
        if(!isset($this->_aLiveUpdatesUnreadNum[$iOwnerId]))
            $this->_aLiveUpdatesUnreadNum[$iOwnerId] = $this->serviceGetUnreadNotificationsNum($iOwnerId);

        $iCountNew = $this->_aLiveUpdatesUnreadNum[$iOwnerId];
        if($iCountNew == $iCount)
			return false;

        return array(
    		'count' => $iCountNew, // required
    		'method' => 'bx_menu_show_live_update(oData)', // required
    		'data' => array(
    			'code' => BxDolTemplate::getInstance()->parseHtmlByTemplateName('menu_item_addon', array(
    				'content' => '{count}'
                )),
                'mi_parent' => $aMenuItemParent,
                'mi_child' => $aMenuItemChild
    		),  // optional, may have some additional data to be passed in JS method provided using 'method' param above.
    	);
    }

    /*
     * COMMON METHODS
     */

    /**
     * Content object id of an event, for the unread notifications count. The id is in the content
     * stored with a processed event: only an event which isn't processed yet needs the post to be
     * built, which processes it.
     */
    protected function _getContentObjectId(&$aEvent, $aBrowseParams)
    {
        $iContentObjectId = $this->_oConfig->getContentObjectId($aEvent);
        if($iContentObjectId !== false)
            return $iContentObjectId;

        if(!empty($aEvent['content']) && is_string($aEvent['content']))
            $aEvent['content'] = unserialize($aEvent['content']);

        if((int)$aEvent['processed'] == 0)
            $this->_oTemplate->getPost($aEvent, $aBrowseParams);

        return $this->_oConfig->getContentObjectId($aEvent);
    }

    public function getBlockSettings($sDeliveryType, $aParams = array())
    {
        return $this->_oTemplate->getSettingsBlock($sDeliveryType, $aParams);
    }

    /**
     * The member's frequency of emails or push notifications as the apps show it: the values, the choices and their words.
     */
    public function getDigestApi($iProfileId, $sDelivery = BX_NTFS_DTYPE_EMAIL)
    {
        $aSettings = $this->_oConfig->getDigestSettings($this->_oDb->digestGetSettings($iProfileId, $sDelivery), $sDelivery);

        $aFrequencies = [];
        foreach($this->_oConfig->getDigestFrequencies() as $sFrequency)
            $aFrequencies[] = [
                'value' => $sFrequency,
                'title' => _t('_bx_ntfs_digest_frequency_' . $sFrequency),
                'info' => _t($this->_getDigestKey('frequency_' . $sFrequency . '_inf', $sDelivery), $this->_oConfig->getDigestWindow())
            ];

        $aHours = [];
        foreach($this->serviceGetDigestHours() as $iHour => $sHour)
            $aHours[] = ['value' => $iHour, 'title' => $sHour];

        return [
            'frequency' => $aSettings['frequency'],
            'daily_hour' => $aSettings['daily_hour'],
            'frequencies' => $aFrequencies,
            'hours' => $aHours,
            'titles' => [
                'frequency' => _t($this->_getDigestKey('form_frequency', $sDelivery)),
                'daily_hour' => _t($this->_getDigestKey('form_hour', $sDelivery)),
            ],
            'delivery' => $sDelivery,
            'request_url' => '/api.php?r=' . $this->_oConfig->getName() . '/set_digest/&params[]='
        ];
    }

    /**
     * A digest's language key: emails have _bx_ntfs_digest_*, push notifications _bx_ntfs_digest_push_*.
     */
    protected function _getDigestKey($sKey, $sDelivery)
    {
        return '_bx_ntfs_digest_' . ($sDelivery == BX_NTFS_DTYPE_PUSH ? 'push_' : '') . $sKey;
    }

    /**
     * The member's frequency of emails or push notifications on the site: a form above those notification settings,
     * saved when it is submitted.
     */
    public function getDigestForm($iProfileId, $sDelivery = BX_NTFS_DTYPE_EMAIL)
    {
        $aSettings = $this->_oConfig->getDigestSettings($this->_oDb->digestGetSettings($iProfileId, $sDelivery), $sDelivery);

        $aFrequencies = [];
        foreach($this->_oConfig->getDigestFrequencies() as $sFrequency)
            $aFrequencies[$sFrequency] = $this->_oTemplate->parseHtmlByName('digest_frequency.html', [
                'title' => bx_process_output(_t('_bx_ntfs_digest_frequency_' . $sFrequency)),
                'info' => bx_process_output(_t($this->_getDigestKey('frequency_' . $sFrequency . '_inf', $sDelivery), $this->_oConfig->getDigestWindow())),
            ]);

        $sName = 'bx_notifications_digest_' . $sDelivery;
        $aForm = [
            'form_attrs' => [
                'id' => $sName,
                'name' => $sName,
                'action' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=notifications-settings&delivery=' . $sDelivery)),
                'method' => 'post',
            ],
            'params' => [
                'db' => [
                    'submit_name' => 'do_digest_' . $sDelivery
                ],
            ],
            'inputs' => [
                'frequency' => [
                    'type' => 'radio_set',
                    'name' => 'frequency',
                    'caption' => _t($this->_getDigestKey('form_frequency', $sDelivery)),
                    'values' => $aFrequencies,
                    'label_as_html' => true,
                    'value' => $aSettings['frequency'],
                ],
                'daily_hour' => [
                    'type' => 'select',
                    'name' => 'daily_hour',
                    'caption' => _t($this->_getDigestKey('form_hour', $sDelivery)),
                    'values' => $this->serviceGetDigestHours(),
                    'value' => $aSettings['daily_hour'],
                ],
                'do_digest' => [
                    'type' => 'submit',
                    'name' => 'do_digest_' . $sDelivery,
                    'value' => _t('_bx_ntfs_digest_form_submit'),
                ],
            ],
        ];

        $sMessage = '';
        $oForm = new BxTemplFormView($aForm, $this->_oTemplate);
        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $aSet = $this->_getDigestSet([
                'frequency' => $oForm->getCleanValue('frequency'),
                'daily_hour' => $oForm->getCleanValue('daily_hour'),
            ]);

            if(!empty($aSet) && $this->_setDigest($iProfileId, $aSet, $sDelivery))
                $sMessage = MsgBox(_t('_bx_ntfs_digest_form_saved'), 3);
        }

        return $sMessage . $oForm->getCode();
    }

    /**
     * Save the member's digest settings. When the schedule changes, what waits in the digest moves to the new one:
     * it would come at the old one's time otherwise. With Never it is dropped.
     */
    protected function _setDigest($iProfileId, $aSet, $sDelivery)
    {
        $fGetSchedule = function() use ($iProfileId, $sDelivery) {
            $aSettings = $this->_oConfig->getDigestSettings($this->_oDb->digestGetSettings($iProfileId, $sDelivery), $sDelivery);
            return [$aSettings, $aSettings['frequency'] . ($aSettings['frequency'] == BX_NTFS_DIGEST_DAILY ? '_' . $aSettings['daily_hour'] : '')];
        };

        list(, $sScheduleBefore) = $fGetSchedule();
        if(!$this->_oDb->digestSetSettings($iProfileId, $aSet, $sDelivery))
            return false;

        list($aSettings, $sSchedule) = $fGetSchedule();
        if($sSchedule !== $sScheduleBefore)
            $this->_oDb->digestReschedule($iProfileId, $this->_oConfig->getDigestSendAt($aSettings, time()), $sDelivery);

        return true;
    }

    /**
     * The member's digest settings which can be saved, or an empty array when a value is wrong.
     */
    protected function _getDigestSet($aParams)
    {
        $aSet = [];

        if(isset($aParams['frequency'])) {
            if(!in_array($aParams['frequency'], $this->_oConfig->getDigestFrequencies(), true))
                return [];

            $aSet['frequency'] = $aParams['frequency'];
        }

        if(isset($aParams['daily_hour']) && $aParams['daily_hour'] !== '') {
            $iHour = (int)$aParams['daily_hour'];
            if($iHour < 0 || $iHour > 23)
                return [];

            $aSet['daily_hour'] = $iHour;
        }

        return $aSet;
    }

    public function setSubmenu($sSelected)
    {
    	$oSubmenuSystem = BxDolMenu::getObjectInstance('sys_site_submenu');
        if(!$oSubmenuSystem)
            return;

        $CNF = &$this->_oConfig->CNF;

        $oSubmenuSystem->setObjectSubmenu($CNF['OBJECT_MENU_SUBMENU'], array (
            'title' => _t('_bx_ntfs'),
            'link' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink($CNF['URL_HOME'])),
            'icon' => '',
        ));

        $oSubmenuModule = BxDolMenu::getObjectInstance($CNF['OBJECT_MENU_SUBMENU']);
        if($oSubmenuModule)
            $oSubmenuModule->setSelected($this->_oConfig->getName(), $sSelected);
    }

    public function onPost($iId)
    {
    	//--- Event -> Post for Alerts Engine ---//
        $oAlert = new BxDolAlerts($this->_oConfig->getObject('alert'), 'post', $iId);
        $oAlert->alert();
        //--- Event -> Post for Alerts Engine ---//
    }

    /**
     * @param int $iProfileId the member whose settings change; 0 is the one logged in.
     */
    public function enableSettingsLike($iId, $bValue, $bAdministration = false, $iProfileId = 0)
    {
        return $this->_changeSettingsLike($iId, 'activate', [$bValue], $bAdministration, $iProfileId);
    }

    public function changeSettingsValueLike($iId, $sField, $mixedValue, $bAdministration = false)
    {
        return $this->_changeSettingsLike($iId, 'change', [$sField, $mixedValue], $bAdministration);
    }

    public function sendNotificationEmail($iProfile, $aNotification)
    {
        if(!$iProfile)
            return false;

        $aSettings = &$aNotification['settings'];

        $sTemplate = !empty($aSettings['template']) ? $aSettings['template'] : 'bx_notifications_new_event';
        $aTemplateMarkers = [
            'subject' => !empty($aNotification['subject']) ? $aNotification['subject'] : _t('_bx_ntfs_txt_new_event_subject', getParam('site_title')),
            'content' => $aNotification['content']
        ];
        if(!empty($aSettings['markers']) && is_array($aSettings['markers']))
            $aTemplateMarkers = array_merge($aTemplateMarkers, $aSettings['markers']);              

        $aTemplate = null;
        /**
         * @hooks
         * @hookdef hook-bx_notifications-before_parse_email_template 'bx_notifications', 'before_parse_email_template' - hook to override email template
         * - $unit_name - equals `bx_notifications`
         * - $action - equals `before_parse_email_template`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `profile_id` - [int] recipient profile id
         *      - `template` - [string] email template name
         *      - `markers` - [array] parsable variables array as key&value pairs
         *      - `notification` - [array] notification data array as key&value pairs
         *      - `override_result` - [array] by ref, email template (subject and body), if null, then default one will be used, can be overridden in hook processing
         * @hook @ref hook-bx_notifications-before_parse_email_template
         */
        bx_alert($this->_aModule['name'], 'before_parse_email_template', 0, 0, [
            'profile_id' => $iProfile, 
            'template' => $sTemplate, 
            'markers' => $aTemplateMarkers, 
            'notification' => $aNotification, 
            'override_result' => &$aTemplate
        ]);
        if(is_null($aTemplate))
            $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate($sTemplate, $aTemplateMarkers, 0, $iProfile);
        if(!$aTemplate)
            return false;

        $sEmail = BxDolProfileQuery::getInstance()->getEmailById($iProfile);
        $sSubject = !empty($aSettings['subject']) ? $aSettings['subject'] : $aTemplate['Subject'];
        return sendMail($sEmail, $sSubject, $aTemplate['Body'], $iProfile, array(), BX_EMAIL_NOTIFY, 'html', false, array(), true);
    }

    public function sendNotificationPush($iProfile, $aNotification)
    {
        if(!$iProfile)
            return false;
        
        $oPush = BxDolPush::getObjectInstance();
        if(!$oPush)
            return false;
        

        $aContent = &$aNotification['content'];
        $aSettings = &$aNotification['settings'];
        
        /**
         * @hooks
         * @hookdef hook-bx_notifications-before_send_notification_push 'bx_notifications', 'before_send_notification_push' - hook to override push message
         * - $unit_name - equals `bx_notifications`
         * - $action - equals `before_send_notification_push`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `profile_id` - [int] recipient profile id
         *      - `content` - [array] by ref, push message params array as key&value pairs, can be overridden in hook processing
         *      - `setting` - [array] by ref, push settings array as key&value pairs, can be overridden in hook processing
         *      - `subject` - [string] by ref, push message subject, can be overridden in hook processing
         * @hook @ref hook-bx_notifications-before_send_notification_push
         */
        bx_alert($this->_aModule['name'], 'before_send_notification_push', 0, 0, [
            'profile_id' => $iProfile, 

            'content' => &$aContent, 
            'setting' => &$aSettings, 
            'subject' => &$sSubject,

            'content_ref' => &$aContent, 
            'setting_ref' => &$aSettings, 
            'subject_ref' => &$sSubject,
        ]);
        
        if (!$aContent)
            return false;

        $sSubject = !empty($aSettings['subject']) ? $aSettings['subject'] : _t('_bx_ntfs_txt_new_event_subject', getParam('site_title'));

        return $oPush->send($iProfile, [
            'contents' => [
                'en' => $aContent['message']
            ],
            'headings' => [
                'en' => $sSubject
            ],
            'url' => $aContent['url'],
            'icon' => $aContent['icon']
        ], true);
    }

    public function groupEvents(&$aEvents)
    {
        //--- Check for Visual Grouping
        $aGroups = [];
        foreach($aEvents as $iIndex => $aEvent) {
            if(empty($aEvent['source']))
                continue;

            $sSource = $aEvent['source'];
            if(!isset($aGroups[$sSource]))
               $aGroups[$sSource] = [];

            $aGroups[$sSource][$iIndex] = $aEvent['priority'];
        }

        //--- Perform Visual Grouping
        foreach($aGroups as $sSource => $aGroup) {
            if(!is_array($aGroup) || count($aGroup) < 2)
                continue;

            arsort($aGroup);
            $iPriorityMax = reset($aGroup);

            foreach($aGroup as $iIndex => $iPriority)
                if($iPriority != $iPriorityMax)
                    unset($aEvents[$iIndex]);
        }
    }
    
    public function serviceClearNotifications()
    {
        $iViewer = (int)$this->getUserId();
        if (!$iViewer)
            return $this->_bIsApi ? [] : '';

        $oKeys = BxDolKey::getInstance();
        $sSalt = 'bx_ntfs_clear:' . $iViewer . ':' . BxDolSession::getInstance()->getId();
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clear_notifications'])) {
            $sKey = $_POST['clear_history_key'] ?? '';
            $sCsrf = $_POST['csrf_token'] ?? '';
            $aData = is_string($sKey) && $sKey !== '' ? $oKeys->getKeyData($sKey, $sSalt) : [];
            if (empty($aData['through']) || (!$this->_bIsApi && (!is_string($sCsrf) || !BxDolForm::isCsrfTokenValid($sCsrf))))
                return $this->_historyError('_sys_txt_form_submission_error_csrf_expired');

            if (($_POST['confirm_clear'] ?? '') !== '1')
                return $this->_historyError('_bx_ntfs_clear_confirm');

            if (!$this->_oDb->clearHistoryThrough($iViewer, $aData['through']))
                return $this->_historyError('_sys_txt_error_occured');

            $oKeys->removeKey($sKey);
            unset($this->_aLiveUpdatesUnreadNum[$iViewer]);
            $sUrl = $this->_oConfig->getViewUrl();
            if ($this->_bIsApi)
                return [bx_api_get_block('redirect', ['uri' => bx_api_get_relative_url($sUrl)])];

            header('Location: ' . $sUrl, true, 303);
            exit;
        }

        // Capture the boundary before rendering. A later notification survives even a delayed submit.
        $iThrough = $this->_oDb->getHistorySnapshot();
        if (!$iThrough || !$this->serviceGetNotifications($iViewer, ['per_page' => 1]))
            return $this->_bIsApi ? [] : '';

        $sKey = $oKeys->getNewKey(['through' => $iThrough], (int)getParam('sys_security_form_token_lifetime'), $sSalt);
        if (!$sKey)
            return $this->_historyError('_sys_txt_error_occured');

        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'bx_ntfs_clear', 'name' => 'bx_ntfs_clear', 'method' => 'post'],
            'params' => ['db' => ['submit_name' => 'clear_notifications']],
            'inputs' => [
                'clear_history_key' => ['type' => 'hidden', 'name' => 'clear_history_key', 'value' => $sKey],
                'confirm_clear' => ['type' => 'checkbox', 'name' => 'confirm_clear', 'value' => '1', 'caption' => _t('_bx_ntfs_clear_confirm'), 'required' => true],
                'clear_notifications' => ['type' => 'submit', 'name' => 'clear_notifications', 'value' => _t('_bx_ntfs_clear_submit')],
            ],
        ]);
        if ($this->_bIsApi)
            return [bx_api_get_block('form', $oForm->getCodeAPI(), [
                'ext' => ['request' => ['url' => '/api.php?r=bx_notifications/clear_notifications', 'immutable' => true]],
            ])];

        return $oForm->getCode();
    }

    protected function _historyError($sKey)
    {
        return $this->_bIsApi ? [bx_api_get_msg(_t($sKey))] : MsgBox(_t($sKey));
    }

    public function serviceMarkAsRead()
    {
        $iOwnerId = bx_get_logged_profile_id();
        $aParams = $this->_prepareParams(BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS, $iOwnerId);
        $this->markAsRead($iOwnerId, $aParams);
    }

    /**
     * API v2 (BxNtfsApiV2): the profile's notifications, newest first, each prepared as for the
     * site: privacy checked, grouped like on the site, text in the viewer's language.
     * Some events are left out by those checks, so rows are read in batches until there is one
     * visible event past the limit or no rows are left: hidden events never end the list early.
     * Grouping looks at every row read for the page.
     *
     * @param int $iBeforeId only notifications older than this id; 0 starts from the newest
     * @param int $iMaxRows rows to read at most for one page (0: ten pages' worth, at most 500); past that the page is shorter
     * @return array ['events' => up to $iLimit prepared events, 'before' => id the next page starts before (0 after the last page), 'last_read' => id of the last read one]
     */
    public function getApiV2Notifications($iOwnerId, $iBeforeId, $iLimit, $iMaxRows = 0)
    {
        $aParams = $this->_prepareParams(BX_NTFS_TYPE_DEFAULT, $iOwnerId, $iBeforeId, $iLimit);
        $aParams['start_from_item'] = true;
        if($iMaxRows <= 0)
            $iMaxRows = min(10 * ($iLimit + 1), 500);

        $bGrouped = $this->_oConfig->isEventsGrouped();
        $aParamsPost = array_merge($aParams, ['return_parsed_content' => true]);

        $iBefore = (int)$iBeforeId;
        $iBatch = 3 * ($iLimit + 1);
        $aScanned = [];
        $aPrepared = [];
        while(true) {
            $aBatch = $this->_oDb->getEvents(array_merge($aParams, ['start' => $iBefore, 'per_page' => $iBatch]));
            $aBatch = is_array($aBatch) ? array_values($aBatch) : [];
            $bLast = count($aBatch) < $iBatch;
            if(!empty($aBatch)) {
                $aScanned = array_merge($aScanned, $aBatch);
                $iBefore = (int)$aBatch[count($aBatch) - 1]['id'];
            }

            $aEvents = $aScanned;
            if($bGrouped && !empty($aEvents))
                $this->groupEvents($aEvents);

            $aResult = [];
            foreach($aEvents as $aEvent) {
                $iId = (int)$aEvent['id'];
                if(!array_key_exists($iId, $aPrepared)) {
                    $mixedEvent = $this->_oTemplate->getPost($aEvent, $aParamsPost);
                    $aPrepared[$iId] = !empty($mixedEvent) && is_array($mixedEvent) ? $mixedEvent : false;
                }
                if($aPrepared[$iId] === false)
                    continue;

                if(count($aResult) >= $iLimit)
                    return ['events' => $aResult, 'before' => (int)$aResult[count($aResult) - 1]['id'], 'last_read' => (int)$aParams['last_read']];

                $aResult[] = $aPrepared[$iId];
            }

            if($bLast)
                return ['events' => $aResult, 'before' => 0, 'last_read' => (int)$aParams['last_read']];

            //--- read enough for one request: the next page goes on from the last row read
            if(count($aScanned) >= $iMaxRows)
                return ['events' => $aResult, 'before' => $iBefore, 'last_read' => (int)$aParams['last_read']];

            $iBatch = min(2 * $iBatch, 200);
        }
    }

    /**
     * API v2: mark everything up to and including the given event as read (0: everything).
     */
    public function markApiV2NotificationsRead($iOwnerId, $iUpToId = 0)
    {
        if($iUpToId > 0) {
            if($iUpToId <= $this->_oDb->getLastRead($iOwnerId))
                return true;

            //--- never past the newest one, so notifications that come later stay unread
            $iNewest = $this->getApiV2NewestId($iOwnerId);
            if(!$iNewest)
                return true;

            return $this->_oDb->markAsRead($iOwnerId, min($iUpToId, $iNewest)) !== false;
        }

        return $this->markAsRead($iOwnerId, $this->_prepareParams(BX_NTFS_TYPE_DEFAULT, $iOwnerId));
    }

    /**
     * API v2: the id of the profile's newest notification event (0 when there is none), one
     * query: GET /sync prepares notifications only when this moved past what the client has.
     */
    public function getApiV2NewestId($iOwnerId)
    {
        $aNewest = $this->_oDb->getEvents(array_merge($this->_prepareParams(BX_NTFS_TYPE_DEFAULT, $iOwnerId), ['browse' => 'first']));
        return !empty($aNewest['id']) ? (int)$aNewest['id'] : 0;
    }

    public function markAsRead($iOwnerId, $aParams)
    {
        $aParams['browse'] = 'first';
    	$aEvent = $this->_oDb->getEvents($aParams);
    	if(empty($aEvent) || !is_array($aEvent))
            return false;

        return $this->_oDb->markAsRead($iOwnerId, $aEvent['id']) !== false;
    }

    /**
     * Turn a notification on or off. A member changes their own setting (the id of their row in
     * bx_notifications_settings2users); with 'admin' an admin turns it on or off for the whole site
     * (the id of the setting). A guest changes nothing.
     */
    public function serviceEnableSetting($mixedParams)
    {
        if(!is_array($mixedParams))
            $mixedParams = json_decode($mixedParams, true);

        if(!isset($mixedParams['id'], $mixedParams['value']))
            return false;

        $iId = (int)$mixedParams['id'];
        $iValue = (int)$mixedParams['value'];
        $bAdministration = isset($mixedParams['admin']) && $mixedParams['admin'];

        if($bAdministration ? !isAdmin() : !isLogged())
            return false;

        if($this->_oConfig->isSettingsGrouped())
            $mixedResult = $this->enableSettingsLike($iId, $iValue, $bAdministration);
        else if($bAdministration)
            $mixedResult = $this->_oDb->updateSetting(['active' => $iValue], ['id' => $iId]);
        else {
            $aSetting = $this->_oDb->getSetting(['by' => 'tsu_id', 'id' => $iId]);
            if(empty($aSetting) || !is_array($aSetting))
                return false;

            // the member's own row only: the id could be another member's
            $mixedResult = $this->_oDb->activateSettingByIdUser($iValue, bx_get_logged_profile_id(), (int)$aSetting['id']);
        }

        return $mixedResult !== false;
    }

    /**
     * Change whether a notification is on for members by default, for the whole site: admins only.
     */
    public function serviceChangeSetting($mixedParams)
    {
        if(!isAdmin())
            return false;

        if(!is_array($mixedParams))
            $mixedParams = json_decode($mixedParams, true);

        if(!isset($mixedParams['id'], $mixedParams['value']))
            return false;

        $iId = (int)$mixedParams['id'];
        $iValue = (int)$mixedParams['value'];

        if(!$this->_oConfig->isSettingsGrouped())
            $mixedResult = $this->_oDb->updateSetting(['value' => $iValue], ['id' => $iId]);
        else 
            $mixedResult = $this->changeSettingsValueLike($iId, 'value', $iValue, true);

        return $mixedResult !== false;
    }

    /*
     * INTERNAL METHODS
     */
    protected function _changeSettingsLike($iId, $sAction, $aArgs, $bAdministration = false, $iProfileId = 0)
    {
        $aSetting = $this->_oDb->getSetting(array(
            'by' => $bAdministration ? 'id' : 'tsu_id', 
            'id' => (int)$iId
        ));
        if(empty($aSetting) || !is_array($aSetting))
            return false;

        $aSettingsIds = $this->_oDb->getSetting(array(
            'by' => 'group_type_delivery', 
            'group' => $aSetting['group'], 
            'delivery' => $aSetting['delivery'], 
            'type' => $aSetting['type'], 
            'active' => !$bAdministration
        ));
        if(empty($aSettingsIds) || !is_array($aSettingsIds))
            return false;

        $sMethod = $sAction . 'SettingById' . (!$bAdministration ? 'User' : '');

        if(!$bAdministration)
            $aArgs[] = $iProfileId ? (int)$iProfileId : bx_get_logged_profile_id();
        $aArgs[] = $aSettingsIds;

        return call_user_func_array([$this->_oDb, $sMethod], $aArgs);
    }

    protected function _prepareParams($sType = '', $iOwnerId = 0, $iStart = -1, $iPerPage = -1, $aModules = [])
    {
        $iUserId = $this->getUserId();
        $iOwnerId = (int)$iOwnerId != 0 ? $iOwnerId : $iUserId;

        $aParams = [
            'browse' => 'list',
            'type' => !empty($sType) ? $sType : BX_NTFS_TYPE_DEFAULT,
            'owner_id' => $iOwnerId,
            'start' => (int)$iStart > 0 ? $iStart : 0,
            'start_from_item' => false,
            'per_page' => (int)$iPerPage > 0 ? $iPerPage : $this->_oConfig->getPerPage(),
            'modules' => is_array($aModules) && !empty($aModules) ? $aModules : [],
            'last_read' => $this->_oDb->getLastRead($iOwnerId),
            'viewer_id' => $iUserId,
            'active' => 1
        ];

        return $aParams;
    }

    protected function _prepareParamsGet()
    {
        $aParams = [];
        $aParams['browse'] = 'list';

        $sType = bx_get('type');
        $aParams['type'] = $sType !== false ? bx_process_input($sType, BX_DATA_TEXT) : BX_NTFS_TYPE_DEFAULT;

        $aParams['owner_id'] = $sType !== false ? bx_process_input(bx_get('owner_id'), BX_DATA_INT) : $this->getUserId();

        $iStart = bx_get('start');
        $aParams['start'] = $iStart !== false ? bx_process_input($iStart, BX_DATA_INT) : 0;
        $aParams['start_from_item'] = false;

        $iPerPage = bx_get('per_page');
        $aParams['per_page'] = $iPerPage !== false ? bx_process_input($iPerPage, BX_DATA_INT) : $this->_oConfig->getPerPage();

        $aModules = bx_get('modules');
        $aParams['modules'] = $aModules !== false ? bx_process_input($aModules, BX_DATA_TEXT) : [];

        $iViewerId = $this->getUserId();
        if(($aParams['viewer_id'] = bx_get('viewer_id')) !== false)
            $aParams['viewer_id'] = bx_process_input($aParams['viewer_id'], BX_DATA_INT);
        if(!$aParams['viewer_id'] || $aParams['viewer_id'] != $iViewerId)
            $aParams['viewer_id'] = $iViewerId;

        $aParams['active'] = 1;

        return $aParams;
    }
}

/** @} */
