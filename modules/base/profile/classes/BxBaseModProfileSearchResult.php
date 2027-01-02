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

class BxBaseModProfileSearchResult extends BxBaseModGeneralSearchResult
{      
    protected $bRecommendedView = false;
    
    public function __construct($sMode = '', $aParams = array())
    {
        parent::__construct($sMode, $aParams);

        $this->aUnitViews = [
            'unit' => 'unit_wo_cover.html', 
            'unit_wo_info' => 'unit_wo_info.html', 
            'gallery' => 'unit_with_cover.html', 
            'showcase' => 'unit_with_cover_showcase.html', 
            'showcase_wo_info' => 'unit_wo_info_showcase.html', 
            'simple' => 'unit_wo_links.html'
        ];
        if (!empty($aParams['unit_views']) && is_array($aParams['unit_views']))
            $this->aUnitViews = array_merge ($this->aUnitViews, $aParams['unit_views']);

        if (!empty($aParams['unit_view']))
            $this->sUnitViewDefault = $aParams['unit_view'];
        
        $this->sUnitTemplate = $this->aUnitViews[$this->sUnitViewDefault];
        $this->sCenterContentUnitSelector = '.bx-base-pofile-unit';
        $this->addContainerClass (array(
            'bx-base-pofile-units-wrapper', 
            'bx-base-puw-' . str_replace('_' ,  '-', $this->sUnitViewDefault),
            'bx-def-margin-sec-neg'
        ));

        if(in_array($this->sUnitTemplate, ['unit_wo_cover.html', 'unit_wo_info.html', 'unit_wo_info_showcase.html']))
            $this->removeContainerClass('bx-def-margin-sec-neg');

        if(in_array($this->sUnitTemplate, ['unit_with_cover_showcase.html', 'unit_wo_info_showcase.html'])) {
            $this->bShowcaseView = true;

            if($this->sUnitTemplate == 'unit_wo_info_showcase.html')
                $this->addContainerAttribute(array('bx-sc-group-cells' => 3));
        }

        if ($sMode == 'recommended')
            $this->bRecommendedView=true;
    }

    function getRssUnitImage (&$a, $sField)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(empty($sField) || empty($a[$sField]))
            return '';

        $sTranscoder = '';
        if(!empty($CNF['OBJECT_IMAGES_TRANSCODER_PICTURE']))
            $sTranscoder = $CNF['OBJECT_IMAGES_TRANSCODER_PICTURE'];
        else if(!empty($CNF['OBJECT_IMAGES_TRANSCODER_GALLERY']))
            $sTranscoder = $CNF['OBJECT_IMAGES_TRANSCODER_GALLERY'];
        else 
            return '';

        $oTranscoder = BxDolTranscoderImage::getObjectInstance($sTranscoder);
        if(!$oTranscoder)
            return '';

