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

bx_import('BxDolPrivacy');

class BxNtfsConfig extends BxBaseModNotificationsConfig
{
    protected $_iSummaryMaxLen;
    protected $_iOwnerNameMaxLen;
    protected $_iContentMaxLen;
    protected $_iPushMaxLen;
    protected $_iEmailSubjectMaxLen;

    protected $_aHandlersHiddenEmail;
    protected $_aHandlersHiddenPush;

    /**
     * Group settings by action. Enabled by default.
     */
    protected $_bSettingsGrouped;
    protected $_aSettingsTypes;
    protected $_aDeliveryTypes;

    protected $_aModulesProfiles;
    protected $_aModulesContexts;

    protected $_iDeliveryTimeout;

    protected $_bEventsGrouped;
    protected $_bEventsGroupedDb;

    protected $_bClickedIndicator;

    /**
     * Constructor
     */
    public function __construct($aModule)
    {
        parent::__construct($aModule);

        $this->CNF = [
            // database tables
            'TABLE_ENTRIES' => $aModule['db_prefix'] . 'events',

            // database fields
            'FIELD_ID' => 'id',

            // page URIs
            'URL_HOME' => 'page.php?i=notifications-view',

            // some params
            'PARAM_QUEUE_ADD_THRESHOLD' => 'bx_notifications_queue_add_threshold',
            'PARAM_QUEUE_ADD_LIMIT' => 'bx_notifications_queue_add_limit',
            'PARAM_OWN_ACTIONS' => 'bx_notifications_enable_own_actions',
            'PARAM_COMMENT_POST_EXT' => 'bx_notifications_enable_comment_post_ext',
            'PARAM_REPLY_AS_COMMENT' => 'bx_notifications_enable_reply_as_comment',
            'PARAM_PROCESSED_EVENT' => 'bx_notifications_processed_event',

            // objects
            'OBJECT_FORM_ETEMPLATE' => 'bx_notifications_etemplate',
            'OBJECT_FORM_ETEMPLATE_DISPLAY_ADD' => 'bx_notifications_etemplate_add',
            'OBJECT_FORM_ETEMPLATE_DISPLAY_EDIT' => 'bx_notifications_etemplate_edit',
            'OBJECT_MENU_SUBMENU' => 'bx_notifications_submenu', // main module submenu
            'OBJECT_MENU_SETTINGS' => 'bx_notifications_settings', // settings submenu
            'OBJECT_GRID_SETTINGS_ADMINISTRATION' => 'bx_notifications_settings_administration',
            'OBJECT_GRID_SETTINGS_COMMON' => 'bx_notifications_settings_common',
            'OBJECT_GRID_ETEMPLATES' => 'bx_notifications_etemplates',

            // some language keys
            'T' => [
                'setting_personal' => '_bx_ntfs_setting_type_personal',
                'setting_follow_member' => '_bx_ntfs_setting_type_follow_member',
                'setting_follow_context' => '_bx_ntfs_setting_type_follow_context',
                'setting_other' => '_bx_ntfs_setting_type_other',
            ]
        ];

        $this->_aPrefixes = array(
            'style' => 'bx-ntfs',
            'language' => '_bx_ntfs',
            'option' => 'bx_notifications_'
        );

        $this->_iSummaryMaxLen = 0;
        $this->_iOwnerNameMaxLen = 0;
        $this->_iContentMaxLen = 0;
        $this->_iEmailSubjectMaxLen = 0;
        $this->_iPushMaxLen = 0;

        $this->_aHandlerDescriptor = array('module_name' => '', 'module_method' => '', 'module_class' => '');
        $this->_sHandlersMethod = 'get_notifications_data';
        $this->_aHandlersHiddenEmail = array();
        $this->_aHandlersHiddenPush = array();

        $this->_bSettingsGrouped = true;
        $this->_aSettingsTypes = array(
            BX_NTFS_STYPE_PERSONAL,
            BX_NTFS_STYPE_FOLLOW_MEMBER,
            BX_NTFS_STYPE_FOLLOW_CONTEXT,
            //BX_NTFS_STYPE_OTHER           //TODO: May be it can be removed, because there is no events(alerts) for this type.
        );

        $this->_aDeliveryTypes = [
            BX_NTFS_DTYPE_SITE,
            BX_NTFS_DTYPE_EMAIL,
            BX_NTFS_DTYPE_PUSH
        ];

        $this->_aModulesProfiles = false;
        $this->_aModulesContexts = false;

        $this->_aJsClasses = array(
            'main' => 'BxNtfsMain',
            'view' => 'BxNtfsView',
        );
        $this->_aJsObjects = array(
            'main' => 'oBxNtfsMain',
            'view' => 'oBxNtfsView',
        );

        $sHtmlPrefix = str_replace('_', '-', $this->_sName);
        $this->_aHtmlIds = [
            'main' => [
                'field_action' => $sHtmlPrefix . '-field-action',
            ],
            'view' => [
                'block' => $sHtmlPrefix,
                'events' => $sHtmlPrefix . '-events',
                'event' => $sHtmlPrefix . '-event-',
                'add_etemplate_popup' => $sHtmlPrefix . '-etemplate-add',
                'edit_etemplate_popup' => $sHtmlPrefix . '-etemplate-edit',
                'preview_etemplate_popup' => $sHtmlPrefix . '-etemplate-preview',
            ]
        ];
    }

