<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Menu representation.
 * @see BxDolMenu
 */
class BxBaseMenuAccountNotifications extends BxTemplMenu
{
    /**
     * The profile switcher item: a `{switch_profile}` link. The apps draw the account's profiles for it; the site
     * lists the other profiles in its place (getCode), after the menu's cache, which is shared by an ACL.
     */
    const ITEM_SWITCH_PROFILE = 'switch-profile';
    const LINK_SWITCH_PROFILE = '{switch_profile}';

    /**
     * The Log Out item: with the profile switcher it moves up next to Manage profiles (getCode), so a long menu
     * doesn't hide it at its end.
     */
    const ITEM_LOGOUT = 'logout';

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);

        $aMarkers = [
            'studio_url' => BX_DOL_URL_STUDIO,
        ];

        if(($oProfile = BxDolProfile::getInstance()) !== false && ($sModule = $oProfile->getModule()) != 'system') {
            if(BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
                $oModule = BxDolModule::getInstance($sModule);
                if($oModule !== null && isset($oModule->_oConfig->CNF['URI_VIEW_ENTRY']))
                    $aMarkers['own_profile_url'] = 'page.php?i=' . $oModule->_oConfig->CNF['URI_VIEW_ENTRY'];
            }
        }

        $this->addMarkers($aMarkers);        
    }

    /**
     * The menu, with the profile switcher item's content replaced by the account's other profiles. The menu itself may
     * come from the cache (per ACL); the list is the viewer's own, so it goes in afterwards.
     */
    public function getCode ()
    {
        $sCode = parent::getCode();
        if(!$sCode || !self::hasSwitchProfileItem($sCode)) {
            return $sCode;
        }

        $aLogout = self::getLogoutItemVars($sCode);
        $bLogout = !empty($aLogout);
        $sSwitcher = $this->getSwitchProfileCode($aLogout);
        if($sSwitcher !== '' && $bLogout)
            $sCode = self::replaceItem($sCode, self::ITEM_LOGOUT, '');

        return self::replaceSwitchProfileItem($sCode, $sSwitcher);
    }

    /**
     * Whether the menu's markup has the profile switcher item (its `li`, marked `bx-menu-item-switch-profile`).
     */
    public static function hasSwitchProfileItem ($sCode)
    {
        return self::hasItem($sCode, self::ITEM_SWITCH_PROFILE);
    }

    /**
     * Whether the menu's markup has the item $sName (its `li`, marked `bx-menu-item-<name>`).
     */
    public static function hasItem ($sCode, $sName)
    {
        return (bool)preg_match(self::getItemPattern($sName), (string)$sCode);
    }

    /**
     * The menu's markup with the profile switcher item's content (its link) replaced by $sSwitcher, inside the item's own
     * `li`, which the menu's CSS draws as a plain block (template/css/menu.css); an empty $sSwitcher removes the item.
     */
    public static function replaceSwitchProfileItem ($sCode, $sSwitcher)
    {
        return self::replaceItem($sCode, self::ITEM_SWITCH_PROFILE, $sSwitcher);
    }

    /**
     * The menu's markup with the content of the item $sName replaced by $sContent, inside the item's own `li`; an
     * empty $sContent removes the item.
     */
    public static function replaceItem ($sCode, $sName, $sContent)
    {
        $sResult = preg_replace_callback(self::getItemPattern($sName), function ($aMatch) use ($sContent) {
            return $sContent === '' ? '' : $aMatch[1] . $sContent . $aMatch[2];
        }, (string)$sCode, 1);

        return $sResult === null ? (string)$sCode : $sResult;
    }

    /**
     * The item's `li`: group 1 is its opening tag, group 2 its closing one.
     */
    protected static function getItemPattern ($sName)
    {
        return '#(<li class="[^"]*\bbx-menu-item-' . preg_quote($sName, '#') . '(?=[\s"])[^>]*>).*?(</li>)#s';
    }

    /**
     * The account's other profiles (all of them: the list scrolls past about five rows) and the "Manage profiles"
     * button, with Log Out beside it when $aLogout has the item (getLogoutItemVars), and inset separators aligned to the
     * menu rows; empty when the member has one profile and cannot create or manage multiple profiles.
     */
    protected function getSwitchProfileCode ($aLogout = [])
    {
        $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return '';

        $aSwitcher = bx_srv('system', 'account_profile_switcher_compact', [false, $iProfileId, 0], 'TemplServiceProfiles');
        $sProfiles = is_array($aSwitcher) && !empty($aSwitcher['content']) ? trim($aSwitcher['content']) : '';
        $bHasProfiles = $sProfiles !== '';
        $bCanManage = $bHasProfiles || BxDolAccount::isAllowedCreateMultiple($iProfileId);

        if(!$bHasProfiles && !$bCanManage)
            return '';

        return $this->_oTemplate->parseHtmlByName('menu_account_switch_profile.html', [
            'bx_if:has_profiles' => [
                'condition' => $bHasProfiles,
                'content' => [
                    'profiles' => $sProfiles,
                ],
            ],
            'bx_if:manage_profiles' => [
                'condition' => $bCanManage,
                'content' => [
                    'url_switch_profile' => BxDolPermalinks::getInstance()->permalink('page.php?i=account-profile-switcher'),
                    'bx_if:logout' => [
                        'condition' => !empty($aLogout),
                        'content' => !empty($aLogout) ? $aLogout : ['url_logout' => '', 'onclick_logout' => '', 'title_logout' => '', 'icon_logout' => ''],
                    ],
                ],
            ],
        ]);
    }

    /**
     * The template's values for the Log Out button beside Manage profiles, taken from the menu's own Log Out item as
     * rendered in $sCode (its link, onclick, title and icon, as the site configured them: an SSO logout keeps its URL),
     * so a cached menu needs no query; empty when the menu has no Log Out item. The values are markup already.
     */
    public static function getLogoutItemVars ($sCode)
    {
        if(!preg_match(self::getItemPattern(self::ITEM_LOGOUT), (string)$sCode, $aItem))
            return [];

        if(!preg_match('#<a\s([^>]*)>(.*?)</a>#s', $aItem[0], $aLink))
            return [];

        $sTitle = trim(preg_replace('/\s+/u', ' ', strip_tags($aLink[2])));

        return [
            'url_logout' => self::getAttribute($aLink[1], 'href', 'javascript:void(0);'),
            'onclick_logout' => self::getAttribute($aLink[1], 'onclick', ''),
            'title_logout' => $sTitle !== '' ? $sTitle : bx_process_output(_t('_sys_menu_item_title_logout')),
            'icon_logout' => preg_match('/<i\b[^>]*\bclass="(?:[^"]*\s)?sys-icon\s+(?!sys-icon-)([a-z0-9-]+)/', $aItem[0], $aIcon) ? $aIcon[1] : 'log-out',
        ];
    }

    /**
     * The value of the attribute $sName (double-quoted, as menu templates write them) in a tag's attributes $sAttrs.
     */
    protected static function getAttribute ($sAttrs, $sName, $sDefault)
    {
        return preg_match('/(?<![\w-])' . preg_quote($sName, '/') . '="([^"]*)"/', $sAttrs, $a) ? $a[1] : $sDefault;
    }

    /**
     * Whether the current page is the logged-in member's own profile view (not another member's profile).
     */
    public static function isViewingOwnProfile ($oProfile = null, $sSelModule = '', $sSelName = '')
    {
        if(!$oProfile)
            $oProfile = BxDolProfile::getInstance();
        if(!$oProfile || ($sModule = $oProfile->getModule()) == 'system')
            return false;

        $sActiveModule = $sSelModule !== '' ? $sSelModule : self::$SEL_MODULE;
        $sActiveName = $sSelName !== '' ? $sSelName : self::$SEL_NAME;

        if($sActiveModule !== $sModule)
            return false;

        if(!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return false;

        $oModule = BxDolModule::getInstance($sModule);
        if(!$oModule || empty($oModule->_oConfig->CNF['URI_VIEW_ENTRY']))
            return false;

        if($sActiveName !== $oModule->_oConfig->CNF['URI_VIEW_ENTRY'])
            return false;

        $iId = bx_get('id');
        if($iId !== false && (int)$iId > 0)
            return (int)$iId === (int)$oProfile->getContentId();

        $iProfileId = bx_get('profile_id');
        if($iProfileId !== false && (int)$iProfileId > 0)
            return (int)$iProfileId === (int)$oProfile->id();

        return true;
    }

    /**
     * Preserve `link` in the cached selectable-items list so `_isSelected()` can match account menu items
     * whose item name differs from their target page URI (e.g. `account-settings` -> `settings`,
     * `notifications-friend-requests` -> `persons-profile-friends`, `profile` -> `{own_profile_url}`).
     */
    protected function _getSelectableItems ($aItems)
    {
        $aResult = [];
        if (!is_array($aItems)) {
            return $aResult;
        }

        foreach ($aItems as $a) {
            if (!is_array($a) || !isset($a['name'])) {
                continue;
            }

            $aResult[] = [
                'module' => $a['module'] ?? '',
                'name' => $a['name'],
                'link' => $a['link'] ?? '',
                'submenu_object' => $a['submenu_object'] ?? '',
            ];
            if (!empty($a['subitems'])) {
                $aResult = array_merge($aResult, $this->_getSelectableItems($a['subitems']));
            }
        }

        return $aResult;
    }

    /**
     * Match account menu rows against the active page URI in addition to module/name so Dashboard, Profile,
     * Settings, Friends, and module notification pages highlight cleanly when open.
     */
    protected function _isSelected ($a)
    {
        if(parent::_isSelected($a))
            return true;

        $sSelName = $this->_sSelName ?: self::$SEL_NAME;
        if(!$sSelName)
            return false;

        $sName = $a['name'] ?? '';
        if($sName == 'profile')
            return self::isViewingOwnProfile(null, $this->_sSelModule, $this->_sSelName);

        if($sName == 'account-settings' && ($sSelName === 'settings' || str_starts_with($sSelName, 'account-settings')))
            return true;

        $sLink = isset($a['link']) ? (string)$this->_replaceMarkers($a['link']) : '';
        if($sLink === '' || str_starts_with($sLink, 'javascript:') || str_starts_with($sLink, '{'))
            return false;

        $sQuery = (string)parse_url($sLink, PHP_URL_QUERY);
        if($sQuery !== '') {
            parse_str($sQuery, $aQuery);
            if(!empty($aQuery['i']) && (string)$aQuery['i'] === $sSelName) {
                $oProfile = BxDolProfile::getInstance();
                $iProfileId = bx_get('profile_id');
                if($oProfile && $iProfileId !== false && (int)$iProfileId > 0)
                    return (int)$iProfileId === (int)$oProfile->id();

                return true;
            }
        }

        return false;
    }

    protected function getMenuItemsRaw ()
    {
        return $this->getMenuItemsRawProfileRelated();
    }

    /**
     * Check if menu items is visible with extended checking for friends notifications
     * @param $a menu item array
     * @return boolean
     */
    protected function _isVisible ($a)
    {
        if(!parent::_isVisible($a))
            return false;

        switch ($a['name']) {
            case 'studio':
                if (!isAdmin())
                    return false;
                break;

            case 'cart':
                $oPayments = BxDolPayments::getInstance();
                if(!$oPayments->isActive())
                    return false;
                break;

            case 'orders':
                $oPayments = BxDolPayments::getInstance();
                if(!$oPayments->isActive())
                    return false;
                break;

            case 'sounds':
                if(!BxDolSounds::getInstance()->isOn('site'))
                    return false;
                break;
        }

        return true;
    }

    /**
     * Sounds steps through the visitor's own level of interface sounds in this browser (full, quiet, off);
     * bx_sound_mark_switches() shows the level on its icon and in its name.
     */
    protected function _getMenuItem ($a)
    {
        // A `{switch_profile}` item added in Studio under another name is the switcher too; the apps match the link.
        if(!$this->_bIsApi && isset($a['link']) && $a['link'] == self::LINK_SWITCH_PROFILE) {
            $a['name'] = self::ITEM_SWITCH_PROFILE;
        }

        if ($a['name'] === 'cart' && $a['module'] === 'system' && $a['link'] !== 'cart.php' && isLogged()) {
            $oPayment = BxDolPayments::getInstance()->getActiveObject();
            if ($oPayment && is_callable([$oPayment, 'getCartMenuLink']))
                $a['link'] = $oPayment->getCartMenuLink($a['link'], !$this->_bIsApi);
        }

        if($a['name'] == 'sounds')
            $a['attrs_add'] = trim((!empty($a['attrs_add']) ? $a['attrs_add'] : '') . ' role="button" data-bx-sounds-switch="1"');

        return parent::_getMenuItem($a);
    }

    protected function _getTmplVarsAddon($mixedAddon, $aMenuItem)
    {
        $aAddon = parent::_getTmplVarsAddon($mixedAddon, $aMenuItem);

        $sAddonF = '';
        if(!empty($aAddon['addon']))
            $sAddonF = $this->_oTemplate->parseHtmlByTemplateName('menu_item_addon', array(
                'content' => $aAddon['addon']
            ));

        return array(
            'addon' => $aAddon['addon'],
            'addonf' => $sAddonF		
        );
    }
}

/** @} */
