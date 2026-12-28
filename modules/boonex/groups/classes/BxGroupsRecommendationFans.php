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

class BxGroupsRecommendationFans extends BxBaseModGroupsRecommendationFans
{
    public function __construct ($aOptions, $oTemplate = false)
    {
        $this->_sModule = 'bx_groups';

        bx_import('RecommendationQuery', $this->_sModule);
        $this->_oDb = new BxGroupsRecommendationQuery();
        parent::__construct ($aOptions, $oTemplate);
    }

    protected function _getCriterionParams($iProfileId, $aParams)
    {
        $aResult = parent::_getCriterionParams($iProfileId, $aParams);
        if (isset($aResult['profile_topics'])) {
            $aTopics = $this->getProfileTopics((int)$iProfileId);
            $aResult['public_visibility'] = $this->_oDb->escape(BX_DOL_PG_ALL);
            $aResult['profile_topics'] = $aTopics ? implode(',', array_map([$this->_oDb, 'escape'], $aTopics)) : 'NULL';
        }
        return $aResult;
    }

    /** Use the profile's indexed labels and hashtags, subject to the site's keyword limit. */
    private function getProfileTopics(int $iProfileId): array
    {
        $oProfile = BxDolProfile::getInstance($iProfileId);
        if (!$oProfile || !$oProfile->isActive() || !BxDolModuleQuery::getInstance()->isEnabledByName($oProfile->getModule()))
            return [];

        $oModule = BxDolModule::getInstance($oProfile->getModule());
        $sObject = $oModule->_oConfig->CNF['OBJECT_METATAGS'] ?? '';
        $oTags = $sObject ? BxDolMetatags::getObjectInstance($sObject) : false;
        if (!$oTags || !$oTags->keywordsIsEnabled())
            return [];

        $aTopics = $oTags->keywordsGet($oProfile->getContentId());
        // Marker expansion also runs after substitution. Never interpret braces from a label.
        return array_unique(array_filter($aTopics, static fn($sTopic) => is_string($sTopic) && $sTopic !== '' && !preg_match('/[{}]/', $sTopic)));
    }
}

/** @} */
