<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

define('BX_DOL_STUDIO_METHOD_DEFAULT', 'post');

class BxDolStudioForm extends BxBaseFormView
{
    function __construct($aInfo, $oTemplate)
    {
        parent::__construct($aInfo, $oTemplate !== false ? $oTemplate : BxDolStudioTemplate::getInstance());

        $this->_sCheckerHelper = isset($this->aParams['checker_helper']) ? $this->aParams['checker_helper'] : 'BxDolStudioFormCheckerHelper';
    }

    /**
     * Studio's own forms keep their labels above the fields, whatever the site's forms use.
     */
    public function getLabelStyle()
    {
        return BxDolForm::LABEL_STYLE_REGULAR;
    }

    /**
     * Studio's own forms keep the asterisk on every required field.
     */
    public function getRequiredMark()
    {
        return BxDolForm::REQUIRED_MARK_REQUIRED;
    }

    function initChecker($aValues = array (), $aSpecificValues = array())
    {
        parent::initChecker($aValues, $aSpecificValues);

        if($this->isSubmitted() && !$this->_isValid)
            $this->processTranslationsValues();
    }

    function insert($aValsToAdd = array(), $isIgnore = false)
    {
        $sAction = 'insert';
        $this->processTranslationsKey($sAction);

        $mixedResult = parent::insert($aValsToAdd, $isIgnore);
        if($mixedResult !== false)
            $this->processTranslations($sAction);

        return $mixedResult;
    }

    function update($val, $aValsToAdd = array(), &$aTrackTextFieldsChanges = null)
    {
        return $this->updateRowAndTranslations($val, $aValsToAdd, false, $aTrackTextFieldsChanges);
    }

    private function updateRowAndTranslations($val, $aValsToAdd, bool $bRequireChange, &$aTrackTextFieldsChanges = null)
    {
        $sAction = 'update';
        $this->processTranslationsKey($sAction);

        $mixedResult = parent::update($val, $aValsToAdd, $aTrackTextFieldsChanges);
        // A new binding must change the row. A translated body alone can legitimately leave it unchanged.
        if ($mixedResult === false || ($bRequireChange && !$mixedResult)) {
            return false;
        }

        return $mixedResult + (int)$this->processTranslations($sAction);
    }

    /**
     * The same title can be used by many items. Leave the original key in its
     * category and bind only the edited item to a new Custom translation.
     */
    public function updateBuilderItem($aItem, $aExtra = [])
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $sTable = $this->aParams['db']['table'];
        $aEdits = $this->getBuilderEdits($sTable, $aItem);
        $aOwn = $oLanguage->getOwnBuilderLabels(array_intersect_key($aItem, $aEdits));
        $aChanged = [];
        $aCreated = [];
        $aUpdates = [];
        $bSaved = false;

