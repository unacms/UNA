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
 * Create/Edit Space Form.
 */
class BxSpacesFormEntry extends BxBaseModGroupsFormEntry
{
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_spaces';
        parent::__construct($aInfo, $oTemplate);
    }
    
    protected function genCustomInputParentSpace($aInput)
    {
        $aInput['info'] = _t('_bx_spaces_parent_hint');
        $iCurrent = ($iCurrent = bx_get('id')) !== false ? (int)$iCurrent : - 1;

        if($this->_bIsApi) {
            $aInput = array_merge($aInput, [
                'title' => $aInput['caption'], 
                'ajax_get_suggestions' => $this->_oModule->_oConfig->getName() . "/ajax_get_parent_space&params[]=" . $iCurrent . "&params[]=",
                'value_data' => []
            ]);

            $aInput['value_data'] = [];
            if(!empty($aInput['value'])) {
                if(!is_array($aInput['value']))
                    $aInput['value'] = [$aInput['value']];

                foreach($aInput['value'] as $iProfileId)
                    if(($oProfile = BxDolProfile::getInstance($iProfileId)) !== false)
                        $aInput['value_data'][] = BxDolProfile::getData($oProfile);
            }
        }
        else {
            $aInput['ajax_get_suggestions'] = BX_DOL_URL_ROOT . "modules/?r=" . $this->_oModule->_oConfig->getUri() . "/ajax_get_parent_space&id=" . $iCurrent;
            if (isset($aInput['value']) && !is_array($aInput['value']))
                $aInput['value'] = array($aInput['value']);
        }

        if(($sK = 'custom') && (empty($aInput[$sK]) || !is_array($aInput[$sK])))
            $aInput[$sK] = [];
        $aInput['custom']['only_once'] = 1;

        return $this->genCustomInputUsernamesSuggestions($aInput);
    }
    
    public function initChecker($aValues = [], $aSpecificValues = [])
    {
        parent::initChecker($aValues, $aSpecificValues);
        if (!$this->isSubmittedAndValid())
            return;

        $iParent = $this->selectedParent();
        if ($iParent !== null && !$this->_oModule->parentLinks()->validSelection((int)($aValues['id'] ?? 0), $iParent)) {
            $this->aInputs[$this->_oModule->_oConfig->CNF['FIELD_PARENT']]['error'] = _t('_bx_spaces_parent_failed');
            $this->_isValid = false;
        }
    }

    // Never let the generic form write an unconfirmed profile ID.
    private function selectedParent(&$aValues = [])
    {
        $CNF = $this->_oModule->_oConfig->CNF;
        $sField = $CNF['FIELD_PARENT'];
        unset($aValues[$sField], $aValues[$CNF['FIELD_LEVEL']], $this->aInputs[$sField]['db']);
        if (!isset($this->aInputs[$sField]['value']) || !BxDolForm::isVisible($this->aInputs[$sField]))
            return null;

        $mValue = $this->aInputs[$sField]['value'];
        if (is_array($mValue))
            $mValue = reset($mValue);
        return empty($mValue) ? 0 : (is_numeric($mValue) && (int)$mValue > 0 ? (int)$mValue : null);
    }

    public function insert ($aValsToAdd = array(), $isIgnore = false)
    {
        $iParent = $this->selectedParent($aValsToAdd);
        $iChild = parent::insert($aValsToAdd, $isIgnore);
        if ($iChild && $iParent)
            $this->_oModule->parentLinks()->rememberSelection((int)$iChild, $iParent);
        return $iChild;
    }

    public function update ($iContentId, $aValsToAdd = array(), &$aTrackTextFieldsChanges = null)
    {
        $iParent = $this->selectedParent($aValsToAdd);
        $mResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
        if ($mResult !== false && $iParent !== null
            && !$this->_oModule->parentLinks()->select((int)$iContentId, $iParent)) {
            $this->aInputs[$this->_oModule->_oConfig->CNF['FIELD_PARENT']]['error'] = _t('_bx_spaces_parent_failed');
            $this->_isValid = false;
            return false;
        }
        return $mResult;
    }
}

/** @} */
