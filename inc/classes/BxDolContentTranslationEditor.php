<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Build the allowlist from the active edit display, never from submitted field names.
 * Translation inputs have no db mapping to the source table.
 */
class BxDolContentTranslationEditor
{
    private $oModule;
    private $iId;
    private $aInputs = [];
    private $aNames = [];

    public function clearInputs($oForm)
    {
        foreach ($this->aNames as $sName) {
            unset($oForm->aInputs[$sName]);
        }
    }

    public function __construct($oModule, $iId)
    {
        $this->oModule = $oModule;
        $this->iId = (int)$iId;
    }

    private function editableRow()
    {
        if (!bx_get_logged_profile_id()) {
            return false;
        }

        $aRow = $this->oModule->_oDb->getContentInfoById($this->iId, true);
        return $aRow && $this->oModule->checkAllowedEdit($aRow) === CHECK_ACTION_RESULT_ALLOWED ? $aRow : false;
    }

    private function fields($oForm, $aRow)
    {
        $aConfig = &$this->oModule->_oConfig->CNF;
        $aFields = [];
        foreach ($aConfig['TRANSLATABLE_FIELDS'] as $sKey) {
            $sField = $aConfig[$sKey];
            $aInput = $oForm->aInputs[$sField] ?? [];
            if (!isset($aRow[$sField], $aInput['db']['pass']) || !BxDolForm::isVisible($aInput) || !$oForm->isInputVisible($aInput)
                || !empty($aInput['attrs']['disabled']) || !empty($aInput['attrs']['readonly'])
                || !in_array($aInput['type'], ['text', 'textarea'], true)
                || !in_array($aInput['db']['pass'], ['Xss', 'XssHtml'], true)) {
                continue;
            }

            $aFields[$sField] = [
                'source' => $aRow[$sField],
                'pass' => $aInput['db']['pass'],
                'input' => array_intersect_key($aInput, array_flip(['type', 'caption', 'html']))
            ];
            if (strcasecmp($aInput['checker']['func'] ?? '', 'Length') === 0) {
                $aFields[$sField]['input']['checker'] = $aInput['checker'];
                $aFields[$sField]['input']['checker']['params']['min'] = 0;
            }
        }

        if ($aFields && !empty($aConfig['OBJECT_METATAGS'])) {
            $this->addTags($aFields, $aConfig['OBJECT_METATAGS']);
        }
        return $aFields;
    }

    private function addTags(&$aFields, $sObject)
    {
        $oTags = BxDolMetatags::getObjectInstance($sObject);
        if (!$oTags || !$oTags->keywordsIsEnabled()) {
            return;
        }

        foreach ($oTags->keywordsGet($this->iId) ?: [] as $sTag) {
            $aFields[BxDolContentTranslation::tagField($sTag)] = [
                'source' => $sTag,
                'pass' => 'Xss',
                'input' => ['type' => 'text', 'caption' => _t('_sys_content_translation_tag', htmlspecialchars_adv($sTag))]
            ];
        }
    }

    public function addInputs($oForm)
    {
        $aLanguages = BxDolContentTranslation::languages();
        if (count($aLanguages) < 2 || !($aRow = $this->editableRow()) || !($aFields = $this->fields($oForm, $aRow))) {
            return;
        }

        $aExisting = [];
        $oQuery = new BxDolContentTranslationQuery();
        foreach ($oQuery->getTranslations($this->oModule->_aModule['id'], [$this->iId]) as $aTranslation) {
            $aExisting[$aTranslation['language_id']][$aTranslation['field']] = $aTranslation;
        }

        $aInputs = [];
        foreach ($aLanguages as $aLanguage) {
            $iLanguage = (int)$aLanguage['id'];
            $sPrefix = 'content_translation_' . $iLanguage . '_';
            $aInputs[$sPrefix . 'begin'] = [
                'name' => $sPrefix . 'begin',
                'type' => 'block_header',
                'caption' => _t('_sys_content_translation_language', htmlspecialchars_adv($aLanguage['title'])),
                'info' => _t('_sys_content_translation_hint'),
                'collapsable' => true,
                'collapsed' => true
            ];
            foreach ($aFields as $sField => $aField) {
                $sName = $sPrefix . $sField;
                $aOld = $aExisting[$iLanguage][$sField] ?? [];
                $sValue = $aOld['translation'] ?? '';
                $aInput = $aField['input'] + ['name' => $sName, 'value' => $sValue];
                if ($aOld && $aOld['source_hash'] !== hash('sha256', $aField['source'])) {
                    $aInput['info'] = _t('_sys_content_translation_outdated');
                }

                $aInputs[$sName] = $aInput;
                $this->aInputs[$sName] = [$iLanguage, $sField, $sValue];
            }
            $aInputs[$sPrefix . 'end'] = ['name' => $sPrefix . 'end', 'type' => 'block_end'];
        }

        $this->aNames = array_keys($aInputs);
        $iOffset = array_search('controls', array_keys($oForm->aInputs), true);
        if ($iOffset === false) {
            $iOffset = count($oForm->aInputs);
        }
        $oForm->aInputs = array_slice($oForm->aInputs, 0, $iOffset, true) + $aInputs + array_slice($oForm->aInputs, $iOffset, null, true);
    }

    public function revealErrors($oForm)
    {
        foreach ($this->aInputs as $sName => [$iLanguage]) {
            if (!empty($oForm->aInputs[$sName]['error'])) {
                $oForm->aInputs['content_translation_' . $iLanguage . '_begin']['collapsed'] = false;
            }
        }
    }

    public function prepareApiInputs(&$aInputs)
    {
        foreach ($this->aNames as $sName) {
            if (!isset($aInputs[$sName])) {
                continue;
            }

            // The apps render plain text and interpret a checker as a required field.
            // Keep validation on the server and only change the outgoing copy.
            if (isset($aInputs[$sName]['caption'])) {
                $aInputs[$sName]['caption'] = htmlspecialchars_decode($aInputs[$sName]['caption'], ENT_COMPAT);
            }
            unset($aInputs[$sName]['checker']);
        }
    }

    public function save($oForm, $iId, $mixedResult)
    {
        if (!$this->aInputs || $this->iId !== (int)$iId || !$oForm->isSubmittedAndValid()) {
            return $mixedResult;
        }

        $aRow = $this->editableRow();
        if (!$aRow) {
            return false;
        }

        return $this->saveFields($oForm, $this->fields($oForm, $aRow), $mixedResult);
    }

    private function saveFields($oForm, $aFields, $mixedResult)
    {
        $aSpecific = $oForm->getSpecificValues();
        $iModule = $this->oModule->_aModule['id'];
        $oQuery = new BxDolContentTranslationQuery();
        BxDolContentTranslation::forget($iModule, $this->iId);
        foreach ($this->aInputs as $sName => [$iLanguage, $sField, $sOld]) {
            if (!isset($aFields[$sField]) || !is_string(BxDolForm::getSubmittedValue($sName, $oForm->aFormAttrs['method'], $aSpecific))) {
                continue;
            }

            $sText = trim($oForm->getCleanValueByPass($sName, $aFields[$sField]['pass']));
            if ($sText === $sOld) {
                continue;
            }

            $sHash = hash('sha256', $aFields[$sField]['source']);
            if ($oQuery->saveTranslation($iModule, $this->iId, $iLanguage, $sField, $sHash, $sText) === false) {
                return false;
            }

            // An edit which changed only translations still needs the normal after-edit hooks.
            if (!$mixedResult) {
                $mixedResult = 1;
            }
        }
        return $mixedResult;
    }
}
