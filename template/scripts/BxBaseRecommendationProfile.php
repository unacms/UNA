<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Profile recommendation representation.
 * @see BxDolRecommendation
 */
class BxBaseRecommendationProfile extends BxDolRecommendationProfile
{
    public function __construct ($aOptions, $oTemplate)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_sClassWrapper = 'bx-base-pofile-units-wrapper bx-base-puw-gallery';
    }

    public function getPreviewItem($iId, $iCount)
    {
        if (!in_array($this->_sObject, ['sys_friends', 'sys_subscriptions'], true)) {
            return $this->getCodeItem($iId, $iCount);
        }

        return $this->getProfileItem($iId, true);
    }

    public function getCodeItem($iId, $iCount)
    {
        return $this->getProfileItem($iId, false);
    }

    protected function getProfileItem($iId, $bRow)
    {
        $oProfile = BxDolProfile::getInstance($iId);
        if(!$oProfile)
            return $this->_bIsApi ? [] : '';

        return $oProfile->{'getUnit' . ($this->_bIsApi ? 'API' : '')}(0, [
            'template' => $bRow && !$this->_bIsApi ? ['name' => 'unit_with_cover', 'size' => 'thumb'] : 'unit_with_cover',
            'suggestion_row' => $bRow,
            'context' => $this->_getContextName()
        ]);
    }
}

/** @} */
