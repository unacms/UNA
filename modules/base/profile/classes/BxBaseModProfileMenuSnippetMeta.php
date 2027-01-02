<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseProfile Base classes for profile modules
 * @ingroup     UnaModules
 *
 * @{
 */

class BxBaseModProfileMenuSnippetMeta extends BxBaseModGeneralMenuSnippetMeta
{
    protected $_oFunctions;

    protected $_bContentPublic;
    protected $_oContentProfile;

    protected $_aConnectionToFunctionCheck;

    /**
     * The friends' and followers' counts share one group of avatars, drawn before the first of them
     * (BxBaseModProfileTemplate::getConnectionsPreview); whether it is drawn for the current profile.
     */
    protected $_bConnectionsPreview;
    private bool $suggestionRow = false;
    private array $cardLocations = [];
    private ?array $locationInput = null;
    private ?array $countries = null;

    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);

        $this->_oFunctions = BxTemplFunctions::getInstanceWithTemplate($this->_oTemplate);

        $this->_iButtonsMax = 2;
        $this->_bShowZeros = true;

        $this->_bContentPublic = false;
        $this->_oContentProfile = null;
        $this->_bCard = false;
        $this->_bConnectionsPreview = false;

        $this->_aConnectionToFunctionCheck = $this->_oModule->_oConfig->getConnectionToFunctionCheck();
    }

    public function setContentId($iContentId)
    {
        parent::setContentId($iContentId);
        $this->suggestionRow = false;

        $this->_bConnectionsPreview = false;

        if(!empty($this->_iContentId))
            $this->_oContentProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_sModule);
    }

    protected function getMenuItemConnectionJsCode($sConnection, $sAction, $iContentProfile, $aItem)
    {
        return 'bx_conn_action(this, \'' . $sConnection . '\', \'' . $sAction . '\', \'' . $iContentProfile . '\', false, function(oData, eLink) {$(eLink).parents(\'.bx-menu-item:first\').remove();})';
    }

    protected function getMenuItemRecommendationJsCode($sObject, $sAction, $iContentId, $aItem)
    {
        return 'bx_recommendation_action(this, \'' . $sObject . '\', \'' . $sAction . '\', \'' . $iContentId . '\', false, function(oData, eLink) {$(eLink).parents(\'.bx-base-pofile-unit-with-cover:first\').remove();})';
    }

    public function setContentPublic($bContentPublic)
    {
        $this->_bContentPublic = $bContentPublic;
    }

    /**
     * The group of avatars before the first count drawn for the current profile: of its friends and followers
     * together, as far as the menu shows their counts.
     */
    protected function _getConnectionsPreview()
    {
        if($this->_bConnectionsPreview || !$this->_oContentProfile) {
            return '';
        }

        $this->_bConnectionsPreview = true;

        return $this->_oModule->_oTemplate->getConnectionsPreview($this->_oContentProfile->id(), [
            'friends' => $this->_isCountShown('friends'),
            'followers' => $this->_isCountShown('subscribers'),
            'members' => $this->_isCountShown('members'),
            'lazy_images' => $this->_bCard && !isLogged()
        ]);
    }

    /**
     * Counts are site menu items, not app action buttons. Send their configured
     * order and visibility with the guest card. The client already has the totals.
     */
    public function getGuestCardOptions()
    {
        $aKeys = ['members' => 'members', 'friends' => 'friends', 'subscribers' => 'followers'];
        $aCounts = [];
        if($this->_bContentPublic && $this->_oContentProfile) {
            foreach($this->_aObject['menu_items'] as $sName => $aItem) {
                if(!isset($aKeys[$sName]) || empty($aItem['active']) || !$this->_isVisible($aItem) || !$this->_isVisibleInContext($aItem))
                    continue;
                if($sName === 'friends' && !$this->_oModule->_oConfig->isFriends())
                    continue;

                $aCounts[] = $aKeys[$sName];
            }
        }

        return [
            'counts' => $aCounts,
            'show_view' => !empty($this->_oModule->_oConfig->CNF['T']['txt_unit_view']),
        ];
    }

    // Like guest_card, these counts follow the site snippet items. The app
    // menu contains actions only. Never substitute a total for mutual friends.
    public function getSuggestionCountKey()
    {
        $sItem = match ($this->_sContext) {
            'recom_friends' => 'friends-mutual',
            'recom_subscriptions' => 'subscribers',
            default => '',
        };
        $aItem = $this->_aObject['menu_items'][$sItem] ?? [];
        if (!$this->_bContentPublic || !$this->_oContentProfile || empty($aItem['active'])
            || !$this->_isVisible($aItem) || !$this->_isVisibleInContext($aItem)) {
            return '';
        }

        return $sItem === 'friends-mutual' ? 'mutual_friends' : 'followers';
    }

    public function setSuggestionRow()
    {
        $this->suggestionRow = true;
    }

    protected function _isCountShown($sName)
    {
        if(!isset($this->_aObject['menu_items'][$sName])) {
            return false;
        }

        $aItem = $this->_aObject['menu_items'][$sName];
        return $this->_isActive($aItem) && $this->_isVisible($aItem) && $this->_isVisibleInContext($aItem);
    }

    /**
     * A count without avatars of its own: its text, after the shared group where it is the first count.
     */
    protected function _getConnectionCounter($oConnection, $iContentProfile, $aObjectOptions, $bIsMutual = false)
    {
        $sCounter = $oConnection->getCounter($iContentProfile, $bIsMutual, array_merge($aObjectOptions, [
            'show_counter_label_with_profiles' => false,
            'show_counter_label_icon' => false
        ]));
        if(empty($sCounter)) {
            return false;
        }

        return $this->getUnitMetaItemCustom($this->_getConnectionsPreview() . $sCounter);
    }

    /**
     * How many buttons the menu drew for the current profile (counted since setContentId).
     */
    public function getButtonsCount()
    {
        return (int)$this->_iButtons;
    }

    /**
     * A card's first button: none drawn yet for this profile.
     */
    protected function _isCardFirstButton()
    {
        return $this->_bCard && (int)$this->_iButtons == 0;
    }

    protected function _getButtonClass($aItem)
    {
        return !empty($aItem['primary']) || $this->_isCardFirstButton() ? 'bx-btn-primary' : '';
    }

    protected function _getButtonItemClass($bFirst)
    {
        return 'bx-menu-item-button' . ($bFirst ? ' bx-menu-item-button-first' : '');
    }

    /**
     * A card's button has its action's icon before its title, so a narrow card can show the icon alone.
     */
    protected function _getCardButtonContent($sTitle, $sIcon)
    {
        if(!$this->_bCard || empty($sIcon)) {
            return $sTitle;
        }

        return $this->_oTemplate->parseHtmlByName('unit_card_button.html', [
            'icon' => $sIcon,
            'title' => $sTitle
        ]);
    }

    protected function _getConnectionIcon($sConnection, $sAction)
    {
        $oConnection = BxDolConnection::getObjectInstance($sConnection);

        return $oConnection && method_exists($oConnection, 'getActionIconName') ? $oConnection->getActionIconName($sAction) : '';
    }

    protected function _getMenuItemCountry($aItem)
    {
        return $this->_getMenuItemLocation($aItem, true);
    }

    protected function _getMenuItemCountryCity($aItem)
    {
        return $this->_getMenuItemLocation($aItem, false);
    }

    /** Prime only the current result page and restore the outer page after nested lists. */
    public function withCardLocations(array $aRows, callable $render)
    {
        $CNF = $this->_oModule->_oConfig->CNF;
        $this->_aObject['menu_items'] ??= $this->getMenuItemsRaw();
        $aItems = $this->_aObject['menu_items'];
        if ((empty($aItems['country']['active']) && empty($aItems['country-city']['active']))
            || empty($CNF['OBJECT_METATAGS']) || empty($CNF['FIELD_LOCATION'])
            || !($oMeta = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS']))) {
            return $render();
        }

        $aPrevious = $this->cardLocations;
        $aIds = array_column($aRows, $CNF['FIELD_ID']);
        $this->cardLocations = $oMeta->locationsGetMultiple($aIds) + array_fill_keys($aIds, []);
        try {
            return $render();
        } finally {
            $this->cardLocations = $aPrevious;
        }
    }

    protected function _getMenuItemLocation($aItem, $bCountryOnly = false)
    {
        $CNF = $this->_oModule->_oConfig->CNF;
        if (!$this->_bContentPublic || !$this->_oContentProfile || !$this->_isVisibleInContext($aItem)
            || empty($CNF['OBJECT_FORM_ENTRY']) || empty($CNF['OBJECT_METATAGS']) || empty($CNF['FIELD_LOCATION'])
            || !($oMeta = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS']))) {
            return false;
        }

        // The full address formatter may fall back to coordinates. Card options never do.
        $aLocation = $this->cardLocations[$this->_iContentId] ?? $oMeta->locationGet($this->_iContentId);
        if (empty($aLocation['country']) || $this->_oModule->checkAllowedView($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED) {
            return false;
        }

        // Location normally has its own page block and is absent from the view display.
        $this->locationInput ??= (array)BxDolFormQuery::getInputByName($CNF['OBJECT_FORM_ENTRY'], $CNF['FIELD_LOCATION']);
        if (!$this->locationInput) {
            return false;
        }
        if (!empty($this->locationInput['privacy'])) {
            $oView = $this->_oModule->getFormsHelper()->getObjectFormView();
            if (!$oView) {
                return false;
            }
            $oView = clone $oView;
            $oView->setAuthorId($this->_oContentProfile->id());
            if (!$oView->isInputVisible($this->locationInput)) {
                return false;
            }
        }

        $this->countries ??= BxDolFormQuery::getDataItems('Country');
        $sTitle = $this->countries[$aLocation['country']] ?? '';
        if ($sTitle === '') {
            return false;
        }
        if (!$bCountryOnly && !empty($aLocation['city'])) {
            $sTitle = _t('_sys_profile_card_city_country', $aLocation['city'], $sTitle);
        }
        return $this->_bIsApi
            ? $this->_getMenuItemAPI($aItem, 'text', ['title' => $sTitle])
            : $this->getUnitMetaItemText(htmlspecialchars($sTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    protected function _getMenuItemMessage($aItem)
    {
        $sMenu = $this->_oModule->_oConfig->CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY'] ?? '';
        if (!$sMenu || !isLogged() || !$this->_bContentPublic || !$this->_oContentProfile
            || $this->suggestionRow || (int)$this->_oContentProfile->id() === (int)bx_get_logged_profile_id()
            || !$this->_isVisibleInContext($aItem) || (!$this->_bIsApi && !$this->_buttonsCounterCheck())
            || $this->_oModule->checkAllowedView($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED
            || $this->_oModule->checkAllowedContact($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED) {
            return false;
        }

        $oMenu = BxDolMenu::getObjectInstance($sMenu);
        if (!($oMenu instanceof BxBaseModProfileMenuViewActions)
            || !($aAction = $oMenu->getDirectMessageAction($this->_oContentProfile, $this->_aContentInfo))) {
            return false;
        }

        $sTitle = _t($aItem['title']);
        if ($this->_bIsApi) {
            return $this->_getMenuItemAPI($aItem, 'text', ['title' => $sTitle, 'link' => $aAction['link']]);
        }

        $bFirst = $this->_isCardFirstButton();
        $sButton = $this->getUnitMetaItemButton($this->_getCardButtonContent($sTitle, $aItem['icon']), [
            'href' => $aAction['link'],
            'class' => $this->_getButtonClass($aItem) . $aAction['visibility'],
            'title' => $sTitle,
            'aria-label' => $sTitle,
        ]);
        return $sButton ? [$sButton, $this->_getButtonItemClass($bFirst)] : false;
    }

    protected function _getMenuItemObjFriends($aItem)
    {
        return $this->_getMenuItemConnectionObj('sys_profiles_friends', 'friends', $aItem);
    }

    protected function _getMenuItemObjSubscriptions($aItem)
    {
        return $this->_getMenuItemConnectionObj('sys_profiles_subscriptions', 'subscriptions', $aItem);
    }

    protected function _getMenuItemBefriend($aItem)
    {
        if($this->_sContext == 'recom_friends')
            return $this->_getMenuItemRecommendation('sys_friends', 'add', $aItem);
        else
            return $this->_getMenuItemConnection('sys_profiles_friends', 'add', $aItem);
    }

    protected function _getMenuItemUnfriend($aItem)
    {
        return $this->_getMenuItemConnection('sys_profiles_friends', 'remove', $aItem);
    }

    /**
     * An action's item is drawn as its connection's toggle on a card and in the apps: one button shows the state
     * and holds the way back in its menu, where a plain action's button would just disappear once pressed.
     */
    protected function _isToggle()
    {
        return $this->_bCard || $this->_bIsApi;
    }

    protected function _getMenuItemSubscribe($aItem)
    {
        if($this->_sContext == 'recom_subscriptions') {
            return $this->_getMenuItemRecommendation('sys_subscriptions', 'add', $aItem);
        }

        if($this->_isToggle()) {
            return $this->_getMenuItemConnectionObj('sys_profiles_subscriptions', 'subscriptions', $aItem);
        }

        return $this->_getMenuItemConnection('sys_profiles_subscriptions', 'add', $aItem);
    }

    protected function _getMenuItemUnsubscribe($aItem)
    {
        // the toggle of Follow holds it
        if($this->_isToggle()) {
            return false;
        }

        return $this->_getMenuItemConnection('sys_profiles_subscriptions', 'remove', $aItem);
    }

    protected function _getMenuItemIgnoreBefriend($aItem)
    {
        return $this->_getMenuItemRecommendation('sys_friends', 'ignore', $aItem);
    }

    protected function _getMenuItemIgnoreSubscribe($aItem)
    {
        return $this->_getMenuItemRecommendation('sys_subscriptions', 'ignore', $aItem);
    }

    protected function _getMenuItemFriends($aItem)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!$this->_oModule->_oConfig->isFriends() || !$this->_isVisibleInContext($aItem))
            return false;

        if(!$this->_bContentPublic || !$this->_oContentProfile)
            return false;

        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oConnection)
            return false;

        $iContentProfile = $this->_oContentProfile->id();

        $iFriends = $oConnection->getConnectedInitiatorsCount($iContentProfile, true);
        if(!$iFriends && !$this->_bShowZeros)
            return false;

        if($this->_bIsApi) {
            $sUrl = $this->_oContentProfile->getUrl();
            if(!empty($CNF['URI_VIEW_FRIENDS']))
                $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_FRIENDS'] . '&profile_id=' . $iContentProfile));

            return $this->_getMenuItemAPI($aItem, 'text', [
                'title' => _tn('_sys_menu_item_title_sm_friends', $iFriends),
                'link' => bx_api_get_relative_url($sUrl),
            ]);
        }

        $aObjectOptions = [
            'caption' => ($sKey = 'menu_item_title_sm_friends') && isset($CNF['T'][$sKey]) ? $CNF['T'][$sKey] : '_sys_' . $sKey
        ];
        return $this->_getConnectionCounter($oConnection, $iContentProfile, $aObjectOptions);
    }

    protected function _getMenuItemFriendsMutual($aItem)
    {
        // The row renders its count under the name, outside the action menu.
        if($this->suggestionRow || !$this->_isVisibleInContext($aItem)) {
            return false;
        }

        if(!$this->_bContentPublic || !$this->_oContentProfile)
            return false;

        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oConnection)
            return false;

        $iProfileId = $this->_oContentProfile->id();

        $iFriends = $oConnection->getCommonContentCount($iProfileId, bx_get_logged_profile_id(), true);
        // a card leaves a count of zero out, as its friends and followers are
        if(!$iFriends && (!$this->_bShowZeros || $this->_bCard)) {
            return false;
        }

        $CNF = &$this->_oModule->_oConfig->CNF;

        $sTitle = _tn('_sys_menu_item_title_sm_friends_mutual', $iFriends);

        $sUrl = $this->_oContentProfile->getUrl();
        if(!empty($CNF['URI_VIEW_FRIENDS']))
            $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_FRIENDS'] . '&profile_id=' . $iProfileId));

        if($this->_bIsApi)
            return $this->_getMenuItemAPI($aItem, 'text', [
                'title' => $sTitle,
                'link' => bx_api_get_relative_url($sUrl),
            ]);

        return $this->getUnitMetaItemText($sTitle);
    }

    protected function _getMenuItemSubscribers($aItem)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if($this->suggestionRow || !$this->_isVisibleInContext($aItem)) {
            return false;
        }

        if(!$this->_bContentPublic || !$this->_oContentProfile)
            return false;

        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        if(!$oConnection)
            return false;

        $iContentProfile = $this->_oContentProfile->id();

        $iSubscribers = $oConnection->getConnectedInitiatorsCount($iContentProfile);
        if(!$iSubscribers && !$this->_bShowZeros)
            return false;

        if($this->_bIsApi)
            return false;

        $aObjectOptions = [
            'content_type' => BX_CONNECTIONS_CONTENT_TYPE_INITIATORS,
            'caption' => ($sKey = 'menu_item_title_sm_subscribers') && isset($CNF['T'][$sKey]) ? $CNF['T'][$sKey] : '_sys_' . $sKey
        ];
        return $this->_getConnectionCounter($oConnection, $iContentProfile, $aObjectOptions);
    }

    protected function _getMenuItemMembership($aItem)
    {
        if(!$this->_isVisibleInContext($aItem))
            return false;

        if(!$this->_bContentPublic || !$this->_oContentProfile)
            return false;

        $aMembership = BxDolAcl::getInstance()->getMemberMembershipInfo($this->_oContentProfile->id());
        if(empty($aMembership) || !is_array($aMembership))
            return false;

        $sTitle = _t($aMembership['name']);

        if($this->_bIsApi)
            return $this->_getMenuItemAPI($aItem, 'text', [
                'title' => $sTitle
            ]);

        return $this->getUnitMetaItemText($sTitle);
    }

    protected function _getMenuItemConnection($sConnection, $sAction, &$aItem)
    {
        if(!$this->_isVisibleInContext($aItem))
            return false;

        if(!isLogged() || $this->_oModule->{$this->_aConnectionToFunctionCheck[$sConnection][$sAction]}($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $iContentProfile = $this->_oContentProfile->id();
        $sTitle = $this->_oModule->getMenuItemTitleByConnection($sConnection, $sAction, $iContentProfile);
        if(empty($sTitle))
            return false;

        if($this->_bIsApi)
            return $this->_getMenuItemAPI($aItem, ['display' => 'element'], [
                'title' => $sTitle,
                'data' => [
                    'type' => 'connections',
                    'o' => $sConnection,
                    'a' => $sAction,
                    'iid' => bx_get_logged_profile_id(),
                    'cid' => $iContentProfile,
                    'title' => $sTitle,
                    'primary' => !empty($aItem['primary']),
                ]
            ]);

        $bFirst = $this->_isCardFirstButton();
        $mixedItem = $this->getUnitMetaItemButton($this->_getCardButtonContent($sTitle, $this->_getConnectionIcon($sConnection, $sAction)), [
            'class' => $this->_getButtonClass($aItem),
            'onclick' => $this->getMenuItemConnectionJsCode($sConnection, $sAction, $iContentProfile, $aItem),
            'title' => $sTitle,
            'aria-label' => $sTitle
        ]);

        return $mixedItem !== false ? [$mixedItem, $this->_getButtonItemClass($bFirst)] : false;
    }

    protected function _getMenuItemConnectionObj($sConnection, $sAction, &$aItem)
    {
        if(!$this->_isVisibleInContext($aItem))
            return false;

        if(!isLogged() || $this->_oModule->{$this->_aConnectionToFunctionCheck[$sConnection][$sAction]}($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        return $this->_getMenuItemConnectionElement($sConnection, $aItem);
    }

    /**
     * A connection's toggle as the item: one button with the state (Follow, Following; Join, Joined) and the way
     * back in its menu. Its caller checks who may see it.
     */
    protected function _getMenuItemConnectionElement($sConnection, &$aItem, $aOptions = [])
    {
        $iContentProfile = $this->_oContentProfile->id();

        $oObject = BxDolConnection::getObjectInstance($sConnection);
        if(!$oObject)
            return false;

        $aObjectOptions = array_merge([
            'uniq_id' => genRndPwd(8, false),
            'show_do_as_button' => true,
            'show_do_label' => true
        ], $aOptions);

        if($this->_bIsApi) {
            // no element (the viewer's own profile, no action to offer): no item, as the site shows no button
            $aElement = $oObject->getElementApi($iContentProfile, false, $aObjectOptions);
            if(empty($aElement) || !is_array($aElement)) {
                return false;
            }

            return $this->_getMenuItemAPI($aItem, ['display' => 'element'], [
                'data' => array_merge($aElement, [
                    'primary' => !empty($aItem['primary']),
                ])
            ]);
        }

        // on a card a toggle is one of its two buttons, and the first one is the main one
        if($this->_bCard && !$this->_buttonsCounterCheck()) {
            return false;
        }

        $bFirst = $this->_isCardFirstButton();
        if($bFirst) {
            $aObjectOptions['show_do_as_primary'] = true;
        }

        if(!($mixedItem = $oObject->getElement($iContentProfile, false, $aObjectOptions)) || !($mixedItem = $this->getUnitMetaItemCustom($mixedItem))) {
            return false;
        }

        if($this->_bCard) {
            $this->_buttonsCounterIncrement();
        }

        return [$mixedItem, $this->_getButtonItemClass($bFirst)];
    }

    protected function _getMenuItemRecommendation($sObject, $sAction, $aItem)
    {
        if(!isLogged() || !$this->_isVisibleInContext($aItem))
            return false;

        $oRecommendation = BxDolRecommendation::getObjectInstance($sObject);
        if(!$oRecommendation)
            return false;

        /**
         * Recommendations actions' availability depends on the related connection's action 'Add'.
         */
        $sConnection = $oRecommendation->getConnection();
        if($this->_oModule->{$this->_aConnectionToFunctionCheck[$sConnection]['add']}($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $sTitle = _t($aItem['title']);
        $iContentProfile = $this->_oContentProfile->id();

        if($this->_bIsApi)
            return $this->_getMenuItemAPI($aItem, ['display' => 'element'], [
                'title' => $sTitle,
                'data' => [
                    'type' => 'recommendation',
                    'o' => $sObject,
                    'a' =>  $sAction,
                    'iid' => bx_get_logged_profile_id(),
                    'cid' => $iContentProfile,
                    'title' => $sTitle,
                    'primary' => !empty($aItem['primary']),
                ]
            ]);

        $bFirst = $this->_isCardFirstButton();
        $sIcon = $sAction == 'ignore' ? 'times' : $this->_getConnectionIcon($sConnection, $sAction);
        if ($this->suggestionRow) {
            if (!$this->_buttonsCounterCheck()) {
                return false;
            }
            $this->_buttonsCounterIncrement();
            return [$this->_oTemplate->parseHtmlByName('unit_suggestion_button.html', [
                'title' => bx_html_attribute($sTitle),
                'onclick' => bx_html_attribute($this->getMenuItemRecommendationJsCode($sObject, $sAction, $iContentProfile, $aItem)),
                'content' => $this->_getCardButtonContent($sTitle, $sIcon),
            ]), 'bx-menu-item-button' . ($sAction === 'ignore' ? ' bx-menu-item-button-dismiss' : '')];
        }

        $mixedItem = $this->getUnitMetaItemButton($this->_getCardButtonContent($sTitle, $sIcon), [
            'class' => $this->_getButtonClass($aItem),
            'onclick' => $this->getMenuItemRecommendationJsCode($sObject, $sAction, $iContentProfile, $aItem),
            'title' => $sTitle,
            'aria-label' => $sTitle
        ]);

        $sItemClass = $this->_getButtonItemClass($bFirst) . ($sAction == 'ignore' ? ' bx-menu-item-button-dismiss' : '');
        return $mixedItem !== false ? [$mixedItem, $sItemClass] : false;
    }
}

/** @} */
