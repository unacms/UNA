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

/**
 * Profile create/edit/delete pages.
 */
class BxBaseModProfilePageEntry extends BxBaseModGeneralPageEntry
{
    protected $_sCanonicalUrl;
    protected $_aProfileInfo;
    protected $_oProfile;

    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        // get profile info
        $iProfileId = bx_process_input(bx_get('profile_id'), BX_DATA_INT);
        $iContentId = 0;
        if ('mine' == bx_get('id')) {
            $o = BxDolProfile::getInstance();
            if ($o && $o->getModule() === $this->MODULE && $iContentId = $o->getContentId())
                $_GET['id'] = $_REQUEST['id'] = $iContentId;
        } else {
            $iContentId = bx_process_input(bx_get('id'), BX_DATA_INT);
        }

        if ($iProfileId) {
            $this->_sCanonicalUrl = 'page.php?i=' . $this->_aObject['uri'] . '&profile_id=' . $iProfileId;
            $this->_oProfile = BxDolProfile::getInstance($iProfileId);
        }

        if (!$this->_oProfile && $iContentId)
            $this->_oProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->MODULE);

        if ($this->_oProfile) {
            $this->_aProfileInfo = $this->_oProfile->getInfo();
            $this->_aContentInfo = $this->_oModule->_oDb->getContentInfoById($this->_aProfileInfo['content_id']);
        }

        if (!$this->_oProfile && !defined('BX_DOL_STUDIO_BUILDER_PAGE') && bx_get('id') === false && bx_get('profile_id') === false) {
            $sTarget = self::ownProfileTarget($this->MODULE, $this->_aObject['uri'], $CNF);
            if ($sTarget) {
                $this->setForceRedirect(bx_absolute_url(BxDolPermalinks::getInstance()->permalink($sTarget)));
                return;
            }
        }

        if (!$this->_isAvailablePage($this->_aObject) || !$this->_oProfile) {
            $this->setPageCover(false);
            return;
        }

        $bLoggedOwner = $this->_oProfile->id() == bx_get_logged_profile_id();
        $bLoggedModerator = $this->_oModule->checkAllowedEditAnyEntry() === CHECK_ACTION_RESULT_ALLOWED;
        if(!$this->_oProfile->isActive() && !$bLoggedOwner && !$bLoggedModerator) {
            $this->setPageCover(false);
            return;
        }

        // select view profile submenu
        $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        if($oMenuSubmenu)
            $oMenuSubmenu->setObjectSubmenu($CNF['OBJECT_MENU_SUBMENU_VIEW_ENTRY'], array (
                'title' => $this->_oProfile->getDisplayName(),
                'link' => $this->_oProfile->getUrl(),
                'icon' => $CNF['ICON'],
            ));

        // select view profile manage menu
        if(($oMenuManage = BxDolMenu::getObjectInstance('sys_site_manage')) !== false) {
            if(!empty($CNF['FIELD_ID']) && !empty($this->_aContentInfo) && is_array($this->_aContentInfo))
                $oMenuManage->setContentId($this->_aContentInfo[$CNF['FIELD_ID']]);

            $aObjectManage = [];
            if(!empty($CNF['OBJECT_MENU_MANAGE_VIEW_ENTRY']))
                $aObjectManage = [$CNF['OBJECT_MENU_MANAGE_VIEW_ENTRY']];
            else if(!empty($CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY_MORE']))
                $aObjectManage = [$CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY_MORE'], true];

            call_user_func_array([$oMenuManage, 'setObjectManage'], $aObjectManage);
        }

        // add replaceable markers
        $this->addMarkers($this->_aContentInfo);
        $this->addMarkers($this->_aProfileInfo); // every content field can be used as marker
        $this->addMarkers(array('profile_id' => $this->_oProfile->id())); // profile id field
        $this->addMarkers(array('display_name' => $this->_oProfile->getDisplayName())); // profile display name
        $this->addMarkers(array('profile_link' => $this->_oProfile->getUrl())); // profile link

        if(($oInformer = BxDolInformer::getInstance($this->_oTemplate))) {
            $aInformers = [];

            // display message to profile author if profile isn't active
            if ($bLoggedOwner && !empty($CNF['INFORMERS']['status'])) {
                $sStatus = $this->_aContentInfo['profile_status'];

                $aInformer = $CNF['INFORMERS']['status'];
                if (isset($aInformer['map'][$sStatus]))
                    $aInformers[] = array ('name' => $aInformer['name'], 'msg' => _t($aInformer['map'][$sStatus]), 'type' => BX_INFORMER_ALERT);
            }

            // display message to moderator/administrator if profile isn't active
            if (!$bLoggedOwner && $bLoggedModerator && !empty($CNF['INFORMERS']['status_moderation'])) {
                $sStatus = $this->_aContentInfo['profile_status'];
                $sManageUrl = '#';
                if(!empty($CNF['FIELD_TITLE']) && !empty($CNF['URL_MANAGE_ADMINISTRATION']))
                    $sManageUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($CNF['URL_MANAGE_ADMINISTRATION'], array('filter' => urlencode($this->_aContentInfo[$CNF['FIELD_TITLE']]))));

                $aInformer = $CNF['INFORMERS']['status_moderation'];
                if (isset($aInformer['map'][$sStatus]))
                    $aInformers[] = array ('name' => $aInformer['name'], 'msg' => _t($aInformer['map'][$sStatus], $sManageUrl), 'type' => BX_INFORMER_ALERT);
            }

            // add informers
            if ($aInformers)
                foreach ($aInformers as $a)
                    $oInformer->add($a['name'], $this->_replaceMarkers($a['msg']), $a['type']);

            if($bLoggedOwner || $bLoggedModerator)
                $this->_oProfile->getAccountObject()->addInformerDeletionScheduled($oInformer);
        }

        // display message if it is possible to switch to this profile
        if ($this->_oModule->serviceActAsProfile()) {
            $oProfile = $this->_aContentInfo ? BxDolProfile::getInstanceByContentAndType($this->_aContentInfo['id'], $this->MODULE) : false;
            if ($oProfile)
                $oProfile->checkSwitchToProfile($this->_oTemplate);
        }

        // set cover
        $this->_oModule->_oTemplate->setCover($this, $this->_aContentInfo);
    }

    /** A bare profile route needs an owner. Keep explicit, operator-provided destinations. */
    protected static function hasStudioPreviewTarget($aPage)
    {
        $sUrl = $aPage['url'] ?? '';
        if (!str_starts_with($sUrl, 'page.php?')) {
            return parent::hasStudioPreviewTarget($aPage);
        }

        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
        if (!empty($aQuery['id']) || !empty($aQuery['profile_id'])) {
            return true;
        }

        $sModule = $aPage['module'];
        return ($aQuery['i'] ?? '') === $aPage['uri']
            && BxDolModuleQuery::getInstance()->isEnabledByName($sModule)
            && self::ownProfileTarget($sModule, $aPage['uri'], BxDolModule::getInstance($sModule)->_oConfig->CNF) !== '';
    }

    private static function ownProfileTarget($sModule, $sUri, $aConfig)
    {
        $oProfile = isLogged() ? BxDolProfile::getInstance() : false;
        if (!$oProfile || $oProfile->getModule() !== $sModule) {
            return '';
        }

        $sUrl = 'page.php?i=' . $sUri;
        if ($sUri === ($aConfig['URI_VIEW_ENTRY'] ?? null)) {
            return $sUrl . '&id=' . $oProfile->getContentId();
        }

        $bConnections = $sUri === ($aConfig['URI_VIEW_FRIENDS'] ?? null) || $sUri === ($aConfig['URI_VIEW_RELATIONS'] ?? null);
        return $bConnections ? $sUrl . '&profile_id=' . $oProfile->id() : '';
    }

    /**
     * A profile's pages show the profile's cover, its name as the title.
     */
    public static function getOwnerCoverMode()
    {
        return BX_PAGE_OWNER_COVER_ALWAYS;
    }

    public function getCode ()
    {
        $this->_oTemplate->addCss('main.css');

        $sResult = parent::getCode();
        if($this->_sCanonicalUrl)
            BxDolTemplate::getInstance()->setPageUrl($this->_sCanonicalUrl);

        return $sResult;
    }

    protected function _getPageMetaType()
    {
        return 'profile';
    }

    /**
     * The cover, else the picture as a small square one, when their own privacy lets the viewer see them:
     * a closed (friends only) profile shows them too, @see BxBaseModProfileModule::checkAllowedViewCoverImage
     */
    protected function _getPageMetaImage()
    {
        if(!$this->_aContentInfo || $this->_isAvailablePage($this->_aObject) !== true)
            return '';

        if($this->_oModule->checkAllowedViewCoverImage($this->_aContentInfo) === CHECK_ACTION_RESULT_ALLOWED && ($sUrl = $this->_getMetaImage($this->_oModule->getEntryImageData($this->_aContentInfo, 'FIELD_COVER'))))
            return $sUrl;

        if($this->_oModule->checkAllowedViewProfileImage($this->_aContentInfo) === CHECK_ACTION_RESULT_ALLOWED && ($sUrl = $this->_getMetaImage($this->_oModule->getEntryImageData($this->_aContentInfo, 'FIELD_PICTURE'), false)))
            return $sUrl;

        return $this->getMetaImageDefault();
    }

    public function getPageAPI ($aBlocks = [])
    {
        // A privacy denial may substitute the closed page during rendering.
        $aRequestedPage = $this->_aObject;
        $aPage = parent::getPageAPI($aBlocks);

        // A locked page stays a generic 403. Never send the profile or its moderation status.
        if (($aPage['page_status'] ?? 0) === 404 && !isLogged() && $this->_oProfile && !$this->_oProfile->isActive()
            && defined('BX_DOL_PG_ALL') && (string)($this->_aContentInfo['allow_view_to'] ?? '') === BX_DOL_PG_ALL
            && BxDolPage::_isVisiblePage($aRequestedPage) === true
            && $this->_oModule->checkAllowedView($this->_aContentInfo) === CHECK_ACTION_RESULT_ALLOWED)
            $aPage['guest_not_found'] = $this->_getProfileUnavailableMessage();

        return $aPage;
    }

    protected function _getProfileUnavailableMessage()
    {
        return [
            'title' => _t('_sys_txt_profile_not_available_title'),
            'text' => _t('_sys_txt_profile_not_available_text'),
        ];
    }

    /**
     * A profile that exists but isn't active (waiting for review, suspended, or its account unconfirmed) says so,
     * where a page that doesn't exist says "Page not found".
     */
    protected function _getPageNotFoundMsg ($mixedMsg = false)
    {
        if(!$this->_oProfile || bx_is_api())
            return parent::_getPageNotFoundMsg($mixedMsg);

        $aMessage = $this->_getProfileUnavailableMessage();
        $this->_oTemplate->displayPageNotFound([
            'title' => $aMessage['title'],
            'content' => $aMessage['text'],
            'state' => ['icon' => 'user-x', 'title' => '', 'text' => $aMessage['text']],
        ]);
        exit;
    }

    protected function _isAvailablePage($a)
    {
        // check if profile is active
        if(!$this->_oProfile || (!$this->_oProfile->isActive() && $this->_oProfile->id() != bx_get_logged_profile_id() && $this->_oModule->checkAllowedEditAnyEntry() !== CHECK_ACTION_RESULT_ALLOWED))
            return false;

        return parent::_isAvailablePage($a);
    }

    protected function _isVisiblePage ($a)
    {
        if (!$this->_aContentInfo)
            return false;

        $CNF = &$this->_oModule->_oConfig->CNF;

        bx_import('BxDolPrivacy');

        if(($mixedAllowView = $this->_oModule->checkAllowedView($this->_aContentInfo)) !== CHECK_ACTION_RESULT_ALLOWED) {
            /*
             * If visible by privacy, replace current page with different set of blocks.
             */
            if(!in_array($this->_aContentInfo['allow_view_to'], [BX_DOL_PG_HIDDEN, BX_DOL_PG_MEONLY])) {
                $aObject = BxDolPageQuery::getPageObject($CNF['OBJECT_PAGE_VIEW_ENTRY_CLOSED']);
                $this->_sObject = $aObject['object'];
                $this->_aObject = $aObject;
                $this->_oQuery = new BxDolPageQuery($this->_aObject);
            }
            else 
                return $mixedAllowView;
        }

        if(!BxDolPage::_isVisiblePage($a))
            return false;
        
        $this->_oModule->checkAllowedView($this->_aContentInfo, true);
        
        return true;
    }
}

/** @} */
