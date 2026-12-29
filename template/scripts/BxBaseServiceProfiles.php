<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System service for profiles handling functionality.
 */
class BxBaseServiceProfiles extends BxDol
{
    protected $_bIsApi;
    public function __construct()
    {
        parent::__construct();

        $this->_bIsApi = bx_is_api();
    }

    public function serviceGetProfileTypes()
    {
        $aTypes = array(
			'' => _t('_Select_one')
        );

        $aModules = $this->_getProfilesModules();
        foreach($aModules as $aModule) {
			if(empty($aModule) || !is_array($aModule))
				continue;

            $sTitleKey = '_' . $aModule['name'];
            $sTitle = _t($sTitleKey);

            $aTypes[$aModule['name']] = !empty($sTitle) && $sTitle != $sTitleKey ? $sTitle : $aModule['title'];
		}

        return $aTypes;
    }

    public function serviceProfileAvatar ($iProfileId = 0)
    {
        if (!$iProfileId && !($iProfileId = bx_get_logged_profile_id()))
            return '';

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return '';

        if(bx_is_api())
            return [
                bx_api_get_block ('profile_avatar', $oProfile->getData())
            ];

        $oTemplate = BxDolTemplate::getInstance();

        $sSwitcher = '';
        $aSwitcher = bx_srv('system', 'account_profile_switcher', array(false, null, '', true), 'TemplServiceProfiles');
        if($aSwitcher !== false)
            $sSwitcher = BxTemplFunctions::getInstance()->popupBox('bx-profile-switcher', _t('_sys_txt_switch_profiles'), $oTemplate->parseHtmlByName('profile_avatar_switcher.html', array(
                'profile_switcher' => $aSwitcher['content'],
                'bx_if:multiple_profiles_mode' => array(
                    'condition' => empty($aSwitcher['content']) || BxDolAccount::isAllowedCreateMultiple($oProfile->id()),
                    'content' => array(
                        'url_switch_profile' => BxDolPermalinks::getInstance()->permalink('page.php?i=account-profile-switcher')
                    )
                )
            )), true);
        $bSwitcher = !empty($sSwitcher);        
        $sSwitcherUrl = $bSwitcher ? 'javascript:void(0)' : $sUrl;
        $sSwitcherOnclick = $bSwitcher ? "javascript:$('#bx-profile-switcher').dolPopup({});" : "";

        $sDisplayName = $oProfile->getDisplayName();
        $sUrl = $oProfile->getUrl();

        $oAcl = BxDolAcl::getInstance();
        $aAcl = $oAcl->getMemberMembershipInfo($iProfileId);
        $aAclInfo = $oAcl->getMembershipInfo($aAcl['id']);
        list($sIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_getIcon($aAclInfo['icon']);

        $aVars = array(
            'profile_id' => $oProfile->id(),
            'profile_url' => $sUrl,
            'profile_edit_url' => $oProfile->getEditUrl(),
            'profile_title' => $sDisplayName,
            'profile_title_attr' => bx_html_attribute($sDisplayName),
            'profile_ava_url' => $oProfile->getAvatar(),
            'profile_unit' => $oProfile->getUnit(0, array('template' => array(
                'name' => 'unit_wo_info_links',
                'size' => 'thumb'
            ))),
            'profile_acl_title' => _t($aAclInfo['name']),
            'bx_if:image' => array (
                'condition' => (bool)$sIconUrl,
                'content' => array('icon_url' => $sIconUrl),
            ),
            'bx_if:image_inline' => array (
                'condition' => false,
                'content' => array('image' => ''),
            ),
            'bx_if:icon' => array (
                'condition' => (bool)$sIcon,
                'content' => array('icon' => $sIcon),
            ),
            'bx_if:icon-a' => array (
                'condition' => (bool)$sIconA,
                'content' => array('icon-a' => $sIconA),
            ),
            'bx_if:icon-html' => array (
                'condition' => (bool)$sIconHtml,
                'content' => array('icon' => $sIconHtml),
            ),
            'switcher_url' => $sSwitcherUrl,
            'switcher_onclick' => $sSwitcherOnclick,
            'bx_if:show_switcher_icon' => array(
                'condition' => $bSwitcher,
                'content' => array(
                    'switcher_url' => $sSwitcherUrl,
                    'switcher_onclick' => $bSwitcher ? "javascript:$('#bx-profile-switcher').dolPopup({});" : "",
                )
            ),
            'switcher' => $sSwitcher
        );

        return $oTemplate->parseHtmlByName('profile_avatar.html', $aVars);
    }

    /**
     * The member's own menu (Profile stats: their profile, connections and content), on the site and in the apps,
     * which used to get the site's main menu here.
     */
    public function serviceProfileMenu ($iProfileId = 0)
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_profile_stats');
        if(bx_is_api())
            return $oMenu ? [bx_api_get_block ('profile_menu', $oMenu->getCodeAPI())] : [];

        return $oMenu ? $oMenu->getCode() : '';
    }

    public function serviceProfileFollowings ($iProfileId = 0)
    {
        if(($oMenu = BxDolMenu::getObjectInstance('sys_profile_followings')) !== false)
            return $oMenu->getCode();
        else
            return '';
    }
    
    public function serviceBefriend ($sParams)
    {
        $aParams = json_decode($sParams, true);
        $iProfileId = (int)($aParams['profile_id'] ?? 0);
        $iLogged = (int)bx_get_logged_profile_id();
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $oProfile = BxDolProfile::getInstance($iProfileId);
        if (!$iLogged || !$oProfile || !$oConnection)
            return ['profile' => BxDolProfile::getData($iProfileId), 'result' => false];

        if ($aParams['action'] == 'info'){
            return ['profile' => BxDolProfile::getData($iProfileId), 'result' => $oConnection->isConnected($iLogged, $iProfileId, true)];
        }

        if ($oConnection->isConnected($iLogged, $iProfileId, true))
            return ['profile' => BxDolProfile::getData($iProfileId), 'result' => false];

        // One side only: the other profile confirms, the same way the friend button does.
        $aResult = $oConnection->actionAdd($iProfileId);
        return ['profile' => BxDolProfile::getData($iProfileId), 'result' => empty($aResult['err'])];
    }

