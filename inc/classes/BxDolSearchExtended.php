<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

bx_import('BxDolForm');

class BxDolSearchExtended extends BxDolFactory implements iBxDolFactoryObject
{
    public static $SEARCHABLE_TYPES = array(
        'text', 'textarea', 'number', 'price', 'slider',
        'select', 'radio_set',
        'checkbox_set', 'select_multiple',
        'checkbox', 'switcher',
        'datepicker', 'datetime',
        'location', 'location_radius'
    );

    public static $TYPE_TO_TYPE_SEARCH = array(
        'text' => array('text', 'text_range'),
        'textarea' => array('text'),
        'number' => array('text_range', 'text'),
        'price' => array('text_range', 'text'),
        'slider' => array('text_range', 'text'),
        'text_auto' => array('text_auto'),
        'select' => array('checkbox_set', 'select_multiple', 'select'),
        'radio_set' => array('checkbox_set', 'select_multiple', 'select'),
        'checkbox_set' => array('checkbox_set', 'select_multiple', 'select'),
        'select_multiple' => array('checkbox_set', 'select_multiple', 'select'),
        'checkbox' => array('checkbox', 'switcher'),
        'switcher' => array('checkbox', 'switcher'),
        'datepicker' => array('datepicker_range', 'datepicker_range_age'),
        'datetime' => array('datetime_range', 'datetime_range_age'),
        'location' => array('location', 'location_radius')
    );

    public static $TYPE_TO_OPERATOR = array(
        'text' => array('like', '=', 'between'),
        'textarea' => array('like', '='),
        'number' => array('between', '='),
        'price' => array('between', '='),
        'slider' => array('between', '='),
        'text_auto' => array('in'),
        'select' => array('in'),
        'radio_set' => array('in'),
        'checkbox_set' => array('and'), 
        'select_multiple' => array('and'),
        'checkbox' => array('='),
        'switcher' => array('='),
        'datepicker' => array('between'), 
        'datetime' => array('between'),
        'location' => array('locate')
    );

    public const FIELD_CREATED = 'sys_created';

    /** Convert local calendar days to a half-open timestamp range. Null means invalid input. */
    public static function createdRange($mixedDates, $sZone = '')
    {
        if(!is_array($mixedDates) || array_keys($mixedDates) !== [0, 1] || !is_string($sZone))
            return null;

        if($sZone === '')
            $sZone = date_default_timezone_get();
        if(!in_array($sZone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true))
            return null;

        $oZone = new DateTimeZone($sZone);
        $aBounds = [null, null];
        foreach($mixedDates as $i => $sDate) {
            if($sDate === '')
                continue;
            if(!is_string($sDate) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $sDate))
                return null;

            $oDay = DateTimeImmutable::createFromFormat('!Y-m-d', $sDate, $oZone);
            if(!$oDay || $oDay->format('Y-m-d') !== $sDate)
                return null;

            $aBounds[$i] = ($i ? $oDay->modify('tomorrow') : $oDay)->getTimestamp();
        }

        [$iStart, $iEnd] = $aBounds;
        if($iStart !== null && $iEnd !== null && $iStart >= $iEnd)
            return null;

