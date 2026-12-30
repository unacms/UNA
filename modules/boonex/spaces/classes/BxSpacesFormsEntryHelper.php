<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defdroup    Spaces Spaces
 * @indroup     UnaModules
 *
 * @{
 */

/**
 * Spaces profile forms functions
 */
class BxSpacesFormsEntryHelper extends BxBaseModGroupsFormsEntryHelper
{
    public function __construct($oModule)
    {
        parent::__construct($oModule);
    }

    public function onDataAddAfter($iAccountId, $iContentId)
    {
        $sError = parent::onDataAddAfter($iAccountId, $iContentId);
        if (!$sError)
            $this->_oModule->parentLinks()->afterCreation($iContentId);
        return $sError;
    }

    public function onDataDeleteAfter($iContentId, $aContentInfo, $oProfile)
    {
        if (!empty($aContentInfo['profile_id']))
            $this->_oModule->_oDb->removeSpaceRequests($iContentId, $aContentInfo['profile_id']);
        return parent::onDataDeleteAfter($iContentId, $aContentInfo, $oProfile);
    }
}

/** @} */