    public function init(&$oDb)
    {
    	parent::init($oDb);

    	$sOptionPrefix = $this->getPrefix('option');
    	$this->_aPerPage = array(
            'default' => (int)getParam($sOptionPrefix . 'events_per_page'),
    	    'preview' => (int)getParam($sOptionPrefix . 'events_per_preview')
    	);

        $this->_bSettingsGrouped = getParam($sOptionPrefix . 'enable_group_settings') == 'on';

    	$aSettings = array(
    	    'site' => '',
    	    'email' => 'Email',
    	    'push' => 'Push'
    	);
    	foreach($aSettings as $sSetting => $sVariable) {
    	    $sHideTimeline = getParam($sOptionPrefix . 'events_hide_' . $sSetting);
            if(!empty($sHideTimeline))
                $this->{'_aHandlersHidden' . $sVariable} = explode(',', $sHideTimeline);
    	}

        $this->_iDeliveryTimeout = (int)getParam($sOptionPrefix . 'delivery_timeout');

        $this->_bEventsGrouped = getParam($sOptionPrefix . 'enable_group_events') == 'on';
        $this->_bEventsGroupedDb = getParam($sOptionPrefix . 'enable_group_events_db') == 'on';

        $this->_bClickedIndicator = getParam($sOptionPrefix . 'enable_clicked_indicator') == 'on';

        $this->_iSummaryMaxLen = (int)getParam($sOptionPrefix . 'summary_chars');
        $this->_iOwnerNameMaxLen = (int)getParam($sOptionPrefix . 'owner_name_chars');
        $this->_iContentMaxLen = (int)getParam($sOptionPrefix . 'content_chars');
        $this->_iEmailSubjectMaxLen = (int)getParam($sOptionPrefix . 'email_subject_chars');
        $this->_iPushMaxLen = (int)getParam($sOptionPrefix . 'push_message_chars');
    }

    public function getSummaryMaxLen()
    {
        return $this->_iSummaryMaxLen;
    }

    public function getOwnerNameMaxLen()
    {
        return $this->_iOwnerNameMaxLen;
    }

    public function getContentMaxLen()
    {
        return $this->_iContentMaxLen;
    }

    public function getPushMaxLen()
    {
        return $this->_iPushMaxLen;
    }

    public function getEmailSubjectMaxLen()
    {
        return $this->_iEmailSubjectMaxLen;
    }

    public function getHandlersHidden($sType = '')
    {
        if(!in_array($sType, array('', 'email', 'push')))
            return array();

        return $this->{'_aHandlersHidden' . ucfirst($sType)};
    }

    public function isSettingsGrouped()
    {
        return $this->_bSettingsGrouped;
    }

    public function getSettingsTypes()
    {
        return $this->_aSettingsTypes;
    }
    