        return $aBounds;
    }

    protected $_bIsApi;

    protected $_oDb;

    protected $_sObject;
    protected $_aObject;

    protected $_bFilterMode;

    /**
     * Constructor
     * @param $aObject array of search options
     */
    protected function __construct($aObject)
    {
        parent::__construct();

        $this->_bIsApi = bx_is_api();

        $this->_oDb = new BxDolSearchExtendedQuery($this->_aObject);

        $this->_sObject = $aObject['object'];
        $this->_aObject = $aObject;

        $this->_bFilterMode = false;
        if(isset($this->_aObject['filter']))
            $this->_bFilterMode = (int)$this->_aObject['filter'] != 0;
    }

    /**
     * Get editor object instance by object name
     * @param $sObject object name
     * @return object instance or false on error
     */
    static public function getObjectInstance($sObject, $oTemplate = false)
    {
        if(isset($GLOBALS['bxDolClasses']['BxDolSearchExtended!' . $sObject]))
            return $GLOBALS['bxDolClasses']['BxDolSearchExtended!' . $sObject];

        $aObject = BxDolSearchExtendedQuery::getSearchObject($sObject);
        if(!$aObject || !is_array($aObject))
            return false;

        $sClass = 'BxTemplSearchExtended';
        if(!empty($aObject['class_name'])) {
            $sClass = $aObject['class_name'];
            if(!empty($aObject['class_file']))
                require_once(BX_DIRECTORY_PATH_ROOT . $aObject['class_file']);
        }

        $o = new $sClass($aObject, $oTemplate);
        return ($GLOBALS['bxDolClasses']['BxDolSearchExtended!' . $sObject] = $o);
    }

    /**
     * The site's AI search block (get_block_search_ai): a description in words -> this object's search fields, as
     * JSON. The block sends the result to the object's results block as `filters`.
     */
    public function actionParseAi()
    {
        $sQuery = trim((string)bx_get('query'));
        if(get_mb_len($sQuery) > 500)
            $sQuery = get_mb_substr($sQuery, 0, 500);

        $oServices = new BxTemplServicesSearch();
        $aResult = $oServices->parseAiExtended($this->_sObject, bx_process_input($sQuery), [
            'timezone' => bx_process_input((string)bx_get('timezone')),
            'hint_id' => (string)bx_get('hint_id'),
        ]);
        $aResult['chips_html'] = $oServices->getSearchAiChips($aResult);

        echoJson($aResult);
    }

    static public function actionGetAuthors()
    {
        self::getMention("@");
    }
    
    static public function actionGetHashtags()
    {
        self::getMention("#");
    }
    
    static public function actionGetMention()
    {
        self::getMention(bx_get('symbol'));
    }

    static function getMention($sSymbol)
    {
        $aResult = [];
        switch($sSymbol) {
            case '@':
                $aSearchParams = [];
                if(($iCntId = bx_get('ci')) !== false)
                    $aSearchParams['ci'] = $iCntId;
                if(($sCntModule = bx_get('cm')) !== false)
                    $aSearchParams['cm'] = bx_process_input($sCntModule);
                if(($sCntPrivacy = bx_get('cp')) !== false)
                    $aSearchParams['cp'] = bx_process_input($sCntPrivacy);

                $aSrvParams = [];
                if($aSearchParams)
                    $aSrvParams = [
                        'search_params' => $aSearchParams,
                        'order_by' => 'weight'
                ];

                $aResult = bx_srv('system', 'profiles_search', [bx_get('term'), $aSrvParams], 'TemplServiceProfiles');
                foreach ($aResult as &$aItem)
                    $aItem['symbol'] = bx_get('symbol');
                break;

            case '#':
                $aData = BxDolMetatags::getMetatagsDataByTerm('keywords', 'keyword', bx_get('term'));
                foreach ($aData as $aItem)
                    $aResult[] = [
                        'label' => $aItem['meta'], 
                        'value' => $aItem['id'], 
                        'url' => $aItem['url'], 
                        'symbol' => bx_get('symbol')
                    ];
                break;
            
        }

        $a = bx_get_base_url_inline();

        /**
         * @hooks
         * @hookdef hook-search-get_mention 'search', 'get_mention' - hook on get mention list
         * - $unit_name - equals `search`
         * - $action - equals `get_mention` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `params` - [array] array of parameters
         *      - `override_result` - [array] by ref, array of colors, can be overridden in hook processing
         * @hook @ref hook-search-get_mention
         */
        bx_alert('search', 'get_mention', 0, 0, array('params' => $a[1], 'override_result' => &$aResult));
        
        header('Content-Type:text/javascript; charset=utf-8');
        echo json_encode($aResult);
    }

    static public function encodeConditions($aConditions) 
    {
        return urlencode(base64_encode(json_encode($aConditions)));
    }

    static public function decodeConditions($mixedConditions) 
    {
        return is_string($mixedConditions) ? json_decode(base64_decode(urldecode($mixedConditions)), true) : $mixedConditions;
    }

    static public function processParams($aParams, $aQueryParts)
    {
        $oDb = BxDolDb::getInstance();

        $sTable = isset($aQueryParts['table']) ? $aQueryParts['table'] : '';
        if(!$oDb->isValidFieldName($sTable, true) || !$oDb->isTableExists($sTable))
            throw new Exception('Invalid table in processParams method');

        $sWhereConditions = "1";
        foreach($aParams as $sSearchParam => $aSearchParam) {
            if(!is_array($aSearchParam) || empty($aSearchParam['operator']))
                continue;

            // The key is a column identifier. Values are bound; the name is not, so it has to be a real column.
            if(!$oDb->isValidFieldName($sSearchParam, true) || !$oDb->isFieldExists($sTable, $sSearchParam))
                continue;

            $sSearchValue = "";
            switch ($aSearchParam['operator']) {
                case 'like':
                    $sSearchValue = " LIKE " . $oDb->escape("%" . $aSearchParam['value'] . "%");
                    break;

                case 'in':
                    $sSearchValue = " IN (" . $oDb->implode_escape($aSearchParam['value']) . ")";
                    break;

                case 'and':
                    $iResult = 0;
                    if (is_array($aSearchParam['value']))
                        foreach ($aSearchParam['value'] as $iValue)
                            $iResult |= pow (2, $iValue - 1);
                    else 
                        $iResult = (int)$aSearchParam['value'];

                    $sSearchValue = " & " . $iResult . "";
                    break;

                default:
                    if (!$oDb->isValidOperator($aSearchParam['operator'])) {
                        throw new Exception('Invalid operator in processParams method');
                    }
                    $sSearchValue = " " . $aSearchParam['operator'] . " :" . $sSearchParam;

                    $aQueryParts['bindings'][$sSearchParam] = $aSearchParam['value'];
            }

            $sWhereConditions .= " AND `" . $aQueryParts['table'] . "`.`" . $sSearchParam . "`" . $sSearchValue;
        }

        $aQueryParts['where_clause'] .= " AND (" . $sWhereConditions . ")";
    }

    public function isEnabled()
    {
        return isset($this->_aObject['active']) && (int)$this->_aObject['active'] != 0;
    }

    public function clean()
    {
        return $this->cleanFields() & $this->cleanSortableFields();
    }
    
    public function cleanFields()
    {
        return $this->_oDb->deleteFields(array('object' => $this->_sObject)) !== false;
    }
    
    public function cleanSortableFields()
    {
        return $this->_oDb->deleteSortableFields(array('object' => $this->_sObject)) !== false;
    }

    public function reset()
    {   
        $this->resetFields();
        $this->resetSortableFields();
        return true;
    }
    
    public function resetFields()
    {
        if(!$this->cleanFields())
            return false;
        
        $this->_aObject['fields'] = BxDolSearchExtendedQuery::getSearchFields($this->_aObject);
        return true;
    }
    
    public function resetSortableFields()
    {
        if(!$this->cleanSortableFields())
            return false;
        
        $this->_aObject['fields'] = BxDolSearchExtendedQuery::getSearchSortableFields($this->_aObject);
        return true;
    }
}

/** @} */
