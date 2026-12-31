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

        $this->aClasses = array_intersect_key($this->aClasses, ['sys_pages' => true]);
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
        $sKeyword = bx_process_input(bx_get('keyword'));

        $sUnitTemplate = '';
        if($this->_bLiveSearch)
            $sUnitTemplate = 'unit_live_search.html';

        $sResult = '';
        foreach ($this->aChoice as $sKey => $aValue) {
            if (!$this->_sMetaType && !$aValue['GlobalSearch'])
                continue;

            if ($sKey === 'sys_pages') {
                if ($this->_sMetaType)
                    continue;

                $oPages = $this->getSearchResultObject($sKey);
                $oPages->setId($aValue['id']);
                $oPages->setLiveSearch($this->_bLiveSearch);
                $oPages->setSingleSearch(count($this->aChoice) === 1);
                $oPages->setCenterContentUnitSelector(false);
                $oPages->setCustomSearchCondition($this->_aCustomSearchCondition);
                $oPages->aCurrent = array_replace_recursive($oPages->aCurrent, $this->_aCustomCurrentCondition);
                if (isset($this->_aCustomCurrentCondition['paginate']['start']))
                    $oPages->aCurrent['paginate']['forceStart'] = (int)$this->_aCustomCurrentCondition['paginate']['start'];
                $sResult .= $this->_bRawProcessing ? $oPages->processingRaw() : $oPages->processing();
                continue;
            }

            $aResults = $this->_oModule->serviceSearchSimple($sKeyword, $sKey);
            if((int)$aResults['total'] == 0 || empty($aResults['hits']))
                continue;

            $sContent = '';
            foreach ($aResults['hits'] as $aResult) {
                if (!isset($aResult['_index']))
                    continue;
                list ($sHost, $sObject) = explode('@', $aResult['_index']);
                if (empty($sObject))
                    continue;
                if (!($oContentInfo = BxDolContentInfo::getObjectInstance($sObject)))
                    continue;
                $sContent .= $oContentInfo->getContentSearchResultUnit($aResult['_id'], $sUnitTemplate);
            }

            $sResult .= $this->_oModule->_oTemplate->parseHtmlByName('search_results_block.html', array(
                'id' => $aValue['id'],
                'content' => DesignBoxContent(_t($aValue['title']), $sContent, BX_DB_PADDING_DEF)
            ));
        }

        return $sResult;
    }
}

/** @} */
