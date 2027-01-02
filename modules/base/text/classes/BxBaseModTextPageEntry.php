<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseText Base classes for text modules
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry create/edit pages
 */
class BxBaseModTextPageEntry extends BxBaseModGeneralPageEntry
{
    protected $_bLoggedOwner;
    protected $_bLoggedModerator;
    protected $_bLoggedContextModerator;

    private bool $bWarningAccepted = false;

    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        if(($iContentId = bx_get('id')) !== false)
            $this->setContentId(bx_process_input($iContentId, BX_DATA_INT));

        $sTitle = $sUrl = $sIcon = "";
        // Inactive entries must not disclose their title even when checkAllowedView permits access.
        if ($this->canDescribeEntry()) {
            [$sTitle, $sUrl] = $this->addEntryMarkers();
            $sIcon = $CNF['ICON'];
        } else {
            $this->addMarkers(['title' => '', 'entry_link' => '']);
        }

        // select view entry submenu
        $this->_setSubmenu(array(
            'title' => $sTitle,
            'link' => $sUrl,
            'icon' => $sIcon
        ));

        $aInformers = array ();
        $oInformer = BxDolInformer::getInstance($this->_oTemplate);
        if($oInformer && ($this->_bLoggedOwner || $this->_bLoggedModerator || $this->_bLoggedContextModerator)) {
            $iNow = time();
            $bFieldPublished = isset($CNF['FIELD_PUBLISHED']);
            $sStatus = isset($CNF['FIELD_STATUS']) && isset($this->_aContentInfo[$CNF['FIELD_STATUS']]) ? $this->_aContentInfo[$CNF['FIELD_STATUS']] : '';
            $sStatusAdmin = isset($CNF['FIELD_STATUS_ADMIN']) && isset($this->_aContentInfo[$CNF['FIELD_STATUS_ADMIN']]) ? $this->_aContentInfo[$CNF['FIELD_STATUS_ADMIN']] : '';

            //--- Display 'approving' informer.
            if(!empty($sStatusAdmin) && $sStatusAdmin != BX_BASE_MOD_GENERAL_STATUS_ACTIVE) {
                if(!empty($CNF['INFORMERS']['approving']) && isset($CNF['INFORMERS']['approving']['map'][$sStatusAdmin])) {
                    $aInformer = $CNF['INFORMERS']['approving'];
                    $aInformers[] = array ('name' => $aInformer['name'], 'msg' => _t($aInformer['map'][$sStatusAdmin]['msg']), 'type' => $aInformer['map'][$sStatusAdmin]['type']);
                }
            }

            //--- Display 'processing' informer if an item was already published but awaiting/failed to be processed.
            if(!$bFieldPublished || (isset($this->_aContentInfo[$CNF['FIELD_PUBLISHED']]) && $this->_aContentInfo[$CNF['FIELD_PUBLISHED']] <= $iNow)) {
                if(!empty($CNF['INFORMERS']['processing']) && isset($CNF['INFORMERS']['processing']['map'][$sStatus])) {
                    $aInformer = $CNF['INFORMERS']['processing'];
                    $aInformers[] = array ('name' => $aInformer['name'], 'msg' => _t($aInformer['map'][$sStatus]['msg']), 'type' => $aInformer['map'][$sStatus]['type']);
                }
            }
            //--- Display 'scheduled' informer if an item wasn't published yet.
            else if($bFieldPublished) {
                if(!empty($CNF['INFORMERS']['scheduled']) && isset($CNF['INFORMERS']['scheduled']['map'][$sStatus])) {
                    $this->addMarkers(array(
                        'date_publish_uf' => bx_time_js((int)$this->_aContentInfo[$CNF['FIELD_PUBLISHED']], BX_FORMAT_DATE, true)
                    ));

                    $aInformer = $CNF['INFORMERS']['scheduled'];
                    $aInformers[] = array ('name' => $aInformer['name'], 'msg' => _t($aInformer['map'][$sStatus]['msg']), 'type' => $aInformer['map'][$sStatus]['type']);
                }
            }

            // add informers
            if($aInformers)
                foreach($aInformers as $aInformer)
                    $oInformer->add($aInformer['name'], $this->_replaceMarkers($aInformer['msg']), $aInformer['type']);
        }
    }

    public function setContentId($iId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iProfileId = bx_get_logged_profile_id();

        $this->_aContentInfo = $this->_oModule->_oDb->getContentInfoById($iId);

        $this->_bLoggedOwner = isset($this->_aContentInfo[$CNF['FIELD_AUTHOR']]) && $this->_aContentInfo[$CNF['FIELD_AUTHOR']] == $iProfileId;
        $this->_bLoggedModerator = $this->_oModule->checkAllowedEditAnyEntry() === CHECK_ACTION_RESULT_ALLOWED;
        $this->_bLoggedContextModerator = false;
        if($this->_aContentInfo && !empty($CNF['FIELD_ALLOW_VIEW_TO']) && (int)$this->_aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']] < 0) {
            $iContextProfileId = abs((int)$this->_aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']]);
            if(($oContextProfile = BxDolProfile::getInstance($iContextProfileId)) !== false) {
                $aAdmins = bx_srv($oContextProfile->getModule(), 'get_admins_to_manage_content', [$iContextProfileId]);
                if(!empty($aAdmins) && in_array($iProfileId, $aAdmins))
                    $this->_bLoggedContextModerator = true;
            }
        }
    }

    private function canDescribeEntry()
    {
        return $this->_aContentInfo && !$this->_oModule->_oConfig->hasContentWarning($this->_aContentInfo)
            && $this->_oModule->isEntryActive($this->_aContentInfo)
            && $this->_oModule->checkAllowedView($this->_aContentInfo) === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function addEntryMarkers()
    {
        $sTitle = $this->_oModule->_oTemplate->getTitleAuto($this->_aContentInfo);
        $sUrl = $this->_oModule->_oConfig->getViewEntryUrl($this->_aContentInfo);
        $this->addMarkers($this->_aContentInfo);
        $this->addMarkers(['title' => $sTitle, 'entry_link' => $sUrl]);
        return [$sTitle, $sUrl];
    }

    private function renderConfirmedEntry()
    {
        $aMarkers = $this->_aMarkers;
        try {
            $this->addEntryMarkers();
            $this->bWarningAccepted = true;
            return parent::getCode();
        } finally {
            // Page objects can be reused by another block in the same request.
            $this->_aMarkers = $aMarkers;
            $this->bWarningAccepted = false;
        }
    }

    public function getCode ()
    {
        // Let the normal dynamic block handler deny an unconfirmed request without issuing a key.
        $bDynamicBlock = bx_get('dynamic') && (int)bx_get('pageBlock');
        if (!$bDynamicBlock && $this->needsWarning() && $this->_isAvailablePage($this->_aObject) === true) {
            $mixedVisible = $this->checkEntryVisibility($this->_aObject);
            if ($mixedVisible !== true) {
                BxDolTemplate::getInstance()->resetPageMeta();
                $this->_getPageAccessDeniedMsg($mixedVisible);
                return '';
            }

            header('Cache-Control: private, no-store');
            if (!$this->acceptWarning()) {
                return $this->getWarningPage();
            }
            $mixedResult = $this->renderConfirmedEntry();
        } else {
            $mixedResult = parent::getCode();
        }

        /*
         * Hide actions menu from View Page cover because 
         * cover area should be decorative in Text Based modules.
         */
        $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        if($oMenuSubmenu)
            $oMenuSubmenu->setObjectActionsMenu(false);

        return $mixedResult;
    }

    // Edit and delete pages share the entry metadata even when the form is unavailable.
    protected function _isMetaAllowed()
    {
        return !$this->_oModule->_oConfig->hasContentWarning($this->_aContentInfo) && parent::_isMetaAllowed();
    }

    private function needsWarning()
    {
        $oConfig = $this->_oModule->_oConfig;
        return $oConfig->hasContentWarning($this->_aContentInfo)
            && in_array($this->_sObject, $oConfig->CNF['CONTENT_WARNING_PAGES'] ?? [], true);
    }

    protected function _isVisiblePage($a)
    {
        if ($this->needsWarning() && !$this->bWarningAccepted) {
            return false;
        }

        return parent::_isVisiblePage($a);
    }

    private function warningSalt()
    {
        $sField = $this->_oModule->_oConfig->CNF['FIELD_ID'];
        return 'warning:' . BxDolSession::getInstance()->getId() . ':' . $this->MODULE . ':' . (int)$this->_aContentInfo[$sField];
    }

    private function acceptWarning()
    {
        $sKey = $_POST['view_sensitive'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($sKey) || $sKey === '' || bx_get('dynamic')) {
            return false;
        }

        $oKeys = BxDolKey::getInstance();
        if (!$oKeys->isKeyExists($sKey, $this->warningSalt())) {
            return false;
        }

        return (int)$oKeys->removeKey($sKey) === 1;
    }

    private function getWarningPage()
    {
        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->resetPageMeta();
        $oTemplate->setPageHeader(_t('_sys_content_warning'));

        return $this->_oModule->_oTemplate->parseHtmlByName('entry_warning.html', [
            'key' => BxDolKey::getInstance()->getNewKey(false, (int)getParam('sys_security_form_token_lifetime'), $this->warningSalt()),
            'home' => bx_html_attribute(BX_DOL_URL_ROOT),
        ]);
    }

    protected function _isAvailablePage($a)
    {
        if(!$this->_aContentInfo || !$this->_oModule->isEntryActive($this->_aContentInfo))
            return false;
        
        return parent::_isAvailablePage($a);
    }

    protected function _setSubmenu($aParams)
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

        $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        if(!$oMenuSubmenu)
            return false;

        $oMenuSubmenu->setObjectSubmenu(isset($this->_aObject['submenu']) && $this->_aObject['submenu'] ? $this->_aObject['submenu'] : $CNF['OBJECT_MENU_SUBMENU_VIEW_ENTRY'], array_merge(array(
            'title' => '',
            'link' => '',
            'icon' => '',
        ), $aParams));

        return true;
    }

    protected function _getBlockService ($aBlock)
    {
        $a = parent::_getBlockService ($aBlock);
        $sTest = '_view_entry_comments';
        if (false !== strpos($aBlock['content'], 'entity_comments') && substr_compare($this->_sObject, $sTest, strlen($this->_sObject) - strlen($sTest), strlen($sTest)) === 0)
            unset($a['title']);            
        return $a;
    }

    protected function _getImageForPageCover ()
    {
        return false;
    }

    protected function _getThumbForMetaObject ()
    {
        // An entry without a cover shows its first attached photo in link previews.
        if(($mixedResult = parent::_getThumbForMetaObject()) === false)
            $mixedResult = $this->_oModule->getEntryAttachedImageData($this->_aContentInfo);

        return $mixedResult;
    }
}

/** @} */