    public function getDeliveryTypes()
    {
        return $this->_aDeliveryTypes;
    }

    public function getDeliveryTimeout()
    {
        return $this->_iDeliveryTimeout;
    }

    public function isEventsGrouped()
    {
        return $this->_bEventsGrouped;
    }

    public function isEventsGroupedDb()
    {
        return $this->_bEventsGroupedDb;
    }

    public function isClickedIndicator()
    {
        return $this->_bClickedIndicator;
    }

    /**
     * Email digests: how often a member gets notification emails.
     */
    public function getDigestFrequencies()
    {
        return [BX_NTFS_DIGEST_INSTANT, BX_NTFS_DIGEST_HOURLY, BX_NTFS_DIGEST_DAILY, BX_NTFS_DIGEST_NEVER];
    }

    /**
     * Deliveries which have digests: emails and push notifications.
     */
    public function getDigestDeliveries()
    {
        return [BX_BASE_MOD_NTFS_DTYPE_EMAIL, BX_BASE_MOD_NTFS_DTYPE_PUSH];
    }

    /**
     * The site's defaults, used for a member who hasn't chosen their own.
     * Emails and push notifications have their own default frequency, the rest is common.
     */
    public function getDigestDefaults($sDelivery = BX_BASE_MOD_NTFS_DTYPE_EMAIL)
    {
        $sPrefix = $this->getPrefix('option');

        $bPush = $sDelivery == BX_BASE_MOD_NTFS_DTYPE_PUSH;
        $sFrequency = getParam($sPrefix . ($bPush ? 'digest_push_frequency' : 'digest_frequency'));
        if(!in_array($sFrequency, $this->getDigestFrequencies()))
            $sFrequency = $bPush ? BX_NTFS_DIGEST_INSTANT : BX_NTFS_DIGEST_HOURLY;

        return [
            'frequency' => $sFrequency,
            'daily_hour' => max(0, min(23, (int)getParam($sPrefix . 'digest_hour'))),
            'skip_seen' => getParam($sPrefix . 'digest_skip_seen') == 'on' ? 1 : 0,
        ];
    }

    /**
     * The member's settings with the site's defaults in place of the ones they haven't chosen.
     * @param $aRow a row of bx_notifications_digest or an empty array
     * @param $sDelivery email or push
     */
    public function getDigestSettings($aRow, $sDelivery = BX_BASE_MOD_NTFS_DTYPE_EMAIL)
    {
        $aDefaults = $this->getDigestDefaults($sDelivery);
        if(empty($aRow) || !is_array($aRow))
            return array_merge($aDefaults, ['last_sent' => 0]);

        return [
            'frequency' => in_array($aRow['frequency'], $this->getDigestFrequencies()) ? $aRow['frequency'] : $aDefaults['frequency'],
            'daily_hour' => (int)$aRow['daily_hour'] >= 0 && (int)$aRow['daily_hour'] <= 23 ? (int)$aRow['daily_hour'] : $aDefaults['daily_hour'],
            'skip_seen' => $aDefaults['skip_seen'],
            'last_sent' => (int)$aRow['last_sent'],
        ];
    }

    /**
     * Minutes an "As it happens" email or push notification waits for the next notifications after one was sent.
     */
    public function getDigestWindow()
    {
        return max(0, (int)getParam($this->getPrefix('option') . 'digest_window'));
    }

    /**
     * Most comments, replies, mentions and posts listed for one content in a digest email.
     */
    public function getDigestMaxItems()
    {
        return 10;
    }

    public function getDigestMaxObjects()
    {
        $iResult = (int)getParam($this->getPrefix('option') . 'digest_max_objects');
        return $iResult > 0 ? $iResult : 10;
    }

    /**
     * Groups of notification settings which are important by default: their emails are sent at once.
     * A group name maps to the setting types it is important for, an empty array means every type.
     */
    public function getDigestImportantGroups()
    {
        return [
            'action_required' => [],
            'invite' => [],
            'join' => [BX_NTFS_STYPE_PERSONAL],
        ];
    }

