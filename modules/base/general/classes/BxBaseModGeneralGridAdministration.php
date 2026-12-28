<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGeneral Base classes for modules
 * @ingroup     UnaModules
 * @{
 */

define('BX_DOL_MANAGE_TOOLS_ADMINISTRATION', 'administration');
define('BX_DOL_MANAGE_TOOLS_COMMON', 'common');

class BxBaseModGeneralGridAdministration extends BxBaseModGeneralGrid
{
    protected $_sManageType;
    protected $_sParamsDivider;

    protected $_sStatusField;
    protected $_aStatusValues;
    
    protected $_bDeleteWithBgJobs; 
    protected $_iMaxVisibleRowActions = 2;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_aQueryReset = array($this->_aOptions['filter_get'], $this->_aOptions['paginate_get_start'], $this->_aOptions['paginate_get_per_page']);
        
        $this->_sManageType = BX_DOL_MANAGE_TOOLS_ADMINISTRATION;
        $this->_sParamsDivider = '#-#';

        $this->_aStatusValues = array('active');

        $this->_sDefaultSortingOrder = 'DESC';
        
        $this->_bDeleteWithBgJobs = false;
    }

    public function performActionDelete($aParams = array())
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iAffected = 0;
        $aResult = [];

        $aIds = bx_get('ids');
        if(!$aIds || !is_array($aIds))
            return echoJson($aResult);

        $aIdsAffected = array ();
        foreach($aIds as $iId) {
            $aContentInfo = $this->_getContentInfo($iId);
            if($this->_oModule->checkAllowedDelete($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
                continue;

            if(!$this->_doDelete($iId, $aParams))
                continue;

            if(!$this->_onDelete($iId, $aParams))
                continue;

            $this->_oModule->checkAllowedDelete($aContentInfo, true);

            $aIdsAffected[] = $iId;
            $iAffected++;
        }

        if($iAffected) {
            if(!$this->_bIsApi) 
                $aResult = !$this->_bDeleteWithBgJobs ? ['grid' => $this->getCode(false), 'blink' => $aIdsAffected] : ['toast' => _t($CNF['T']['grid_action_msg_delete_scheduled'])];
            else 
                $aResult = [];
        }
        else
            $aResult = ['msg' => _t($CNF['T']['grid_action_err_delete'])];

        return $this->_bIsApi ? $aResult : echoJson($aResult);
    }
    
    public function performActionReorder()
    {
        $aOrder = bx_get($this->_sObject . '_row');
        if (is_array($aOrder)) {
            foreach ($aOrder as $mixedId) {
                $aContentInfo = $this->_getContentInfo($mixedId);
                if ($this->_oModule->checkAllowedEdit($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
                    return $this->_getActionResult(['msg' => _t('_sys_txt_access_denied')]);
            }
        }

        return parent::performActionReorder();
    }

    public function performActionClearReports($aParams = array())
    {
        if (!isAdmin() && !BxDolAcl::getInstance()->isMemberLevelInSet(array(MEMBERSHIP_ID_MODERATOR, MEMBERSHIP_ID_ADMINISTRATOR))) {
            $aResult = array('msg' => _t('_sys_txt_access_denied'));
            return $this->_bIsApi ? $aResult : echoJson($aResult);
        }

    	$CNF = &$this->_oModule->_oConfig->CNF;

        $iAffected = 0;
        $aIds = bx_get('ids');
        if(!$aIds || !is_array($aIds)) {
            echoJson(array());
            exit;
        }

        $aIdsAffected = array ();
        foreach($aIds as $iId) {
            if (isset($CNF['OBJECT_REPORTS'])){
                $oReport = BxDolReport::getObjectInstance($CNF['OBJECT_REPORTS'], $iId);
                $oReport->actionClearReport();
                $aIdsAffected[] = $iId;
                $iAffected++;
            }
        }

        echoJson($iAffected ? array('grid' => $this->getCode(false), 'blink' => $aIdsAffected) : array('msg' => _t($CNF['T']['grid_action_err_clear_reports'])));
    }

    protected function _getActionAuditContent($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
        if (!getParam('sys_audit_enable') || getParam('sys_audit_acl_levels') == '')
            return;
        
        $iProfileId = bx_get_logged_profile_id();
        if (!BxDolAcl::getInstance()->isMemberLevelInSet(explode(',', getParam('sys_audit_acl_levels')), $iProfileId))
            return;
    	
    	$CNF = &$this->_oModule->_oConfig->CNF;
        $sUrl = BX_DOL_URL_ROOT . 'page/audit-administration?module=' . $this->_oModule->getName() . '&content_id=' . $aRow[$CNF['FIELD_ID']];

    	$a['attr'] = array_merge($a['attr'], array(
    		"onclick" => "window.open('" . $sUrl . "','_audit');"
    	));

    	return $this->_getActionDefault ($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }

    protected function _getActionDelete($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
        if($this->_sManageType == BX_DOL_MANAGE_TOOLS_ADMINISTRATION && !$this->_oModule->_isAdministrator())
            return '';

        $CNF = &$this->_oModule->_oConfig->CNF;
        if(isset($CNF['FIELD_ID']) && isset($aRow[$CNF['FIELD_ID']])){
            $aContentInfo = $this->_getContentInfo($aRow[$CNF['FIELD_ID']]);
            if($this->_oModule->checkAllowedDelete($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
                return '';
        }

    	return parent::_getActionDelete($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }

    protected function _getActionSettings($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
    	$sJsObject = $this->_oModule->_oConfig->getJsObject('manage_tools');
    	$sMenuName = $this->_oModule->_oConfig->CNF['OBJECT_MENU_MANAGE_TOOLS'];

    	$oMenu = BxDolMenu::getObjectInstance($sMenuName);
    	$oMenu->setContentId($aRow['id']);

    	$sMenu = $oMenu->getCode();
    	if(empty($sMenu))
    		return '';

    	if (empty($a['icon']) || in_array($a['icon'], ['settings', 'cogs', 'cog']))
            $a['icon'] = 'ellipsis';

    	$a['attr'] = array_merge($a['attr'], array(
    		"bx-popup-id" => $sMenuName . "-" . $aRow['id'],
    		"onclick" => "$(this).off('click'); " . $sJsObject . ".onClickSettings('" . $sMenuName . "', this);"
    	));

    	return $this->_getActionDefault($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }

    /**
     * Cap visible inline single-row action buttons to $_iMaxVisibleRowActions (default 2)
     * and fold extra actions into a canonical MenuRow overflow popup triggered by `…`.
     */
    protected function _getActions($sType, $sActionData = false, $isSmall = false, $isDisabled = false, $isPermanentState = false, $aRow = array())
    {
        if ($this->_bIsApi || $this->_bAgRows || $sType !== 'single' || $this->_iMaxVisibleRowActions <= 0)
            return parent::_getActions($sType, $sActionData, $isSmall, $isDisabled, $isPermanentState, $aRow);

        $sActionsType = 'actions_' . $sType;
        if (empty($this->_aOptions[$sActionsType]) || !is_array($this->_aOptions[$sActionsType]))
            return '';

        $aPrepared = [];
        foreach ($this->_aOptions[$sActionsType] as $sKey => $a) {
            if (!$a['active'] || (!$a['title'] && !$a['icon']))
                continue;

            $sFunc = '_getAction' . $this->_genMethodName($sKey);
            if (!method_exists($this, $sFunc))
                $sFunc = empty($a) ? '_getActionDivider' : '_getActionDefault';

            if (!isset($a['attr']['bx_grid_action'])) {
                $a['attr']['bx_grid_action_' . $sType] = $sKey;
                if (!empty($sActionData))
                    $a['attr']['bx_grid_action_data'] = $sActionData;
                if (isset($a['confirm']))
                    $a['attr']['bx_grid_action_confirm'] = $a['confirm'] ? 1 : 0;
                $a['attr']['bx_grid_action_reset_paginate'] = bx_mb_strpos($sKey, 'delete') === false ? 0 : 1;
            }

            if ($isPermanentState && !isset($a['attr']['bx_grid_permanent_state']))
                $a['attr']['bx_grid_permanent_state'] = 1;

            $sHtml = (string)$this->$sFunc($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
            if ($sHtml === '')
                continue;

            $aPrepared[] = [
                'key' => $sKey,
                'func' => $sFunc,
                'action' => $a,
                'html' => $sHtml,
            ];
        }

        $iCount = count($aPrepared);
        if ($iCount <= $this->_iMaxVisibleRowActions)
            return implode('', array_column($aPrepared, 'html'));

        // If there are exactly max+1 actions and the final one is already the `settings` popup trigger (`…`),
        // render it directly rather than wrapping one `…` trigger inside another.
        if ($iCount === $this->_iMaxVisibleRowActions + 1 && $aPrepared[$iCount - 1]['key'] === 'settings')
            return implode('', array_column($aPrepared, 'html'));

        $aVisible = array_slice($aPrepared, 0, $this->_iMaxVisibleRowActions);
        $aOverflow = array_slice($aPrepared, $this->_iMaxVisibleRowActions);

        $sOverflowItems = '';
        foreach ($aOverflow as $aItem) {
            $aOverflowAction = $aItem['action'];
            $aOverflowAction['overflow_menu'] = true;
            $aOverflowAction['icon_only'] = 0;
            $sFunc = $aItem['func'];
            $sOverflowItems .= (string)$this->$sFunc($sType, $aItem['key'], $aOverflowAction, $isSmall, $isDisabled, $aRow);
        }

        static $iOverflowSeq = 0;
        $sRowId = is_scalar($sActionData) && $sActionData !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '', (string)$sActionData) : 'row';
        $sPopupId = 'bx-grid-overflow-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$this->_sObject) . '-' . $sRowId . '-' . (++$iOverflowSeq);

        $sMenuHtml = $this->_oTemplate->parseHtmlByName('grid_actions_overflow_menu.html', [
            'items' => $sOverflowItems,
        ]);
        $sMorePopup = $this->_oFunctions->popupBox($sPopupId, '', $sMenuHtml, true);
        $sOverflowHtml = $this->_oTemplate->parseHtmlByName('grid_actions_overflow.html', [
            'popup_id' => $sPopupId,
            'more_title' => bx_html_attribute(_t('_sys_grid_lbl_actions')),
            'more_popup' => $sMorePopup,
        ]);

        return implode('', array_column($aVisible, 'html')) . $sOverflowHtml;
    }

    protected function _getFilterControlsAPI($aFilters = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!empty($aFilters) && is_array($aFilters))
            foreach($aFilters as $sName => &$aValues) {
                $aValues[] = ['value' => '', 'title' => _t($CNF['T']['filter_item_select_one_' . $sName])];

                $aFilterValues = $this->{'_a' . ucfirst($sName) . 'Values'};
                if(empty($aFilterValues) || !is_array($aFilterValues))
                    continue;

                foreach($aFilterValues as $sKey => $sValue) 
                    $aValues[] = ['value' => $sKey, 'title' => _t($sValue)];
            }

        return parent::_getFilterControlsAPI($aFilters);
    }

    protected function _getFilterOnChange()
    {
        return $this->_oModule->_oConfig->getJsObject('manage_tools') . '.onChangeFilter(this)';
    }

    protected function _getContentInfo($iId)
    {
    	return $this->_oModule->_oDb->getContentInfoById($iId);
    }
    
    protected function _getProfileObject($iId)
    {
        return BxDolProfile::getInstanceMagic($iId);
    }

    protected function _getManageAccountUrl($sFilter = '')
    {
    	$sModuleAccounts = 'bx_accounts';
    	if(!BxDolModuleQuery::getInstance()->isEnabledByName($sModuleAccounts))
            return '';

        $sTypeUpc = strtoupper($this->_sManageType);
        $oModuleAccounts = BxDolModule::getInstance($sModuleAccounts);
        if(!$oModuleAccounts || empty($oModuleAccounts->_oConfig->CNF['URL_MANAGE_' . $sTypeUpc]))
            return '';

        $sLink = $oModuleAccounts->_oConfig->CNF['URL_MANAGE_' . $sTypeUpc];
        $sLink = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($sLink));
        if(!empty($sFilter))
            $sLink = bx_append_url_params($sLink, ['filter' => $sFilter]);

        return $sLink;
    }

    protected function _enable ($mixedId, $isChecked)
    {
        return $this->__enable ($mixedId, $isChecked);
    }

    protected function __enable ($mixedId, $isChecked)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aContentInfo = $this->_getContentInfo($mixedId);
        if ($this->_oModule->checkAllowedEdit($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $mixedResult = parent::_enable($mixedId, $isChecked);
        if(!$mixedResult) 
            return $mixedResult;

        if(!empty($CNF['FIELD_CHANGED']))
            $this->_oModule->_oDb->updateEntriesBy([$CNF['FIELD_CHANGED'] => time()], [$this->_aOptions['field_id'] => $mixedId]);

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($mixedId);

        $this->_oModule->alertAfterEdit($aContentInfo);

        $iContextId = isset($CNF['FIELD_ALLOW_VIEW_TO']) && (!empty($aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']]) && (int)$aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']] < 0) ? - $aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']] : 0;
        $AuditParams = [
            'content_title' => (isset($CNF['FIELD_TITLE']) && isset($aContentInfo[$CNF['FIELD_TITLE']])) ? $aContentInfo[$CNF['FIELD_TITLE']] : '',
            'context_profile_id' => $iContextId,
            'content_info_object' =>  isset($CNF['OBJECT_CONTENT_INFO']) ? $CNF['OBJECT_CONTENT_INFO'] : '',
            'data' => $aContentInfo
        ];
        if ($iContextId > 0)
            $AuditParams['context_profile_title'] = BxDolProfile::getInstanceMagic($iContextId)->getDisplayName();

        bx_audit(
            $mixedId, 
            $this->_oModule->getName(), 
            '_sys_audit_action_content_' . ($isChecked ? 'enabled': 'disabled'), 
            $AuditParams
        );

        return $mixedResult;
    }

    protected function _doDelete($iId, $aParams = array())
    {
    	return $this->_oModule->serviceDeleteEntity($iId) == '';
    }

    protected function _onDelete($iId, $aParams = array())
    {
    	return true;
    }

    protected function _getStatusPillTone($sStatus)
    {
        $sKey = mb_strtolower(trim((string)$sStatus), 'UTF-8');
        if (in_array($sKey, ['active', 'published', 'approved', 'paid', 'completed', 'confirmed', 'enabled'], true))
            return 'bx-grid-status-pill-success';

        if (in_array($sKey, ['pending', 'awaiting', 'unconfirmed', 'draft', 'scheduled'], true))
            return 'bx-grid-status-pill-warning';

        if (in_array($sKey, ['suspended', 'failed', 'rejected', 'deleted', 'cancelled', 'canceled', 'banned', 'expired'], true))
            return 'bx-grid-status-pill-danger';

        return 'bx-grid-status-pill-neutral';
    }

    protected function _getStatusPill($sStatus, $sLabel)
    {
        return $this->_oTemplate->parseHtmlByName('grid_status_pill.html', [
            'tone_class' => $this->_getStatusPillTone($sStatus),
            'label' => bx_process_output($sLabel),
        ]);
    }

    protected function _getCellSwitcher ($mixedValue, $sKey, $aField, $aRow)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if($this->_bIsApi)
            return ['type' => 'switcher', 'data' => $aRow[$this->_sStatusField], 'fld' => $this->_sStatusField];

        if(isset($aRow[$this->_sStatusField]) && !in_array($aRow[$this->_sStatusField], $this->_aStatusValues)) {
            $sRawStatus = (string)$aRow[$this->_sStatusField];
            $sStatusKey = '_sys_status_' . $sRawStatus;
            if(!empty($CNF['T']['txt_status_' . $sRawStatus]))
                $sStatusKey = $CNF['T']['txt_status_' . $sRawStatus];

            return parent::_getCellDefault($this->_getStatusPill($sRawStatus, _t($sStatusKey)), $sKey, $aField, $aRow);
        }

        return parent::_getCellSwitcher ($mixedValue, $sKey, $aField, $aRow);
    }

    protected function _getCellHeaderReports ($sKey, $aField)
    {
        $s = parent::_getCellHeaderDefault($sKey, $aField);
        return $this->_bIsApi ? [
                    'name' => bx_process_output($aField['name']),
                    'title' => bx_process_output($aField['title']),
                    'width' => $aField['width']
                ] : preg_replace ('/<a(.*?)>(.*?)<\/a>/', '<a$1 title="' . bx_html_attribute(_t('_sys_txt_reports_title')) . '"><i class="sys-icon triangle-exclamation-point"></i></a>', $s);
        
    }
    
    protected function _getCellReports($mixedValue, $sKey, $aField, $aRow)
    {
        if ($mixedValue == 0){
            $mixedValue = '';
        }
        else{
            $CNF = &$this->_oModule->_oConfig->CNF;
            $oReports = isset($CNF['OBJECT_REPORTS']) ? BxDolReport::getObjectInstance($CNF['OBJECT_REPORTS'], $aRow[$CNF['FIELD_ID']]) : null;
            if ($oReports){
                $mixedValue = $oReports->getCounter().$oReports->getJsScript();
            }
        }
        return parent::_getCellDefault($mixedValue, $sKey, $aField, $aRow);
    }

    protected function _switcherState2Checked($mixedState)
    {
        return 'active' == $mixedState ? true : false;
    }
}

/** @} */
