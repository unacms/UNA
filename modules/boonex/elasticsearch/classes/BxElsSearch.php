<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    ElasticSearch ElasticSearch
 * @ingroup     UnaModules
 *
 * @{
 */

class BxElsSearch extends BxTemplSearch
{
    protected $_sModule;
    protected $_oModule;

    public function __construct ($aChoice = '')
    {
        parent::__construct($aChoice);

        $this->aClasses = array();
        $this->aChoice = array();

        $this->_sModule = 'bx_elasticsearch';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        $aSystems = BxDolContentInfo::getSystems();
        foreach($aSystems as $aSystem) 
            $this->aClasses[$aSystem['name']] = array_merge($aSystem, array(
                'GlobalSearch' => 1
            ));

        if (is_array($aChoice) && !empty($aChoice))
            foreach ($aChoice as $sValue) {
                if (!isset($this->aClasses[$sValue]))
                    continue;

                $this->aChoice[$sValue] = $this->aClasses[$sValue];
            }
        else
            $this->aChoice = $this->aClasses;
    }

    public function response ()
    {
        $sKeyword = bx_process_input($this->_aCustomSearchCondition['keyword'] ?? bx_get('keyword'));

        $sUnitTemplate = '';
        if($this->_bLiveSearch)
            $sUnitTemplate = 'unit_live_search.html';

        $sResult = '';
        foreach ($this->aChoice as $sKey => $aValue) {
            if (!$this->_sMetaType && !$aValue['GlobalSearch'])
                continue;

            $aResults = $this->_oModule->serviceSearchSimple($sKeyword, $sKey);
            if(empty($aResults['hits']) || !is_array($aResults['hits']))
                continue;

            $oContentInfo = BxDolContentInfo::getObjectInstance($sKey);
            if(!$oContentInfo)
                continue;

            $sSuffix = '@' . $sKey;
            $sContent = '';
            foreach ($aResults['hits'] as $aResult) {
                if(!isset($aResult['_index'], $aResult['_id']) || !is_scalar($aResult['_id']))
                    continue;
                if(!is_string($aResult['_index']) || !str_ends_with($aResult['_index'], $sSuffix))
                    continue;

                $sContent .= $oContentInfo->getContentSearchResultUnit($aResult['_id'], $sUnitTemplate);
            }

            // A comment can be indexed while its parent is hidden from this reader.
            if($sContent === '')
                continue;

            $sResult .= $this->_oModule->_oTemplate->parseHtmlByName('search_results_block.html', array(
                'id' => $aValue['id'],
                'content' => DesignBoxContent(_t($aValue['title']), $sContent, BX_DB_PADDING_DEF)
            ));
        }

        return $sResult;
    }
}

/** @} */