        return $oTranscoder->getFileUrl($a[$sField]);      
    }

    protected function _setAccountConfirmationConditions($aParams)
    {
        $sConfirmationType = getParam('sys_account_confirmation_type');
        $bHideUnconfirmed = getParam('sys_account_hide_unconfirmed_accounts') == 'on';
        if($sConfirmationType == BX_ACCOUNT_CONFIRMATION_NONE || !$bHideUnconfirmed) 
            return;

        $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], array(
            'account_confirmed_email' => array('value' => '', 'field' => 'email_confirmed', 'operator' => '=', 'table' => 'sys_accounts'),
            'account_confirmed_phone' => array('value' => '', 'field' => 'phone_confirmed', 'operator' => '=', 'table' => 'sys_accounts'),
            'account_confirmed_email_and_phone' => array('value' => '', 'field' => 'phone_confirmed` | `sys_accounts`.`email_confirmed', 'operator' => '=', 'table' => 'sys_accounts'),
        ));

        switch($sConfirmationType) {
            case BX_ACCOUNT_CONFIRMATION_EMAIL:
                $this->aCurrent['restriction']['account_confirmed_email']['value'] = 1;
                break;

            case BX_ACCOUNT_CONFIRMATION_PHONE:
                $this->aCurrent['restriction']['account_confirmed_phone']['value'] = 1;
                break;

            case BX_ACCOUNT_CONFIRMATION_EMAIL_PHONE:
                $this->aCurrent['restriction']['account_confirmed_email']['value'] = 1;
                $this->aCurrent['restriction']['account_confirmed_phone']['value'] = 1;
                break;
                
            case BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE:
                $this->aCurrent['restriction']['account_confirmed_email_and_phone']['value'] = 1;
                break;
        }
    }

    protected function _setConnectionsConditions ($aParams)
    {
        $oConnection = isset($aParams['object']) ? BxDolConnection::getObjectInstance($aParams['object']) : false;
        if (!$oConnection || !isset($aParams['profile']) || !(int)$aParams['profile'])
            return false;

        $sContentType = isset($aParams['type']) ? $aParams['type'] : BX_CONNECTIONS_CONTENT_TYPE_CONTENT;
        $isMutual = isset($aParams['mutual']) ? $aParams['mutual'] : false;
        $a = $oConnection->getConnectionsAsCondition ($sContentType, 'id', (int)$aParams['profile'], (int)$aParams['profile2'], $isMutual);

        $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $a['restriction']);
        $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $a['join']);

        return true;
    }
    
    protected function _setFamiliarConnectionsConditions ($aParams)
    {
        $oConnection = isset($aParams['object']) ? BxDolConnection::getObjectInstance($aParams['object']) : false;
        if (!$oConnection || !isset($aParams['profile']) || !(int)$aParams['profile'])
            return false;

        $iProfile = (int)$aParams['profile'];
        $sContentType = isset($aParams['type']) ? $aParams['type'] : BX_CONNECTIONS_CONTENT_TYPE_CONTENT;
        $isMutual = isset($aParams['mutual']) ? $aParams['mutual'] : false;

        $aIds = $oConnection->getConnectionsAsArray($sContentType, $iProfile, false, $isMutual);

        $aCondition = $oConnection->getConnectionsAsCondition ($sContentType, 'id', $aIds, false, $isMutual);

        $this->aCurrent['distinct'] = true;
        $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aCondition['join']);
        $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aCondition['restriction'], [
            'connected' => [
                'value' => array_merge([$iProfile], $aIds),
                'field' => 'id',
                'operator' => 'not in',
            ]
        ]);

        return true;
    }
    
    protected function _setConditionsForRecommended ()
    {
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions'); 
        $a = $oConnection->getConnectedContentAsSQLPartsExt ($this->aCurrent['table'], '', '');
        
        $aTmp = array(
            'recommended' => array(
            'type' => 'LEFT',
            'table' =>  $a['join']['table'],
            'mainField' => 'id` AND ' . bx_get_logged_profile_id() . ' = `' . $a['join']['table'] . '`.`initiator',
            'onField' => 'content',
            'joinFields' => array(),
            )
        );
        $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aTmp);
        
        if (isset($this->aCurrent['restriction_sql'])) 
            $this->aCurrent['restriction_sql'] .= ' AND `' . $a['join']['table'] . '`.`initiator` IS NULL AND ' . bx_get_logged_profile_id() . ' <> `sys_profiles`.`id` ' ;
        else
            $this->aCurrent['restriction_sql'] = ' AND `' . $a['join']['table'] . '`.`initiator` IS NULL AND ' . bx_get_logged_profile_id() . ' <> `sys_profiles`.`id` ' ;
    }

	protected function _setAclConditions ($aParams)
    {
        $oAcl = BxDolAcl::getInstance();
        if(!$oAcl || empty($aParams['level']))
            return false;

		if(!is_array($aParams['level']))
			$aParams['level'] = array($aParams['level']);

		$this->aCurrent['title'] = array();
		foreach($aParams['level'] as $iLevelId) {
			$aInfo = $oAcl->getMembershipInfo($iLevelId);
			if(empty($aInfo) || !is_array($aInfo))
				continue;

			$this->aCurrent['title'][] = _t($aInfo['name']);
		}

        $aCondition = $oAcl->getContentByLevelAsCondition('id', $aParams['level']);        
        $this->aCurrent['restriction_sql'] = (!empty($this->aCurrent['restriction_sql']) ? $this->aCurrent['restriction_sql'] : '') . $aCondition['restriction_sql'];
        $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aCondition['restriction']);
        $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aCondition['join']);

        return true;
    }

    protected function _setFavoriteConditions($sMode, $aParams, &$oProfileAuthor)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        $oProfileAuthor = BxDolProfile::getInstance((int)$aParams['user']);
        if(!$oProfileAuthor) 
            return false;

        $iListId = 0;
        if(isset($aParams['list_id']))
            $iListId = (int)$aParams['list_id'];

        $iProfileAuthor = $oProfileAuthor->id();
        $oFavorite = $this->oModule->getObjectFavorite();
        if(!$oFavorite->isPublic() && $iProfileAuthor != bx_get_logged_profile_id()) 
            return false;

        $aConditions = $oFavorite->getConditionsTrack($CNF['TABLE_ENTRIES'], 'id', $iProfileAuthor, $iListId);
        if(!empty($aConditions) && is_array($aConditions)) {
            if(empty($this->aCurrent['restriction']) || !is_array($this->aCurrent['restriction']))
                $this->aCurrent['restriction'] = array();
            $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aConditions['restriction']);

            if(empty($this->aCurrent['join']) || !is_array($this->aCurrent['join']))
                $this->aCurrent['join'] = array();
            $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aConditions['join']);
        }

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_VIEW_FAVORITES'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = _t($CNF['T']['txt_browse_favorites']);
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $iProfileAuthor;

        return true;
    }
	
    function getItemPerPageInShowCase ()
    {
        $iPerPageInShowCase = parent::getItemPerPageInShowCase();
        $CNF = &$this->oModule->_oConfig->CNF;
		if ($this->bRecommendedView && isset($CNF['PARAM_PER_PAGE_BROWSE_RECOMMENDED'])){
			$iPerPageInShowCase =  getParam($CNF['PARAM_PER_PAGE_BROWSE_RECOMMENDED']);
        }
        return $iPerPageInShowCase;
    }
    
    function displayResultBlock ()
    {
        $this->oModule->_oTemplate->addJs(array('modules/base/profile/js/|searchresult.js'));

        return parent::displayResultBlock();
    }

    protected function _displaySearchUnits($aData)
    {
        if (!$this->_bLiveSearch && is_array($aData) && count($aData) > 1 && !bx_is_api() && empty($this->aUnitParams['suggestion_row'])) {
            $oModule = $this->getMain();
            $sMenu = $oModule->_oConfig->CNF['OBJECT_MENU_SNIPPET_META'] ?? '';
            $oMenu = $sMenu ? BxDolMenu::getObjectInstance($sMenu, $oModule->_oTemplate) : false;
            if ($oMenu instanceof BxBaseModProfileMenuSnippetMeta) {
                return $oMenu->withCardLocations($aData, fn() => $this->displayProfileUnits($aData));
            }
        }
        return $this->displayProfileUnits($aData);
    }

    /**
     * Only the first guest request on a mobile device with a density-independent
     * gallery can use ready pictures before the browser sets its density cookie.
     * Prime storage metadata for this page. Each card still selects its own
     * permitted picture or cover, after reading its shared template variables.
     */
    private function displayProfileUnits($aData)
    {
        if ($this->_bLiveSearch || !is_array($aData) || count($aData) < 2 ||
            bx_is_api() || !bx_is_mobile() || isLogged() || !empty($this->aUnitParams['suggestion_row']))
            return parent::_displaySearchUnits($aData);

        $oModule = $this->getMain();
        if (!$oModule->_oTemplate->usesCardImages($this->aUnitParams['template_name'] ?? $this->sUnitTemplate))
            return parent::_displaySearchUnits($aData);

        $aConfig = $oModule->_oConfig->CNF;
        $sGallery = $aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY'] ?? '';
        $oGallery = $sGallery ? BxDolTranscoderImage::getObjectInstance($sGallery) : false;
        if (!($oGallery instanceof BxDolTranscoderImage) || !$oGallery->isDevicePixelRatioUnknown() || !$oGallery->isMobileResizeLimited())
            return parent::_displaySearchUnits($aData);

        $aIds = [];
        foreach (['FIELD_PICTURE', 'FIELD_COVER'] as $sField)
            if (!empty($aConfig[$sField]))
                foreach (array_column($aData, $aConfig[$sField]) as $iFile)
                    if ((int)$iFile > 0)
                        $aIds[(int)$iFile] = true;

        if (!$aIds || empty($aConfig['OBJECT_STORAGE']) || !($oStorage = BxDolStorage::getObjectInstance($aConfig['OBJECT_STORAGE'])))
            return parent::_displaySearchUnits($aData);

        $aIds = array_keys($aIds);
        $iHandlers = BxDolTranscoderQuery::openHandlersScope();
        $iFiles = BxDolStorageQuery::openFileRowsScope();
        try {
            $oStorage->primeFileRows($aIds);
            BxDolTranscoder::primeFiles([$sGallery], $aIds);
            $this->aUnitParams['card_images_primed'] = true;
            return parent::_displaySearchUnits($aData);
        } finally {
            unset($this->aUnitParams['card_images_primed']);
            BxDolStorageQuery::closeFileRowsScope($iFiles);
            BxDolTranscoderQuery::closeHandlersScope($iHandlers);
        }
    }

    public function decodeDataAPI($a, $sMethod = 'getDataAPI')
    {
        if (is_array($a) && !empty($a) && !empty($this->oModule)) {
            $aCnf = &$this->oModule->_oConfig->CNF;
            $sFieldId = $aCnf['FIELD_ID'] ?? 'id';
            $aContentIds = [];
            foreach ($a as $aRow) {
                if (is_array($aRow) && !empty($aRow[$sFieldId])) {
                    $aContentIds[] = (int)$aRow[$sFieldId];
                }
            }
            if ($aContentIds) {
                $oProfileQuery = BxDolProfileQuery::getInstance();
                $aProfileMap = $oProfileQuery->primeByContentAndType($aContentIds, $this->oModule->getName());
                if ($aProfileMap) {
                    $oProfileQuery->isOnlineBatch(array_values($aProfileMap));
                }
            }
        }

        return parent::decodeDataAPI($a, $sMethod);
    }
}

/** @} */
