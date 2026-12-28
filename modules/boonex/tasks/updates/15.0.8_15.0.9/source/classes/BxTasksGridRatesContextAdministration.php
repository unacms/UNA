<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

require_once(BX_DOL_DIR_STUDIO_INC . 'utils.inc.php');

class BxTasksGridRatesContextAdministration extends BxBaseModGeneralGrid
{
    protected $_iLogged;
    protected $_iContextPid;

    public function __construct ($aOptions, $oTemplate = false)
    {
        $this->_sModule = 'bx_tasks';

        parent::__construct ($aOptions, $oTemplate);

        $this->_iLogged = bx_get_logged_profile_id();

        if(($iContextPid = bx_get('context_pid')) !== false) 
            $this->setContextPid($iContextPid);
    }

    public function setContextPid($iContextPid)
    {
        $this->_iContextPid = (int)$iContextPid;
        $this->_aQueryAppend['context_pid'] = $this->_iContextPid;
    }

    public function getFormCallBackUrlAPI($sAction, $iId = 0)
    {
         return '/api.php?r=system/perfom_action_api/TemplServiceGrid/&params[]=&o=' . $this->_sObject . '&a=' . $sAction . '&context_pid=' . $this->_iContextPid . '&id=' . $iId;
    }

    public function getFormBlockTitleAPI($sAction, $iId = 0)
    {
        $sResult = '';

        switch($sAction) {
            case 'add':
                $sResult = _t('_bx_tasks_grid_popup_title_rt_add');
                break;

            case 'edit':
                $sResult = _t('_bx_tasks_grid_popup_title_rt_edit');
                break;

            default:
                parent::getFormBlockTitleAPI($sAction, $iId);
        }

        return $sResult;
    }
    
    public function performActionAdd()
    {
        if(!$this->_isAllowedByConext())
            return $this->_getActionResult([]);

        $sAction = 'add';

        $oForm = $this->_getFormObject($sAction);
        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $aValsToAdd = [
                'context_id' => $this->_iContextPid,
            ];

            $iRateId = $oForm->insert($aValsToAdd);
            if(!$iRateId)
                return $this->_getActionResult(['msg' => _t('_bx_tasks_txt_err_cannot_perform_action')]);

            return $this->_bIsApi ? [] : echoJson(['grid' => $this->getCode(false), 'blink' => $iRateId]);    
        }

        if($this->_bIsApi)
            return $this->getFormBlockAPI($oForm, $sAction);

        $sContent = BxTemplFunctions::getInstance()->popupBox($this->_oModule->_oConfig->getHtmlIds('rate_popup'), _t('_bx_tasks_grid_popup_title_rt_add'), $this->_oModule->_oTemplate->parseHtmlByName('popup_rate.html', [
            'form_id' => $oForm->getId(),
            'form' => $oForm->getCode(true),
            'object' => $this->_sObject,
            'action' => $sAction
        ]));

        return echoJson(['popup' => ['html' => $sContent, 'options' => ['closeOnOuterClick' => false]]]);
    }

    public function performActionEdit()
    {
        if(!$this->_isAllowedByConext())
            return $this->_getActionResult([]);

        $sAction = 'edit';

        $iRateId = $this->_getId();
        $aRate = $this->_oModule->_oDb->getUsageRates(['sample' => 'id', 'id' => $iRateId]);
        if(empty($aRate) || !is_array($aRate) || (int)$aRate['context_id'] !== $this->_iContextPid)
            return $this->_getActionResult([]);

        $oForm = $this->_getFormObject($sAction, $aRate);
        $oForm->initChecker($aRate);
        if($oForm->isSubmittedAndValid()) {
            if(!$oForm->update($iRateId))
                return $this->_getActionResult(['msg' => _t('_bx_tasks_txt_err_cannot_perform_action')]);

            return $this->_bIsApi ? [] : echoJson(['grid' => $this->getCode(false), 'blink' => $iRateId]);    
        }

        if($this->_bIsApi)
            return $this->getFormBlockAPI($oForm, $sAction, $iRateId);

        $sContent = BxTemplFunctions::getInstance()->popupBox($this->_oModule->_oConfig->getHtmlIds('rate_popup'), _t('_bx_tasks_grid_popup_title_rt_edit'), $this->_oModule->_oTemplate->parseHtmlByName('popup_rate.html', [
            'form_id' => $oForm->getId(),
            'form' => $oForm->getCode(true),
            'object' => $this->_sObject,
            'action' => $sAction
        ]));

        return echoJson(['popup' => ['html' => $sContent, 'options' => ['closeOnOuterClick' => false]]]);
    }

    public function performActionDelete()
    {
        if(!$this->_isAllowedByConext())
            return $this->_getActionResult([]);

        return parent::performActionDelete();
    }

    public function getCode ($isDisplayHeader = true)
    {
        if(!$this->_isAllowedByConext())
            return $this->_getActionResult([]);

        $this->_oModule->_oTemplate->addCss(['rates.css']);
        return parent::getCode($isDisplayHeader);
    }

    protected function _isAllowedByConext($iContextPid = 0)
    {
        if(!$iContextPid)
            $iContextPid = $this->_iContextPid;
        if(!$iContextPid)
            return false;

        return $this->_oModule->isAdministratorByContext($iContextPid);
    }

    /**
     * A rate belongs to the context it was set in: only its own context's rates are deleted,
     * as the grid is shown in one context and its administrator may not touch another one's rates.
     */
    protected function _delete ($mixedId)
    {
        $aRate = $this->_oModule->_oDb->getUsageRates(['sample' => 'id', 'id' => (int)$mixedId]);
        if(empty($aRate) || !is_array($aRate) || (int)$aRate['context_id'] !== $this->_iContextPid)
            return false;

        return parent::_delete($mixedId);
    }

    protected function _getCellProfileId($mixedValue, $sKey, $aField, $aRow)
    {
        if($this->_bIsApi)
            return ['type' => 'profile', 'data' => BxDolProfile::getData($mixedValue)];

        return parent::_getCellDefault(BxDolProfile::getInstanceMagic($mixedValue)->getUnit(), $sKey, $aField, $aRow);
    }

    protected function _getFormObject($sAction, $aRate = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $bActionEdit = $sAction == 'edit';

        $bTrack = !empty($aRate) && is_array($aRate);

        $aActionParams = [
            'o' => $this->_sObject, 
            'a' => $sAction,
            'context_pid' => $this->_iContextPid
        ];
        if($bActionEdit && $bTrack)
            $aActionParams['id'] = (int)$aRate['id'];

        $sForm = $CNF['OBJECT_FORM_RATE_DISPLAY_' . strtoupper($sAction)];
        $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_RATE'], $sForm);
        $oForm->setId($sForm);
        $oForm->setName($sForm);
    	$oForm->setAction(BX_DOL_URL_ROOT . bx_append_url_params('grid.php', $aActionParams));
        $oForm->setContextPid($this->_iContextPid);

        return $oForm;
    }

    protected function _getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        $this->_aOptions['source'] .= $this->_oModule->_oDb->prepareAsString(" AND `context_id`=?", $this->_iContextPid);

        return parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
    }

    protected function _getId()
    {
        if(($aIds = bx_get('ids')) && is_array($aIds))
            return reset($aIds);

        if(($iId = bx_get('id')) !== false) 
            return (int)$iId;

        return false;
    }
}

/** @} */
