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

    public function serviceBrowseFavorite($iProfileId = 0, $aParams = [])
    {
        $oFavorite = $this->getObjectFavorite();
        if(!$oFavorite)
            return '';

        if(!$oFavorite->usesPrivateLists())
            return parent::serviceBrowseFavorite($iProfileId, $aParams);

        $iOwner = (int)bx_get_logged_profile_id();
        if(!$iOwner || (int)($iProfileId ?: bx_get('profile_id') ?: $iOwner) !== $iOwner)
            return '';

        $aParams['user'] = $iOwner;
        if(!isset($aParams['list_id']) && bx_get('list_id') !== false)
            $aParams['list_id'] = (int)bx_get('list_id');

        $bEmpty = $aParams['empty_message'] ?? true;
        unset($aParams['empty_message']);
        $aBlock = $this->_serviceBrowse('favorite', $aParams, BX_DB_PADDING_DEF, $bEmpty);
        if($this->_bIsApi || !is_array($aBlock) || !isset($aBlock['content']))
            return $aBlock;

        $aLists = $oFavorite->getQueryObject()->getList(['type' => 'all', 'author_id' => $iOwner, 'need_default' => true]);
        if(count($aLists) > 1)
            $aBlock['content'] = $this->_oTemplate->getFavoriteFilters($oFavorite, $aLists, $iOwner, $aParams['list_id'] ?? null) . $aBlock['content'];

        return $aBlock;
    }

    // The shared list services include public sharing and list metadata.
    public function serviceBrowseFavoriteLists($iProfileId = 0, $aParams = [])
    {
        return $this->serviceBrowseFavorite($iProfileId, $aParams);
    }

    public function serviceFavoritesListInfo($aParams = [])
    {
        return false;
    }

    public function serviceFavoritesListActions()
    {
        return false;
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