    public function serviceProfileStats ($iProfileId = 0)
    {
        if (!$iProfileId && !($iProfileId = bx_get_logged_profile_id()))
            return '';

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return '';

        $oMenu = BxDolMenu::getObjectInstance('sys_profile_stats');
        if(!$oMenu)
            return '';

        $oAcl = BxDolAcl::getInstance();
        $aAcl = $oAcl->getMemberMembershipInfo($iProfileId);
        $aAclInfo = $oAcl->getMembershipInfo($aAcl['id']);

        // The apps get the block as the site draws it: the member menu, with the profile above it in `profile` (picture,
        // name, online dot and membership). One `profile_menu` item, the type the apps already draw: an app from before
        // `profile` draws the menu as it did.
        if(bx_is_api()) {
            $sIconS = $aAclInfo['icon'];
            $sIconD = BxDolTemplate::getInstance()->getImage($sIconS, ['wrap_in_tag' => false]);

            $aMenu = $oMenu->getCodeAPI();
            $aMenu['profile'] = array_merge(BxDolProfile::getData($oProfile, ['with_online' => true]), [
                'membership_name' => _t($aAclInfo['name']),
                // An image's URL, or the icon's name, as BxDolProfile::getDataForPage gives it.
                'membership_icon' => strcmp($sIconS, $sIconD) != 0 ? $sIconD : BxDolIconset::getObjectInstance()->getIcon($sIconD),
            ]);

            return [bx_api_get_block('profile_menu', $aMenu)];
        }

        list ($sIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_getIcon($aAclInfo['icon']);

        $aVars = array(
            'profile_id' => $oProfile->id(),
            'profile_url' => $oProfile->getUrl(),
            'profile_edit_url' => $oProfile->getEditUrl(),
            'profile_title' => $oProfile->getDisplayName(),
            'profile_title_attr' => bx_html_attribute($oProfile->getDisplayName()),
            'profile_ava_url' => $oProfile->getAvatar(),
            'profile_unit' => $oProfile->getUnit(0, array('template' => array(
                'name' => 'unit_wo_info',
                'size' => 'ava'
            ))),
            'profile_acl_title' => _t($aAclInfo['name']),
            'menu' => $oMenu->getCode(),
        );
		
        $aVars['bx_if:image'] = array (
            'condition' => (bool)$sIconUrl,
            'content' => array('icon_url' => $sIconUrl),
        );
        $aVars['bx_if:image_inline'] = array (
            'condition' => false,
            'content' => array('image' => ''),
        );
        $aVars['bx_if:icon'] = array (
            'condition' => (bool)$sIcon,
            'content' => array('icon' => $sIcon),
        );
        $aVars['bx_if:icon-html'] = array (
            'condition' => (bool)$sIconHtml,
            'content' => array('icon' => $sIconHtml),
        );
        $aVars['bx_if:icon-a'] = array (
            'condition' => (bool)$sIconA,
            'content' => array('icon-a' => $sIconA),
        );

        return BxDolTemplate::getInstance()->parseHtmlByName('profile_stats.html', $aVars);
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services
     * @subsection bx_system_general-profiles Profiles
     * @subsubsection bx_system_general-account_dashboard account_dashboard
     *
     * @code bx_srv('system', 'account_dashboard', [], 'TemplServiceProfiles'); @endcode
     * @code {{~system:account_dashboard:TemplServiceProfiles~}} @endcode
     *
     * "Your account": the member's profile with the profile switcher, their stats as tiles, their preferences
     * (Settings, language, theme) and Sign out. Nothing without a profile.
     *
     * @see BxBaseServiceProfiles::serviceAccountDashboard
     */
    /**
     * @ref bx_system_general-account_dashboard "account_dashboard"
     */
    public function serviceAccountDashboard ()
    {
        $bApi = bx_is_api();
        if(!bx_get_logged_profile_id())
            return $bApi ? [] : '';

        $oMenu = BxDolMenu::getObjectInstance('sys_dashboard_account');
        if(!$oMenu)
            return $bApi ? [] : '';

        if($bApi) {
            $aMenu = $oMenu->getCodeAPI();
            return !empty($aMenu['items']) ? [bx_api_get_block('account_dashboard', $aMenu)] : [];
        }

        return $oMenu->getCode();
    }

    public function serviceGetMenuAddonProfileEdit($iProfileId = 0, $sCaption = '')
    {
        /**
         * Disabled.
         */
        return '';

    	if(empty($sCaption))
            $sCaption = _t('_Edit');

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return '';

        $sModule = $oProfile->getModule();
        $sMethod = 'profile_edit_url';
        if(!BxDolRequest::serviceExists($sModule, $sMethod))
            return '';

        return BxDolTemplate::getInstance()->parseLink(BxDolService::call($sModule, $sMethod, array($oProfile->getContentId())), $sCaption);
    }
    
    public function serviceGetMenuAddonProfileConnections($iProfileId = 0)
    {
        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return '';

        $iCount = 0;

        //--- Add friend requests.
        $iCount += (int)bx_srv('system', 'get_unconfirmed_connections_num', ['sys_profiles_friends'], 'TemplServiceConnections');

        //--- Add subscriptions.
        $iCount += (int)bx_srv('system', 'get_connected_content_num', ['sys_profiles_subscriptions'], 'TemplServiceConnections');

        //--- Add subscribed me.
        $iCount += (int)bx_srv('system', 'get_connected_initiators_num', ['sys_profiles_subscriptions'], 'TemplServiceConnections');

        return $iCount > 0 ? $iCount : '';
    }   

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-profiles Profiles
     * @subsubsection bx_system_general-profile_membership profile_membership
     * 
     * @code bx_srv('system', 'profile_membership', [2], 'TemplServiceProfiles'); @endcode
     * @code {{~system:profile_membership:TemplServiceProfiles[2]~}} @endcode
     * 
     * Get membership level for specified profile.
     * @param $iProfileId profile ID
     * 
     * @see BxBaseServiceProfiles::serviceProfileMembership
     */
    /** 
     * @ref bx_system_general-profile_membership "profile_membership"
     */
    public function serviceProfileMembership ($iProfileId = 0)
    {
        if (!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();

		return BxDolAcl::getInstance()->getProfileMembership($iProfileId);
    }

    public function serviceProfileMembershipStats ($iProfileId = 0)
    {
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();

        $aData = $this->_getMembershipStats($iProfileId);
        if(!$aData)
            return bx_is_api() ? [] : '';

        if(bx_is_api())
            return [bx_api_get_block('membership_stats', $aData)];

        $oTemplate = BxDolTemplate::getInstance();

        $aTmplVarsStats = [];
        foreach($aData['usage'] as $aItem) {
            $bLimited = $aItem['limit'] > 0;
            $aTmplVarsStats[] = [
                'title' => $aItem['title'],
                'value' => $aItem['value'],
                'bx_if:unlimited' => [
                    'condition' => $aItem['unlimited'],
                    'content' => ['unlimited' => $aItem['badge']]
                ],
                'bx_if:limited' => [
                    'condition' => $bLimited,
                    'content' => [
                        'title_attr' => bx_html_attribute($aItem['title']),
                        'percent' => $aItem['percent'],
                        'bar_class' => $this->_getMembershipBarClass($aItem['percent']),
                    ]
                ],
            ];
        }

        $aLevel = $aData['level'];
        $aUpcoming = [];
        foreach($aData['upcoming']['items'] ?? [] as $aPeriod)
            $aUpcoming[] = [
                'name' => htmlspecialchars($aPeriod['name']),
                'start' => bx_time_js($aPeriod['date_starts'], BX_FORMAT_DATE, true),
                'end' => $aPeriod['date_expires'] ? bx_time_js($aPeriod['date_expires'], BX_FORMAT_DATE, true) : $aData['upcoming']['no_end'],
            ];

        $oTemplate->addCss(['acl.css']);
        return $oTemplate->parseHtmlByName('profile_membership_stats.html', [
            'icon' => $oTemplate->getImage($aLevel['icon'], ['class' => 'bx-pms-icon-image w-5 h-5']),
            'level' => $aLevel['name'],
            'level_info' => $aLevel['info'],
            'bx_if:show_upcoming' => [
                'condition' => !empty($aUpcoming),
                'content' => [
                    'title' => $aData['upcoming']['title'] ?? '',
                    'bx_repeat:periods' => $aUpcoming,
                ],
            ],
            'bx_if:show_action' => [
                'condition' => !empty($aData['action']),
                'content' => !empty($aData['action']) ? [
                    'action_url' => bx_absolute_url($aData['action']['url']),
                    'action_title' => $aData['action']['title'],
                ] : []
            ],
            'bx_repeat:stat_items' => $aTmplVarsStats
        ]);
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services
     * @subsection bx_system_general-profiles Profiles
     * @subsubsection bx_system_general-create_profile_block create_profile_block
     *
     * @code bx_srv('system', 'create_profile_block', [], 'TemplServiceProfiles'); @endcode
     *
     * The profile types to create a profile from, for an account that has no profile yet. Empty when the account has
     * a profile, or when the operators' "Get started" checklist shows, whose first step is the same.
     *
     * @see BxBaseServiceProfiles::serviceCreateProfileBlock
     */
    /**
     * @ref bx_system_general-create_profile_block "create_profile_block"
     */
    public function serviceCreateProfileBlock()
    {
        $bApi = bx_is_api();

        $oTours = BxDolTours::getInstance();
        if(!isLogged() || $oTours->hasProfile())
            return $bApi ? [] : '';

        $sOnboarding = BxDolTours::ONBOARDING_OPERATOR;
        if($oTours->isOnboardingShown($sOnboarding) && ($oOnboarding = BxDolMenu::getObjectInstance($sOnboarding)) && $oOnboarding instanceof BxBaseMenuOnboarding) {
            list($iDone, $iSteps) = $oOnboarding->getProgress();
            if($iSteps && $iDone < $iSteps)
                return $bApi ? [] : '';
        }

        $oMenu = BxDolMenu::getObjectInstance('sys_add_profile');
        if(!$oMenu)
            return $bApi ? [] : '';

        // The block says what the "You don't have a profile yet" message says, on the site and in the apps (the page's
        // `user.informer` is built after its blocks).
        BxDolInformer::hide('sys-account-profile-system');

        if($bApi)
            return [bx_api_get_block('menu', ['title' => _t('_sys_page_block_title_account_profile_create'), 'content' => $oMenu->getCodeAPI()])];

        if(($oInformer = BxDolInformer::getInstance(BxDolTemplate::getInstance())))
            $oInformer->remove('sys-account-profile-system');

        return $oMenu->getCode();
    }

    /**
     * A usage bar's colour: amber from 80%, red when full.
     */
    protected function _getMembershipBarClass($iPercent)
    {
        if($iPercent >= 100)
            return 'bg-red-600';

        return $iPercent >= 80 ? 'bg-amber-500' : 'bg-blue-600';
    }

    /**
     * Membership level and storage usage of a profile, for the web block and the API.
     */
    protected function _getMembershipStats($iProfileId)
    {
        $oAcl = BxDolAcl::getInstance();
        $aLevel = $oAcl->getMemberMembershipInfo($iProfileId, 0, true);
        if(empty($aLevel) || !is_array($aLevel))
            return [];

        $aLevelInfo = $oAcl->getMembershipInfo($aLevel['id']);

        $iExpires = (int)($aLevel['date_expires'] ?? 0);
        $sInfo = $iExpires > 0 ? _t('_sys_membership_stats_until', bx_time_js($iExpires, BX_FORMAT_DATE)) : _t('_sys_membership_stats_no_end');

        $aQuota = BxDolProfileQuery::getInstance()->getProfileQuota($iProfileId);
        $iSize = (int)$aQuota['current_size'];
        $iNumber = (int)$aQuota['current_number'];
        $iSizeLimit = (int)$aQuota['quota_size'];
        $iNumberLimit = (int)$aQuota['quota_number'];

        $sFiles = $iNumber == 1 ? _t('_sys_membership_stats_files_one') : _t('_sys_membership_stats_files', $iNumber);
        $aUsage = [[
            'key' => 'storage',
            'title' => _t('_sys_profile_storage_quota_size'),
            'value' => $iSizeLimit > 0 ? _t('_sys_membership_stats_of', _t_format_size($iSize), _t_format_size($iSizeLimit)) : _t('_sys_membership_stats_used', _t_format_size($iSize)),
            'current' => $iSize,
            'limit' => $iSizeLimit,
            'unlimited' => $iSizeLimit == 0,
            'badge' => $iSizeLimit == 0 ? _t('_sys_membership_stats_unlimited') : '',
            'percent' => $iSizeLimit > 0 ? min(100, (int)round(100 * $iSize / $iSizeLimit)) : 0,
        ], [
            'key' => 'files',
            'title' => _t('_sys_profile_storage_quota_number'),
            'value' => $iNumberLimit > 0 ? _t('_sys_membership_stats_of', $iNumber, $iNumberLimit) : $sFiles,
            'current' => $iNumber,
            'limit' => $iNumberLimit,
            'unlimited' => $iNumberLimit == 0,
            'badge' => $iNumberLimit == 0 ? _t('_sys_membership_stats_unlimited') : '',
            'percent' => $iNumberLimit > 0 ? min(100, (int)round(100 * $iNumber / $iNumberLimit)) : 0,
        ]];

        if(($iMaxFile = (int)$aQuota['max_file_size']) > 0)
            $aUsage[] = [
                'key' => 'max_file_size',
                'title' => _t('_sys_membership_stats_max_file_size'),
                'value' => _t_format_size($iMaxFile),
                'current' => $iMaxFile,
                'limit' => 0,
                'unlimited' => false,
                'badge' => '',
                'percent' => 0,
            ];

        $aAction = [];
        if(BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl') && $oAcl->getMemberships(true, false, true, true))
            $aAction = [
                'title' => _t('_sys_membership_stats_see_plans'),
                // Relative: the site makes it absolute, the apps open it as their own page.
                'url' => BxDolPermalinks::getInstance()->permalink('page.php?i=acl-view'),
            ];

        $aStats = [
            'level' => [
                'id' => (int)$aLevel['id'],
                'name' => _t($aLevelInfo['name']),
                'icon' => $aLevelInfo['icon'],
                'info' => $sInfo,
                'date_expires' => $iExpires,
            ],
            'usage' => $aUsage,
            'action' => $aAction,
        ];

        if($iProfileId && (int)$iProfileId === (int)bx_get_logged_profile_id()) {
            $aUpcoming = $this->_getUpcomingMemberships($iProfileId, $aLevel);
            if($aUpcoming)
                $aStats['upcoming'] = [
                    'title' => _t('_sys_membership_stats_upcoming'),
                    'no_end' => _t('_sys_membership_stats_no_end'),
                    'items' => $aUpcoming,
                ];
        }

        return $aStats;
    }

    protected function _getUpcomingMemberships($iProfileId, $aCurrent)
    {
        $aItems = [];
        foreach(BxDolAclQuery::getInstance()->getUpcomingLevels($iProfileId) as $aRow) {
            $iStart = (int)$aRow['date_starts'];
            $iEnd = (int)$aRow['date_expires'];
            // The current level's expiry already includes its continuous renewals.
            if($aRow['id'] == $aCurrent['id'] && $iStart < (int)($aCurrent['date_expires'] ?? 0))
                continue;

            $iLast = count($aItems) - 1;
            if($iLast >= 0 && $aItems[$iLast]['id'] == $aRow['id'] && $aItems[$iLast]['date_expires'] === $iStart) {
                $aItems[$iLast]['date_expires'] = $iEnd;
                continue;
            }

            $aItems[] = [
                'id' => (int)$aRow['id'],
                'name' => _t($aRow['name']),
                'date_starts' => $iStart,
                'date_expires' => $iEnd,
            ];
        }

        return $aItems;
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-profiles Profiles
     * @subsubsection bx_system_general-profile_notifications profile_notifications
     * 
     * @code bx_srv('system', 'profile_notifications', [], 'TemplServiceProfiles'); @endcode
     * @code {{~system:profile_notifications:TemplServiceProfiles~}} @endcode
     * 
     * Get number of unread notifications for logged in profile
     * 
     * @see BxBaseServiceProfiles::serviceProfileNotifications
     */
    /** 
     * @ref bx_system_general-profile_notifications "profile_notifications"
     */
    public function serviceProfileNotifications ($iProfileId = 0)
    {
        if (!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();

        $oMenu = BxDolMenu::getObjectInstance('sys_account_notifications');
        if(!$oMenu)
            return 0;

        $iNum = 0;
        $aMenuItems = $oMenu->getMenuItems ();
        foreach ($aMenuItems as $r) {
            if (isset($r['bx_if:addon']) && $r['bx_if:addon']['condition'])
                $iNum += $r['bx_if:addon']['content']['addon'];
        }

        return $iNum;
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-profiles Profiles
     * @subsubsection bx_system_general-get_count_online_profiles get_count_online_profiles
     * 
     * @code bx_srv('system', 'get_count_online_profiles', [], 'TemplServiceProfiles'); @endcode
     * @code {{~system:get_count_online_profiles:TemplServiceProfiles~}} @endcode
     * 
     * Get number of online profiles
     * 
     * @see BxBaseServiceProfiles::serviceGetCountOnlineProfiles
     */
    /** 
     * @ref bx_system_general-get_count_online_profiles "get_count_online_profiles"
     */
    public function serviceGetCountOnlineProfiles ()
    {
        $oProfilesQuery = BxDolProfileQuery::getInstance();
        return $oProfilesQuery->getOnlineCount();
    }
    
    public function serviceGetProfilesModules ($bForceActAsProfile = true)
    {
        if (getParam('sys_db_cache_enable')) { // get list of profiles  modules from db cache, cache is invalidated when new module is installed

            $oDb = BxDolDb::getInstance();

            $oCache = $oDb->getDbCacheObject ();

            $sKey = $oDb->genDbCacheKey('profiles_' . (!$bForceActAsProfile ? 'all_' : '') . 'modules_array');
            $sKeyTs = $oDb->genDbCacheKey('profiles_modules_ts');

            $mixedRetTs = $oCache->getData($sKeyTs);
            $mixedRet = $oCache->getData($sKey);

            $iNewestModuleTs = $this->_getLatestModuleTimestamp ();

            if ($mixedRetTs != null && $mixedRet !== null && $mixedRetTs == $iNewestModuleTs) {

                $aModulesArray = $mixedRet;

            } else {

                $aModulesArray = $this->_getProfilesModules ($bForceActAsProfile);

                $oCache->setData($sKey, $aModulesArray);
                $oCache->setData($sKeyTs, $iNewestModuleTs);
            }

        } else {

            $aModulesArray = $this->_getProfilesModules ($bForceActAsProfile);

        }

        return $aModulesArray;
    }

    public function serviceProfilesFriends ($iLimit = 20)
    {
        if (!($iProfileId = bx_get_logged_profile_id()))
            return array();
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if (!$oConnection)
            return array();

        if (!($a = $oConnection->getConnectedContent ($iProfileId, true, 0, $iLimit)))
            return array();

        $aRet = array();
        foreach ($a as $iId) {
            $oProfile = BxDolProfile::getInstance($iId);

            $aRet[] = array (
            	'label' => $oProfile->getDisplayName(), 
                'value' => $iId, 
                'url' => $oProfile->getUrl(),
            	'thumb' => $oProfile->getThumb(),
                'unit' => $oProfile->getUnit(0, array('template' => 'unit_wo_info'))
            );
        }
        return $aRet;
    }

    public function serviceProfilesSearch ($sTerm, $mixedParams = [])
    {
        return $this->_getSearchResults('profiles', $sTerm, $mixedParams);
    }

    public function serviceContextsSearch ($sTerm, $mixedParams = [])
    {
        return $this->_getSearchResults('contexts', $sTerm, $mixedParams);
    }

    public function serviceProfilesSearchByLocation ($aLocation, $iRadius, $mixedParams = [])
    {
        $sModule = !empty($mixedParams['module']) ? $mixedParams['module'] : '';
        $aModules = !empty($sModule) ? [BxDolModuleDb::getInstance()->getModuleByName($sModule)] : $this->serviceGetProfilesModules();

        $iStart = 0;
        $iLimit = 20;
        if(is_int($mixedParams)) 
            $iLimit = (int)$mixedParams;
        else if(is_array($mixedParams) && isset($mixedParams['limit']))
            $iLimit = (int)$mixedParams['limit'];

        $aLocation[] = $iRadius;
        $oProfileQuery = BxDolProfileQuery::getInstance();

        $aResult = [];
        foreach($aModules as $aModule) {
            if(!bx_srv($aModule['name'], 'act_as_profile'))
                continue;

            $aContentIds = bx_srv($aModule['name'], 'get_search_result_extended', [[
                'location' => ['type' => 'location_radius', 'operator' => 'locate', 'value' => [
                    'array' => $aLocation
                ]]
            ], $iStart, $iLimit]);

            $aResult = array_merge($aResult, $oProfileQuery->getProfiles(['type' => 'id_by_module_content_id', 'module' => $aModule['name'], 'content_id' => $aContentIds]));
        }

        /**
         * @hooks
         * @hookdef hook-system-profiles_search_by_location 'system', 'profiles_search_by_location' - hook on serach profiles by location
         * - $unit_name - equals `system`
         * - $action - equals `profiles_search_by_location` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string]  module name
         *      - `location` - [array] location's info
         *      - `radius` - [int] radius for search
         *      - `result` - [array] by ref, array of results, can be overridden in hook processing
         * @hook @ref hook-account-profiles_search_by_location
         */
        bx_alert('system', 'profiles_search_by_location', 0, 0, [
            'module' => $sModule,
            'location' => $aLocation,
            'radius' => $iRadius,
            'result' => &$aResult
        ]);

        return array_slice($aResult, 0, $iLimit);
    }

    public function serviceProfilesList ($iAccountId = 0)
    {
        $oProfilesQuery = BxDolProfileQuery::getInstance();

        $aProfiles = $oProfilesQuery->getProfilesByAccount($iAccountId ? $iAccountId : getLoggedId());
        if (!$aProfiles)
            return false;

        $s = '';
        foreach ($aProfiles as $aProfile)
            if ($aProfile['type'] != 'system')
                $s .= BxDolService::call($aProfile['type'], 'profile_unit', array($aProfile['content_id']));

        if (!$s)
            $s = MsgBox(_t('_sys_txt_empty'));

        return $s . '<div class="bx-clear"></div>';
    }

    public function serviceBrowseFriends ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = ['profile' => $iProfileId];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('friends', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }
    
    public function serviceProfileFriendsRequestsCount ($iProfileId = 0)
    {
        
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oConnection)
            return false;

        return $oConnection->getConnectedInitiatorsCount($iProfileId, false) - $oConnection->getConnectedInitiatorsCount($iProfileId, true);
    }
    
    public function serviceProfileSentFriendsRequestsCount ($iProfileId = 0)
    {
        
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oConnection)
            return false;

        return $oConnection->getConnectedContentCount($iProfileId, false) - $oConnection->getConnectedContentCount($iProfileId, true);
    }
    
    
    public function serviceProfileFriendsCount ($iProfileId = 0)
    {
        
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oConnection)
            return false;

        return $oConnection->getConnectedInitiatorsCount($iProfileId, true);
    }
    
    public function serviceProfileFollowersCount ($iProfileId = 0)
    {
        
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        if(!$oConnection)
            return false;

        return $oConnection->getConnectedInitiatorsCount($iProfileId);
    }

    public function serviceProfileFollowingCount ($iProfileId = 0, $bProfilesOnly = false)
    {
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        if(!$oConnection)
            return false;

        if(!$bProfilesOnly)
            return $oConnection->getConnectedContentCount($iProfileId);

        $aProfileModules = bx_srv('system', 'get_modules_by_type', ['profile']);
        $aProfileModulesNames = array_map(function($item) {
            return $item['name'];
        }, $aProfileModules);

        return $oConnection->getConnectedContentCountExt($iProfileId, false, ['by_type' => $aProfileModulesNames]);
    }

    public function serviceProfileRecommendationFollowingCount ($iProfileId = 0, $aParams = [])
    {
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';
        
        $oRecommendation = BxDolRecommendation::getObjectInstance('sys_subscriptions');
        if(!$oRecommendation)
            return false;

        $aModules = bx_srv('system', 'get_modules_by_type', ['profile', ['name_as_key' => true]]);

        return $oRecommendation->getCount($iProfileId, array_merge([
            'type' => !empty($aModules) && is_array($aModules) ? array_keys($aModules) : '',
        ], $aParams));
    }
    
    public function serviceProfileRecommendationFriendsCount ($iProfileId = 0, $aParams = [])
    {
        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';

        $oRecommendation = BxDolRecommendation::getObjectInstance('sys_friends');
        if(!$oRecommendation)
            return false;

        return $oRecommendation->getCount($iProfileId, $aParams);
    }

    public function serviceBrowseFriendRequests ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId || (int)$iProfileId !== (int)bx_get_logged_profile_id())
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = ['profile' => $iProfileId];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        BxDolProfileQuery::getInstance()->updateProfileTrack($iProfileId, 'view_friend_requests');

        return $this->_serviceBrowseConnections('friend_requests', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseFriendRequested ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId || (int)$iProfileId !== (int)bx_get_logged_profile_id())
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = ['profile' => $iProfileId];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('friend_requested', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseSubscriptions ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$this->_canBrowseFollowList($iProfileId, 'PARAM_PUBLIC_SBSN'))
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = ['profile' => $iProfileId];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('subscriptions', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseSubscribedMe ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$this->_canBrowseFollowList($iProfileId, 'PARAM_PUBLIC_SBSD'))
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = ['profile' => $iProfileId];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('subscribed_me', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseMembers($iProfileId, $sObject, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$this->_canBrowseMembers($iProfileId, $sObject))
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = [
            'profile' => $iProfileId, 
            'object' => $sObject
        ];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('members', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseConnections ($iProfileId = 0, $aParams = [])
    {
        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        if(!$iProfileId)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = [
            'profile' => $iProfileId, 
            'object' => 'sys_profiles_friends',
            'type' => 'content',
            'mutual' => false,
            'profile2' => 0
        ];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        return $this->_serviceBrowseConnections('connections', $aParamsBrowse, $aParams['design_box'], $aParams['empty_message'], $aParams['ajax_paginate']);
    }

    public function serviceBrowseInvitations ($iProfileId = 0, $aParams = [])
    {
        $sMode = 'invitations';

        if($this->_bIsApi)
            $aParams = bx_api_get_browse_params($aParams);

        $iLoggedId = bx_get_logged_profile_id();
        if(!$iProfileId)
            $iProfileId = $iLoggedId;
        if(!$iProfileId || $iProfileId != $iLoggedId)
            return '';

        $aParams = array_merge([
            'params' => false,
            'design_box' => BX_DB_PADDING_DEF,
            'empty_message' => false,
            'ajax_paginate' => true,
        ], $aParams);

        $aParamsBrowse = [
            'profile' => $iProfileId, 
        ];
        if(!empty($aParams['params']) && is_array($aParams['params']))
            $aParamsBrowse = array_merge($aParamsBrowse, $aParams['params']);

        if(($iPerPage = $this->_getApiBlockPreview()['per_page']))
            $aParamsBrowse['per_page'] = $iPerPage;

        $aModules = [];
        if(empty($aParamsBrowse['modules']) || !is_array($aParamsBrowse['modules'])) {
            $aModules = bx_srv('system', 'get_modules_by_type', ['context', ['name_as_key' => true]]);
            if(!empty($aModules) && is_array($aModules))
                $aModules = array_keys($aModules);
        }
        else
            $aModules = $aParamsBrowse['modules'];

        $sApiContentType = 'browse';
        $bApiBrowseSimple = $bApiGetData = false;
        if($this->_bIsApi) {
            $aBlock = BxDolPage::getBlockProcessing();

            $sApiContentType = 'browse';
            if(($sK = 'config_api') && !empty($aBlock[$sK]) && is_array($aBlock[$sK])) {
                $sApiContentType = $aBlock[$sK]['content_type'] ?? $sApiContentType;
            }

            $bApiBrowseSimple = $sApiContentType == 'browse_simple';
            $bApiGetData = !defined('BX_API_PAGE') || $bApiBrowseSimple;
        }
        
        $aData = $this->_bIsApi ? ['queries' => [], 'limit' => ''] : [];
        foreach($aModules as $sModule) {
            $o = new BxTemplProfileSearchResult($sMode, array_merge($aParamsBrowse, ['module' => $sModule]));
            $o->setDesignBoxTemplateId($aParams['design_box']);
            $o->setDisplayEmptyMsg($aParams['empty_message']);
            $o->setAjaxPaginate($aParams['ajax_paginate']);
            $o->setUnitParams(['context' => $sMode]);

            if($o->isError)
                continue;

            if($this->_bIsApi && $bApiGetData) {
                $aQuery = $o->getSearchQuery($sModule);

                if(!empty($aQuery['query']))
                    $aData['queries'][] = $aQuery['query'];
                if(!empty($aQuery['limit']) && empty($aData['limit']))
                    $aData['limit'] = $aQuery['limit'];
            }
            else
                $aData = array_merge($aData, $o->getSearchData());
        }
 
        if($this->_bIsApi) {
            $aDataApi = [];
            if($bApiGetData && $aData && $aData['queries']) {
                $aItems = BxDolDb::getInstance()->getAll('(' . implode(') UNION (', $aData['queries']) . ') ORDER BY `added` DESC ' . $aData['limit']);

                $oProfileQuery = BxDolProfileQuery::getInstance();
                foreach($aItems as $aItem) 
                    if(($iContextPid = (int)$aItem['id']) && ($aContextProfileInfo = $oProfileQuery->getInfoById($iContextPid))) {
                        $sContext = $aContextProfileInfo['type'];
                        $oContext = BxDolModule::getInstance($sContext);
                        if(!$oContext)
                            continue;

                        $CNF_CONTEXT = &$oContext->_oConfig->CNF;

                        $iContextId = (int)$aContextProfileInfo['content_id'];
                        $aContentInfo = $oContext->serviceGetInfo($iContextId, false);

                        $sKey = $oContext->serviceGetInvitedKey($iContextPid, $iProfileId);
                        $sCallback = '/api.php?r=' . $sContext . '/process_invite/&params[]=' . $sKey . '&params[]=' . $iContextPid . '&params[]=';

                        $aDataAdd = [
                            'callback_accept' => $sCallback . '1',
                            'callback_decline' => $sCallback . '0',
                        ];
                        $aDataAddView = [
                            'redirect_url' => $oContext->serviceGetLink($iContextId),
                            'redirect_title' => _t('_View_and_Join')
                        ];

                        if($oContext->serviceIsPaidJoinAvaliable($iContextPid)) {
                            $aDataAdd = $aDataAddView;
                        }
                        else if(($iPtContextPid = $aContentInfo[$CNF_CONTEXT['FIELD_ALLOW_VIEW_TO']]) < 0) {
                            $iPtContextPid = abs($iPtContextPid);
                            $aPtContextProfileInfo = $oProfileQuery->getInfoById($iPtContextPid);
                            if($aPtContextProfileInfo && bx_srv($aPtContextProfileInfo['type'], 'is_paid_join_avaliable', [$iPtContextPid]))
                                $aDataAdd = $aDataAddView;
                        }

                        $aDataApi[] = array_merge(bx_srv($aContextProfileInfo['type'], 'get_search_result_unit', [$iContextId]), $aDataAdd);
                    }
            }
            
            if(!$bApiBrowseSimple || $aDataApi) {
                $aBlockData = [
                    'module' => 'system',
                    'unit' => 'invitations',
                    'request_url' => '/api.php?r=system/browse_invitations/TemplServiceProfiles&params[]=' . $iProfileId . '&params[]=',
                    'data' =>  $aDataApi,
                    'params' => [
                        'start' => 0,
                        'per_page' => 999
                    ]
                ];
                // What the apps show when there are none (BxDolEmptyState); a page block's app config can change it.
                if(!$aDataApi) {
                    $aBlockData['empty_state'] = BxDolEmptyState::forApi([
                        'icon' => 'mail',
                        'title' => '_sys_txt_empty_invitations_title',
                        'text' => '_sys_txt_empty_invitations_text',
                    ]);
                }

                $aDataApi = [bx_api_get_block($sApiContentType, $aBlockData)];
            }

            return $aDataApi;
        }
        else {
            if(!$aData && $aParams['empty_message'])
                return MsgBox(_t('_Empty'));

            // Nothing to show: the block is left out, as other lists without the empty message are.
            if(!$aData)
                return '';

            // A preview's size is the whole list's: each module was asked for that many.
            if(!empty($aParamsBrowse['per_page']))
                $aData = array_slice($aData, 0, (int)$aParamsBrowse['per_page']);

            $aUnitParams = [
                'template' => [
                    'name' => 'unit_with_cover'
                ]
            ];
            if(isset($aParams['unit_params']))
                $aUnitParams = array_merge($aUnitParams, $aParams['unit_params']);

            return $this->serviceBrowseQuick($aData, 0, 0, [
                'unit_params' => $aUnitParams
            ]);
        }
    }

    public function serviceBrowseQuick($aProfiles, $iStart = 0, $iLimit = 0, $aParams = [])
    {
        $sCode = $sPaginate = '';

        if($iLimit) {
            $aAdditionalParams = isset($aParams['additional_params']) ? $aParams['additional_params'] : [];

            $oPaginate = new BxTemplPaginate([
                'on_change_page' => "return !loadDynamicBlockAutoPaginate(this, '{start}', '{per_page}', " . bx_js_string(json_encode($aAdditionalParams)) . ");",
                'num' => count($aProfiles),
                'per_page' => $iLimit,
                'start' => $iStart,
            ]);

            /* 
             * Remove last item from connection array, because we've got one more item for pagination calculations only
             */
            if(count($aProfiles) > $iLimit)
                array_pop($aProfiles);

            if($iStart || $oPaginate->getNum() > $iLimit)
                $sPaginate = $oPaginate->getSimplePaginate();
        }

        $bUnitParams = !empty($aParams['unit_params']) && is_array($aParams['unit_params']);

        foreach ($aProfiles as $mixedProfile) {
            $bProfile = is_array($mixedProfile);

            $oProfile = BxDolProfile::getInstance($bProfile ? (int)$mixedProfile['id'] : (int)$mixedProfile);
            if(!$oProfile)
                continue;

            $aUnitParams = ['template' => ['name' => 'unit', 'size' => 'thumb']];
            if(BxDolModule::getInstance($oProfile->getModule()) instanceof BxBaseModGroupsModule)
                $aUnitParams['template']['name'] = 'unit_wo_cover';

            if($bProfile && !empty($mixedProfile['info']) && is_array($mixedProfile['info']))
                $aUnitParams['template']['vars'] = $mixedProfile['info'];

            if($bUnitParams)
                $aUnitParams = array_merge($aUnitParams, $aParams['unit_params']);

            $sCode .= $oProfile->getUnit(0, $aUnitParams);
        }

        return BxDolTemplate::getInstance()->parseHtmlByName('profiles_browse_quick.html', [
            'code' => $sCode,
            'bx_if:show_paginate' => [
                'condition' => !empty($sPaginate),
                'content' => [
                    'paginate' => $sPaginate
                ]
            ]
        ]);
    }

    /**
     * Pages supplies a native array. Direct app requests supply a JSON envelope.
     * Only share presentation settings with a preview, never the recommendation
     * object, target profile or eligibility filters.
     */
    private function getRecommendationBrowseParams($aParams)
    {
        if (!$this->_bIsApi) {
            return $aParams;
        }
        if (!is_array($aParams)) {
            return bx_api_get_browse_params($aParams, true);
        }

        return $this->_getApiBlockPreview()['simple'] ? [
            'per_page' => bx_api_get_per_page($aParams['per_page'] ?? 0, 0),
            'empty_state' => !empty($aParams['empty_state']),
        ] : [];
    }

    public function serviceBrowseRecommendationsFriends ($iProfileId = 0, $aParams = [])
    {
        $aParams = $this->getRecommendationBrowseParams($aParams);

        return $this->_serviceBrowseRecommendations($iProfileId, array_merge([
            'object' => 'sys_friends',
            'uri' => 'browse_recommendations_friends',
        ], $aParams));
    }

    public function serviceBrowseRecommendationsSubscriptions ($iProfileId = 0, $aParams = [])
    {
        $aParams = $this->getRecommendationBrowseParams($aParams);

        $aModules = bx_srv('system', 'get_modules_by_type', ['profile', ['name_as_key' => true]]);
        
        return $this->_serviceBrowseRecommendations($iProfileId, array_merge([
            'object' => 'sys_subscriptions',
            'uri' => 'browse_recommendations_subscriptions',
            'type' => !empty($aModules) && is_array($aModules) ? array_keys($aModules) : '',
        ], $aParams));
    }

    protected function _serviceBrowseRecommendations($iProfileId = 0, $aParams = [])
    {
        // recommendations are the viewer's own: on the API a client can't name another profile
        if(!$iProfileId || $this->_bIsApi)
            $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';

        $sObject = '';
        if(isset($aParams['object'])) {
            $sObject = $aParams['object'];
            unset($aParams['object']);
        }

        $sUri = '';
        if(isset($aParams['uri'])) {
            $sUri = $aParams['uri'];
            unset($aParams['uri']);
        }

        $aParams = array_merge([
            'empty_message' => false,
            'empty_state' => false,
            'start' => 0,
            'per_page' => 0
        ], $aParams);

        // Compact blocks declare a page size. Full suggestion directories use
        // the site default and their pager must retain its score order.
        $aParams['rotate_preview'] = !empty($aParams['per_page']);

        if(($iStartGet = bx_get('start')) !== false)
            $aParams['start'] = (int)$iStartGet;

        if(($iPerPageGet = bx_get('per_page')) !== false)
            $aParams['per_page'] = (int)$iPerPageGet;

        $oRecommendation = BxDolRecommendation::getObjectInstance($sObject);
        if(!$oRecommendation)
            return false;

        if($this->_bIsApi) {
            $aBlock = BxDolPage::getBlockProcessing();
            
            $sContentType = 'browse';
            if(($sK = 'config_api') && !empty($aBlock[$sK]) && is_array($aBlock[$sK])) {
                $sContentType = $aBlock[$sK]['content_type'] ?? $sContentType;
            }

            $bBrowseSimple = $sContentType == 'browse_simple';

            $aPreview = $this->_getApiBlockPreview();
            if($aPreview['per_page'])
                $aParams['per_page'] = $aPreview['per_page'];

            $aData = $oRecommendation->getCodeAPI($iProfileId, array_merge($aParams, ['force_get_data' => $bBrowseSimple]));

            // A preview ('browse_simple') with nothing to suggest says why, as the site does, where its block asks for
            // it, and is left out otherwise: the bare data isn't a block the apps draw.
            if($bBrowseSimple && empty($aData['data'])) {
                if (!($aBlock['config_api']['empty_state'] ?? $aParams['empty_state'])) {
                    return [];
                }

                $sUrl = $this->_getRecommendationsEmptyStateUrl();
                return [bx_api_get_msg('', ['ext' => ['empty_state' => BxDolEmptyState::forApi([
                    'icon' => 'users-round',
                    'title' => '_sys_recom_friends_empty_title',
                    'text' => '_sys_recom_friends_empty_text',
                    'buttons' => $sUrl ? [['title' => '_sys_recom_friends_empty_action', 'link' => $sUrl]] : [],
                ])]])];
            }

            return [bx_api_get_block($sContentType, array_merge($aData, [
                'module' => 'system',
                'unit' => 'mixed',
                'request_url' => '/api.php?r=system/' . $sUri . '/TemplServiceProfiles&params[]=' . $iProfileId . '&params[]='
            ]))];
        }

        $sCode = $oRecommendation->getCode($iProfileId, $aParams);
        if(!$sCode && $aParams['empty_state'])
            $sCode = $this->_getRecommendationsEmptyState();
        else if(!$sCode && $aParams['empty_message'])
            $sCode = MsgBox(_t('_Empty'));

        return $sCode;
    }

    /**
     * Empty state for a recommendations block that has nothing to suggest yet (a new or small site): it says why and
     * links to a page where people can be found, so the block, and the page column it sits in, doesn't just vanish.
     */
    protected function _getRecommendationsEmptyState()
    {
        $sUrl = $this->_getRecommendationsEmptyStateUrl();

        return BxDolTemplate::getInstance()->parseHtmlByName('recommendations_empty.html', [
            'title' => _t('_sys_recom_friends_empty_title'),
            'text' => _t('_sys_recom_friends_empty_text'),
            'bx_if:show_action' => [
                'condition' => !empty($sUrl),
                'content' => [
                    'url' => $sUrl,
                    'action' => _t('_sys_recom_friends_empty_action')
                ]
            ]
        ]);
    }

    /**
     * Home page of the first profile module in _getRecommendationsEmptyStateModules() that has one.
     */
    protected function _getRecommendationsEmptyStateUrl()
    {
        foreach($this->_getRecommendationsEmptyStateModules() as $sModule) {
            $oModule = BxDolModule::getInstance($sModule);
            if($oModule && !empty($oModule->_oConfig->CNF['URL_HOME']))
                return bx_absolute_url(BxDolPermalinks::getInstance()->permalink($oModule->_oConfig->CNF['URL_HOME']));
        }

        return '';
    }

    /**
     * Active profile modules, with the default profile type (Settings > Accounts) first when it is one of them.
     */
    protected function _getRecommendationsEmptyStateModules()
    {
        $aModules = bx_srv('system', 'get_modules_by_type', ['profile', ['name_as_key' => true]]);
        $aModules = is_array($aModules) ? array_keys($aModules) : [];

        $sDefault = getParam('sys_account_default_profile_type');
        if($sDefault && in_array($sDefault, $aModules))
            $aModules = array_values(array_unique(array_merge([$sDefault], $aModules)));

        return $aModules;
    }
    
    public function serviceSetMembership($mixedProfileId, $iAclLevelId, $iAclLevelDuration = 0)
    {
        if(!is_array($mixedProfileId))
            $mixedProfileId = array($mixedProfileId);

        $iPerformerId = bx_get_logged_profile_id();
        $aCheck = checkActionModule($iPerformerId, 'set acl level', 'system', false);
        if(!isAdmin() && $aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $iSet = 0;
        $oAcl = BxDolAcl::getInstance();
        foreach($mixedProfileId as $iProfileId) {
            if(!$oAcl->setMembership($iProfileId, $iAclLevelId, $iAclLevelDuration, true))
                continue;

            $iSet += 1;

            checkActionModule($iPerformerId, 'set acl level', 'system', true); // perform action
        }

        return $iSet != 0;
    }

    public function serviceResetMembership($mixedProfileId)
    {
        if(!is_array($mixedProfileId))
            $mixedProfileId = [$mixedProfileId];

        $iPerformerId = bx_get_logged_profile_id();
        $aCheck = checkActionModule($iPerformerId, 'set acl level', 'system', false);
        if(!isAdmin() && $aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $oAcl = BxDolAcl::getInstance();
        $iAclLevelId = MEMBERSHIP_ID_STANDARD;

        $iReset = 0;
        foreach($mixedProfileId as $iProfileId) {
            if(!$oAcl->setMembership($iProfileId, $iAclLevelId, 0, true))
                continue;

            $iReset += 1;
        }

        return $iReset != 0;
    }

    public function serviceAccountProfileSwitcher ($iAccountId = false, $iActiveProfileId = null, $sUrlProfileAction = '', $bShowAll = 0, $sButtonTitle = '', $sProfileTemplate = '')
    {
        $iAccountIdLogged = getLoggedId();
        if(!$iAccountIdLogged)
            return false;

        $iAccountId = $iAccountId ?: $iAccountIdLogged;
        if($iAccountId != $iAccountIdLogged && !isAdmin())
            return false;

        $oProfilesQuery = BxDolProfileQuery::getInstance();
        $aProfiles = $oProfilesQuery->getProfilesByAccount($iAccountId);
        if (!$aProfiles)
            return false;

        if (null === $iActiveProfileId)
            $iActiveProfileId = bx_get_logged_profile_id();
        
        $oTemplate = null;
        if (!$this->_bIsApi) {
            $oTemplate = BxDolTemplate::getInstance();
            $oTemplate->addCss('account.css');
        }

        $sCacheKey = "profile_switcher_{$iAccountId}_" . ($this->_bIsApi ? 1 : 0);
        if ($sUrlProfileAction == '' && $bShowAll == 0 && $sButtonTitle == '' && $sProfileTemplate == '') { // cache is enabled only for default params (profile switcher in account popup)
            $mixedCache = bx_content_cache_get($sCacheKey);
            if ($mixedCache !== null)
                return $mixedCache;
        }

        $oModuleDb = BxDolModuleQuery::getInstance();

        $aVars = array (
            'bx_repeat:row' => array(),
        );
        
        /**
         * @hooks
         * @hookdef hook-system-account_profile_switcher 'system', 'account_profile_switcher' - hook to get account profile switcher
         * - $unit_name - equals `system`
         * - $action - equals `account_profile_switcher` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `account_id` - [int] account id 
         *      - `active_profile_id` - [int] by ref, current profile id, can be overridden in hook processing
         *      - `url_profile_action` - [string] url profile action
         *      - `show_all` - [bool] by ref, show all profiles or not, can be overridden in hook processing
         *      - `button_title` - [string] by ref,  title for button, can be overridden in hook processing
         *      - `profile_template` - [string] by ref,  profile template, can be overridden in hook processing
         *      - `profiles` - [array] by ref, array of profiles info , can be overridden in hook processing
         * @hook @ref hook-system-account_profile_switcher
         */
        
        bx_alert('system', 'account_profile_switcher', 0, false, array(
            'account_id' => $iAccountId,

            'active_profile_id' => &$iActiveProfileId,
            'url_profile_action' => &$sUrlProfileAction,
            'show_all' => &$bShowAll,
            'button_title' => &$sButtonTitle,
            'profile_template' => &$sProfileTemplate,
            'profiles' => &$aProfiles,

            'active_profile_id_ref' => &$iActiveProfileId,
            'url_profile_action_ref' => &$sUrlProfileAction,
            'show_all_ref' => &$bShowAll,
            'button_title_ref' => &$sButtonTitle,
            'profile_template_ref' => &$sProfileTemplate,
            'profiles_ref' => &$aProfiles,
        ));

        $aProfilesData = [];
        foreach ($aProfiles as $aProfile) {
            if (!$bShowAll && $iActiveProfileId == $aProfile['id'])
                continue;

            if(!$oModuleDb->isEnabledByName($aProfile['type']))
                continue;

            if (!BxDolService::call($aProfile['type'], 'act_as_profile'))
                continue;
            
            if($this->_bIsApi){
                $o = BxDolProfile::getInstance($aProfile['id']);
                $aProfilesData[] = [
                    'id' => $o->id(),
                    'display_name' => $o->getDisplayName(),
                    'url' => bx_api_get_relative_url($o->getUrl()),
                    'avatar' => $o->getAvatar()
                ];
            }

            $aVars['bx_repeat:row'][] = array (
                'class' => $iActiveProfileId == $aProfile['id'] ? '' : 'bx-def-color-bg-box',
                'bx_if:active' => array (
                    'condition' => $iActiveProfileId == $aProfile['id'],
                    'content' => array('id' => $aProfile['id']),
                ),
                'bx_if:inactive' => array (
                    'condition' => $iActiveProfileId != $aProfile['id'],
                    'content' => array(
                        'id' => $aProfile['id'], 
                        'button_title' => $sButtonTitle ? $sButtonTitle : _t('_sys_txt_switch_profile_context'),
                        'url_switch' => $sUrlProfileAction ? str_replace('{profile_id}', $aProfile['id'], $sUrlProfileAction) : BxDolProfile::getSwitchToProfileRedirectUrl($aProfile['id'])
                    ),
                ),
                'unit' => BxDolService::call($aProfile['type'], 'profile_unit', array($aProfile['content_id'], array('template' => $sProfileTemplate))),
            );
        }

        if($this->_bIsApi){
            $a = [bx_api_get_block ('profile_switcher', ['active_profile_id' => $iActiveProfileId, 'profiles' => $aProfilesData])];
            if ($sUrlProfileAction == '' && $bShowAll == 0 && $sButtonTitle == '' && $sProfileTemplate == '') {
                bx_content_cache_set($sCacheKey, $a);
            }
            return $a;
        }
        
        $a = array(
            'content' => $oTemplate->parseHtmlByName('profile_switch_row.html', $aVars),
        );
        if ($sUrlProfileAction == '' && $bShowAll == 0 && $sButtonTitle == '' && $sProfileTemplate == '') {
            bx_content_cache_set($sCacheKey, $a);
        }
        return $a;
    }

    public function serviceAccountProfileSwitcherAll ($iAccountId = false, $iActiveProfileId = null, $sUrlProfileAction = '', $bShowAll = true, $sButtonTitle = '', $sProfileTemplate = '')
    {
        return $this->serviceAccountProfileSwitcher($iAccountId, $iActiveProfileId, $sUrlProfileAction, $bShowAll, $sButtonTitle, $sProfileTemplate);
    }

    /**
     * Compact clickable profile-switch rows for the account dropdown (up to $iLimit other profiles),
     * rendered with map_profile_switch_row.html so profile_switch_row.html stays intact for the
     * standalone /account-profile-switcher page.
     */
    public function serviceAccountProfileSwitcherCompact ($iAccountId = false, $iActiveProfileId = null, $iLimit = 3)
    {
        $iAccountIdLogged = getLoggedId();
        if(!$iAccountIdLogged)
            return false;

        $iAccountId = $iAccountId ?: $iAccountIdLogged;
        if($iAccountId != $iAccountIdLogged && !isAdmin())
            return false;

        $aProfiles = BxDolProfileQuery::getInstance()->getProfilesByAccount($iAccountId);
        if(!$aProfiles)
            return false;

        if(null === $iActiveProfileId)
            $iActiveProfileId = bx_get_logged_profile_id();

        $sUrlProfileAction = '';
        $bShowAll = 0;
        $sButtonTitle = '';
        $sProfileTemplate = '';

        bx_alert('system', 'account_profile_switcher', 0, false, [
            'account_id' => $iAccountId,

            'active_profile_id' => &$iActiveProfileId,
            'url_profile_action' => &$sUrlProfileAction,
            'show_all' => &$bShowAll,
            'button_title' => &$sButtonTitle,
            'profile_template' => &$sProfileTemplate,
            'profiles' => &$aProfiles,

            'active_profile_id_ref' => &$iActiveProfileId,
            'url_profile_action_ref' => &$sUrlProfileAction,
            'show_all_ref' => &$bShowAll,
            'button_title_ref' => &$sButtonTitle,
            'profile_template_ref' => &$sProfileTemplate,
            'profiles_ref' => &$aProfiles,
        ]);

        $oModuleDb = BxDolModuleQuery::getInstance();
        $oTemplate = BxDolTemplate::getInstance();

        $aRows = [];
        $iLimit = (int)$iLimit;
        foreach($aProfiles as $aProfile) {
            if($iActiveProfileId == $aProfile['id'])
                continue;

            if(!$oModuleDb->isEnabledByName($aProfile['type']))
                continue;

            if(!BxDolService::call($aProfile['type'], 'act_as_profile'))
                continue;

            $oProfile = BxDolProfile::getInstance($aProfile['id']);
            if(!$oProfile)
                continue;

            $sDisplayName = $oProfile->getDisplayName();
            $sTooltip = _t('_sys_txt_switch_to_profile', $sDisplayName);
            $sAvatar = $oProfile->getUnit(0, ['template' => ['name' => 'unit_wo_info_links', 'size' => 'icon']]);

            $aRows[] = [
                'url_switch' => $sUrlProfileAction ? str_replace('{profile_id}', $aProfile['id'], $sUrlProfileAction) : BxDolProfile::getSwitchToProfileRedirectUrl($aProfile['id']),
                'avatar' => $sAvatar,
                'title' => bx_process_output($sDisplayName),
                'tooltip' => bx_process_output($sTooltip),
                'tooltip_attr' => bx_html_attribute($sTooltip),
            ];

            if($iLimit > 0 && count($aRows) >= $iLimit)
                break;
        }

        return [
            'content' => $aRows ? $oTemplate->parseHtmlByName('map_profile_switch_row.html', ['bx_repeat:row' => $aRows]) : '',
            'count' => count($aRows),
        ];
    }

    public function serviceProfileSettingsCfilter($iProfileId = false)
    {
        if(!BxDolContentFilter::getInstance()->isEnabled()) {
            BxDolTemplate::getInstance()->displayPageNotFound();
            exit;
        }

        // set settings submenu
        $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        if ($oMenuSubmenu) {
            $oMenuSubmenu->setObjectSubmenu('sys_account_settings_submenu', array (
                'title' => _t('_sys_menu_item_title_account_settings'),
                'link' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=settings')),
                'icon' => '',
            ));
        }

        if($iProfileId === false)
            $iProfileId = bx_get_logged_profile_id();

        $oProfile = BxDolProfile::getInstance($iProfileId);
        $aProfileInfo = $oProfile ? $oProfile->getInfo() : false;
        if(empty($aProfileInfo) || !is_array($aProfileInfo))
            return MsgBox(_t('_sys_txt_error_profile_is_not_defined'));

        $sForm = 'sys_profile';
        $sFormDisplay = 'sys_profile_cf_set';
        $oForm = BxDolForm::getObjectInstance($sForm, $sFormDisplay);
        if(!$oForm)
            return MsgBox(_t('_sys_txt_error_occured'));

        $oForm->initChecker($aProfileInfo);
        if(!$oForm->isSubmittedAndValid())
            return $sCode = $oForm->getCode();

        if(!$oForm->update($iProfileId)) {
            if (!$oForm->isValid())
                return $oForm->getCode();
            else
                return MsgBox(_t('_sys_txt_error_profile_update'));
        }

        // display result message
        $sMsg = MsgBox(_t('_' . $sFormDisplay . '_successfully_submitted'));
        return $sMsg . $oForm->getCode();
    }

    public function serviceIsAllowedCfilter($sAction, $iValue, $aProfileInfo)
    {
        if(!in_array($sAction, ['watch', 'use']) || !isset($aProfileInfo['birthday']))
            return false;

        $iAge = 0;
        if(!empty($aProfileInfo['birthday']) && !in_array($aProfileInfo['birthday'], array('0000-00-00', '0000-00-00 00:00:00'))) 
            $iAge = bx_birthday2age($aProfileInfo['birthday']);

        $iResult = 0;
        switch($iValue) {
            case 1:
                $iResult = $iValue;
                break;

            case 2: 
                if($iAge >= 6)
                   $iResult = $iValue;
                break;

            case 3:
                if($iAge >= 13)
                   $iResult = $iValue;
                break;

            case 4:
                if($iAge >= 17)
                   $iResult = $iValue;
                break;

            case 5:
                if($iAge >= 21)
                   $iResult = $iValue;
                break;
        }

        if($iResult != 0)
            $iResult = 1 << ($iResult - 1);

        return $iResult;
    }

    public function serviceIsEnabledCfilter()
    {
        return BxDolContentFilter::getInstance()->isEnabled();
    }

    public function serviceProfileCounters($bInit = false)
    {
        if($this->_bIsApi && ($oLiveUpdates = BxDolLiveUpdates::getInstance()) !== false)
            return $oLiveUpdates->performApi($bInit);
    }
    
    public function serviceProfileInfo()
    {
        if (isLogged()) {
            $o = BxDolProfile::getInstance();
            return BxDolProfile::getDataForPage($o);
        }
    }

    /**
     * Profile cover without its page: the `cover_block` of the profile view page (@see BxBasePage::getPageAPI)
     * and a short description, for NEO's profile hover card. Empty when the viewer can't open the profile page.
     */
    public function serviceProfileCover($iProfileId)
    {
        $oProfile = BxDolProfile::getInstance((int)$iProfileId);
        if(!$oProfile || !($oModule = BxDolModule::getInstance($oProfile->getModule())) || !method_exists($oModule, 'getCoverBlockAPI'))
            return [];

        $CNF = &$oModule->_oConfig->CNF;

        $aContentInfo = $oModule->_oDb->getContentInfoById($oProfile->getContentId());
        if(empty($aContentInfo) || !is_array($aContentInfo))
            return [];

        // The rules of the profile page: an inactive profile for its owner and moderators only, a closed one without its info.
        if(!$oProfile->isActive() && $oProfile->id() != bx_get_logged_profile_id() && $oModule->checkAllowedEditAnyEntry() !== CHECK_ACTION_RESULT_ALLOWED)
            return [];

        $bAllowedView = $oModule->checkAllowedView($aContentInfo) === CHECK_ACTION_RESULT_ALLOWED;
        if(!$bAllowedView && !$oModule->_oTemplate->isProfilePublic($aContentInfo))
            return [];

        // And of the page itself (the closed one for a closed profile): locked from guests, member levels it's visible for.
        $sPage = $bAllowedView ? 'OBJECT_PAGE_VIEW_ENTRY' : 'OBJECT_PAGE_VIEW_ENTRY_CLOSED';
        if(empty($CNF[$sPage]) || !($aPage = BxDolPageQuery::getPageObject($CNF[$sPage])))
            return [];

        if(BxDolPage::isLockedFromUnauthenticated($aPage['uri']) || (!isAdmin() && !BxDolAcl::getInstance()->isMemberLevelInSet($aPage['visible_for_levels'])))
            return [];

        // Gives the entry to the actions and meta menus, as the profile page does when it sets its cover.
        $oModule->_oTemplate->prepareCoverApi($aContentInfo);

        return array_merge($oModule->getCoverBlockAPI($aContentInfo), [
            'description' => $bAllowedView && !empty($CNF['FIELD_TEXT']) && !empty($aContentInfo[$CNF['FIELD_TEXT']]) ? BxTemplFunctions::getInstance()->getMetaText($aContentInfo[$CNF['FIELD_TEXT']]) : '',
        ]);
    }

    public function serviceUpdateSettings($iProfileId = false, $sSettings = '')
    {
        if(!($iPerformerId = bx_get_logged_profile_id()) || (!isAdmin() && !bx_acl_is_advanced($iPerformerId)))
            return false;

        // A moderator membership may change its own profile only. An operator may name another profile.
        if (!isAdmin())
            $iProfileId = $iPerformerId;

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return false;

        if(($sModule = $oProfile->getModule()) && ($sMethod = 'profile_settings_set') && bx_is_srv($sModule, $sMethod))
            return bx_srv($sModule, $sMethod, [$oProfile->getContentId(), json_decode($sSettings)]);
        else
            return false;
    }

    /**
     * Whether the viewer may see whom a profile follows (PARAM_PUBLIC_SBSN) or who follows it
     * (PARAM_PUBLIC_SBSD), as the site's browse blocks decide; for API endpoints.
     */
    public function canBrowseFollowList($iProfileId, $sParamKey)
    {
        return $this->_canBrowseFollowList($iProfileId, $sParamKey);
    }

    /**
     * Following and followers are private unless the profile module turns the list on.
     */
    protected function _canBrowseFollowList($iProfileId, $sParamKey)
    {
        $iProfileId = (int)$iProfileId;
        if (!$iProfileId)
            return false;

        if ($iProfileId === (int)bx_get_logged_profile_id())
            return true;

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if (!$oProfile)
            return false;

        $sModule = $oProfile->getModule();
        if (!$sModule || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return false;

        $oModule = BxDolModule::getInstance($sModule);
        if (!$oModule)
            return false;

        $CNF = &$oModule->_oConfig->CNF;
        if (empty($CNF[$sParamKey]))
            return false;

        return getParam($CNF[$sParamKey]) == 'on';
    }

    /**
     * Members of a profile (a group) are listed only when the viewer may open that profile,
     * and only through that module's own connection object.
     */
    protected function _canBrowseMembers($iProfileId, $sObject)
    {
        $oProfile = BxDolProfile::getInstance((int)$iProfileId);
        if (!$oProfile || $sObject === '')
            return false;

        $sModule = $oProfile->getModule();
        if (!$sModule || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return false;

        $oModule = BxDolModule::getInstance($sModule);
        if (!$oModule || empty($oModule->_oConfig->CNF['OBJECT_CONNECTIONS']))
            return false;

        if ($sObject !== $oModule->_oConfig->CNF['OBJECT_CONNECTIONS'])
            return false;

        $aContentInfo = $oModule->_oDb->getContentInfoById($oProfile->getContentId());
        if (empty($aContentInfo) || !is_array($aContentInfo))
            return false;

        return $oModule->checkAllowedView($aContentInfo) === CHECK_ACTION_RESULT_ALLOWED;
    }

    protected function _getIcon ($sIcon)
    {
        return BxTemplFunctions::getInstance()->getIcon($sIcon);
    }
	
    protected function _getLatestModuleTimestamp ()
    {
        $aModules = BxDolModuleQuery::getInstance()->getModulesBy(array('type' => 'modules', 'active' => 1, 'order_by' => '`date` ASC'));
        if (empty($aModules))
            return 0;
        $aModuleNewest = array_pop($aModules);
        return $aModuleNewest['date'];
    }

    protected function _getProfilesModules($bForceActAsProfile = true)
    {
        $aRet = array();

        $aModules = BxDolModuleQuery::getInstance()->getModulesBy(array('type' => 'modules', 'active' => 1));
        foreach($aModules as $aModule) {
            $oModule = BxDolModule::getInstance($aModule['name']);
            if(!($oModule instanceof iBxDolProfileService)) 
                continue;

            if($bForceActAsProfile && !$oModule->serviceActAsProfile())
                continue;

            $aRet[] = $aModule;
        }

        return $aRet;
    }

    protected function _getSearchResults($sType, $sTerm, $mixedParams = [])
    {
        $bTypeProfiles = $sType == 'profiles';
        $bTypeContexts = $sType == 'contexts';

        $bParams = is_array($mixedParams);

        $iLimit = 0;
        if((is_numeric($mixedParams) && ($_iLimit = (int)$mixedParams)) || ($bParams && isset($mixedParams['limit']) && ($_iLimit = (int)$mixedParams['limit']))) 
            $iLimit = $_iLimit;
        else
            $iLimit = (int)getParam('sys_profiles_search_limit');

        // display friends by default
        if ($bTypeProfiles && !$sTerm)
            return $this->serviceProfilesFriends($iLimit);

        // get list of "profiles"/"contexts" modules
        $aModules = [];
        if(($bTypeProfiles && ($sMt = 'profile')) || ($bTypeContexts && ($sMt = 'context')))
            $aModules = bx_srv('system', 'get_modules_by_type', [$sMt]);

        $mixedSearchParams = (int)getParam('sys_per_page_search_keyword_single');
        if($bParams && !empty($mixedParams['search_params']) && is_array($mixedParams['search_params']))
            $mixedSearchParams = [
                'search_params' => $mixedParams['search_params'], 
                'limit' => $mixedSearchParams
            ];

        // search in each module
        $a = [];
        foreach ($aModules as $aModule) {
            $bActAsProfile = bx_srv($aModule['name'], 'act_as_profile');
            if(($bTypeProfiles && !$bActAsProfile) || ($bTypeContexts && $bActAsProfile))
                continue;

            $a = array_merge($a, bx_srv($aModule['name'], 'profiles_search', [$sTerm, $mixedSearchParams]));
        }

        // sort result
        $sOrderField = $mixedParams['order_by'] ?? 'label';
        usort($a, function($r1, $r2) use ($sOrderField) {    
            if($sOrderField == 'weight')
                return -((int)$r1[$sOrderField] - (int)$r2[$sOrderField]);
            else
                return strcmp($r1[$sOrderField], $r2[$sOrderField]);
        });

         /**
         * @hooks
         * @hookdef hook-system-profiles_search_by_location 'system', 'profiles_search_by_location' - hook on serach profiles by location
         * - $unit_name - equals `system`
         * - $action - equals `profiles_search_by_location` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string]  module name
         *      - `term` - [string] term for searching
         *      - `result` - [array] by ref, array of results, can be overridden in hook processing
         * @hook @ref hook-account-profiles_search_by_location
         */
        bx_alert('system', $sType . '_search', 0, 0, [
            'module' => $bParams && isset($mixedParams['module']) ? $mixedParams['module'] : '',
            'term' => $sTerm,
            'result' => &$a
        ]);

        // return as array
        return array_slice($a, 0, $iLimit);
    }

    /**
     * A list block's preview in the apps, from the App config of the block being drawn (Studio > Pages > block):
     * `content_type` 'browse_simple' (the items come with the block, none means no block), `per_page` (how many, from
     * 1 to 50; the services' own number otherwise) and `empty_state` (say why it's empty instead of leaving it out).
     * Recommendation previews also accept the shared block settings when the app has no override.
     */
    protected function _getApiBlockPreview()
    {
        $aResult = ['simple' => false, 'per_page' => 0, 'empty_state' => false];
        if (!$this->_bIsApi)
            return $aResult;

        $aBlock = BxDolPage::getBlockProcessing();
        $aConfig = is_array($aBlock) && is_array($aBlock['config_api'] ?? null) ? $aBlock['config_api'] : [];
        if (($aConfig['content_type'] ?? '') != 'browse_simple')
            return $aResult;

        return [
            'simple' => true,
            'per_page' => isset($aConfig['per_page']) ? bx_api_get_per_page($aConfig['per_page'], 0) : 0,
            'empty_state' => !empty($aConfig['empty_state']),
        ];
    }

    // The members service has already checked the profile and its connection
    // object. Other connections and paged requests keep their own query.
    protected function _canEmbedGuestMembers($sMode, $aPaginate, $bGuest)
    {
        return $bGuest && $sMode === 'members'
            && empty($aPaginate['start']) && empty($aPaginate['forceStart'])
            && bx_api_get_per_page($aPaginate['perPage'] ?? null, 0) > 0;
    }

    protected function _serviceBrowseConnections ($sMode, $aParams = [], $iDesignBox = BX_DB_PADDING_DEF, $bDisplayEmptyMsg = false, $bAjaxPaginate = true)
    {
        $aPreview = $this->_getApiBlockPreview();
        if ($aPreview['per_page'])
            $aParams['per_page'] = $aPreview['per_page'];

        $sClass = 'BxTemplProfileSearchResult';
        bx_import($sClass);
        $o = new $sClass($sMode, $aParams);

        $o->setDesignBoxTemplateId($iDesignBox);
        $o->setDisplayEmptyMsg($bDisplayEmptyMsg);
        $o->setAjaxPaginate($bAjaxPaginate);
        $o->setUnitParams(['context' => $sMode]);

        if ($o->isError)
            return '';

        // A block whose app config asks for 'browse_simple' (an overview's preview with "See all") gets its items with
        // the block and nothing at all when there are none, as module lists do (BxBaseModGeneralModule::_serviceBrowse).
        if ($aPreview['simple']) {
            $a = $o->processingAPI(true);
            if (!is_array($a) || empty($a['data']))
                return [];

            // the items are profiles (BxDolSearch names them content without a module)
            $a['unit'] = 'general-profile-card';
            return [bx_api_get_block('browse_simple', $a)];
        }

        if ($this->_bIsApi && defined('BX_API_PAGE') && ($_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? '') === '1'
            && BxDolPage::getBlockProcessing() && $this->_canEmbedGuestMembers($sMode, $o->aCurrent['paginate'] ?? [], !isLogged())) {
            $a = $o->processingAPI(true);
            if (!is_array($a) || !isset($a['data']) || !is_array($a['data'])) {
                return [];
            }

            $a = bx_api_guest_first_page($a, $o->aCurrent['paginate'] ?? []);
            return [bx_api_get_block('browse', $a)];
        }

        if ($s = $o->processing()) {
            if(!bx_is_api())
                return $s;

            return [bx_api_get_block('browse', $s)];
        }
        else
            return '';
    }
}

/** @} */
