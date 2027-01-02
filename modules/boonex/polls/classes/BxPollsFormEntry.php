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

class BxPollsFormEntryCheckerHelper extends BxDolFormCheckerHelper
{
    static public function checkAvailSubentries ($s)
    {
        if(bx_is_api() && is_string($s)) 
            $s = explode(',', $s);

        return !self::_isEmptyArray($s) && count($s) >= 2;
    }
}
/**
 * Create/Edit entry form
 */
class BxPollsFormEntry extends BxBaseModTextFormEntry
{
    protected $_aSubmittedWeights = [];

    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_polls';
        $this->_aFieldsCheckForSpam = array('subentries');
        parent::__construct($aInfo, $oTemplate);
    }

    public function getCode($bDynamicMode = false)
    {
        $sJs = $this->_oModule->_oTemplate->addJs(array('form.js'), $bDynamicMode);

        $sCode = '';
        if($bDynamicMode)
        	$sCode .= $sJs;

		$sCode .= $this->_oModule->_oTemplate->getJsCode('form');
		$sCode .= parent::getCode($bDynamicMode);

        return $sCode;
    }

    function initChecker ($aValues = array (), $aSpecificValues = array())
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_aSubmittedWeights = [];
        $sField = $CNF['FIELD_SUBENTRIES'];
        $aRows = [];
        if(isset($this->aInputs[$sField]) && !empty($aValues['id'])) {
            $aRows = $this->_oModule->_oDb->getSubentries(['type' => 'entry_id', 'entry_id' => $aValues['id']]);
            $this->aInputs[$sField]['value'] = array_column($aRows, 'title');
            $this->aInputs[$sField]['value_ids'] = array_column($aRows, 'id');
            $this->aInputs[$sField]['weights'] = array_column($aRows, 'weight');
            $this->aInputs[$sField]['votes'] = array_column($aRows, 'votes');
        }

        parent::initChecker($aValues, $aSpecificValues);
        if(!isset($this->aInputs[$sField]) || !$this->isSubmitted())
            return;

        $aWeights = self::getSubmittedValue($sField . '_weights', $this->aFormAttrs['method'], $aSpecificValues);
        if($aWeights === false)
            return; // Clients without a selector keep existing weights and default new answers to one.

        $aTitles = $this->getCleanValue($sField);
        $aIds = $this->getCleanValue($sField . '_ids') ?: [];
        $aStored = array_column($aRows, null, 'id');
        if(!is_array($aTitles) || !is_array($aWeights) || !is_array($aIds) || !array_is_list($aWeights)
            || array_keys($aTitles) !== array_keys($aWeights) || !$this->validWeights($aWeights, $aIds, $aStored)) {
            $this->aInputs[$sField]['error'] = _t('_bx_polls_form_entry_input_subentries_weight_err');
            $this->setValid(false);
            return;
        }

        $this->aInputs[$sField]['weights'] = array_map('intval', $aWeights);
        $this->aInputs[$sField]['value_ids'] = $aIds;
        $this->aInputs[$sField]['votes'] = array_map(fn($iId) => $aStored[$iId]['votes'], $aIds);
        $this->_aSubmittedWeights = $this->aInputs[$sField]['weights'];
        // Most edits change no scores. Do not write the weight again for each unchanged row.
        foreach($aIds as $i => $iId)
            if((int)$aStored[$iId]['weight'] === $this->_aSubmittedWeights[$i])
                unset($this->_aSubmittedWeights[$i]);
    }

    protected function validWeights($aWeights, $aIds, $aStored)
    {
        if(!array_is_list($aIds) || count($aIds) > count($aWeights))
            return false;

        foreach($aWeights as $i => $mixedWeight) {
            if((!is_string($mixedWeight) && !is_int($mixedWeight)) || !preg_match('/^(?:[+-]?[1-5]|[+]?0)$/D', (string)$mixedWeight))
                return false;
            if(!array_key_exists($i, $aIds))
                continue;

            $iId = $aIds[$i];
            if((!is_string($iId) && !is_int($iId)) || !isset($aStored[$iId])
                || ($aStored[$iId]['votes'] && (int)$mixedWeight !== (int)$aStored[$iId]['weight']))
                return false;
        }
        return count(array_unique($aIds)) === count($aIds);
    }

    public function insert ($aValsToAdd = array(), $isIgnore = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iContentId = parent::insert($aValsToAdd, $isIgnore);
        if(!empty($iContentId))
            $this->processSubentriesAdd($CNF['FIELD_SUBENTRIES'], $iContentId);

        return $iContentId;
    }

    public function update ($iContentId, $aValsToAdd = array(), &$aTrackTextFieldsChanges = null)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);

        $this->processSubentriesUpdate($CNF['FIELD_SUBENTRIES'], $iContentId);

        return $iResult;
    }

    public function getCleanValue ($sName)
    {
        $mixedValue = parent::getCleanValue($sName);
        
        if($this->_bIsApi && !empty($mixedValue) && in_array($sName, ['subentries', 'subentries_ids']))
            $mixedValue = explode(',', $mixedValue);

        return $mixedValue;
    }

    public function processSubentriesAdd ($sField, $iContentId = 0)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!isset($this->aInputs[$sField]))
            return true;

        $aSubentries = $this->getCleanValue($sField);
        if(empty($aSubentries) || !is_array($aSubentries))
            return true;

        foreach($aSubentries as $iIndex => $sSubentry)
            if($sSubentry != '' && get_mb_len($sSubentry) > 0)
                $this->_oModule->_oDb->insertSubentry(array(
                    'entry_id' => $iContentId,
                    'title' => bx_process_input($sSubentry),
                    'weight' => $this->_aSubmittedWeights[$iIndex] ?? 1,
                    'order' => $iIndex
                ));

        return true;
    }

    public function processSubentriesUpdate($sField, $iContentId = 0)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!isset($this->aInputs[$sField]))
            return true;

        $aSubentriesIds = $this->getCleanValue($sField . '_ids') ?: [];
        $aSubentriesValues = $this->getCleanValue($sField);

        //--- Remove deleted
        $aSubentriesDb = $this->_oModule->_oDb->getSubentries(array('type' => 'entry_id_pairs', 'entry_id' => $iContentId));
        $aDeleted = array_diff(array_keys($aSubentriesDb), $aSubentriesIds);
        if($aDeleted)
            $this->_oModule->_oDb->deleteSubentryById($aDeleted);

        //--- Update existed and remove empty
        foreach($aSubentriesIds as $iIndex => $iId) {
            $iId = (int)$iId;
            if(!isset($aSubentriesDb[$iId]))
                continue;
            $aWhere = ['id' => $iId, 'entry_id' => $iContentId];
            if($aSubentriesValues[$iIndex] != '' && get_mb_len($aSubentriesValues[$iIndex]) > 0) {
                $this->_oModule->_oDb->updateSubentry(['title' => bx_process_input($aSubentriesValues[$iIndex])], $aWhere);
                if(isset($this->_aSubmittedWeights[$iIndex]))
                    $this->_oModule->_oDb->updateSubentry(['weight' => $this->_aSubmittedWeights[$iIndex]], $aWhere + ['votes' => 0]);
            }
            else
                $this->_oModule->_oDb->deleteSubentry($aWhere);
        }

        //--- Add new
        $iSubentriesIds = count($aSubentriesIds);
        $iSubentriesValues = count($aSubentriesValues);
        if($iSubentriesValues > $iSubentriesIds) {
            $iMaxOrder = (int)$this->_oModule->_oDb->getSubentries(array('type' => 'entry_id_max_order', 'entry_id' => $iContentId));

            $aSubentriesValues = array_slice($aSubentriesValues, $iSubentriesIds);
            foreach($aSubentriesValues as $iIndex => $sSubentriesValue)
                if($sSubentriesValue != '' && get_mb_len($sSubentriesValue) > 0)
                    $this->_oModule->_oDb->insertSubentry(array(
                        'entry_id' => $iContentId,
                        'title' => bx_process_input($sSubentriesValue),
                        'weight' => $this->_aSubmittedWeights[$iSubentriesIds + $iIndex] ?? 1,
                        'order' => ++$iMaxOrder
                    ));
        }

        return true;
    }

    protected function genCustomInputSubentries(&$aInput)
    {
        if($this->_bIsApi)
            return array_merge($aInput, [
                'type' => 'multi_field',
                'subtype' => 'text'
            ]);

        $sJsObject = $this->_oModule->_oConfig->getJsObject('form');

        // The select renderer treats a zero key as empty. Use signed keys, including +0.
        $aOptions = [];
        foreach(range(-5, 5) as $iWeight)
            $aOptions[sprintf('%+d', $iWeight)] = $iWeight > 0 ? '+' . $iWeight : (string)$iWeight;

        $aValues = !empty($aInput['value']) && is_array($aInput['value']) ? $aInput['value'] : ['', ''];
        $aTmplVarsSubentries = [];
        foreach($aValues as $iKey => $sValue) {
            $sInput = $this->genCustomInputSubentriesText($aInput, $sValue);
            if(!empty($aInput['value_ids'][$iKey]))
                $sInput .= $this->genCustomInputSubentriesHidden($aInput, (int)$aInput['value_ids'][$iKey]);

            $aWeight = [
                'type' => 'select',
                'name' => $aInput['name'] . '_weights[]',
                'values' => $aOptions,
                'value' => sprintf('%+d', $aInput['weights'][$iKey] ?? 1),
                'attrs' => ['aria-label' => _t('_bx_polls_form_entry_input_subentries_weight')],
            ];
            $bLocked = !empty($aInput['votes'][$iKey]);
            if($bLocked)
                $aWeight['attrs']['disabled'] = 'disabled';
            $sWeight = $this->genInput($aWeight);
            if($bLocked) {
                $aHidden = ['type' => 'hidden', 'name' => $aWeight['name'], 'value' => $aWeight['value']];
                $sWeight .= $this->genInput($aHidden);
            }
            $aTmplVarsSubentries[] = ['js_object' => $sJsObject, 'input_text' => $sInput, 'input_weight' => $sWeight];
        }

        return $this->_oModule->_oTemplate->parseHtmlByName('form_subentries.html', array(
            'bx_repeat:subentries' => $aTmplVarsSubentries,
            'btn_add' => $this->genCustomInputSubentriesButton($aInput)
        ));
    }
    
    protected function genCustomInputSubentriesText($aInput, $mixedValue = '')
    {
        $aInput['type'] = 'text';
        $aInput['name'] .= '[]';
        $aInput['value'] = $mixedValue;
        $aInput['attrs']['class'] = 'bx-def-margin-sec-top-auto';
        
        return $this->genInput($aInput);
    }

    protected function genCustomInputSubentriesHidden($aInput, $mixedValue = '')
    {
        $aInput['type'] = 'hidden';
        $aInput['name'] .= '_ids[]';
        $aInput['value'] = $mixedValue;

        return $this->genInput($aInput);
    }

    protected function genCustomInputSubentriesButton($aInput)
    {
        $sName = $aInput['name'];

        $aInput['type'] = 'button';
        $aInput['name'] .= '_add';
        $aInput['value'] = _t('_bx_polls_form_entry_input_subentries_add');
        $aInput['attrs']['class'] = 'bx-def-margin-sec-top';
        $aInput['attrs']['onclick'] = $this->_oModule->_oConfig->getJsObject('form') . ".subentryAdd(this, '" . $sName . "');";

        return $this->genInputButton($aInput);
    }
}

/** @} */