        try {
            foreach ($aEdits as $sField => $aEdit) {
                if (!$aEdit['values']) {
                    $aChanged[$sField] = '';
                    continue;
                }
                if (in_array($aItem[$sField] ?? '', $aOwn, true)) {
                    $aUpdates[$aItem[$sField]] = $aEdit['changes'];
                    continue;
                }

                $sKey = '_sys_builder_label_' . (int)$aItem['id'] . '_' . bin2hex(random_bytes(10));
                $aCreated[$sField] = $sKey;
                if (!$oLanguage->addLanguageString($sKey, $aEdit['values'], 0, BX_DOL_LANGUAGE_CATEGORY_CUSTOM, false)) {
                    return false;
                }
                $aChanged[$sField] = $sKey;
            }

            $mixedResult = $this->updateRowAndTranslations((int)$aItem['id'], $aChanged + $aExtra, !empty($aChanged));
            $bSaved = $mixedResult !== false;
            if (!$bSaved) {
                return false;
            }
            return $oLanguage->saveBuilderTranslations($aUpdates) ? $mixedResult + (int)!empty($aUpdates) : false;
        } finally {
            if (!$bSaved) {
                $oLanguage->removeBuilderLabels($sTable, [$aCreated], false);
            } elseif ($aChanged || $aUpdates) {
                $oLanguage->removeBuilderLabels($sTable, [array_intersect_key($aItem, $aChanged)], false);
                $oLanguage->compileLanguage();
            }
        }
    }

    // Read the key from the stored row. Ignore the hidden input, even on unchanged labels.
    protected function getBuilderEdits($sTable, $aItem)
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $aLanguages = $oLanguage->getLanguagesInfo();
        $aEdits = [];
        foreach (BxDolStudioLanguagesUtils::BUILDER_LABELS[$sTable] as $sField) {
            if (!in_array($this->aInputs[$sField]['type'] ?? '', ['text_translatable', 'textarea_translatable'], true)) {
                continue;
            }
            unset($this->aInputs[$sField]);
            $sKey = $aItem[$sField] ?? '';
            $aStrings = $sKey !== '' ? $oLanguage->getLanguageString($sKey) : [];
            $aValues = $aChanges = [];
            foreach ($aLanguages as $aLanguage) {
                $iId = $aLanguage['id'];
                $sOld = $aStrings[$iId]['string'] ?? '';
                $sValue = BxDolForm::getSubmittedValue($sField . '-' . $aLanguage['name'], $this->aFormAttrs['method']);
                $aValues[$iId] = is_string($sValue) ? $sValue : $sOld;
                if ($aValues[$iId] !== $sOld) {
                    $aChanges[$iId] = $sValue;
                }
            }
            if ($aChanges) {
                $aEdits[$sField] = [
                    'values' => array_filter($aValues, static fn($sValue) => $sValue !== '') ? $aValues : [],
                    'changes' => $aChanges,
                ];
            }
        }
        return $aEdits;
    }

    function updateWithVisibility($iId)
    {
        $iVisibleFor = BxDolStudioUtils::getVisibilityValue($this->getCleanValue('visible_for'), $this->getCleanValue('visible_for_levels'));
        BxDolForm::setSubmittedValue('visible_for_levels', $iVisibleFor, $this->aFormAttrs['method']);
        unset($this->aInputs['visible_for']);

        return $this->update($iId);
    }

    function getCleanValue ($sName)
    {
        $aResult = parent::getCleanValue($sName);

        $a = isset($this->aInputs[$sName]) ? $this->aInputs[$sName] : false;
        if($a && !empty($a['reverse']) && !empty($a['values']))
            $aResult = array_diff(array_keys($a['values']), (is_array($aResult) ? $aResult : array()));

        return $aResult;
    }

    protected function processTranslations($sType = 'insert')
    {
        $bResult = false;
        foreach($this->aInputs as $sName => $aInput) {
            if(!in_array($aInput['type'], array('text_translatable', 'textarea_translatable', 'list_translatable')))
                continue; 

            if($aInput['type'] == 'list_translatable') {
                $iIndex = (int)$this->getCleanValue($sName . '_ind');
                for($i = 0; $i < $iIndex; $i++) 
                    if($this->_processTranslationsByName($sType, $sName . '_' . $i) !== false)
                        $bResult = true;

                continue;
            }

            if($this->_processTranslationsByName($sType, $sName) !== false)
                $bResult = true;
        }

        return $bResult;
    }

    protected function _processTranslationsByName($sType, $sName)
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();

        $aType2Method = array(
            'insert' => 'addLanguageString',
            'update' => 'updateLanguageString'
        );

        $bResult = false;

        $sKey = $this->getCleanValue($sName);
        if(empty($sKey))
            return $bResult;

        $aValues = $this->getTranslationsValues($sType, $sName);
        foreach($aValues as $iLanguageId => $sString)
            if($oLanguage->{$aType2Method[$sType]}($sKey, $sString, $iLanguageId))
                $bResult = true;

        return $bResult;
    }

    protected function processTranslationsKey($sType = 'insert')
    {
        foreach($this->aInputs as $sName => $aInput) {
            if(!in_array($aInput['type'], array('text_translatable', 'textarea_translatable', 'list_translatable'))) 
                continue;

            if($aInput['type'] == 'list_translatable') {
                $iIndex = (int)$this->getCleanValue($sName . '_ind');
                for($i = 0; $i < $iIndex; $i++)
                    $this->_processTranslationsKeyByName($sType, $sName . '_' . $i);

                continue;
            }

            $this->_processTranslationsKeyByName($sType, $sName);
        }
    }

    protected function _processTranslationsKeyByName($sType, $sName)
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();

        //--- Fill in the Key if some values are available only. 
        $sKey = '';
        $sKeyDefault = $this->getCleanValue($sName);

        $aValues = $this->getTranslationsValues($sType, $sName, true);
        if(!empty($aValues) && is_array($aValues))
            $sKey = $this->getTranslationsKey($sType, $sName, $sKeyDefault);

        //--- Remove Key if it exists but no values for him
        if(empty($sKey) && !empty($sKeyDefault)) 
            $oLanguage->deleteLanguageString($sKeyDefault);

        BxDolForm::setSubmittedValue($sName, $sKey, $this->aFormAttrs['method']);
    }
            
    protected function processTranslationsValues()
    {
        //print_r($this->aInputs);
        foreach($this->aInputs as $sName => $aInput) {
            if (!isset($aInput['type'])){
                unset($this->aInputs[$sName]);
                unset($aInput);
            }
        }
        
        foreach($this->aInputs as $sName => $aInput) {
            if(!in_array($aInput['type'], array('text_translatable', 'textarea_translatable', 'list_translatable')))
                continue;

            if($aInput['type'] == 'list_translatable')
                $this->_processTranslationsValuesByNameList($sName, (int)$this->getCleanValue($sName . '_ind'));
            else 
                $this->_processTranslationsValuesByName($sName);
        }
    }

    protected function _getTranslationsValuesByName($sName)
    {
        $aResults = array();

        $aLanguages = BxDolStudioLanguagesUtils::getInstance()->getLanguages();
        foreach($aLanguages as $sLangName => $sLangTitle)
            $aResults[$sLangName] = BxDolForm::getSubmittedValue($sName . '-' . $sLangName, $this->aFormAttrs['method']);

        return $aResults;
    }

    protected function _processTranslationsValuesByName($sName)
    {
        $this->aInputs[$sName]['values'] = $this->_getTranslationsValuesByName($sName);
    }

    protected function _processTranslationsValuesByNameList($sName, $iIndex)
    {
        for($i = 0; $i < $iIndex; $i++)
            $this->aInputs[$sName]['values'][$i] = $this->_getTranslationsValuesByName($sName . '_' . $i);
    }

    protected function getTranslationsKey($sType, $sName, $sValue)
    {
        $iRand = time();
        $sPrefixDefault = "_sys_form_input";

        $sName = BxDolStudioUtils::getSystemName(trim($sName));

        $sResult = '';
        switch($sType) {
            case 'insert':
                $sValue = !empty($sValue) ? BxDolStudioUtils::getSystemName($sValue) : $sPrefixDefault;
                $sResult = $sValue . '_' . $sName . '_' . $iRand;
            break;

            case 'update':
                $sResult = !empty($sValue) ? $sValue : $sPrefixDefault . '_' . $sName . '_' . $iRand;
                break;
        }

        return $sResult;
    }

    protected function getTranslationsValues($sType, $sName, $bCheckEmpty = false)
    {
        $aLanguages = BxDolStudioLanguagesUtils::getInstance()->getLanguagesInfo();

        $aResults = array();
        foreach($aLanguages as $aLanguage) {
            $sString = BxDolForm::getSubmittedValue($sName . '-' . $aLanguage['name'], $this->aFormAttrs['method']);
            if(($bCheckEmpty && empty($sString)) || (!$bCheckEmpty &&  $sString === false))
                continue;

            $aResults[$aLanguage['id']] = $sString;
        }

        return $aResults;
    }
}

