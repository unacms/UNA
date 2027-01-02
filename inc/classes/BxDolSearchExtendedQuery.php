<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolSearchExtendedQuery extends BxDolDb
{
    public function __construct($aObject = array())
    {
        parent::__construct();
    }

    static public function getSearchObject($sObject)
    {
        $oDb = BxDolDb::getInstance();

        $sQuery = $oDb->prepare("SELECT * FROM `sys_objects_search_extended` WHERE `object` = ?", $sObject);

        $aObject = $oDb->getRow($sQuery);
        if(!$aObject || !is_array($aObject))
            return false;

        $aObject['fields'] = self::getSearchFields($aObject);
        $aObject['sortable_fields'] = self::getSearchSortableFields($aObject);
        return $aObject;
    }

    /**
     * Resolve an opt-in against the registered forms, never against request metadata.
     * Recheck the view displays for the current reader, outside the shared search field cache.
     */
    public static function getNestedFields(array $aConfig): array
    {
        $sParent = $aConfig['OBJECT_FORM_ENTRY'] ?? '';
        if (!$sParent || empty($aConfig['OBJECT_FORM_ENTRY_DISPLAY_VIEW']))
            return [];

        $aParent = BxDolFormQuery::getFormObject($sParent);
        if (empty($aParent['active']) || empty($aParent['params']) || $aParent['table'] !== ($aConfig['TABLE_ENTRIES'] ?? '')
            || $aParent['key'] !== ($aConfig['FIELD_ID'] ?? '')
            || !BxDolDb::getInstance()->isValidFieldName($aParent['table'], true)
            || !BxDolDb::getInstance()->isValidFieldName($aParent['key'], true))
            return [];

        $aParams = unserialize($aParent['params'], ['allowed_classes' => false]);
        $aNames = $aParams['searchable_nested_forms'] ?? [];
        if (!$aNames || !is_array($aNames))
            return [];

        $aView = BxDolFormQuery::getFormArray($sParent, $aConfig['OBJECT_FORM_ENTRY_DISPLAY_VIEW']);
        $aFields = [];
        foreach ($aView['inputs'] ?? [] as $sName => $aInput) {
            if ($aInput['type'] !== 'nested_form' || (!in_array($sName, $aNames, true) && !in_array($aInput['value'], $aNames, true))
                || !empty($aInput['privacy']) || !BxDolForm::isVisible($aInput))
                continue;

            $sObject = $aInput['value'];
            $aChild = BxDolFormQuery::getFormObject($sObject);
            if (empty($aChild['active']) || $aChild['parent_form'] !== $sParent || $aChild['module'] !== $aParent['module'])
                continue;

            $oForm = self::nestedObject($aConfig, $sName, $aChild);
            if (!$oForm)
                continue;

            $aFields += self::getChildFields($sName, $aInput, $aChild, $oForm);
        }
        return $aFields;
    }

    private static function nestedObject(array $aConfig, string $sName, array $aChild): ?BxDolForm
    {
        $oRegistered = BxDolForm::getObjectInstance($aChild['object'], $aChild['object']);
        if (!$oRegistered)
            return null;

        foreach (['OBJECT_FORM_ENTRY_DISPLAY_ADD', 'OBJECT_FORM_ENTRY_DISPLAY_EDIT'] as $sDisplay) {
            if (empty($aConfig[$sDisplay]))
                continue;
            $oParent = BxDolForm::getObjectInstance($aChild['parent_form'], $aConfig[$sDisplay], false, 'nested_search');
            $aInput = $oParent->aInputs[$sName] ?? [];
            if (($aInput['type'] ?? '') !== 'nested_form' || $aInput['value'] !== $aChild['object'] || !empty($aInput['privacy']))
                continue;

            // The entry form represents a ghost either as a form or as the registered
            // child form's definition. Reject markup, unrelated forms and stale mappings.
            $oGhost = $aInput['ghost_template'] ?? null;
            if (is_array($oGhost) && ($oGhost['params']['db']['table'] ?? '') === $aChild['table']
                && ($oGhost['params']['db']['key'] ?? '') === $aChild['key'])
                $oGhost = $oRegistered;

            if ($oGhost instanceof BxDolForm && ($oGhost->aParams['object'] ?? '') === $aChild['object']
                && ($oGhost->aParams['db']['table'] ?? '') === $aChild['table']
                && ($oGhost->aParams['db']['key'] ?? '') === $aChild['key'])
                return $oGhost;
        }
        return null;
    }

    private static function getChildFields(string $sName, array $aInput, array $aChild, BxDolForm $oForm): array
    {
        $oDb = BxDolDb::getInstance();
        $sTable = $aChild['table'];
        if (!$oDb->isValidFieldName($sName, true) || str_contains($sName, '__') || !$oDb->isValidFieldName($sTable, true)
            || !$oDb->isTableExists($sTable))
            return [];

        $aColumns = $oDb->getFields($sTable)['original'];
        if (!in_array('content_id', $aColumns, true) || !in_array($aChild['key'], $aColumns, true))
            return [];

        $aView = BxDolFormQuery::getFormArray($aChild['object'], $aChild['object'] . '_view');
        $aFields = [];
        foreach ($aView['inputs'] ?? [] as $sColumn => $aField) {
            $aEdit = $oForm->aInputs[$sColumn] ?? [];
            if (!$aEdit || $aField['type'] === 'hidden' || !empty($aField['privacy']) || !empty($aEdit['privacy']) || !BxDolForm::isVisible($aField)
                || !$oDb->isValidFieldName($sColumn, true) || !in_array($sColumn, $aColumns, true)
                || in_array($sColumn, ['content_id', $aChild['key']], true))
                continue;

            $sType = $aEdit['type'];
            if (!isset(BxDolSearchExtended::$TYPE_TO_OPERATOR[$sType], BxDolSearchExtended::$TYPE_TO_TYPE_SEARCH[$sType]) || !in_array($sType, BxDolSearchExtended::$SEARCHABLE_TYPES, true)
                || BxDolSearchExtended::$TYPE_TO_OPERATOR[$sType][0] === 'locate')
                continue;

            $sField = 'nested__' . $sName . '__' . $sColumn;
            $aFields[$sField] = [
                'group' => $sName, 'heading' => $aInput['caption'], 'table' => $sTable, 'column' => $sColumn,
                'name' => $sField, 'active' => 1, 'caption' => $aField['caption_src'], 'info' => $aField['info_src'],
                'search_type' => BxDolSearchExtended::$TYPE_TO_TYPE_SEARCH[$sType][0],
                'search_operator' => BxDolSearchExtended::$TYPE_TO_OPERATOR[$sType][0],
                'search_value' => in_array($sType, ['checkbox', 'switcher'], true) ? $aEdit['value'] : '',
                'values' => $aEdit['values'] ?? [], 'pass' => $aEdit['db']['pass'] ?? '',
            ];
        }
        return $aFields;
    }

    static public function getSearchSortableFields($aObject)
    {
        $oDb = BxDolDb::getInstance();
        $sQueryFields = "SELECT * FROM `sys_search_extended_sorting_fields` WHERE `object` = :object ORDER BY `order`";
        $aQueryFieldsBindings = array('object' => $aObject['object']);
        $aFields = $oDb->getAll($sQueryFields, $aQueryFieldsBindings);
        //--- Get fields
        if(empty($aFields) || !is_array($aFields)) {
            $mFields = BxDolContentInfo::getObjectInstance($aObject['object_content_info'])->getSortableFieldsExtended();
            if (!empty($mFields)){
                $iOrder = 0;
                foreach($mFields as $sField => $aField) {
                    $bResult = (int)$oDb->query("INSERT INTO `sys_search_extended_sorting_fields`(`object`, `name`, `direction`, `caption`, `active`, `order`) VALUES(:object, :name, :direction, :caption, :active, :order)", array(
                            'object' => $aObject['object'], 
                            'name' => $aField['name'],
                            'direction' => $aField['direction'],
                            'caption' => isset($aField['caption']) ? $aField['caption'] : 'none',
                            'active' => 1,
                            'order' => $iOrder++
                        )) > 0;
                }
            }    
        }
        return $aFields;
    }
    
    static public function getSearchFields($aObject)
    {
        $oDb = BxDolDb::getInstance();

        $sQueryFields = "SELECT * FROM `sys_search_extended_fields` WHERE `object` = :object ORDER BY `order`";
        $aQueryFieldsBindings = array('object' => $aObject['object']);
        $aFields = $oDb->getAll($sQueryFields, $aQueryFieldsBindings);

        //--- Get fields
        if(empty($aFields) || !is_array($aFields)) {
            $aFields = BxDolContentInfo::getObjectInstance($aObject['object_content_info'])->getSearchableFieldsExtended();
            if(empty($aFields) || !is_array($aFields))
                return array();

            $oLanguage = BxDolStudioLanguagesUtils::getInstance();
            $aLangIds = array_keys($oLanguage->getLanguages(true));

            $iOrder = 0;
            foreach($aFields as $sField => $aField) {
                $iNow = time();
                $sCaptionKey = (!empty($aField['caption']) ? $aField['caption'] : '_sys_form_input_' . $sField) . '_' . $iNow;
                $sInfoKey = (!empty($aField['info']) ? $aField['info'] : '_sys_form_input_' . $sField . '_info') . '_' . $iNow;
                $sSearchType = isset($aField['search_type']) ? $aField['search_type'] : reset(BxDolSearchExtended::$TYPE_TO_TYPE_SEARCH[$aField['type']]);
                $sSearchValue =  isset($aField['search_value']) ? $aField['search_value'] : (in_array($aField['type'], array('checkbox', 'switcher')) ? $aField['value'] : '');
                if ($sSearchType == 'datepicker_range_age' || $sSearchType == 'datepicker_range'){
                    $sSearchValue =  BxDolService::getSerializedService($aObject['module'], 'get_search_options', array($sField, $aField['type'], $sSearchType));
                }
                $iActive = isset($aField['active']) ? (int)$aField['active'] : 1;

                $bResult = (int)$oDb->query("INSERT INTO `sys_search_extended_fields`(`object`, `name`, `type`, `caption`, `info`, `values`, `pass`, `search_type`, `search_value`, `search_operator`, `active`, `order`) VALUES(:object, :name, :type, :caption, :info, :values, :pass, :search_type, :search_value, :search_operator, :active, :order)", array(
                    'object' => $aObject['object'], 
                    'name' => $sField,
                    'type' => $aField['type'],
                    'caption' => $sCaptionKey,
                    'info' => $sInfoKey,
                    'values' => $aField['values'],
                    'pass' => $aField['pass'],
                    'search_type' => $sSearchType,
                    'search_value' => $sSearchValue, 
                    'search_operator' => isset($aField['search_operator']) ? $aField['search_operator'] : reset(BxDolSearchExtended::$TYPE_TO_OPERATOR[$aField['type']]),
                    'active' => $iActive,
                    'order' => $iOrder++
                )) > 0;

                if($bResult) {
                    $aCaptionValues = !empty($aField['caption']) ? $oLanguage->getLanguageString($aField['caption']) : array();
                    $aCaptionSystemValues = !empty($aField['caption_system']) ? $oLanguage->getLanguageString($aField['caption_system']) : array();
                    $aInfoValues = !empty($aField['info']) ? $oLanguage->getLanguageString($aField['info']) : array();

                    foreach($aLangIds as $iLangId) {
                        $sCaptionValue = '';
                        if(isset($aCaptionValues[$iLangId]) && !empty($aCaptionValues[$iLangId]['string']))
                            $sCaptionValue = $aCaptionValues[$iLangId]['string'];
                        if(empty($sCaptionValue) && isset($aCaptionSystemValues[$iLangId]) && !empty($aCaptionSystemValues[$iLangId]['string']))
                            $sCaptionValue = $aCaptionSystemValues[$iLangId]['string'];
                        $oLanguage->addLanguageString($sCaptionKey, $sCaptionValue, $iLangId, 0, false);

                        $sInfoValue = '';
                        if(isset($aInfoValues[$iLangId]) && !empty($aInfoValues[$iLangId]['string']))
                            $sInfoValue = $aInfoValues[$iLangId]['string'];
                        $oLanguage->addLanguageString($sInfoKey, $sInfoValue, $iLangId, 0, false);
                    }
                }
            }

            $oLanguage->compileLanguage(0, true);

            $aFields = $oDb->getAll($sQueryFields, $aQueryFieldsBindings);
        }

        //--- Process fields
        foreach ($aFields as $iIndex => $aField) {
            //--- Process field Values            
            if(!empty($aField['values'])) {
                if(strncmp(BX_DATA_LISTS_KEY_PREFIX, $aField['values'], 2) === 0) {
                    $sList = trim($aField['values'], BX_DATA_LISTS_KEY_PREFIX . ' ');
                    $aFields[$iIndex] = array_merge($aField, array(
                    	'values' => BxDolFormQuery::getDataItems($sList),
                    	'values_list_name' => $sList,
                    ));
                }
                else if(BxDolService::isSerializedService($aField['values']))
                    $aFields[$iIndex]['values'] = BxDolService::callSerialized($aField['values']);
                else
                    $aFields[$iIndex]['values'] = unserialize($aField['values']);
            }
        }

        return $aFields;
    }

    public function deleteFields($aWhere)
    {
        if(empty($aWhere))
    		return false;

        $sWhereClause = $this->arrayToSQL($aWhere, ' AND ');

        $aFields = $this->getAll("SELECT * FROM `sys_search_extended_fields` WHERE " . $sWhereClause);
        if(!empty($aFields) && is_array($aFields)) {
            $oLanguage = BxDolStudioLanguagesUtils::getInstance();

            foreach($aFields as $aField) {
                if(!empty($aField['caption']))
                    $oLanguage->deleteLanguageString($aField['caption'], 0, false);

                if(!empty($aField['info']))
                    $oLanguage->deleteLanguageString($aField['info'], 0, false);
            }

            $oLanguage->compileLanguage(0, true);
        }

        return $this->query("DELETE FROM `sys_search_extended_fields` WHERE " . $sWhereClause);
    }
    
    public function deleteSortableFields($aWhere)
    {
        if(empty($aWhere))
    		return false;

        $sWhereClause = $this->arrayToSQL($aWhere, ' AND ');
        
        return $this->query("DELETE FROM `sys_search_extended_sorting_fields` WHERE " . $sWhereClause);
    }
}

/** @} */
