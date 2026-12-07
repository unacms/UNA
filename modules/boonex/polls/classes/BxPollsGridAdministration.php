<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Polls Polls
 * @ingroup     UnaModules
 * 
 * @{
 */

class BxPollsGridAdministration extends BxBaseModTextGridAdministration
{
    public function __construct ($aOptions, $oTemplate = false)
    {
    	$this->MODULE = 'bx_polls';
        parent::__construct ($aOptions, $oTemplate);
    }

    protected function _getCellText($mixedValue, $sKey, $aField, $aRow)
    {
        $sFullTitle = (string)$this->_oModule->_oConfig->getTitle($aRow);
        $sDisplayTitle = get_mb_len($sFullTitle) > 160 ? get_mb_substr($sFullTitle, 0, 160) . '...' : $sFullTitle;
        $mixedValue = $this->_getEntryLink($sDisplayTitle, $aRow, $sFullTitle, $this->_getEntryThumb($aRow));

        $this->_sCellClampText = '';
        return parent::_getCellDefault($mixedValue, $sKey, $aField, $aRow);
    }
}

/** @} */
