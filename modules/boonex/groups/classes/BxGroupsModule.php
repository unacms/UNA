<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Groups Groups
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Groups profiles module.
 */
class BxGroupsModule extends BxBaseModGroupsModule
{
    public function __construct(&$aModule)
    {
        parent::__construct($aModule);

        $this->_aSearchableNamesExcept[] = $this->_oConfig->CNF['FIELD_JOIN_CONFIRMATION'];
    }

    public function getProfileName($aContentInfo)
    {
        $aDisplay = BxDolContentTranslation::display($this, $aContentInfo, 'FIELD_TITLE');
        if ($aDisplay !== $aContentInfo && $this->checkAllowedView($aContentInfo) === CHECK_ACTION_RESULT_ALLOWED) {
            return parent::getProfileName($aDisplay);
        }

        return parent::getProfileName($aContentInfo);
    }
}

/** @} */
