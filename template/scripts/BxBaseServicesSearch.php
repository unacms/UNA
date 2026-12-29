<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System services related to search.
 */
class BxBaseServicesSearch extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Search one enabled section with additional, module-defined conditions.
     * @code bx_srv('system', 'keyword_search_with_condition', ['bx_posts', 'garden', ['category' => 3]], 'TemplServicesSearch'); @endcode
     *
     * A search result declares keyword_filters as name => [column, comparison].
     * Only opt in public integer fields. The caller supplies values, never SQL.
     * All filters must match. Return the usual HTML units without a pager.
     */
    public function serviceKeywordSearchWithCondition($sSection, $sKeyword, $aFilters, $iStart = 0, $iPerPage = 0)
    {
        if (!is_string($sSection) || !is_string($sKeyword) || !trim($sKeyword) || !is_array($aFilters) || !$aFilters)
            return '';

        // The external search adapter does not apply database restrictions. Use the
        // section's own result class for the entire query, including its visibility rules.
        $aSection = BxDolSearch::getSections(true)[$sSection] ?? null;
        if (!$aSection)
            return '';

        $oResult = (new BxTemplSearch([$sSection]))->getSearchResultObject($sSection);
        if (!$oResult || empty($oResult->aCurrent['keyword_filters']))
            return '';

        foreach ($aFilters as $sName => $mixedValue) {
            $aRule = $oResult->aCurrent['keyword_filters'][$sName] ?? null;
            if (!is_array($aRule) || !isset($aRule[0], $aRule[1]) || (!is_int($mixedValue) && !is_string($mixedValue))
                || filter_var($mixedValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false)
                return '';

            [$sColumn, $sOperator] = $aRule;
            if (!BxDolDb::getInstance()->isValidFieldName($sColumn, true) || !in_array($sOperator, ['=', '>=', '<=', '>', '<'], true))
                return '';

            $oResult->aCurrent['restriction'][] = ['field' => $sColumn, 'operator' => $sOperator, 'value' => (int)$mixedValue];
        }

        $oResult->setId($aSection['id']);
        $oResult->setSingleSearch(true);
        $oResult->setCenterContentUnitSelector(false);
        $oResult->setCustomSearchCondition(['keyword' => $sKeyword]);
        $oResult->aCurrent['paginate']['forceStart'] = bx_api_get_start($iStart);
        $iDefault = bx_api_get_per_page(getParam('sys_per_page_search_keyword_single'), BX_DOL_SEARCH_RESULTS_PER_PAGE_DEFAULT);
        $oResult->aCurrent['paginate']['forcePerPage'] = bx_api_get_per_page($iPerPage, $iDefault);
        return $oResult->processingRaw();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-general General
     * @subsubsection bx_system_general-keyword_search keyword_search
     * 
     * @code bx_srv('system', 'keyword_search', ["bx_posts", ["keyword" => "test"}], 'TemplServicesSearch'); @endcode
     * 
     * @code {{~system:keyword_search:TemplServicesSearch["bx_posts", {"keyword":"test"}]~}} @endcode
     * @code {{~system:keyword_search:TemplServicesSearch["bx_albums", {"meta_type": "location_country", "keyword": "AU"}, "unit.html"]~}} @endcode
     * @code {{~system:keyword_search:TemplServicesSearch["bx_albums", {"meta_type": "location_country_state", "state":"NSW", "keyword": "AU"}, "unit.html"]~}} @endcode
     * @code {{~system:keyword_search:TemplServicesSearch["bx_albums", {"meta_type": "location_country_city", "state":"NSW", "city":"Manly", "keyword": "AU"}, "unit.html"]~}} @endcode
     * @code {{~system:keyword_search:TemplServicesSearch["bx_posts", {"meta_type": "mention", "keyword": 2}, "unit_gallery.html"]~}} @endcode
     * @code {{~system:keyword_search:TemplServicesSearch["bx_posts", {"cat": "bx_posts_cats", "keyword": 3}, "unit_gallery.html"]~}} @endcode
     * 
     * Search by keyword
     * @param $sSection - search object to search in, usually module name, for example: bx_posts
     * @param $aCondition - condition for search, supported conditions: 
     *          - search by keyword: ["keyword" => "test"]
     *          - search by country: ["meta_type" => "location_country", "keyword" => "AU"]
     *          - search by country and state: ["meta_type": "location_country_state", "state":"NSW", "keyword": "AU"]
     *          - search by country, state and city: ["meta_type": "location_country_city", "state":"NSW", "city":"Manly", "keyword": "AU"]
     *          - search for mentions: ["meta_type" => "mention", "keyword" => 2]
     *          - search in category: ["cat": "bx_posts_cats", "keyword": 3]
     * @param $sTemplate - template for displaying search results, for example: unit.html
     * @param $iStart - paginate, display records starting from this number
     * @param $iPerPage - paginate, display this number of records per page
     * @param $bLiveSearch - search results like in live search
     * 
     * @see BxBaseServicesSearch::serviceKeywordSearch
     */
    /** 
     * @ref bx_system_general-keyword_search "keyword_search"
     */
    public function serviceKeywordSearch ($sSection, $aCondition, $sTemplate = '', $iStart = 0, $iPerPage = 0, $bLiveSearch = 0, $bPaginate = false)
    {
        if (!$sSection || !isset($aCondition['keyword']))
            return '';

        $sClass = 'BxTemplSearch';

        $sElsName = 'bx_elasticsearch';
        $sElsMethod = 'is_configured';
        if(BxDolRequest::serviceExists($sElsName, $sElsMethod) && BxDolService::call($sElsName, $sElsMethod)) {
             $oModule = BxDolModule::getInstance($sElsName);

             bx_import('Search', $oModule->_aModule);
             $sClass = 'BxElsSearch';
        }

        $oSearch = new $sClass(array($sSection));
        $oSearch->setLiveSearch($bLiveSearch);
        $oSearch->setMetaType(isset($aCondition['meta_type']) ? $aCondition['meta_type'] : '');
        $oSearch->setCategoryObject(isset($aCondition['cat']) ? $aCondition['cat'] : '');
        $oSearch->setCustomSearchCondition($aCondition);
        if (!$bPaginate)
            $oSearch->setRawProcessing(true);
        $oSearch->setCustomCurrentCondition(array(
            'paginate' => array (
                'start' => bx_api_get_start($iStart),
                'perPage' => bx_api_get_per_page($iPerPage, BX_DOL_SEARCH_RESULTS_PER_PAGE_DEFAULT),
            )));
        if ($sTemplate)
            $oSearch->setUnitTemplate($sTemplate);
        
        return $oSearch->response();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-general General
     * @subsubsection bx_system_general-keyword_search keyword_search
     * 
     * @code bx_srv('system', 'search_keyword_form', 'TemplServicesSearch'); @endcode
     * 
     * Block with Search by Keywords Form
     *  
     * @see BxBaseServicesSearch::serviceSearchKeywordForm
     */
    /** 
     * @ref bx_system_general-keyword_search "keyword_search"
     */
    public function serviceSearchKeywordForm ()
    {
        // The search window's body (field, chips, results) for the page's query: this block has all of it then, and
        // the results block has nothing. Hashtag, location and category links, Elasticsearch and a search_keyword hook
        // keep the classic form and results.
        if($this->_isSearchWindowPage())
            return $this->_getSearchWindowPage();

        return $this->_getSearchObject()->getForm(BX_DB_PADDING_DEF, false, true);
    }
    
    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-general General
     * @subsubsection bx_system_general-keyword_search keyword_search
     * 
     * @code bx_srv('system', 'search_keyword_result', 'TemplServicesSearch'); @endcode
     * 
     * Block with Search by Keywords Results
     *  
     * @see BxBaseServicesSearch::serviceSearchKeywordResult
     */
    /** 
     * @ref bx_system_general-keyword_search "keyword_search"
     */
    public function serviceSearchKeywordResult ()
    {
        $sType = bx_process_input(bx_get('type'));
        $sKeyword = bx_process_input(bx_get('keyword'));
        $bKeyword = $sKeyword !== false;

        if(bx_is_api())
            return $this->serviceGetDataSearchApi(['params' => [
                'type' => $sType,
                'keyword' => $sKeyword,
                'section' => bx_process_input(bx_get('section')),
                'cat' => bx_process_input(bx_get('cat')),
                'filter' => $this->_getSearchApiFilterFromRequest(),
                'list' => bx_get('list') ? 1 : 0
            ]]);

        // the search window has the results, in whichever of the page's two blocks comes first
        if($this->_isSearchWindowPage())
            return $this->_getSearchWindowPage();

        $sCode = '';
        if($bKeyword) {
            $oSearch = $this->_getSearchObject();

            if(($sCode = $oSearch->response()))
                $sCode = BxDolTemplate::getInstance()->parseHtmlByName('search_result_block.html', [
                    'html_id' => 'bx-search-results-keyword',
                    'class' => 'bx-search-results-container',
                    'attrs' => '',
                    'content' => $sCode,
                    'bx_if:do_center' => [
                        'condition' => false,
                        'content' => [
                            'html_id' => '',
                            'selector_content' => ''
                        ]
                    ]
                ]);
            else
                $sCode = $oSearch->getEmptyResult();
        }

        return $sCode;
    }

    /** 
     * @ref bx_system_general-get_date_search_api "get_date_search_api"
     * @api @ref bx_system_general-get_date_search_api "get_date_search_api"
     */
    public function serviceGetDataSearchApi ($aParams)
    {
        if(!bx_is_api())
            return false;

        if(is_string($aParams))
            $aParams = bx_api_get_browse_params($aParams);

        $bForceAll = ($aParams['params']['type'] ?? '') == 'keyword';

        $aSectionsAvail = explode(',', getParam('sys_api_search_sections'));
        $aSectionsAll = BxDolDb::getInstance()->fromCache(
            'sys_global_search_pairs', 
            'getPairs', 
            'SELECT `ObjectName` AS `name`, `Title` AS `title` FROM `sys_objects_search` WHERE `GlobalSearch`=\'1\' ORDER BY `Order` ASC',
            'name', 'title'
        );

        $aSections = [];
        foreach($aSectionsAll as $sSectionName => $sSectionTitle)
            if(in_array($sSectionName, $aSectionsAvail) || $bForceAll)
                $aSections[$sSectionName] = [
                    'name' => $sSectionName,
                    'title' => _t($sSectionTitle)
                ];

        $aParamsBrowse = array_merge([
            'keyword' => '',
            'section' => '',
            'sections' => array_values($aSections),
            'start' => 0,
            'per_page' => 12,
            'live' => false
        ], !empty($aParams['params']) && is_array($aParams['params']) ? $aParams['params'] : []);

        $aParamsBrowse['start'] = bx_api_get_start($aParamsBrowse['start']);
        $aParamsBrowse['per_page'] = bx_api_get_per_page($aParamsBrowse['per_page'], 12);

        if(empty($aParamsBrowse['section']))
            $aParamsBrowse['section'] = array_keys($aSections);
        else if(is_string($aParamsBrowse['section']))
            $aParamsBrowse['section'] = explode(',', $aParamsBrowse['section']);

        $sClass = 'BxTemplSearch';
        
        $sSections = $aParamsBrowse['section'];
        if ($aParamsBrowse['live'] !== true && count($sSections) > 1){
            
            $aParamsBrowse['section'] = [];
            $aParamsBrowse['sections'] = [];
            
            $aDataRv = [];
            $aSectionsDone = [];
            foreach ($sSections as $sSection) {
                // each global search section once, however many times the client lists it
                if (!is_string($sSection) || !isset($aSectionsAll[$sSection]) || isset($aSectionsDone[$sSection]))
                    continue;
                $aSectionsDone[$sSection] = true;

                $oSearch = new $sClass($sSection);
                $oSearch->setLiveSearch(true);
                $oSearch->setDataProcessing(true);
                $oSearch->setCustomSearchCondition(['keyword' => $aParamsBrowse['keyword']]);
                $oSearch->setCustomCurrentCondition([
                    'paginate' => [
                        'forceStart' => $aParamsBrowse['start'],
                        'perPage' => $aParamsBrowse['per_page'],
                    ]
                ]);

                $aData = $oSearch->response();
                if(count($aData) > $aParamsBrowse['per_page'])
                    $aData = array_slice($aData, $aParamsBrowse['start'], $aParamsBrowse['per_page']);

                if (count($aData) > 0) {
                    $oSearchResult = $oSearch->getSearchResultObject($sSection);
                    $sSectionTitle = $oSearchResult->aCurrent['title'];

                    $aParamsBrowse['section'][] = $sSection;
                    $aParamsBrowse['sections'][] = ['name' => $sSection, 'title' => $sSectionTitle];

                    $aDataRv[] = [
                        'section' => $sSection, 
                        'section_name' => $sSectionTitle, 
                        'data' => $aData,
                        'is_profile' => bx_srv('system', 'is_module_profile', [$oSearchResult->aCurrent['module_name']])
                    ];
                }
                
            }
            return [bx_api_get_block('search_sections', [
                'data' => $aDataRv,
                'params' => $aParamsBrowse
            ])];
        }
        else{
            $oSearch = new $sClass($aParamsBrowse['section']);
            $oSearch->setLiveSearch(true);
            $oSearch->setDataProcessing(true);
            $oSearch->setCustomSearchCondition(['keyword' => $aParamsBrowse['keyword']]);

            $aCurrentCondition = [
                'paginate' => [
                    'forceStart' => $aParamsBrowse['start'],
                    'perPage' => $aParamsBrowse['per_page'],
                ]
            ];

            // date filter (from search_parse): single section only
            $aFilter = !empty($aParamsBrowse['filter']) && is_array($aParamsBrowse['filter']) ? $aParamsBrowse['filter'] : [];
            if ($aFilter && count($aParamsBrowse['section']) == 1 && ($oSearchResult = $oSearch->getSearchResultObject($aParamsBrowse['section'][0]))) {
                $aRestriction = $this->_getSearchApiFilterRestriction($oSearchResult, $aFilter);
                if ($aRestriction) {
                    $aCurrentCondition['restriction'] = $aRestriction;
                    // live search returns nothing without a keyword, a date filter alone is enough here
                    if (empty($aParamsBrowse['keyword']))
                        $oSearch->setLiveSearch(false);
                }
                else
                    unset($aParamsBrowse['filter']);
            }
            else
                unset($aParamsBrowse['filter']);

            // "all events": section without keyword and date - list the section instead of an empty live search
            if (!empty($aParamsBrowse['list']) && empty($aParamsBrowse['keyword']) && count($aParamsBrowse['section']) == 1)
                $oSearch->setLiveSearch(false);

            $oSearch->setCustomCurrentCondition($aCurrentCondition);

            //--- Several sections are joined in one union: units are built only for the rows kept below.
            $oSearch->setUnitsSlice($aParamsBrowse['start'], $aParamsBrowse['per_page']);

            $aData = $oSearch->response();
            if(count($aData) > $aParamsBrowse['per_page'])
                $aData = array_slice($aData, $aParamsBrowse['start'], $aParamsBrowse['per_page']);

            return [
                bx_api_get_block('browse', [
                    'unit' => 'search-results',  
                    'request_url' => '/api.php?r=system/get_data_search_api/TemplServicesSearch&params[]=',
                    'params' => $aParamsBrowse,
                    'data' => $aData
                ])
            ];
        }
    }

    /**
     * The search window's query and results for the apps (NEO's search window, Explore, the results page): one
     * query format for every entry point (BxDolSearchUnified::normalize), the scope with its chips, and the results:
     * "All" (a few rows of each module, with counts) or one module's page. Guest safe; every row is checked as its
     * page checks it. With `ai` and an active judge model the keyword is read first (search_parse) and fills the
     * module and date chips. With `scope_only` the results are left out.
     *
     * @code /api.php?r=system/search_window/TemplServicesSearch&params={"params":{"keyword":"garden","context":12}} @endcode
     */
    public function serviceSearchWindow ($aParams)
    {
        if(!bx_is_api())
            return false;

        if(is_string($aParams))
            $aParams = bx_api_get_browse_params($aParams);
        $aParams = !empty($aParams['params']) && is_array($aParams['params']) ? $aParams['params'] : [];

        // Hashtags share the site's tag-enabled sections, independently of the app text search list.
        $bTag = ($aParams['type'] ?? '') === 'keyword' && empty($aParams['ai']) && !isLogged()
            && is_string($aParams['keyword'] ?? null) && trim($aParams['keyword']) !== '';
        $oSearch = $bTag ? BxDolSearchUnified::forGuestTags() : BxDolSearchUnified::getInstance();
        if(!$bTag)
            $oSearch->setApiSections(true);
        $aQuery = static::applySearchAi($oSearch->normalize($aParams), !empty($aParams['ai']));
        if($bTag && $aQuery['keyword'] !== '') {
            $aQuery['type'] = 'keyword';
            $aQuery['per_page'] = $oSearch->getTagPageSize($aQuery, (int)($aParams['per_page'] ?? 0));
        }

        $aResult = [
            'query' => $oSearch->toUrlParams($aQuery),
            'scope' => $oSearch->getScope($aQuery),
        ];
        $aResult['scope']['results_url'] = bx_api_get_relative_url($aResult['scope']['results_url']);
        $aResult['strings'] = static::getSearchWindowStrings(!empty($aResult['scope']['ai']), $aResult['scope']['scope']);

        if(empty($aParams['scope_only'])) {
            $aResult['has_query'] = $oSearch->hasQuery($aQuery) ? 1 : 0;
            $aResult['results'] = $oSearch->search($aQuery, 'api');
            $aResult['request_url'] = '/api.php?r=system/search_window/TemplServicesSearch&params=';
        }

        return [bx_api_get_block('search_window', $aResult)];
    }

    protected static function getSearchPlaceholderKey($bAi)
    {
        return $bAi ? '_sys_search_window_placeholder_ai' : '_sys_search_window_placeholder';
    }

    /**
     * The words of the search window for the apps, in the viewer's language, so the apps and the site say the same:
     * `{0}` and `{1}` stand for a number and a name where they have them.
     */
    public static function getSearchWindowStrings ($bAi, $sScope)
    {
        $aKeys = [
            'title' => '_sys_search_window_title',
            'placeholder' => static::getSearchPlaceholderKey($bAi),
            'error' => '_sys_search_window_error',
            'hint' => $sScope == BxDolSearchUnified::SCOPE_GLOBAL ? '_sys_search_window_hint' : '_sys_search_window_hint_scope',
            'tab_all' => '_sys_search_window_tab_all',
            'tabs' => '_sys_search_window_tabs',
            'more' => '_sys_search_window_more',
            'empty' => '_sys_search_window_empty',
            'empty_title' => '_sys_search_window_empty_title',
            'sort' => '_sys_search_window_sort',
            'sort_best' => '_sys_search_window_sort_best',
            'sort_new' => '_sys_search_window_sort_new',
            'full' => '_sys_search_window_full',
            'open' => '_sys_search_window_open',
            'filters' => '_sys_search_window_filters',
            'filter' => '_sys_search_chip_filter',
            'me' => '_sys_search_chip_created_by_me',
            'anyone' => '_sys_search_chip_anyone',
            'find_person' => '_sys_search_chip_find_person',
            'person_placeholder' => '_sys_search_chip_created_by_placeholder',
            'any_time' => '_sys_search_chip_any_time',
            'past_week' => '_sys_search_chip_past_week',
            'past_month' => '_sys_search_chip_past_month',
            'past_year' => '_sys_search_chip_past_year',
            'starts_week' => '_sys_search_chip_starts_week',
            'starts_month' => '_sys_search_chip_starts_month',
            'all' => '_sys_search_chip_all',
            'close' => '_sys_close',
        ];

        $aResult = [];
        foreach($aKeys as $sName => $sKey)
            $aResult[$sName] = _t($sKey);

        $aResult['count'] = _t('_sys_search_window_count', '{0}');
        $aResult['show_all'] = _t('_sys_search_window_show_all', '{0}', '{1}');
        $aResult['remove'] = _t('_sys_search_chip_remove', '{0}');
        $aResult['created_by_value'] = _t('_sys_search_chip_created_by_value', '{0}');
        $aResult['in'] = _t('_sys_search_chip_in', '{0}');
        $aResult['no_results'] = _t('_sys_search_window_no_results');
        $aResult['no_results_for'] = _t('_sys_search_window_no_results_for', '{0}');

        return $aResult;
    }

    /**
     * Page block "Search" (Explore's): the search window in the page. On Explore, the apps' search page, X's way: the
     * page's other blocks (featured content) show until a search is typed, its results stand in their place then.
     * The site does the same (BxDolSearchWindow.js, explore mode).
     *
     * @code {{~system:get_block_search_window:TemplServicesSearch~}} @endcode
     */
    public function serviceGetBlockSearchWindow ()
    {
        $oSearch = BxDolSearchUnified::getInstance();

        if(bx_is_api()) {
            $oSearch->setApiSections(true);
            // a `static` item with its element's name: an app built before it draws nothing there, not an error
            $aData = [
                'element' => 'search_window',
                'mode' => 'explore',
                'query' => (object)$oSearch->toUrlParams($oSearch->normalize($_GET)),
                // the phone header's Search opens Explore with the field focused
                'focus' => bx_get('search') ? 1 : 0,
            ];
            // The guest field renders before the app requests its scope and results.
            if(!isLogged() && ($_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? '') === '1')
                $aData['placeholder'] = _t(static::getSearchPlaceholderKey(BxDolAiSearchParser::getInstance()->isAvailable()));

            return [bx_api_get_block('static', $aData)];
        }

        return (new BxTemplSearchWindow())->getPage($oSearch->normalize($_GET), 'explore');
    }

    /**
     * The site's search window parts for a query from the request (searchKeywordContent.php?window=1).
     * @param array $aIn request params
     * @return array ['query', 'chips', 'results', 'count', 'results_url']
     */
    public static function getSearchWindowParts ($aIn)
    {
        $oSearch = BxDolSearchUnified::getInstance();
        $aQuery = static::applySearchAi($oSearch->normalize($aIn), !empty($aIn['ai']));

        $aParts = (new BxTemplSearchWindow())->getParts($aQuery, false, isset($aIn['mode']) && in_array($aIn['mode'], ['page', 'explore'], true) ? $aIn['mode'] : '');
        unset($aParts['ai']);

        return $aParts;
    }

    /**
     * The AI fill: with an active judge model, a keyword typed without a module or a date is read by the search parser
     * (BxDolAiSearchParser, search_parse), which may find the module, the date and the words to look for. Without a
     * model, or when the query already has a module or a date, the query is as typed.
     */
    public static function applySearchAi ($aQuery, $bAi)
    {
        if(!$bAi || $aQuery['keyword'] === '' || $aQuery['section'] || $aQuery['date_from'] || $aQuery['tab'] !== '')
            return $aQuery;

        $oParser = BxDolAiSearchParser::getInstance();
        if(!$oParser->isAvailable())
            return $aQuery;

        // the modules global search looks in (the apps': those listed for them)
        $aSections = BxDolSearchUnified::getInstance()->getGlobalModules();
        unset($aSections['system']);

        $aParsed = $oParser->parse($aQuery['keyword'], ['sections' => $aSections, 'timezone' => $aQuery['timezone']]);
        if(empty($aParsed['judge']))
            return $aQuery;

        if(!empty($aParsed['section']) && !$aQuery['context'])
            $aQuery['section'] = [$aParsed['section']];
        if(!empty($aParsed['date']['from'])) {
            $aQuery['date_from'] = $aParsed['date']['from'];
            $aQuery['date_to'] = $aParsed['date']['to'] ?? '';
            $aQuery['date_field'] = in_array($aParsed['date']['field'] ?? '', ['starts', 'ends']) && $aQuery['section'] ? $aParsed['date']['field'] : 'created';
        }
        if(isset($aParsed['keyword']) && is_string($aParsed['keyword']))
            $aQuery['keyword'] = trim($aParsed['keyword']);

        return $aQuery;
    }

    /**
     * Natural language search query -> structured filter (section, keyword, date) via a judge AI model.
     * Guest safe. Without an active judge model the query is returned as a plain keyword.
     *
     * @code /api.php?r=system/search_parse/TemplServicesSearch&params={"params":{"query":"events on 23/09","timezone":"Europe/Berlin"}} @endcode
     */
    public function serviceSearchParse ($aParams)
    {
        if(!bx_is_api())
            return false;

        if(is_string($aParams))
            $aParams = bx_api_get_browse_params($aParams);
        $aParams = !empty($aParams['params']) && is_array($aParams['params']) ? $aParams['params'] : [];

        $sQuery = isset($aParams['query']) ? bx_process_input(trim((string)$aParams['query'])) : '';
        $sTimezone = isset($aParams['timezone']) ? bx_process_input((string)$aParams['timezone']) : '';
        $bDebug = !empty($aParams['debug']) && isAdmin();

        // extended search object (sys_objects_search_extended): fields of that object -> search_params
        $sObject = isset($aParams['object']) ? bx_process_input((string)$aParams['object'], BX_DATA_TEXT) : '';
        if($sObject !== '' && $this->_getSearchExtendedObject($sObject))
            return [bx_api_get_block('search_parse', $this->parseAiExtended($sObject, $sQuery, [
                'timezone' => $sTimezone,
                'debug' => $bDebug,
                'hint_id' => !empty($aParams['hint_id']) ? (string)$aParams['hint_id'] : '',
            ]))];

        $aSections = $this->_getSearchApiSections();

        $oParser = BxDolAiSearchParser::getInstance();
        $aResult = $oParser->parse($sQuery, [
            'sections' => $aSections,
            'timezone' => $sTimezone,
            'debug' => $bDebug,
        ]);

        $aResult['available'] = $oParser->isAvailable();
        $aResult['mode'] = 'sections';
        $aResult['sections'] = [];
        foreach($aSections as $sSectionName => $sSectionTitle)
            $aResult['sections'][] = ['name' => $sSectionName, 'title' => $sSectionTitle];

        // filter for get_data_search_api / search-keyword page
        $aResult['filter'] = $aResult['date'] ? [
            'date_field' => $aResult['date']['field'],
            'date_from' => $aResult['date']['from'],
            'date_to' => $aResult['date']['to'],
            'timezone' => $sTimezone,
        ] : null;

        return [bx_api_get_block('search_parse', $aResult)];
    }

    /**
     * Page block "AI search" (NEO element `search_ai`): one input, the query is parsed by `search_parse`
     * into section / keyword / date chips, results come from `get_data_search_api`.
     * On the site the block is drawn for an extended search object only, always as with `use_page_results`: its
     * results are the object's get_results block, of this page or of the object's search page (_getBlockSearchAiSite).
     *
     * @param $mixedParams optional; a search section (e.g. bx_events) or an extended search object
     *        (e.g. bx_market) to lock the block to, or an array:
     *        ['object' => 'bx_market', 'use_page_results' => true] - the block only produces filters
     *        and the page's own get_results block (TemplSearchExtendedServices) renders the results,
     *        exactly as the search form does it.
     *        ['object' => 'bx_market', 'rerank' => true] - the block renders the results itself and
     *        orders them by meaning (BxDolAiSearchRerank), not by the SQL order.
     */
    public function serviceGetBlockSearchAi ($mixedParams = '')
    {
        if(!bx_is_api())
            return $this->_getBlockSearchAiSite($mixedParams);

        $bUsePageResults = false;
        $bRerank = false;
        $bMultiline = false;
        $sHintId = '';
        $sPlaceholder = '';
        if(is_array($mixedParams)) {
            // the field's placeholder; empty: NEO builds one from the field captions
            $sPlaceholder = isset($mixedParams['placeholder']) && is_string($mixedParams['placeholder']) ? _t(trim($mixedParams['placeholder'])) : '';
            $bUsePageResults = !empty($mixedParams['use_page_results']);
            $bRerank = !empty($mixedParams['rerank']);
            // a growing text area instead of the one-line field
            $bMultiline = !empty($mixedParams['multiline']);
            $sSection = isset($mixedParams['object']) ? (string)$mixedParams['object'] : (isset($mixedParams['section']) ? (string)$mixedParams['section'] : '');

            // the text stays on the server: the block gets an id, search_parse reads the text by it
            $aHint = $this->_getSearchAiHintFromParams($mixedParams);
            if($aHint) {
                $sHintId = $this->_getSearchAiHintId($aHint);
                BxDolDb::getInstance()->setCache('sys_ai_search_hint_' . $sHintId, $aHint);
            }
        }
        else
            $sSection = (string)$mixedParams;

        // extended search object (e.g. bx_market): chips are the object's search fields, results via search_ai_results
        if($sSection !== '' && $this->_getSearchExtendedObject($sSection)) {
            $oParser = BxDolAiSearchExtParser::getInstance();
            $aFields = [];
            foreach($oParser->getFields($sSection) as $sName => $aField)
                $aFields[] = ['name' => $sName, 'caption' => $aField['caption'], 'kind' => $aField['kind']];

            return [bx_api_get_block('search_ai', [
                'mode' => 'extended',
                'available' => $oParser->isAvailable(),
                'object' => $sSection,
                'fields' => $aFields,
                'parse_url' => '/api.php?r=system/search_parse/TemplServicesSearch&params=',
                // true: the parsed values are pushed into the page's own get_results block as `filters`
                // (same contract as the search form); false: the block fetches and renders results itself
                'use_page_results' => $bUsePageResults ? 1 : 0,
                // semantic ordering by the judge model: with use_page_results the block swaps the page's
                // list source to search_ai_results, ranked results cannot be expressed as form filters
                'rerank' => $bRerank && BxDolAiSearchRerank::getInstance()->isAvailable() ? 1 : 0,
                'multiline' => $bMultiline ? 1 : 0,
                'hint_id' => $sHintId,
                'placeholder' => $sPlaceholder,
                'results_url' => '/api.php?r=system/search_ai_results/TemplServicesSearch&params=',
            ])];
        }

        $aSections = $this->_getSearchApiSections();
        $sSection = $sSection && isset($aSections[$sSection]) ? $sSection : '';

        $aSectionsList = [];
        foreach($aSections as $sSectionName => $sSectionTitle)
            $aSectionsList[] = ['name' => $sSectionName, 'title' => $sSectionTitle];

        return [bx_api_get_block('search_ai', [
            'mode' => 'sections',
            'available' => BxDolAiSearchParser::getInstance()->isAvailable(),
            'section' => $sSection,
            'sections' => $aSectionsList,
            'parse_url' => '/api.php?r=system/search_parse/TemplServicesSearch&params=',
            'search_url' => '/api.php?r=system/get_data_search_api/TemplServicesSearch&params=',
            'results_url' => '/search-keyword',
            'multiline' => $bMultiline ? 1 : 0,
            'placeholder' => $sPlaceholder,
        ])];
    }

    /**
     * Results of an extended search object for search_params produced by search_parse (or edited via chips).
     * Only field names of the object are accepted; type and operator are taken from the object's field
     * definitions, never from the client. Guest safe (the module's own privacy conditions apply).
     *
     * @code /api.php?r=system/search_ai_results/TemplServicesSearch&params={"params":{"object":"bx_market","search_params":{"cat":{"value":[3]}},"start":0,"per_page":12}} @endcode
     */
    public function serviceSearchAiResults ($aParams)
    {
        if(!bx_is_api())
            return false;

        if(is_string($aParams))
            $aParams = bx_api_get_browse_params($aParams);
        $aParams = !empty($aParams['params']) && is_array($aParams['params']) ? $aParams['params'] : [];

        $sObject = isset($aParams['object']) ? bx_process_input((string)$aParams['object'], BX_DATA_TEXT) : '';
        $iStart = bx_api_get_start($aParams['start'] ?? 0);
        $iPerPage = bx_api_get_per_page($aParams['per_page'] ?? 12, 12);

        $aObject = $sObject !== '' ? $this->_getSearchExtendedObject($sObject) : false;
        $oSearch = $aObject ? BxDolSearchExtended::getObjectInstance($sObject) : false;
        if(!$oSearch || !$oSearch->isEnabled())
            return [bx_api_get_msg(_t('Not Found'), ['ext' => ['msg_type' => 'result']])];

        $aFields = [];
        foreach($aObject['fields'] as $aField)
            if(!empty($aField['active']))
                $aFields[$aField['name']] = $aField;

        $aSearchParams = [];
        $aClient = !empty($aParams['search_params']) && is_array($aParams['search_params']) ? $aParams['search_params'] : [];
        foreach($aClient as $sName => $aParam) {
            if(!isset($aFields[$sName]) || !is_array($aParam) || !isset($aParam['value']))
                continue;

            $mixedValue = $aParam['value'];
            if(is_array($mixedValue)) {
                array_walk_recursive($mixedValue, function(&$mixed) {
                    $mixed = is_string($mixed) ? bx_process_input($mixed) : (is_numeric($mixed) ? $mixed + 0 : '');
                });
            }
            else
                $mixedValue = is_numeric($mixedValue) ? $mixedValue + 0 : bx_process_input((string)$mixedValue);

            if($mixedValue === '' || $mixedValue === [] || (is_array($mixedValue) && bx_is_empty_array($mixedValue)))
                continue;

            $aSearchParams[$sName] = [
                'type' => $aFields[$sName]['search_type'],
                'value' => $mixedValue,
                'operator' => $aFields[$sName]['search_operator'],
            ];
        }

        $sQuery = isset($aParams['query']) ? bx_process_input(trim((string)$aParams['query'])) : '';
        $bRerank = !empty($aParams['rerank']) && $sQuery !== '';

        // semantic ordering: the SQL picks candidates (with and without the keyword), the judge model
        // decides which of them answer the query and in which order
        if($bRerank) {
            $aRank = BxDolAiSearchRerank::getInstance()->rank($sObject, $sQuery, $aSearchParams, [
                'keyword_field' => isset($aParams['keyword_field']) ? bx_process_input((string)$aParams['keyword_field'], BX_DATA_TEXT) : '',
                'debug' => !empty($aParams['debug']) && isAdmin(),
            ]);

            if(!empty($aRank['ids'])) {
                // getContentSearchResultUnit loads the row and, on the API, returns it without
                // applying the content filter again, so drop ids this viewer cannot watch first.
                $aRank['ids'] = $this->_filterRankedIds($aObject, $aRank['ids']);
                if(!empty($aRank['scores']) && is_array($aRank['scores']))
                    $aRank['scores'] = array_intersect_key($aRank['scores'], array_flip($aRank['ids']));
            }

            if(!empty($aRank['ids'])) {
                $aIds = array_slice($aRank['ids'], $iStart, $iPerPage + 1);
                $bHasMore = count($aIds) > $iPerPage;
                if($bHasMore)
                    array_pop($aIds);

                $oContentInfo = BxDolContentInfo::getObjectInstance($aObject['object_content_info']);
                $aData = [];
                foreach($aIds as $iId)
                    if(($mixedUnit = $oContentInfo->getContentSearchResultUnit($iId)))
                        $aData[] = $mixedUnit;

                $aBlockParams = ['per_page' => $iPerPage, 'start' => $iStart, 'object' => $sObject, 'search_params' => $aSearchParams, 'query' => $sQuery, 'rerank' => 1];
                if(!empty($aRank['scores']))
                    $aBlockParams['scores'] = $aRank['scores'];

                return [bx_api_get_block('browse', [
                    'nocache' => true,
                    'module' => $aObject['module'],
                    'unit' => 'general-content-list',
                    'request_url' => '/api.php?r=system/search_ai_results/TemplServicesSearch&params=',
                    'params' => $aBlockParams,
                    'data' => $aData,
                ], ['ext' => ['rerank' => ['judged' => $aRank['judged'], 'cached' => $aRank['cached'], 'ms' => $aRank['ms'], 'total' => count($aRank['ids'])]]])];
            }
        }

        if(!$aSearchParams)
            return [bx_api_get_msg(_t('Nothing found'), ['ext' => ['msg_type' => 'result']])];

        $aResults = $oSearch->getResults([
            'search_params' => $aSearchParams,
            'start' => $iStart,
            'per_page' => $iPerPage,
            'js_mode' => true,
        ]);
        if(!is_array($aResults))
            return [bx_api_get_msg(_t('Nothing found'), ['ext' => ['msg_type' => 'result']])];

        // pagination goes through this service again
        foreach($aResults as $iIndex => $aBlock)
            if(isset($aBlock['data']['request_url'])) {
                $aResults[$iIndex]['data']['request_url'] = '/api.php?r=system/search_ai_results/TemplServicesSearch&params=';
                $aResults[$iIndex]['data']['params'] = ['object' => $sObject, 'search_params' => $aSearchParams, 'per_page' => $iPerPage, 'start' => $iStart];
            }

        return $aResults;
    }

    /**
     * Block hint ['hint' => text, 'hints' => [field => text]] by the id get_block_search_ai gave the block.
     * From the DB cache; when the cache is off or was cleared, from the AI search blocks themselves.
     */
    protected function _getSearchAiHint($sId)
    {
        if(!preg_match('/^[a-f0-9]{64}$/', $sId))
            return [];

        $oDb = BxDolDb::getInstance();
        $sKey = 'sys_ai_search_hint_' . $sId;
        $mixedHint = $oDb->getCache($sKey, '');
        if(is_array($mixedHint))
            return $mixedHint;

        $aContents = BxDolPageQuery::getServiceBlocksContent('get_block_search_ai');
        foreach(is_array($aContents) ? $aContents : [] as $sContent) {
            $aService = unserialize($sContent, ['allowed_classes' => false]);
            $aParams = isset($aService['params'][0]) && is_array($aService['params'][0]) ? $aService['params'][0] : [];
            $aHint = $this->_getSearchAiHintFromParams($aParams);
            if($aHint && $this->_getSearchAiHintId($aHint) === $sId) {
                $oDb->setCache($sKey, $aHint);
                return $aHint;
            }
        }

        return [];
    }

    /**
     * Block params -> ['hint' => text for every question, 'hints' => [field => text]], or [] when the block has none.
     */
    protected function _getSearchAiHintFromParams($aParams)
    {
        $aHint = [
            'hint' => isset($aParams['hint']) && is_string($aParams['hint']) ? trim($aParams['hint']) : '',
            'hints' => isset($aParams['hints']) && is_array($aParams['hints']) ? array_filter($aParams['hints'], 'is_string') : [],
        ];

        return $aHint['hint'] !== '' || $aHint['hints'] ? $aHint : [];
    }

    protected function _getSearchAiHintId($aHint)
    {
        return hash('sha256', json_encode($aHint));
    }

    /**
     * A query in words -> the search fields of an extended search object (BxDolAiSearchExtParser::parseObject), for
     * search_parse (NEO) and the site's block (searchExtended.php, action parse_ai).
     * @param $aOptions timezone, debug, hint_id (the block's hint, stored by get_block_search_ai; clients know its id)
     */
    public function parseAiExtended($sObject, $sQuery, $aOptions = [])
    {
        if(!$this->_getSearchExtendedObject($sObject))
            return ['available' => false, 'mode' => 'extended', 'object' => $sObject, 'query' => $sQuery, 'search_params' => [], 'filters' => [], 'keyword_field' => '', 'chips' => []];

        $aHint = !empty($aOptions['hint_id']) ? $this->_getSearchAiHint((string)$aOptions['hint_id']) : [];

        $oParser = BxDolAiSearchExtParser::getInstance();
        $aResult = $oParser->parseObject($sObject, $sQuery, [
            'timezone' => $aOptions['timezone'] ?? '',
            'debug' => !empty($aOptions['debug']),
            'hint' => $aHint['hint'] ?? '',
            'hints' => $aHint['hints'] ?? [],
        ]);
        $aResult['available'] = $oParser->isAvailable();
        $aResult['mode'] = 'extended';

        return $aResult;
    }

    /**
     * The block on the site, for an extended search object, as NEO's with use_page_results: the query in words is
     * turned into the object's search fields, shown as chips, and the results are the object's own results block
     * (get_results), which takes them as `filters`, as from the search form. That is the block on this page when
     * the page has one, else the object's search page. A block for the sections search draws nothing on the site.
     */
    protected function _getBlockSearchAiSite($mixedParams)
    {
        $aParams = is_array($mixedParams) ? $mixedParams : ['object' => (string)$mixedParams];
        $sObject = isset($aParams['object']) ? (string)$aParams['object'] : (isset($aParams['section']) ? (string)$aParams['section'] : '');
        if($sObject === '' || !$this->_getSearchExtendedObject($sObject))
            return '';

        $sResultsUri = $this->_getSearchAiResultsUri($sObject);
        if($sResultsUri === '')
            return '';

        $sHintId = '';
        if(($aHint = $this->_getSearchAiHintFromParams($aParams))) {
            $sHintId = $this->_getSearchAiHintId($aHint);
            BxDolDb::getInstance()->setCache('sys_ai_search_hint_' . $sHintId, $aHint);
        }

        // where words alone go, when there is no model to ask
        $sKeywordField = '';
        $oParser = BxDolAiSearchExtParser::getInstance();
        foreach($oParser->getFields($sObject) as $sName => $aField)
            if($aField['kind'] == 'text') {
                $sKeywordField = $sName;
                break;
            }

        $sPlaceholder = isset($aParams['placeholder']) && is_string($aParams['placeholder']) && trim($aParams['placeholder']) !== '' ? _t(trim($aParams['placeholder'])) : _t('_sys_search_ai_txt_placeholder');
        $sQuery = bx_process_input((string)bx_get('ai_query'));
        $bMultiline = !empty($aParams['multiline']);

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->addJs(['BxDolSearchAi.js']);
        $oTemplate->addCss(['search_ai.css']);

        // each block on the page gets its own id, two blocks of the same object and hint included
        $sId = 'bx-search-ai-' . bin2hex(random_bytes(8));
        // the query goes into a text area's body too, where only escaped < and > keep it inside the field
        $aInput = [
            'placeholder' => htmlspecialchars($sPlaceholder, ENT_QUOTES, 'UTF-8'),
            'query' => htmlspecialchars($sQuery, ENT_QUOTES, 'UTF-8'),
        ];
        return $oTemplate->parseHtmlByName('search_ai.html', [
            'id' => $sId,
            'bx_if:multiline' => [
                'condition' => $bMultiline,
                'content' => $aInput,
            ],
            'bx_if:line' => [
                'condition' => !$bMultiline,
                'content' => $aInput,
            ],
            'txt_search' => _t('_Search'),
            'config' => json_encode([
                'id' => $sId,
                'object' => $sObject,
                'hint_id' => $sHintId,
                'keyword_field' => $sKeywordField,
                'available' => $oParser->isAvailable() ? 1 : 0,
                'parse_url' => BX_DOL_URL_ROOT . 'searchExtended.php',
                'results_url' => BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink('page.php?i=' . $sResultsUri),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * The chips of a parsed query for the site's block: the search window's chips (search_window_chip.html), "Caption:
     * value" with a button that removes the field.
     */
    public function getSearchAiChips($aParsed)
    {
        if(empty($aParsed['chips']) || !is_array($aParsed['chips']))
            return '';

        $oTemplate = BxDolTemplate::getInstance();
        $oFunctions = BxTemplFunctions::getInstance();

        $sChips = '';
        foreach($aParsed['chips'] as $sField => $aChip) {
            $sCaption = trim((string)($aChip['caption'] ?? ''));
            $sLabel = trim((string)($aChip['label'] ?? ''));
            $sText = $sCaption !== '' && $sLabel !== '' ? $sCaption . ': ' . $sLabel : $sCaption . $sLabel;
            if($sText === '')
                continue;

            $sChips .= $oTemplate->parseHtmlByName('search_window_chip.html', [
                'group' => 'bx-btn-group',
                'class' => 'bx-search-window-chip-active',
                'attrs' => 'disabled="disabled"',
                'icon' => '',
                'caption' => bx_process_output($sText),
                'bx_if:remove' => [
                    'condition' => true,
                    'content' => [
                        'name' => bx_html_attribute($sField),
                        'value' => '',
                        'title' => htmlspecialchars(_t('_sys_search_chip_remove', $sText), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'icon' => $oFunctions->getIconAsHtml('x', ['class' => 'size-3.5', 'aria-hidden' => 'true']),
                    ],
                ],
            ]);
        }

        return $sChips;
    }

    /**
     * The page that shows an extended search object's results (its get_results block): this page when it has one,
     * else the first page that has, usually the object's search page. '' when none has.
     */
    protected function _getSearchAiResultsUri($sObject)
    {
        $aUris = [];
        foreach(BxDolPageQuery::getServiceBlocksWithPage('get_results') as $aBlock) {
            $aService = unserialize($aBlock['content'], ['allowed_classes' => false]);
            if(!is_array($aService) || ($aService['method'] ?? '') != 'get_results')
                continue;

            $aCall = isset($aService['params'][0]) && is_array($aService['params'][0]) ? $aService['params'][0] : [];
            if(($aCall['object'] ?? '') === $sObject)
                $aUris[] = $aBlock['uri'];
        }

        if(!$aUris)
            return '';

        $sCurrent = (string)bx_get('i');
        return in_array($sCurrent, $aUris, true) ? $sCurrent : reset($aUris);
    }

    /**
     * Ids still visible to the current profile under the module's content filter, in the same order.
     * Modules without a content-filter field are returned unchanged.
     */
    protected function _filterRankedIds(array $aObject, array $aIds)
    {
        $aIds = array_values(array_filter(array_map('intval', $aIds)));
        if(!$aIds)
            return [];

        $oModule = !empty($aObject['module']) ? BxDolModule::getInstance($aObject['module']) : null;
        $CNF = $oModule && !empty($oModule->_oConfig->CNF) ? $oModule->_oConfig->CNF : [];
        if(empty($CNF['TABLE_ENTRIES']) || empty($CNF['FIELD_ID']) || empty($CNF['FIELD_CF']))
            return $aIds;

        $oCf = BxDolContentFilter::getInstance();
        if(!$oCf->isEnabled())
            return $aIds;

        $oDb = BxDolDb::getInstance();
        $aVisible = $oDb->getColumn("SELECT `" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_ID'] . "` IN (" . $oDb->implode_escape($aIds) . ")" . $oCf->getSQLParts($CNF['TABLE_ENTRIES'], $CNF['FIELD_CF']));
        if(!is_array($aVisible))
            return [];

        $aVisible = array_flip(array_map('intval', $aVisible));
        $aResult = [];
        foreach($aIds as $iId)
            if(isset($aVisible[$iId]))
                $aResult[] = $iId;

        return $aResult;
    }

    /**
     * Extended search object with its fields; BxDolForm must be loaded first, its file defines
     * BX_DATA_LISTS_KEY_PREFIX which the fields' pre-values are read with.
     */
    protected function _getSearchExtendedObject($sObject)
    {
        bx_import('BxDolForm');
        return BxDolSearchExtendedQuery::getSearchObject($sObject);
    }

    /**
     * Global search sections enabled for the API: [name => translated title]
     */
    protected function _getSearchApiSections()
    {
        $aSectionsAvail = explode(',', getParam('sys_api_search_sections'));
        $aSectionsAll = BxDolDb::getInstance()->fromCache(
            'sys_global_search_pairs',
            'getPairs',
            'SELECT `ObjectName` AS `name`, `Title` AS `title` FROM `sys_objects_search` WHERE `GlobalSearch`=\'1\' ORDER BY `Order` ASC',
            'name', 'title'
        );

        $aSections = [];
        foreach($aSectionsAll as $sSectionName => $sSectionTitle)
            if(in_array($sSectionName, $aSectionsAvail))
                $aSections[$sSectionName] = _t($sSectionTitle);

        return $aSections;
    }

    /**
     * Date filter passed as plain GET params of the search-keyword page
     */
    protected function _getSearchApiFilterFromRequest()
    {
        $sFrom = bx_process_input(bx_get('date_from'));
        if(!$sFrom)
            return null;

        return [
            'date_field' => bx_process_input(bx_get('date_field')),
            'date_from' => $sFrom,
            'date_to' => bx_process_input(bx_get('date_to')),
            'timezone' => bx_process_input(bx_get('timezone')),
        ];
    }

    /**
     * Convert a date filter [date_field => starts|ends|created, date_from => Y-m-d, date_to => Y-m-d, timezone]
     * into search restrictions for the given search result object; [] when it can't be applied.
     */
    protected function _getSearchApiFilterRestriction($oSearchResult, $aFilter)
    {
        $sFrom = isset($aFilter['date_from']) ? (string)$aFilter['date_from'] : '';
        $sTo = isset($aFilter['date_to']) && $aFilter['date_to'] ? (string)$aFilter['date_to'] : $sFrom;
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sTo))
            return [];

        $sTimezone = isset($aFilter['timezone']) && in_array($aFilter['timezone'], timezone_identifiers_list()) ? $aFilter['timezone'] : date_default_timezone_get();
        $oTimezone = new DateTimeZone($sTimezone ?: 'UTC');
        try {
            $iFrom = (new DateTime($sFrom . ' 00:00:00', $oTimezone))->getTimestamp();
            $iTo = (new DateTime($sTo . ' 23:59:59', $oTimezone))->getTimestamp();
        }
        catch (Exception $e) {
            return [];
        }
        if($iTo < $iFrom)
            return [];

        $sDateField = isset($aFilter['date_field']) ? (string)$aFilter['date_field'] : 'created';
        $aCurrent = $oSearchResult->aCurrent;
        $sModule = isset($aCurrent['module_name']) ? $aCurrent['module_name'] : '';

        if($sModule == 'bx_events') {
            $sTable = 'bx_events_data';
            $aFields = ['starts' => 'date_start', 'ends' => 'date_end', 'created' => 'added'];
            $sField = isset($aFields[$sDateField]) ? $aFields[$sDateField] : 'date_start';
        }
        else {
            $sTable = !empty($aCurrent['tableSearch']) ? $aCurrent['tableSearch'] : (isset($aCurrent['table']) ? $aCurrent['table'] : '');
            $sField = !empty($aCurrent['added']) ? $aCurrent['added'] : 'added';
        }

        if(!$sTable || !BxDolDb::getInstance()->isFieldExists($sTable, $sField))
            return [];

        return [
            'api_filter_date_from' => ['value' => $iFrom, 'field' => $sField, 'operator' => '>=', 'table' => $sTable],
            'api_filter_date_to' => ['value' => $iTo, 'field' => $sField, 'operator' => '<=', 'table' => $sTable],
        ];
    }

    /**
     * The results page's search window, once: the first of the page's blocks to ask (the form, or the results when
     * the form block is off) draws it, the other nothing.
     */
    protected function _getSearchWindowPage()
    {
        static $bDrawn = false;
        if($bDrawn)
            return '';

        $bDrawn = true;
        return (new BxTemplSearchWindow())->getPage(BxDolSearchUnified::getInstance()->normalize($_GET));
    }

    /**
     * Whether the results page shows the search window: not for a hashtag, location or category link (`type`, `cat`),
     * nor when Elasticsearch or a search_keyword hook gives the search its own class.
     */
    protected function _isSearchWindowPage()
    {
        if(bx_get('type') || bx_get('cat') || bx_get('live_search'))
            return false;

        return get_class($this->_getSearchObject()) === 'BxTemplSearch';
    }

    private function _getSearchObject()
    {
        $sClass = 'BxTemplSearch';
        $sElsName = 'bx_elasticsearch';
        $sElsMethod = 'is_configured';
        if(BxDolRequest::serviceExists($sElsName, $sElsMethod) && BxDolService::call($sElsName, $sElsMethod) && !bx_get('cat') && !bx_get('type')) {
            $oModule = BxDolModule::getInstance($sElsName);
            bx_import('Search', $oModule->_aModule);
            $sClass = 'BxElsSearch';
        }
        /**
         * @hooks
         * @hookdef hook-system-search_keyword 'system', 'search_keyword' - hook to override sClass for search
         * - $unit_name - equals `system`
         * - $action - equals `search_keyword` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `override_result` - [string] by ref, class name for search, can be overridden in hook processing
         * @hook @ref hook-system-search_keyword
         */
        bx_alert('system', 'search_keyword', 0, 0, array('class' => &$sClass, 'class_name_ref' => &$sClass));

        $oSearch = new $sClass(bx_get('section'));
        $oSearch->setLiveSearch(bx_get('live_search') ? 1 : 0);
        $oSearch->setMetaType(bx_process_input(bx_get('type')));
        $oSearch->setCategoryObject(bx_process_input(bx_get('cat')));

        return $oSearch;
    }
}

/** @} */