    /**
     * When a digest item is sent.
     * As it happens: the first notification goes at once, the next ones wait until the window after the last email ends.
     * Hourly: an hour after it came; the member's first item that is due takes everything their digest holds, so
     * one email comes an hour after the first notification with all that came in that hour.
     * Daily: at the member's hour, the next time it comes.
     *
     * @param $aSettings the member's settings, @see getDigestSettings
     * @param $iNow the current time
     * @return false when the member gets no emails, a time otherwise (never earlier than $iNow)
     */
    public function getDigestSendAt($aSettings, $iNow)
    {
        switch($aSettings['frequency']) {
            case BX_NTFS_DIGEST_NEVER:
                return false;

            case BX_NTFS_DIGEST_DAILY:
                $iHour = (int)$aSettings['daily_hour'];
                $iSendAt = mktime($iHour, 0, 0, (int)date('n', $iNow), (int)date('j', $iNow), (int)date('Y', $iNow));
                if($iSendAt <= $iNow)
                    $iSendAt = mktime($iHour, 0, 0, (int)date('n', $iNow), (int)date('j', $iNow) + 1, (int)date('Y', $iNow));
                return $iSendAt;

            case BX_NTFS_DIGEST_HOURLY:
                return $iNow + 3600;
        }

        return max($iNow, (int)$aSettings['last_sent'] + 60 * $this->getDigestWindow());
    }

    public function getProcessedEvent()
    {
        return (int)getParam($this->CNF['PARAM_PROCESSED_EVENT'], false);
    }

    public function setProcessedEvent($iEvent)
    {
        setParam($this->CNF['PARAM_PROCESSED_EVENT'], $iEvent);
    }

    /**
     * Ancillary functions
     */
    public function getViewUrl()
    {
        return bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=notifications-view'));
    }

    public function getContentModule(&$aEvent)
    {
        $sModule = $aEvent['type'];
        if($this->_oDb->isEnabledByName($sModule))
            return $sModule;

        $sModule = str_replace(array('_media', '_reactions'), array('', ''), $sModule);
        if($this->_oDb->isEnabledByName($sModule))
            return $sModule;

        return '';
    }

    public function getContentObjectId(&$aEvent)
    {
        $bContentObjectId = !empty($aEvent['content']['object_id']);
        if(!$bContentObjectId) {
            if(in_array($aEvent['action'], ['replyPost']))
                return false;

            if(strpos($aEvent['type'], '_media') !== false && in_array($aEvent['action'], ['commentPost', 'doVote', 'doVoteUp', 'doVoteDown']))
                return false;
        }

        return $bContentObjectId ? (int)$aEvent['content']['object_id'] : (int)$aEvent['object_id'];
    }

    public function getProfileBasedModules() 
    {
        if ($this->_aModulesProfiles !== false && $this->_aModulesContexts !== false)
            return array($this->_aModulesProfiles, $this->_aModulesContexts);

        if (getParam('sys_db_cache_enable')) {
            $oDb = BxDolDb::getInstance();
            $oCache = $oDb->getDbCacheObject();
            $sCacheKey = $oDb->genDbCacheKey('bx_ntfs_profile_based_modules');
            $aData = $oCache->getData($sCacheKey);
            if (null === $aData) {
                $aData = $this->_getProfileBasedModulesData();
                $oCache->setData ($sCacheKey, $aData);
            }
        } 
        else {
            $aData = $this->_getProfileBasedModulesData();
        }

        return $aData;
    }

    protected function _getProfileBasedModulesData() 
    {
        $this->_aModulesProfiles = [];
        $this->_aModulesContexts = [];

        $aModules = BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules']);
        foreach($aModules as $aModule) {
            if(!bx_is_srv($aModule['name'], 'act_as_profile'))
                continue;

            if(bx_srv($aModule['name'], 'act_as_profile'))
                $this->_aModulesProfiles[] = $aModule['name'];
            else
                $this->_aModulesContexts[] = $aModule['name'];
        }

        return [$this->_aModulesProfiles, $this->_aModulesContexts];
    }
}

/** @} */
