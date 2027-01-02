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
 * Person profiles module.
 */
class BxPersonsModule extends BxBaseModProfileModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);

        $this->_aSearchableNamesExcept[] = $this->_oConfig->CNF['FIELD_AUTHOR'];
    }

    public function getFormFieldVoteClass($aField)
    {
        if ($aField['object_form'] !== $this->_oConfig->CNF['OBJECT_FORM_ENTRY'] || $aField['field_name'] !== 'skills') {
            return '';
        }

        bx_import('VoteSkills', $this->getName());
        return 'BxPersonsVoteSkills';
    }

    public function getVisibleSkillOwner($aField)
    {
        $iId = (int)$aField['content_id'];
        $oProfile = BxDolProfile::getInstanceByContentAndType($iId, $this->getName());
        if (!$oProfile || !$oProfile->isActive()) {
            return false;
        }

        $aEntry = $this->_oDb->getContentInfoById($iId);
        if (!$aEntry || $this->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED) {
            return false;
        }

        $aSkill = $this->_oDb->getSkill($aField['nested_content_id']);
        $bMatches = $aSkill && $aSkill['content_id'] == $iId && trim((string)$aSkill['skill_name']) !== '';
        return $bMatches && $this->isSkillDisplayed($oProfile->id()) ? $oProfile : false;
    }

    private function isSkillDisplayed($iProfileId)
    {
        $aConfig = &$this->_oConfig->CNF;
        foreach (['OBJECT_FORM_ENTRY_DISPLAY_VIEW', 'OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL'] as $sDisplay) {
            if (empty($aConfig[$sDisplay])) {
                continue;
            }

            $aForm = $this->_oDb->getSkillForm($aConfig['OBJECT_FORM_ENTRY'], $aConfig[$sDisplay]);
            $aInput = $aForm['inputs']['skills'] ?? [];
            if (!$aInput || $aInput['type'] !== 'nested_form' || $aInput['value'] !== 'bx_person_skills' || $aInput['rateable'] !== 'sys_form_fields_votes') {
                continue;
            }

            $aNested = $this->_oDb->getSkillForm($aInput['value'], $aInput['value'] . '_view');
            if ($this->isSkillInputVisible($aForm, 'skills', $iProfileId) && $this->isSkillInputVisible($aNested, 'skill_name', $iProfileId)) {
                return true;
            }
        }

        return false;
    }

    private function isSkillInputVisible($aForm, $sName, $iProfileId)
    {
        $aInput = $aForm['inputs'][$sName] ?? [];
        if (!$aInput || !BxDolForm::isVisible($aInput)) {
            return false;
        }

        if (empty($aInput['privacy'])) {
            return true;
        }

        $oForm = new BxTemplFormView($aForm, false);
        $oForm->setAuthorId($iProfileId);
        return $oForm->isInputVisible($aInput);
    }

    public function servicePrepareFields ($aFieldsProfile)
    {
        $a = parent::_servicePrepareFields($aFieldsProfile, array(), array());
        if (empty($a['fullname']))
            $a['fullname'] = $aFieldsProfile['name'];
        return $a;
    }
    
    /**
     * @page service Service Calls
     * @section bx_persons Persons 
     * @subsection bx_persons-other Other
     * @subsubsection bx_persons-get_search_options
     * 
     * @code bx_srv('bx_persons', 'get_search_options', [...]); @endcode
     * 
     * Get options for searchable fields
     * 
     * @return array - params or false.
     * 
     * @see BxPersonsModule::serviceGetSearchOptions
     */
    /** 
     * @ref bx_persons-get_search_options "get_search_options"
     */
    public function serviceGetSearchOptions ($sField, $sFieldType, $sSearchType)
    {
        $CNF = $this->_oConfig->CNF;
        if (isset($CNF['OBJECT_FORM_ENTRY']) && isset($CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD'])){
            $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD'], $this->_oTemplate);
            foreach ($oForm->aInputs as $aFld) {
                if ($aFld['name'] == $sField && $aFld['type'] == $sFieldType && isset($aFld['checker']) && isset($aFld['checker']['params'])){
                    return $aFld['checker']['params'];
                }
            }
        }
        
        if (isset($CNF['OBJECT_FORM_ENTRY']) && isset($CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT'])){
            $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT'], $this->_oTemplate);
            foreach ($oForm->aInputs as $aFld) {
                if ($aFld['name'] == $sField && $aFld['type'] == $sFieldType && isset($aFld['checker']) && isset($aFld['checker']['params'])){
                    return $aFld['checker']['params'];
                }
            }
        }
        
        return false;
    }

    public function getSubtypes()
    {
        return pow(2, BX_DOL_MODULE_SUBTYPE_PROFILE);
    }

    public function getProfileName ($aContentInfo)
    {
        return bx_process_output($aContentInfo[$this->_oConfig->CNF['FIELD_NAME']] . ($aContentInfo[$this->_oConfig->CNF['FIELD_LAST_NAME']] != '' ? ' ' . $aContentInfo[$this->_oConfig->CNF['FIELD_LAST_NAME']] : ''));
    }
    
}

/** @} */
