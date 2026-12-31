<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

class BxBasePagesSearchResult extends BxTemplSearchResult
{
    protected $_aLastSearch;
    protected $_sBlockCondition;

    function __construct()
    {
        parent::__construct();

        $this->aCurrent = array(
            'name' => 'sys_pages',
            'module_name' => 'system',
            'title' => _t('_sys_pages'),
            'table' => 'sys_pages_blocks',
            'ownFields' => array('text_updated`, MAX(`text_updated`) AS `updated_max'),
            'searchFields' => array('text'),
            'restriction' => array(
                'visible_for_levels' => array('value' => '', 'field' => 'visible_for_levels', 'operator' => '&'),
                'page_levels' => ['field' => 'visible_for_levels', 'operator' => '&', 'table' => 'sys_objects_page'],
                'active' => ['value' => 1, 'field' => $this->_bIsApi ? 'active_api' : 'active', 'operator' => '='],
                'url' => array('value' => 'n/a', 'field' => 'url', 'operator' => 'not empty value', 'table' => 'sys_objects_page'),
            ),
            'join' => array(
                'albums' => array(
                    'type' => 'INNER',
                    'table' => 'sys_objects_page',
                    'mainField' => 'object',
                    'onField' => 'object',
                    'joinFields' => array('id', 'title', 'url', 'module'),
                    'groupTable' => 'sys_objects_page', 
                    'groupField' => 'object',
                ),
            ),
            'paginate' => array('perPage' => 10, 'start' => 0),
            'sorting' => 'last',
            'ident' => 'id',
            'added' => 'id'
        );

        $this->sBrowseUrl = BX_DOL_SEARCH_KEYWORD_PAGE;

        $iBit = isAdmin() ? null : BxDolAcl::getInstance()->getMemberLevelBit();
        foreach (['visible_for_levels', 'page_levels'] as $sKey)
            $this->aCurrent['restriction'][$sKey]['value'] = $iBit;
    }

    public function setConditionParams()
    {
        $this->_aLastSearch = null;
        unset($this->aCurrent['restriction']['keyword']);
        parent::setConditionParams();
    }

    public function getRestriction()
    {
        if (empty($this->aCurrent['restriction']['keyword']['value']))
            $this->aCurrent['restriction']['keyword'] = ['field' => 'id', 'operator' => 'nothing', 'value' => 1];
        return parent::getRestriction();
    }

    /** Match before the parent groups pages and applies its paging and counts. */
    public function getSearchFieldsCond($aFields, $sKeyword, $sPseud = '')
    {
        $iLang = BxDolLanguages::getInstance()->getCurrentLangId();
        $iBit = $this->aCurrent['restriction']['visible_for_levels']['value'];
        $aKey = [$sKeyword, $iLang, $iBit, bx_get_logged_profile_id()];
        if ($this->_aLastSearch === $aKey)
            return $this->_sBlockCondition;

        $aBlocks = BxDolPageSearchQuery::blocks($iLang, $iBit, $sKeyword, $this->_bIsApi);
        $aWords = preg_split('/\s+/u', trim($sKeyword), -1, PREG_SPLIT_NO_EMPTY);
        $aIds = $aPages = $aDocuments = [];
        $oIndex = $aWords ? $this->getPageIndex() : null;
        foreach ($aBlocks as $aBlock) {
            $bMatch = $aBlock['type'] === 'wiki' || self::containsWords($aBlock['body'], $aWords);
            if (!$bMatch && (!$oIndex || !$aBlock['public_web'] || $aBlock['override_class_name'] !== ''))
                continue;
            $sObject = $aBlock['object'];
            if (!isset($aPages[$sObject]))
                $aPages[$sObject] = $this->canOpenPage($aBlock);
            if (!$aPages[$sObject])
                continue;
            if ($bMatch)
                $aIds[] = $aBlock['id'];
            else
                $aDocuments[$aBlock['document']] = $aBlock['id'];
        }
        // A search backend may add matches, but only for a current, visible text revision.
        if ($aDocuments) {
            foreach (array_chunk($aDocuments, 128, true) as $aBatch) {
                $aHits = $oIndex->searchPageBlocks($sKeyword, array_keys($aBatch));
                if (!is_array($aHits))
                    break;
                foreach ($aHits as $sHit)
                    if (is_string($sHit) && isset($aBatch[$sHit]))
                        $aIds[] = $aBatch[$sHit];
            }
        }
        $this->_sBlockCondition = BxDolPageSearchQuery::condition($aIds);
        $this->_aLastSearch = $aKey;

        return $this->_sBlockCondition;
    }

    protected function getPageIndex()
    {
        $sModule = 'bx_elasticsearch';
        if (getParam('sys_lock_from_unauthenticated') || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return null;

        $oModule = BxDolModule::getInstance($sModule);
        return $oModule && $oModule->serviceIsConfigured() && method_exists($oModule, 'searchPageBlocks') ? $oModule : null;
    }

    protected static function containsWords($sText, $aWords)
    {
        $iOffset = 0;
        foreach ($aWords as $sWord) {
            $iFound = mb_stripos($sText, $sWord, $iOffset, 'UTF-8');
            if ($iFound === false)
                return false;
            $iOffset = $iFound + get_mb_len($sWord);
        }
        return !empty($aWords);
    }

    protected function canOpenPage($aBlock)
    {
        if (BxDolPage::isLockedFromUnauthenticated($aBlock['uri']) || BxDolPage::isLockedFromNoProfile($aBlock['uri'])
            || preg_match('/{.*?}/', _t($aBlock['title'])))
            return false;

        if ($aBlock['override_class_name'] === '')
            return true;
        $oPage = BxDolPage::getObjectInstance($aBlock['object']);
        return $oPage && $oPage->isAvailablePage() === true && $oPage->isVisiblePage() === true;
    }

    function displaySearchUnit($aData)
    {
        $sModule = $aData['module'];
        $sIcon = 'file-text';
        if ('system' == $sModule || 'custom' == $sModule) {
            $sModule = '';
        }
        elseif (($oModule = BxDolModule::getInstance($aData['module'])) && isset($oModule->_oConfig->CNF)) {
            $CNF = $oModule->_oConfig->CNF;
            if (isset($CNF['T']['txt_sample_single']))
                $sModule = _t($CNF['T']['txt_sample_single']);
            if (isset($CNF['ICON']))
                $sIcon = $CNF['ICON'];
        }
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($aData['url']));
        
        $sTitle = _t($aData['title']);
        if (preg_match ('/{.*?}/', $sTitle))
            return '';
        
        $aVars = array(
            'title' => $sTitle,
            'content_url' => $sUrl,
            'updated' => $aData['updated_max'] ? bx_time_js($aData['updated_max']) : '',
            'ts' => $aData['updated_max'],
            'module_name' => $sModule,
            'icon' => $sIcon,
        );
        if ($this->_bLiveSearch) {
            $sTemplate = 'search_pages_results_live.html';
        }
        else {
            $sTemplate = 'search_pages_results.html';
        }
        return BxDolTemplate::getInstance()->parseHtmlByName($sTemplate, $aVars);
    }

    function getAlterOrder()
    {
        if($this->aCurrent['sorting'] == 'last')
            return BxDolPageSearchQuery::newestFirst();

        return array();
    }
}

/** @} */
