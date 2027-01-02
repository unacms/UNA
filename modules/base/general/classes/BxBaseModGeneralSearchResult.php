<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGeneral Base classes for modules
 * @ingroup     UnaModules
 *
 * @{
 */

define('BX_SYS_PER_PAGE_BROWSE_SHOWCASE', 32);

class BxBaseModGeneralSearchResult extends BxTemplSearchResult
{
    protected $oModule;
    protected $sFilterName;
    protected $bShowcaseView = false;
    protected $aUnitViews = array();
    protected $sUnitViewDefault = 'gallery';

    function __construct($sMode = '', $aParams = array())
    {
        $this->_sMode = $sMode;
        $this->_aParams = $aParams;

        parent::__construct();
    }

    function getMain()
    {
        if(!$this->oModule)
            $this->oModule = BxDolModule::getInstance($this->getModuleName());

        return $this->oModule;
    }

    function getContentInfoObject()
    {
        return BxDolContentInfo::getObjectInstance($this->getContentInfoName());
    }
    
    function getFieldsOwn()
    {
        $mixedFields = getParam($this->getModuleName() . '_browse_fields_own');
        if(empty($mixedFields))
            return false;

        if(($aFields = json_decode($mixedFields, true)) !== null)
            return $aFields;

        $sDelimiter = ',';
        if(strpos($mixedFields, $sDelimiter) !== false)
            return explode($sDelimiter, $mixedFields);

        return false;
    }

    function getFieldsJoin($sJoin)
    {
        $mixedFields = getParam($this->getModuleName() . '_browse_fields_join');
        if(empty($mixedFields))
            return false;

        return ($aJoins = json_decode($mixedFields, true)) !== null && !empty($aJoins[$sJoin]) ? $aJoins[$sJoin] : false;
    }

    function getRssUnitLink (&$a)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        return bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $a[$CNF['FIELD_ID']]));
    }

    function getRssPageUrl ()
    {
        if (false === parent::getRssPageUrl())
            return false;

        $oPermalinks = BxDolPermalinks::getInstance();
        return bx_absolute_url($oPermalinks->permalink($this->aCurrent['rss']['link']));
    }

    function rss ()
    {
        if (!isset($this->aCurrent['rss']))
            return '';

        $this->aCurrent['paginate']['perPage'] = empty($this->oModule->_oConfig->CNF['PARAM_NUM_RSS']) ? 10 : getParam($this->oModule->_oConfig->CNF['PARAM_NUM_RSS']);

        return parent::rss();
    }

    /**
     * Empty list: "Nothing here yet", and a button to add the module's first entry for a viewer who
     * may add one.
     */
    public function getEmptyStateApi()
    {
        $aState = parent::getEmptyStateApi();

        // The module's own title ("No groups yet") when it has one: `_<module name>_txt_empty_title`.
        $sTitle = '_' . $this->getMain()->getName() . '_txt_empty_title';
        if (_t($sTitle) !== $sTitle) {
            $aState['title'] = $sTitle;
        }

        // Lists that fill as someone joins, follows or favorites, or as people come online: no "add"
        // button. The line says how the viewer's own list fills ("What you join shows here"), so it
        // is only for the viewer's list (its owner param); someone else's list keeps the title.
        $aPersonal = [
            'joined_entries' => ['_sys_txt_empty_list_text_joined', 'joined_profile'],
            'connections' => ['_sys_txt_empty_list_text_connections', 'profile'],
            'followed_entries' => ['_sys_txt_empty_list_text_followed', 'followed_profile'],
            'favorite' => ['_sys_txt_empty_list_text_favorite', 'user'],
            'online' => ['_sys_txt_empty_list_text_online', ''],
        ];
        if (isset($aPersonal[$this->_sMode])) {
            [$sText, $sOwnerParam] = $aPersonal[$this->_sMode];
            if ($sOwnerParam === '' || $this->isViewersList($sOwnerParam)) {
                $aState['text'] = $sText;
            }
            return $aState;
        }

        $oModule = $this->getMain();
        $CNF = &$oModule->_oConfig->CNF;
        // Only a module whose members add entries themselves has the 'create entry' action
        // (Channels, made from hashtags, has an add page but no action: asking would stop the request).
        $aActions = [];
        if (!empty($CNF['URI_ADD_ENTRY']) && isLogged()) {
            BxDolAclQuery::getInstance()->getActions(['type' => 'by_names_and_module', 'value' => 'create entry', 'module' => $oModule->getName()], $aActions, false);
        }
        if ($aActions && $oModule->checkAllowedAdd() === CHECK_ACTION_RESULT_ALLOWED) {
            $aState['text'] = '_sys_txt_empty_list_text_add';
            $aState['buttons'] = [['title' => '_sys_txt_empty_list_add', 'link' => 'page.php?i=' . $CNF['URI_ADD_ENTRY']]];
        }

        return $aState;
    }

    /**
     * Whether a list belongs to the signed-in viewer: its owner param (a profile id) is the viewer's.
     */
    protected function isViewersList($sOwnerParam)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        if ($iViewer <= 0) {
            return false;
        }

        // As the list finds its owner: a page block's `{profile_id}` marker (or no id) is 0 there,
        // which BxDolProfile takes as the viewer.
        $oOwner = BxDolProfile::getInstance((int)($this->_aParams[$sOwnerParam] ?? 0));
        return $oOwner && (int)$oOwner->id() === $iViewer;
    }

    function processingAPI ($bForceGetData = false) 
    {
        $aResult = parent::processingAPI($bForceGetData);

        if(isset($this->_aParams['filters']) && is_array($this->_aParams['filters'])) {
            $oModule = $this->getMain();

            if(!empty($this->_aParams['filters']['values']) && is_array($this->_aParams['filters']['values']))
                $aResult['params']['filters'] = $this->_aParams['filters']['values'];

            $mixedFilters = $oModule->_oTemplate->getBrowsingFilters(array_merge(['mode' => $this->_sMode], $this->_aParams));
            if($mixedFilters)
                $aResult['filters'] = $mixedFilters;
        }

        return $aResult;
    }

    protected function addCustomConditions($CNF, $oProfile, $sMode, $aParams)
    {
        $this->addConditionsForAuthorStatus($CNF);

        $this->addConditionsForCf($CNF);

        if(!empty($aParams['filter']) && is_array($aParams['filter']))
            $this->addConditionsForFilter($CNF, $sMode, $aParams);

        $this->addConditionsForSearchFilters($CNF, $aParams);

        $this->addConditionsForCategory($CNF, $sMode, $aParams);
    }

    /**
     * Filter standard module browse modes by `?category=<value>` so category links stay inside
     * the module's home page (keeping the Categories block visible and active state intact) on
     * both web and NEO API requests.
     */
    protected function addConditionsForCategory($CNF, $sMode, $aParams)
    {
        if(empty($CNF['OBJECT_CATEGORY']))
            return;

        if(!in_array($sMode, ['recent', 'public', 'featured', 'top', 'popular', 'updated', 'upcoming', 'past', 'alphabetical', 'new', 'latest', 'recommended'], true))
            return;

        $mixedCategory = null;
        if(is_array($aParams) && isset($aParams['category']) && $aParams['category'] !== '' && $aParams['category'] !== false) {
            $mixedCategory = $aParams['category'];
        }
        elseif($this->_isCategoryRequestForModule($CNF)) {
            $mixedCategory = bx_get('category');
        }

        if($mixedCategory === null || $mixedCategory === false || $mixedCategory === '')
            return;

        $sCategory = (string)bx_process_input($mixedCategory);
        if($sCategory === '')
            return;

        $oCategory = BxDolCategory::getObjectInstance($CNF['OBJECT_CATEGORY']);
        if(!$oCategory)
            return;

        $oCategory->setSearchCondition($this, $sCategory);

        if(!is_array($this->_aParams))
            $this->_aParams = [];
        $this->_aParams['category'] = $sCategory;

        if(!in_array('category', $this->aGetParams, true))
            $this->aGetParams[] = 'category';
    }

    protected function _isCategoryRequestForModule($CNF)
    {
        $mixedCategory = bx_get('category');
        if($mixedCategory === false || $mixedCategory === null || $mixedCategory === '')
            return false;

        $sModule = $this->getModuleName();
        $aBlock = BxDolPage::getBlockProcessing();
        if(!empty($aBlock['object'])) {
            $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
            if(is_array($aPage) && !empty($aPage['module']))
                return $aPage['module'] === $sModule;
        }

        $sPageUri = (string)bx_get('i');
        if($sPageUri !== '' && !empty($CNF['URL_HOME'])) {
            parse_str((string)parse_url($CNF['URL_HOME'], PHP_URL_QUERY), $aQuery);
            if(($aQuery['i'] ?? '') === $sPageUri)
                return true;
        }

        return false;
    }

    /**
     * Search-form values posted as params.filters ({title: "toy"}).
     * Operators come from the module's extended search fields, so a value
     * is applied only when that field is an active search field on the entries table.
     */
    protected function addConditionsForSearchFilters($CNF, $aParams)
    {
        $aValues = [];
        if(!empty($aParams['filters']['values']) && is_array($aParams['filters']['values']))
            $aValues = $aParams['filters']['values'];
        elseif(!empty($aParams['filters']) && is_array($aParams['filters']) && !isset($aParams['filters']['onclick']))
            $aValues = $aParams['filters'];

        if(!$aValues || !($sModule = $this->getModuleName()))
            return;

        $sTable = !empty($CNF['TABLE_ENTRIES']) ? $CNF['TABLE_ENTRIES'] : ($this->aCurrent['table'] ?? '');
        if($sTable === '')
            return;

        $oDb = BxDolDb::getInstance();
        $aFields = $oDb->getPairs(
            "SELECT `name`, `search_operator` FROM `sys_search_extended_fields` WHERE `object` = :object AND `active` = 1",
            'name',
            'search_operator',
            ['object' => $sModule]
        );
        if(empty($aFields) || !is_array($aFields))
            return;

        foreach($aValues as $sName => $mixedValue) {
            if(!is_string($sName) || !isset($aFields[$sName]) || !$oDb->isValidFieldName($sName, true))
                continue;

            $sOperator = $aFields[$sName];
            if($sOperator === '' || $this->_isSearchFilterEmpty($mixedValue))
                continue;

            if(!$oDb->isFieldExists($sTable, $sName))
                continue;

            $aRestriction = [
                'field' => $sName,
                'table' => $sTable,
                'operator' => $sOperator,
                'value' => $mixedValue,
            ];

            switch($sOperator) {
                case 'like':
                case '=':
                    if(is_array($mixedValue))
                        continue 2;
                    break;

                case 'in':
                case 'not in':
                    $aRestriction['value'] = is_array($mixedValue) ? $mixedValue : [$mixedValue];
                    break;

                case 'between':
                    if(!is_array($mixedValue))
                        continue 2;
                    break;

                default:
                    continue 2;
            }

            $this->aCurrent['restriction']['search_' . $sName] = $aRestriction;
        }
    }

    protected function _isSearchFilterEmpty($mixedValue)
    {
        if($mixedValue === null || $mixedValue === '' || $mixedValue === false)
            return true;

        if(!is_array($mixedValue))
            return false;

        foreach($mixedValue as $mixedItem)
            if(!$this->_isSearchFilterEmpty($mixedItem))
                return false;

        return true;
    }

    protected function addConditionsForAuthorStatus($CNF)
    {
        if (empty($CNF['FIELD_AUTHOR']))
            return;

        $this->aCurrent['restriction']['statusAuthor'] = [
            'value' => 'active',
            'field' => 'status',
            'operator' => '=',
            'table' => 'sys_profiles',
        ];

        $this->aCurrent['join']['statusAuthor'] = [
            'type' => 'INNER',
            'table' => 'sys_profiles',
            'mainField' => $CNF['FIELD_AUTHOR'],
            'mainFieldFunc' => 'ABS',
            'onField' => 'id',
            'joinFields' => array(),
        ];
    }

    protected function addConditionsForCf($CNF)
    {
        if(empty($CNF['FIELD_CF']))
            return;

        $oCf = BxDolContentFilter::getInstance();
        if(!$oCf->isEnabled()) 
            return;

        $aConditions = $oCf->getConditions($this->aCurrent['table'], $CNF['FIELD_CF']);
        if(!empty($aConditions) && is_array($aConditions))
            $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aConditions);
    }
    
    protected function addConditionsForFilter($CNF, $sMode, $aParams)
    {
        $aFilter = $aParams['filter'];
        $oDb = BxDolDb::getInstance();

        if(empty($aFilter['field']) || !$oDb->isValidFieldName($aFilter['field'], true) || empty($aFilter['value']))
            return;

        $aOperators = ['=', '!=', '<>', '<', '>', '<=', '>=', 'like', 'in', 'not in', 'between'];
        $sOperator = '=';
        if(isset($aFilter['operator'])) {
            if(!is_string($aFilter['operator']))
                return;

            $sOperator = strtolower(trim($aFilter['operator']));
            if(!in_array($sOperator, $aOperators, true))
                return;
        }

        $sTable = $this->aCurrent['table'] ?? '';
        if(isset($aFilter['table'])) {
            if(!is_string($aFilter['table']))
                return;

            switch($aFilter['table']) {
                case 'table':
                    $sTable = $this->aCurrent['table'] ?? '';
                    break;

                case 'tableSearch':
                    $sTable = $this->aCurrent['tableSearch'] ?? '';
                    break;

                default:
                    return;
            }
        }

        if(!$oDb->isValidFieldName($sTable, true))
            return;

        if(!$oDb->isFieldExists($sTable, $aFilter['field']))
            return;

        $mixedValue = $aFilter['value'];
        if(in_array($sOperator, ['like', '=', '!=', '<>', '<', '>', '<=', '>='], true) && is_array($mixedValue))
            return;

        if($sOperator === 'between' && !is_array($mixedValue))
            return;

        $this->aCurrent['restriction']['filter'] = [
            'value' => $mixedValue,
            'field' => $aFilter['field'],
            'operator' => $sOperator,
            'table' => $sTable,
        ];
    }

    /**
     * Add conditions for private content
     */
    protected function addConditionsForPrivateContent($CNF, $oProfile, $aCustomGroup = array()) 
    {
        // default is bProcessPrivateContent = 1, 
        // so private items are shown as empty boxes with "Private" title

        // we can show public content when privacy object is available
        
        if(empty($CNF['OBJECT_PRIVACY_VIEW']))
            return;

        $oPrivacy = BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']);
        if(!$oPrivacy)
            return;

        // for posts in some context we need to show all items, not only public content
        if (!empty($this->aCurrent['restriction']['context']['value']) || !empty($this->aCurrent['restriction']['author']['value'])) {
            $this->setProcessPrivateContent(true);
            return;
        }

        // build condition to show only public content
        $aCondition = $oPrivacy->getContentPublicAsCondition($oProfile ? $oProfile->id() : 0, $aCustomGroup);
        if(empty($aCondition) || !is_array($aCondition))
            return;

        if(isset($aCondition['restriction'])) {
            $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aCondition['restriction']);
            $this->aPrivateConditionsIndexes['restriction'] = array_keys($aCondition['restriction']);
        }
        if(isset($aCondition['join'])) {
            $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aCondition['join']);
            $this->aPrivateConditionsIndexes['join'] = array_keys($aCondition['join']);
        }

        $this->setProcessPrivateContent(false);
    }

    /** Use the page containing the block, never the API endpoint or a module's unrelated home. */
    public function getGuestBrowseLinks($aBlock)
    {
        $aPaging = $this->aCurrent['paginate'] ?? [];
        if($this->bShowcaseView || empty($aPaging['num']) || empty($aPaging['perPage']) || empty($aBlock['object']) ||
            !empty($this->aCurrent['api_request_url']) || ($_GET['type'] ?? '') !== '' ||
            isset($_GET['search']) || isset($_GET['keyword']) || isset($_GET['profile_id']) ||
            isset($_GET['ownerName']) || isset($_GET['userID']) ||
            (empty($aPaging['on_top']) && isset($aPaging['on_bottom']) && !$aPaging['on_bottom']))
            return [];

        $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
        if(!$aPage || $aPage['module'] !== $this->oModule->getName() || !is_a($aPage['override_class_name'], BxBaseModGeneralPageBrowse::class, true) ||
            $aPage['url'] !== 'page.php?i=' . $aPage['uri'])
            return [];

        $aParams = ['start' => '{start}', 'per_page' => '{per_page}'];
        if(isset($_GET['category'])) {
            $iCategory = filter_var($_GET['category'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if(!$iCategory)
                return [];
            $aParams['category'] = $iCategory;
        }

        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($aPage['url']));
        $oPaginate = new BxTemplPaginate([
            'page_url' => bx_append_url_params($sUrl, $aParams, false),
            'num' => $aPaging['num'],
            'per_page' => $aPaging['perPage'],
            'start' => $aPaging['start'] ?? 0,
        ]);
        return $oPaginate->getPageLinks();
    }

    function showPagination($bAdmin = false, $bChangePage = true, $bPageReload = true)
    {
        if($this->bShowcaseView) {
            return '';
        }

        $sPagination = parent::showPagination($bAdmin, $bChangePage, $bPageReload);
        if(empty($sPagination)) {
            return '';
        }

        if(!$bAdmin && ($iBlockId = $this->_getBrowseScrollBlockId())) {
            $this->oModule->_oTemplate->addJs(['modules/base/general/js/|browse-scroll.js']);
            $sPagination = $this->oModule->_oTemplate->parseHtmlByName('browse_scroll.html', [
                'block_id' => $iBlockId,
                'paginate' => $sPagination,
            ]);
        }

        return $sPagination;
    }

    protected function _getBrowseScrollBlockId()
    {
        $aPaging = $this->aCurrent['paginate'] ?? [];
        if($this->_bLiveSearch || !empty($aPaging['on_top']) || !($aPaging['on_bottom'] ?? true) ||
            getParam('sys_browse_infinite_scroll') !== 'on') {
            return 0;
        }

        // Embedded lists on unrelated pages must keep their own paging behavior.
        $aBlock = BxDolPage::getBlockProcessing();
        if(empty($aBlock['id']) || empty($aBlock['object']) || empty($this->oModule)) {
            return 0;
        }

        $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
        return $aPage && $aPage['module'] === $this->oModule->getName() &&
            is_a($aPage['override_class_name'], BxBaseModGeneralPageBrowse::class, true) ? (int)$aBlock['id'] : 0;
    }

    protected function getItemPerPageInShowCase ()
    {
        $iPerPageInShowCase = (int)getParam('sys_per_page_browse_showcase');

        $CNF = &$this->oModule->_oConfig->CNF;
        if(isset($CNF['PARAM_PER_PAGE_BROWSE_SHOWCASE']))
            $iPerPageInShowCase = (int)getParam($CNF['PARAM_PER_PAGE_BROWSE_SHOWCASE']);

        if(!$iPerPageInShowCase)
            $iPerPageInShowCase = BX_SYS_PER_PAGE_BROWSE_SHOWCASE;

        return $iPerPageInShowCase;
    }

    function displayResultBlock()
    {
        if ($this->bShowcaseView) {
            $this->addContainerClass(array('bx-base-unit-showcase-wrapper'));
            $this->aCurrent['paginate']['perPage'] = $this->getItemPerPageInShowCase();
            $this->oModule->_oTemplate->addCss(array(BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'flickity/|flickity.css'));
            $this->oModule->_oTemplate->addJs(array('flickity/flickity.pkgd.min.js','modules/base/general/js/|showcase.js'));
        }

        return parent::displayResultBlock();
    }

    function displaySearchBox ($sContent, $sPaginate = '')
    {
        $aResult = parent::displaySearchBox($sContent, $sPaginate);

        if(isset($this->_aParams['filters']) && is_array($this->_aParams['filters']))
            $aResult['buttons'] = [
                ['title' => _t('_Filters'), 'href' => 'javascript:void(0)', 'onclick' => 'javascript:' . $this->_aParams['filters']['onclick']]
            ];

        return $aResult;
    }

    function applyContainerId()
    {
        if(empty($this->aCurrent['name']) || empty($this->_sMode))
            return parent::applyContainerId();

        return str_replace('_', '-', $this->aCurrent['name'] . '-search-result-block-' . $this->_sMode);
    }

    function decodeDataAPI($a, $sMethod = 'getDataAPI')
    {
        if(!is_array($a))
            return $a;

        $bExtendedUnits = getParam('sys_api_extended_units') == 'on';

        foreach($a as $i => $r)
            $a[$i] = $this->oModule->$sMethod($r, ['extended' => $bExtendedUnits]);

        return $a;
    }

    protected function _updateCurrentForFollowedContexts($sMode, $aParams, &$oProfileContext)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(empty($aParams['followed_contexts']))
            return false;

        $iProfileId = (int)$aParams['followed_contexts'];
        $aContextTypes = array_keys(bx_srv('system', 'get_modules_by_type', ['context', ['name_as_key' => true]]));
        $aContextIds = BxDolConnection::getObjectInstance('sys_profiles_subscriptions')->getConnectedContentByType($iProfileId, $aContextTypes);

        $this->aCurrent['restriction']['context'] = [
            'value' => array_map(function($iValue) {
                return -$iValue;
            }, $aContextIds),
            'field' => $CNF['FIELD_ALLOW_VIEW_TO'],
            'operator' => 'in',
        ];

        if(!empty($aParams['per_page']))
            $this->aCurrent['paginate']['perPage'] = is_numeric($aParams['per_page']) ? (int)$aParams['per_page'] : (int)getParam($aParams['per_page']);

        $this->sBrowseUrl = '';
        $this->aCurrent['title'] = '';
        unset($this->aCurrent['rss']);

        return true;
    }

    function _getPseudFromParam ()
    {
        $mixedPseud = getParam($this->getModuleName() . '_browse_pseud');
        if(empty($mixedPseud))
            return false;

        if(($aPseud = json_decode($mixedPseud, true)) !== null)
            return $aPseud;

        return false;
    }
}

/** @} */
