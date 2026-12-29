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

require_once(BX_DOL_DIR_STUDIO_INC . 'utils.inc.php');

class BxNtfsGridSettingsAdministration extends BxTemplGrid
{
    protected $_sModule;
    protected $_oModule;

    protected $_bAdministration;

    protected $_bGrouped;
    protected $_sDeliveryType;
    protected $_sTitleMask;

    protected $_sSource;

    /**
     * The Important column (email digests): shown for email notifications only.
     */
    protected $_aFieldImportant;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_aFieldImportant = $this->_aOptions['fields']['important'] ?? null;

        $this->_sModule = 'bx_notifications';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_bAdministration = true;      

        $this->_bGrouped = $this->_oModule->_oConfig->isSettingsGrouped();
        if($this->_bGrouped)
            $this->_aOptions['show_total_count'] = 0;

        $this->_sDeliveryType = BX_BASE_MOD_NTFS_DTYPE_SITE;
        $this->_setFieldImportant();
        $this->_sTitleMask = _t('_bx_ntfs_setting_title_mask', '%s', '%s');

        $this->_sSource = '';

        $sDeliveryType = bx_get('delivery_type');
        if(!empty($sDeliveryType))
            $this->setDeliveryType($sDeliveryType);

        $this->init();
    }

    public function init()
    {
        if(!$this->_bGrouped && !isset($this->_aOptions['fields']['unit'], $this->_aOptions['fields']['type']))
            $this->_aOptions['fields'] = bx_array_insert_after(array(
                'unit' => array('name' => 'unit', 'title' => _t('_bx_ntfs_grid_column_title_unit'), 'width' => '10%', 'translatable' => 0 ,'chars_limit' => 0),
                'type' => array('name' => 'type', 'title' => _t('_bx_ntfs_grid_column_title_type'), 'width' => '20%', 'translatable' => 0 ,'chars_limit' => 0),
            ), $this->_aOptions['fields'], 'switcher');
    }

    public function setGrouped($bGrouped)
    {
        $bReinit = $this->_bGrouped !== (bool)$bGrouped;

        $this->_bGrouped = $bGrouped;

        if($bReinit)
            $this->init();
    }

    public function setDeliveryType($sType)
    {
        $this->_sDeliveryType = bx_process_input($sType);
        $this->_aQueryAppend['delivery_type'] = $this->_sDeliveryType;

        $this->_setFieldImportant();
    }

    public function performActionChangeImportant()
    {
        echoJson($this->_changeImportant());
    }

    /**
     * Turn Important on or off for an email setting: admins only.
     * @return array the grid's answer: empty, or a message
     */
    protected function _changeImportant()
    {
        if(!$this->_bAdministration || $this->_aFieldImportant === null)
            return [];

        $aIds = bx_get('ids');
        if(empty($aIds) || !is_array($aIds))
            return [];

        $iId = (int)array_shift($aIds);
        $iValue = $this->_switcherChecked2State((int)bx_get('checked'));

        if(!$this->_bGrouped)
            $mixedResult = $this->_oModule->_oDb->updateSetting(['important' => $iValue], ['id' => $iId, 'delivery' => BX_BASE_MOD_NTFS_DTYPE_EMAIL]);
        else
            $mixedResult = $this->_oModule->changeSettingsValueLike($iId, 'important', $iValue, $this->_bAdministration);

        if($mixedResult === false)
            return ['msg' => _t('_bx_ntfs_txt_err_cannot_perform')];

        return (int)$mixedResult == 0 ? ['msg' => _t('_bx_ntfs_txt_err_nothing_changed')] : [];
    }

    protected function _setFieldImportant()
    {
        if($this->_aFieldImportant === null)
            return;

        if($this->_sDeliveryType == BX_BASE_MOD_NTFS_DTYPE_EMAIL)
            $this->_aOptions['fields']['important'] = $this->_aFieldImportant;
        else
            unset($this->_aOptions['fields']['important']);
    }

    protected function _getCellImportant($mixedValue, $sKey, $aField, $aRow)
    {
        if($this->_bAgRows) {
            return $this->_getCellSwitcherFor('important', 'change_important', $this->_getSwitcherLabel($sKey, $aField), $sKey, $aField, $aRow);
        }

        $oForm = new BxTemplFormView([], $this->_oTemplate);
        $oForm->addCssJs();

        $iId = $aRow[$this->_aOptions['field_id']];
        $aInput = [
            'type' => 'switcher',
            'size' => 'small',
            'name' => $this->_sObject . '_change_important_' . $iId,
            'caption' => '',
            'attrs' => [
                'aria-label' => $this->_agSwitcherLabel($sKey, $aField, $aRow),
                'bx_grid_action_single' => 'change_important',
                'bx_grid_action_confirm' => '',
                'bx_grid_action_data' => $iId,
            ],
            'value' => $iId,
            'checked' => (int)$mixedValue != 0,
        ];
        return parent::_getCellDefault($oForm->genInput($aInput), $sKey, $aField, $aRow);
    }

    public function performActionActivate()
    {
        parent::performActionEnable(1);
    }

    public function performActionDeactivate()
    {
        parent::performActionEnable(0);
    }
    
    public function performActionChangeValue()
    {
        $aIds = bx_get('ids');
        if(empty($aIds) || !is_array($aIds))
            return echoJson(array());

        $iId = array_shift($aIds);
        $iValue = $this->_switcherChecked2State((int)bx_get('checked'));

        if(!$this->_bGrouped)
            $mixedResult = $this->_oModule->_oDb->updateSetting(array('value' => $iValue), array('id' => $iId));
        else 
            $mixedResult = $this->_oModule->changeSettingsValueLike($iId, 'value', $iValue, $this->_bAdministration);

        $aResult = array();
        if($mixedResult === false)
            $aResult = array('msg' => _t('_bx_ntfs_txt_err_cannot_perform'));
        else if((int)$mixedResult == 0)
            $aResult = array('msg' => _t('_bx_ntfs_txt_err_nothing_changed'));

        return echoJson($aResult);
    }

    protected function _enable ($mixedId, $isChecked)
    {
        if(!$this->_bGrouped)
            return parent::_enable($mixedId, $isChecked);

        return $this->_oModule->enableSettingsLike($mixedId, $isChecked, $this->_bAdministration);
    }

    protected function _isCheckboxDisabled($aRow)
    {
        return false;
    }

    protected function _getFilterControls()
    {
        if($this->_bGrouped)
            return '';

        return parent::_getFilterControls();
    }

    protected function _getCellValue($mixedValue, $sKey, $aField, $aRow)
    {
        // AG Grid: a switch of its own, which sends the row's id and 'checked' to change_value as the classic one does.
        if($this->_bAgRows) {
            return $this->_getCellSwitcherFor('value', 'change_value', $this->_getSwitcherLabel($sKey, $aField), $sKey, $aField, $aRow);
        }

        $sAttr = $this->_convertAttrs(
            $aField, 'attr_cell',
            'bx-def-padding-sec-bottom bx-def-padding-sec-top',
            isset($aField['width']) ? 'width:' . $aField['width'] : false
        );

        $oForm = new BxTemplFormView(array(), $this->_oTemplate);
        $oForm->addCssJs();
        $aInput = array(
            'type' => 'switcher',
            'size' => 'small',
            'name' => $this->_sObject . '_change_value_' . $aRow[$this->_aOptions['field_id']],
            'caption' => '',
            'attrs' => array (
                'aria-label' => $this->_agSwitcherLabel($sKey, $aField, $aRow),
                'bx_grid_action_single' => 'change_value',
                'bx_grid_action_confirm' => '',
                'bx_grid_action_data' => $aRow[$this->_aOptions['field_id']],
            ),
            'value' => $aRow[$this->_aOptions['field_id']],
            'checked' => $this->_isSwitcherOn($mixedValue, $sKey, $aField, $aRow),
        );
        $sSwitcher = $oForm->genInput($aInput);
        return '<td ' . $sAttr . '>' . $sSwitcher . '</td>';
    }

    protected function _getCellUnit($mixedValue, $sKey, $aField, $aRow)
    {
        return parent::_getCellDefault(_t($this->_oModule->_oConfig->getHandlersUnitTitle($mixedValue)), $sKey, $aField, $aRow);
    }

    protected function _getCellType($mixedValue, $sKey, $aField, $aRow)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        return parent::_getCellDefault(_t($CNF['T']['setting_' . $mixedValue]), $sKey, $aField, $aRow);
    }

    protected function _getCellTitle($mixedValue, $sKey, $aField, $aRow)
    {
        if(empty($mixedValue)) {
            $mixedValueKey = $this->_oModule->_oConfig->getHandlersActionTitle($aRow['unit'], $aRow['action'], $aRow['type']);
            $mixedValue = _t($mixedValueKey);

            if(strcmp($mixedValueKey, $mixedValue) !== 0)
                $this->_updateSettingTitle($mixedValueKey, $aRow);
        }

        $sTitle = $mixedValue;
        if($this->_bGrouped) {
            if(($sKey = '_bx_ntfs_alert_action_group_' . $aRow['group']) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) !== 0)
                $sTitle = $_sKey;
            else if($aRow['type'] == BX_NTFS_STYPE_OTHER)
                $sTitle = sprintf($this->_sTitleMask, _t($this->_oModule->_oConfig->getHandlersUnitTitle($aRow['unit'])), $sTitle);
        }

        if(!$this->_bIsApi) {
            $iInfo = '';
            if(($sKey = '_bx_ntfs_alert_action_group_info_' . $aRow['group']) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) !== 0)
                $iInfo = $_sKey;
            else if(($sKey = '_bx_ntfs_alert_action_group_info_' . $aRow['group'] . '_' . $aRow['type']) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) !== 0)
                $iInfo = $_sKey;
            else
                $iInfo = $this->_oModule->_oConfig->getHandlersActionInfo($aRow['unit'], $aRow['action'], $aRow['type'], true);

            $sStylePrefix = $this->_oModule->_oConfig->getPrefix('style');
            $mixedValue = $this->_oModule->_oTemplate->parseHtmlByName('setting_title.html', [
                'style_prefix' => $sStylePrefix,
                'bx_if:show_warning' => [
                    'condition' => $this->_bGrouped && !$this->_isSettingsGroupValid($aRow),
                    'content' => [
                        'style_prefix' => $sStylePrefix
                    ]
                ],
                'title' => $sTitle,
                'info' => $iInfo
            ]);
        }
        else
            $mixedValue = $sTitle;

        return parent::_getCellDefault($mixedValue, $sKey, $aField, $aRow);
    }

    protected function _getActionActivate($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
    	return $this->_getActionDefault ($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }

    protected function _getActionDeactivate($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
    	return $this->_getActionDefault ($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }

    /**
     * The apps get the settings of every delivery type at once, a list for each. AG Grid (_bAgRows, built in API mode
     * too) shows one delivery type, row by row, as the classic grid does.
     */
    protected function _getData ($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        if(!$this->_bIsApi || $this->_bAgRows) {
            return parent::_getData($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
        }
        
        $sSource = $this->_aOptions['source'];

        $aData = [];
        $aDeliveryTypes = $this->_oModule->_oConfig->getDeliveryTypes();
        foreach($aDeliveryTypes as $sDeliveryType) {
            $this->_sDeliveryType = $sDeliveryType;
            $this->_aOptions['source'] = $sSource;

            $aData[] = [
                'delivery' => $sDeliveryType,
                'items' => parent::_getData($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
            ];
        }

        return $aData;
    }

    protected function _getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        $this->_aOptions['source'] .= $this->_oModule->_oDb->prepareAsString(" AND `ts`.`delivery`=?", $this->_sDeliveryType);
        if(!$this->_bGrouped)
            return parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);

        $CNF = &$this->_oModule->_oConfig->CNF;

        $aResult = array();
        $this->_sSource = $this->_aOptions['source'];

        $aTypes = $this->_oModule->_oConfig->getSettingsTypes();
        foreach($aTypes as $sType) {
            $this->_aOptions['source'] = $this->_sSource . $this->_oModule->_oDb->prepareAsString(" AND `ts`.`type`=?", $sType) . " GROUP BY `ts`.`group`";

            $aRows = parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
            if(empty($aRows) || !is_array($aRows)) 
                continue;

            $aResult[] = _t($CNF['T']['setting_' . $sType]);
            $aResult = array_merge($aResult, $aRows);
        }

        // Every type's groups with their titles come at once: AG Grid loads them in one go (_agExtraConfig).
        $this->_iTotalCount = count($aResult);

        return $aResult;
    }

    /**
     * Grouped settings are listed by type, a page for each type, with the type's title before them: AG Grid loads
     * them all at once, not page by page.
     */
    protected function _agExtraConfig()
    {
        return $this->_bGrouped ? ['client' => 1] : [];
    }

    protected function _updateSettingTitle($sTitle, &$aRow)
    {
        return $this->_oModule->_oDb->updateSetting(array('title' => $sTitle), array('id' => $aRow['id']));
    }

    /**
     * Settings share order numbers (New comments and Mentions are both 1), and MySQL returns equal rows in any
     * order, which changed after a switch was turned. So equal orders go by the group, then by the setting, and a
     * group takes the lowest order of its settings.
     */
    protected function _getDataSqlOrderClause ($sOrderByFilter, $sOrderField, $sOrderDir, $bFieldsOnly = false)
    {
        $sOrderClause = parent::_getDataSqlOrderClause($sOrderByFilter, $sOrderField, $sOrderDir, true);
        if($sOrderClause == '`' . $this->_aOptions['field_order'] . '` ' . $this->_sDefaultSortingOrder)
            $sOrderClause = $this->_bGrouped ? "MIN(`ts`.`order`) ASC, `ts`.`group` ASC" : "`ts`.`order` ASC, `ts`.`group` ASC, `ts`.`id` ASC";

        return $bFieldsOnly || empty($sOrderClause) ? $sOrderClause : " ORDER BY " . $sOrderClause;
    }

    protected function _isSettingsGroupValid(&$aRow)
    {
        if(!$this->_bGrouped)
            return true;

        $iEnabled = $iDisabled = 0;

        $sSql = $this->_sSource . $this->_oModule->_oDb->prepareAsString(" AND `ts`.`group`=? AND `ts`.`type`=?", $aRow['group'], $aRow['type']);
        $aItems = $this->_oModule->_oDb->getAll($sSql);
        foreach($aItems as $aItem) 
            if((int)$aItem['active'] != 0)
                $iEnabled += 1;
            else 
                $iDisabled += 1;

        return $iEnabled == 0 || $iDisabled == 0;
    }
    
    public function decodeDataAPI($aData)
    {
        $sKeyId = $this->_aOptions['field_id'];
        $sMethodDefault = '_getCellDefault';

        $aDataR = [];
        foreach($aData as $aDataItem) {
            $aDataS = [];
            foreach($aDataItem['items'] as $iKey => $aRow) {
                if(!is_string($aRow)) {
                    $aDataS[$iKey] = [$sKeyId => $aRow[$sKeyId]];

                    foreach($this->_aOptions['fields'] as $sKey => $aField) {
                        $sMethod = '_getCell' . $this->_genMethodName($sKey);
                        if(!method_exists($this, $sMethod))
                            $sMethod = $sMethodDefault;

                        $aDataS[$iKey][$sKey] = $this->$sMethod(isset($aRow[$sKey]) ? $aRow[$sKey] : _t('_undefined'), $sKey, $aField, $aRow);
                    }
                }
                else
                    $aDataS[$iKey] = $aRow;
            }

            $aDataR[] = [
                'delivery' => $aDataItem['delivery'],
                'items' => $aDataS
            ];
        }

        return $aDataR;
    }
}

/** @} */