class BxDolStudioFormCheckerHelper extends BxDolFormCheckerHelper
{
    static public function checkSegment ($s, $mValMin, $mValMax)
    {
        if(is_array($s)) {
            foreach($s as $mVal) {
                $mVal = (float)$mVal;
                if($mVal < $mValMin || $mVal > $mValMax)
                    return false;
            }

            return true;
        }

        $mVal = (float)$s;
        return $mVal >= $mValMin && $mVal <= $mValMax ? true : false;
    }

    function checkAvailTranslatable($sVal, $aName, $sMethod = BX_DOL_STUDIO_METHOD_DEFAULT, $bAll = true)
    {
        if(empty($sMethod) || empty($aName))
            return false;

        $aLanguages = BxDolStudioLanguagesUtils::getInstance()->getLanguages();

        foreach($aLanguages as $sLangName => $sLangTitle) {
            $sValue = BxDolForm::getSubmittedValue($aName . '-' . $sLangName, $sMethod);
            $bValue = parent::checkAvail($sValue);

            if($bAll && !$bValue)
                return $sLangName;
            if(!$bAll && $bValue)
                return true;
        }

        return $bAll ? true : false;
    }

    function checkLengthTranslatable($sVal, $iLenMin, $iLenMax, $aName, $sMethod = BX_DOL_STUDIO_METHOD_DEFAULT, $bAll = true)
    {
        if(empty($sMethod) || empty($aName))
            return false;

        $aLanguages = BxDolStudioLanguagesUtils::getInstance()->getLanguages();

        foreach($aLanguages as $sLangName => $sLangTitle) {
            $sValue = BxDolForm::getSubmittedValue($aName . '-' . $sLangName, $sMethod);
            $bValue = parent::checkLength($sValue, $iLenMin, $iLenMax);

            if($bAll && !$bValue)
                return $sLangName;
            if(!$bAll && $bValue)
                return true;
        }

        return $bAll ? true : false;
    }

    function checkTemplate($sVal)
    {
        return strlen($sVal) > 0 && BxDolModuleQuery::getInstance()->isEnabled($sVal);
    }

    /**
     * "Who can join" (sys_account_join): one of its choices. Invitation only needs the Invitations app, which is
     * installed along when the site doesn't have it yet; the choice isn't saved when that fails.
     */
    public function checkJoinMode($sVal)
    {
        if(!in_array($sVal, [BxDolAccount::JOIN_OPEN, BxDolAccount::JOIN_INVITE, BxDolAccount::JOIN_CLOSED], true))
            return false;

        if($sVal != BxDolAccount::JOIN_INVITE || BxDolModuleQuery::getInstance()->isEnabledByName('bx_invites'))
            return true;

        $aResult = BxDolStudioInstallerUtils::getInstance()->perform('boonex/invites/', 'install', ['auto_enable' => true]);
        if(!isset($aResult['code']) || $aResult['code'] != BX_DOL_STUDIO_IU_RC_SUCCESS)
            return false;

        $aModule = BxDolModuleQuery::getInstance()->getModuleByName('bx_invites', false);
        return !empty($aModule['enabled']);
    }
}

/** @} */
