<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Antispam Antispam
 * @ingroup     UnaModules
 *
 * @{
 */

require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

class BxAntispamGridBlockLog extends BxTemplGrid
{
    protected $oMaxMind;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);
        $this->_sDefaultSortingOrder = 'DESC';

        // AG Grid temporarily enables API cell formatting when serving its web rows.
        if(!$this->_bIsApi && getParam('bx_antispam_maxmind_log') === 'on' && isAdmin()) {
            bx_import('MaxMind', 'bx_antispam');
            $this->oMaxMind = new BxAntispamMaxMind();
        }
    }

    public function getCode($isDisplayHeader = true)
    {
        $sGrid = parent::getCode($isDisplayHeader);
        if($this->oMaxMind && !$this->oMaxMind->isAvailable() && $isDisplayHeader && is_string($sGrid))
            return MsgBox(_t('_bx_antispam_maxmind_unavailable')) . $sGrid;

        return $sGrid;
    }

    protected function _getCellIp ($mixedValue, $sKey, $aField, $aRow)
    {
        $sIp = long2ip($mixedValue);
        if($this->oMaxMind) {
            $sCode = $this->oMaxMind->getCountry($sIp);
            if($sCode !== '')
                $sIp .= ' (' . $sCode . ')';
        }

        return parent::_getCellDefault($sIp, $sKey, $aField, $aRow);
    }
    protected function _getCellProfileId ($mixedValue, $sKey, $aField, $aRow)
    {
        $s = '<span class="bx-def-font-grayed">' . _t('_undefined') . '</span>';
        if ($mixedValue && ($oProfile = BxDolProfile::getInstance((int)$mixedValue)))
            $s = '<a href="' . $oProfile->getUrl() . '">' . $oProfile->getDisplayName() . '</span>';

        return parent::_getCellDefault ($s, $sKey, $aField, $aRow);
    }
    protected function _getCellType ($mixedValue, $sKey, $aField, $aRow)
    {
        return parent::_getCellDefault (_t('_bx_antispam_type_' . $mixedValue), $sKey, $aField, $aRow);
    }
    protected function _getCellAdded ($mixedValue, $sKey, $aField, $aRow)
    {
        return parent::_getCellDefault (bx_time_js($mixedValue, BX_FORMAT_DATE), $sKey, $aField, $aRow);
    }
}

/** @} */
