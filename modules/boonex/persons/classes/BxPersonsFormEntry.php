<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Create/Edit Person Form.
 */
class BxPersonsFormEntry extends BxBaseModProfileFormEntry
{
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_persons';
        parent::__construct($aInfo, $oTemplate);

        if (isset($this->aInputs['birthday'])) {
            if (!isset($this->aInputs['birthday']['attrs']) || !is_array($this->aInputs['birthday']['attrs']))
                $this->aInputs['birthday']['attrs'] = [];
            $this->aInputs['birthday']['attrs']['max'] = date('Y');
        }
    }

    public function genNestedForm(&$aInput)
    {
        if ($aInput['name'] !== 'skills' || $aInput['rateable'] !== 'sys_form_fields_votes') {
            return parent::genNestedForm($aInput);
        }

        $iScope = BxDolDb::openRowScope();
        try {
            $aIds = BxDolFormQuery::primeFormFields($this->id, $aInput['name'], $this->_iContentId);
            if ($aIds) {
                $this->_oModule->_oDb->primeSkills($this->_iContentId);
                $oVote = BxDolVote::getObjectInstance($aInput['rateable'], reset($aIds));
                if ($oVote instanceof BxPersonsVoteSkills && $oVote->isEnabled()) {
                    $oVote->getQueryObject()->primeVotes($aIds);
                }
            }
            return parent::genNestedForm($aInput);
        } finally {
            BxDolDb::closeRowScope($iScope);
        }
    }

    public function update($iContentId, $aValsToAdd = [], &$aTrackTextFieldsChanges = null)
    {
        $aForms = $this->aInputs['skills']['ghost_template'] ?? [];
        if (!$aForms || !is_array($aForms) || isset($aForms['inputs']) || $this->aInputs['skills']['value'] !== 'bx_person_skills') {
            return parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
        }

        $oDb = $this->_oModule->_oDb;
        $aBefore = $oDb->getSkills($iContentId);
        foreach ($aForms as $oForm) {
            $aValues = $oForm->getSpecificValues();
            $iSkill = $aValues['skills'] ?? 0;
            if ($iSkill && !isset($aBefore[$iSkill])) {
                return false;
            }
        }

        $mixedResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
        $aEntry = $oDb->getContentInfoById($iContentId);
        if ($aEntry) {
            $oDb->refreshSkillFields($iContentId, $aEntry['author'], $aBefore, !empty($this->aInputs['skills']['rateable']));
        }

        return $mixedResult;
    }

    public function delete($iContentId, $aContentInfo = [])
    {
        $this->_oModule->_oDb->removeSkillFields($iContentId);
        return parent::delete($iContentId, $aContentInfo);
    }
}

/** @} */
