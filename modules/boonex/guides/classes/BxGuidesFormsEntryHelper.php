<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry forms helper functions
 */
class BxGuidesFormsEntryHelper extends BxBaseModTextFormsEntryHelper
{
    public function __construct($oModule)
    {
        parent::__construct($oModule);
    }

    public function onDataDeleteAfter($iContentId, $aContentInfo, $oProfile)
    {
        $this->_oModule->_oDb->clearGuideProgress($iContentId);
        return parent::onDataDeleteAfter($iContentId, $aContentInfo, $oProfile);
    }
}

/** @} */
