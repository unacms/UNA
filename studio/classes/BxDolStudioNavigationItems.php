<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

class BxDolStudioNavigationItems extends BxTemplStudioGrid
{
    private const LABEL_FIELDS = ['title_system', 'title', 'title_attr'];

    protected $sModule = '';
    protected $sSet = '';

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->oDb = new BxDolStudioNavigationQuery();

        $sModule = bx_get('module');
        if(!empty($sModule)) {
            $this->sModule = bx_process_input($sModule);
            $this->_aQueryAppend['module'] = $this->sModule;
        }

        $sSet = bx_get('set');
        if(!empty($sSet)) {
            $this->sSet = bx_process_input($sSet);
            $this->_aQueryAppend['set'] = $this->sSet;
        }
    }

    function deleteById($iId)
    {
        $iId = (int)$iId;

        $aItem = array();
        $iItem = $this->oDb->getItems(array('type' => 'by_id', 'value' => $iId), $aItem);
        if($iItem != 1 || empty($aItem))
            return false;

        return $this->deleteByItem($aItem);
    }

    function deleteByItem(&$aItem)
    {
        if(is_numeric($aItem['icon']) && (int)$aItem['icon'] != 0) {
            if(!BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES)->deleteFile((int)$aItem['icon'], 0))
                return false;
        }

        if((int)$this->_delete($aItem['id']) <= 0)
            return false;

        if ($this->removeUnusedLabels(array_intersect_key($aItem, array_flip(self::LABEL_FIELDS)))) {
            BxDolStudioLanguagesUtils::getInstance()->compileLanguage();
        }

        return true;
    }

    /**
     * The same title can be used by many items. Leave the original key in its
     * category and bind only the edited item to a new Custom translation.
     */
    protected function saveItem($oForm, $aItem)
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $aLanguages = $oLanguage->getLanguagesInfo();
        $aChanged = [];
        $aCreated = [];
        $bSaved = false;

        try {
            foreach (self::LABEL_FIELDS as $sField) {
                if (!isset($oForm->aInputs[$sField])) {
                    continue;
                }

                // Read the key from the stored row, never from the hidden form field.
                $aStrings = $this->changedLabel($oForm, $sField, $aItem[$sField], $aLanguages);
                unset($oForm->aInputs[$sField]);
                if ($aStrings === null) {
                    continue;
                }

                $aChanged[$sField] = '';
                if ($aStrings) {
                    $sKey = '_sys_nav_label_' . (int)$aItem['id'] . '_' . bin2hex(random_bytes(10));
                    $aCreated[] = $sKey;
                    if (!$oLanguage->addLanguageString($sKey, $aStrings, 0, BX_DOL_LANGUAGE_CATEGORY_CUSTOM, false)) {
                        return false;
                    }
                    $aChanged[$sField] = $sKey;
                }
            }

            $mixedResult = $oForm->update($aItem['id'], $aChanged);
            $bSaved = $mixedResult !== false && (!$aChanged || $mixedResult > 0);
            return $bSaved ? $mixedResult : false;
        } finally {
            if (!$bSaved) {
                $this->removeUnusedLabels($aCreated);
            } elseif ($aChanged) {
                $this->removeUnusedLabels(array_intersect_key($aItem, $aChanged));
                $oLanguage->compileLanguage();
            }
        }
    }

    // null leaves the binding alone. An empty array clears this item's label.
    protected function changedLabel($oForm, $sField, $sKey, $aLanguages)
    {
        $aStrings = $sKey !== '' ? BxDolStudioLanguagesUtils::getInstance()->getLanguageString($sKey) : [];
        $aValues = [];
        $bChanged = false;
        foreach ($aLanguages as $aLanguage) {
            $iId = $aLanguage['id'];
            $sOld = $aStrings[$iId]['string'] ?? '';
            $sValue = BxDolForm::getSubmittedValue($sField . '-' . $aLanguage['name'], $oForm->aFormAttrs['method']);
            $aValues[$iId] = is_string($sValue) ? $sValue : $sOld;
            if ($aValues[$iId] !== $sOld) {
                $bChanged = true;
            }
        }

        if (!$bChanged) {
            return null;
        }

        return array_filter($aValues, static fn($sValue) => $sValue !== '') ? $aValues : [];
    }

    protected function removeUnusedLabels($aKeys)
    {
        $bRemoved = false;
        foreach (array_unique($aKeys) as $sKey) {
            if (preg_match('/^_sys_nav_label_[0-9]+_[0-9a-f]{20}$/D', $sKey) && $this->oDb->isUnusedItemLabel($sKey)) {
                $bRemoved = BxDolStudioLanguagesUtils::getInstance()->deleteLanguageString($sKey, 0, false) || $bRemoved;
            }
        }

        return $bRemoved;
    }

    protected function _getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        if(empty($this->sSet))
            return array();

        $this->_aOptions['source'] .= $this->oDb->prepareAsString(" AND `set_name`=?", $this->sSet);
        return parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
    }
}

/** @} */
