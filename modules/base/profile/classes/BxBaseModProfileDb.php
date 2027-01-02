<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseProfile Base classes for profile modules
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Profile based module database queries
 */
class BxBaseModProfileDb extends BxBaseModGeneralDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    /**
     * Only scalar inputs enabled on this module's edit form can add columns.
     * Account fields have a separate, closed list regardless of form customizations.
     */
    public function getProfileExportFields(): array
    {
        $aConfig = $this->_oConfig->CNF;
        $aFields = [
            'profile.id' => ['p.id', '_sys_form_ps_gc_input_caption_system_profile_id'],
            'profile.status' => ['p.status', '_sys_status'],
        ];
        $aColumns = $this->getFields($aConfig['TABLE_ENTRIES'])['original'];
        $aTypes = ['text', 'textarea', 'select', 'radio_set', 'checkbox', 'switcher', 'datepicker', 'datetime', 'number'];
        $aInputs = $this->getAll("SELECT i.`name`, i.`caption`, i.`type` FROM `sys_form_inputs` i
            INNER JOIN `sys_form_display_inputs` d ON d.`input_name` = i.`name`
            WHERE i.`object` = :object AND d.`display_name` = :display AND d.`active` = 1
            ORDER BY d.`order`, d.`id`", [
            'object' => $aConfig['OBJECT_FORM_ENTRY'], 'display' => $aConfig['OBJECT_FORM_ENTRY_DISPLAY_EDIT'],
        ]);
        foreach ($aInputs as $aInput) {
            $sName = $aInput['name'];
            if (empty($aInput['caption']) || !in_array($aInput['type'], $aTypes, true)
                || !in_array($sName, $aColumns, true) || !preg_match('/^[a-zA-Z_]\w*$/D', $sName)) {
                continue;
            }

            $aFields['profile.' . $sName] ??= ["c.`$sName`", $aInput['caption']];
        }

        return $aFields + [
            'account.id' => ['a.id', '_sys_form_unsubscribe_input_caption_system_id'],
            'account.name' => ['a.name', '_Name'],
            'account.email' => ['a.email', '_sys_form_account_input_email'],
            'account.phone' => ['a.phone', '_sys_form_login_input_phone'],
        ];
    }

    // Resolve the request against server-owned columns before any download headers are sent.
    public function getProfileExport(array $aKeys, ?array $aIds): ?Generator
    {
        if (!$aKeys || $aIds === []) {
            return null;
        }

        $aFields = $this->getProfileExportFields();
        $aColumns = [];
        foreach ($aKeys as $sKey) {
            if (!is_string($sKey) || !isset($aFields[$sKey]) || isset($aColumns[$sKey])) {
                return null;
            }

            $aColumns[$sKey] = $aFields[$sKey][0];
        }

        return $this->fetchProfileExport($aColumns, $aIds);
    }

    private function fetchProfileExport(array $aColumns, ?array $aIds): Generator
    {
        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        $sSelect = implode(', ', $aColumns);
        $sFilter = $aIds === null ? '' : ' AND c.id IN (' . $this->implode_escape($aIds) . ')';
        $aBindings = [
            'type' => $this->_oConfig->getName(),
            'last' => 0,
            'end' => (int)$this->getOne("SELECT MAX(id) FROM `$sTable`"),
        ];

        yield array_keys($aColumns);
        do {
            $aRows = $this->getAll("SELECT c.id, $sSelect
                FROM `$sTable` c
                INNER JOIN sys_profiles p ON p.content_id = c.id AND p.type = :type
                INNER JOIN sys_accounts a ON a.id = p.account_id
                WHERE c.id > :last AND c.id <= :end $sFilter
                ORDER BY c.id LIMIT 250", $aBindings, PDO::FETCH_NUM);
            foreach ($aRows as $aRow) {
                $aBindings['last'] = (int)array_shift($aRow);
                yield $aRow;
            }
        } while (count($aRows) === 250);
    }

    public function getContentInfoById ($iContentId, $bForceGet = false)
    {
        $sQuery = "SELECT `c`.*, `p`.`account_id`, `p`.`id` AS `profile_id`, `a`.`email` AS `profile_email`, `a`.`active` AS `profile_last_active`, `a`.`ip` AS `profile_ip`, `p`.`status` AS `profile_status` FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` AS `c` INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type) INNER JOIN `sys_accounts` AS `a` ON (`p`.`account_id` = `a`.`id`) WHERE `c`.`id` = :id";
        $aBindings = [
            'type' => $this->_oConfig->getName(),
            'id' => $iContentId
        ];

        $aInfo = [];
        if($bForceGet)
            $aInfo = $this->getRow($sQuery, $aBindings);
        else
            $aInfo = $this->fromMemory("profile_content_info_" . $this->_oConfig->getName() . $iContentId, 'getRow', $sQuery, $aBindings);

        /**
         * @hooks
         * @hookdef hook-profile-content_info_by_id 'profile', 'content_info_by_id' - hook to modify profile info retrieved by content id
         * - $unit_name - equals `profile`
         * - $action - equals `content_info_by_id`
         * - $object_id - content id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string] profile module name
         *      - `info` - [array] by ref, profile info array as key&value pairs, can be overridden in hook processing
         * @hook @ref hook-profile-content_info_by_id
         */
        bx_alert('profile', 'content_info_by_id', $iContentId, 0, [
            'module' => $this->_oConfig->getName(), 
            'info' => &$aInfo,
            'info_ref' => &$aInfo
        ]);

        return $aInfo;
    }

    /**
     * The rows of these entries as getContentInfoById reads them, in one query, kept in memory
     * where getContentInfoById keeps each one (its hook still runs on each read), for a page of
     * many profiles.
     */
    public function primeContentInfos($aContentIds)
    {
        $sPrefix = "profile_content_info_" . $this->_oConfig->getName();
        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aContentIds), function ($i) use ($sPrefix) { return $i > 0 && !array_key_exists($sPrefix . $i, self::$_aDbCacheData); })));
        if (!$aIds)
            return;

        $aRows = $this->getAll("SELECT `c`.*, `p`.`account_id`, `p`.`id` AS `profile_id`, `a`.`email` AS `profile_email`, `a`.`active` AS `profile_last_active`, `a`.`ip` AS `profile_ip`, `p`.`status` AS `profile_status` FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` AS `c` INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type) INNER JOIN `sys_accounts` AS `a` ON (`p`.`account_id` = `a`.`id`) WHERE `c`.`id` IN (" . $this->implode_escape($aIds) . ")", [
            'type' => $this->_oConfig->getName(),
        ]);
        foreach ($aRows as $aRow) {
            self::$_aDbCacheData[$sPrefix . (int)$aRow['id']] = $aRow;
            self::$_aPrimedByProfileId[$this->_oConfig->getName() . '#' . (int)$aRow['profile_id']] = $sPrefix . (int)$aRow['id'];
        }
    }

    /** Profile ids of the rows primeContentInfos read: module#profile id => their memory key. */
    protected static $_aPrimedByProfileId = [];

    public function getContentInfoByProfileId ($iProfileId)
    {
        // a row primeContentInfos read in this request (its hook still runs)
        $sPrimed = self::$_aPrimedByProfileId[$this->_oConfig->getName() . '#' . (int)$iProfileId] ?? null;
        if ($sPrimed !== null && !empty(self::$_aDbCacheData[$sPrimed]))
            $aInfo = self::$_aDbCacheData[$sPrimed];
        else
            $aInfo = $this->getRow("SELECT `c`.*, `p`.`account_id`, `p`.`id` AS `profile_id`, `a`.`email` AS `profile_email`, `a`.`active` AS `profile_last_active`, `a`.`ip` AS `profile_ip`, `p`.`status` AS `profile_status` FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` AS `c` INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type) INNER JOIN `sys_accounts` AS `a` ON (`p`.`account_id` = `a`.`id`) WHERE `p`.`id` = :profile_id", [
            'type' => $this->_oConfig->getName(),
            'profile_id' => $iProfileId
        ]);
        
        /**
         * @hooks
         * @hookdef hook-profile-content_info_by_profile_id 'profile', 'content_info_by_profile_id' - hook to modify profile info retrieved by profile id
         * - $unit_name - equals `profile`
         * - $action - equals `content_info_by_profile_id`
         * - $object_id - profile id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string] profile module name
         *      - `info` - [array] by ref, profile info array as key&value pairs, can be overridden in hook processing
         * @hook @ref hook-profile-content_info_by_profile_id
         */
        bx_alert('profile', 'content_info_by_profile_id', $iProfileId, 0, [
            'module' => $this->_oConfig->getName(), 
            'info' => &$aInfo,
            'info_ref' => &$aInfo
        ]);
        return $aInfo;
    }

    public function resetContentPictureByFileId($iFileId, $sFieldPicture)
    {
        return $this->query("UPDATE `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` SET `" . $sFieldPicture . "` = 0 WHERE `" . $sFieldPicture . "` = :file", [
    		'file' => $iFileId,
        ]);
    }

    public function updateContentPictureById($iContentId, $iProfileId, $iPictureId, $sFieldPicture)
    {
    	$aBindings = array(
    		'pic' => $iPictureId,
    		'id' => $iContentId
    	);

        $sWhere = '';
        if ($iProfileId) {
        	$aBindings['author'] = $iProfileId;

            $sWhere = " AND `author` = :author ";
        }

        $sQuery = "UPDATE `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` SET `" . $sFieldPicture . "` = :pic WHERE `id` = :id" . $sWhere;
        return $this->query($sQuery, $aBindings);
    }

    public function searchByTerm($sTerm, $mixedParams)
    {
        if(!$this->_oConfig->CNF['FIELDS_QUICK_SEARCH'])
            return [];

        $aBindings = [
            'type' => $this->_oConfig->getName(),
            'status' => BX_PROFILE_STATUS_ACTIVE
        ];
        $sSelect = "`c`.`id` AS `content_id`, `p`.`account_id`, `p`.`id` AS `profile_id`, `p`.`status` AS `profile_status` ";
        
        $sJoin = "INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type) INNER JOIN `sys_accounts` AS `a` ON (`a`.`id` =  `p`.`account_id`)";
        
        $sWhere = '';
        foreach ($this->_oConfig->CNF['FIELDS_QUICK_SEARCH'] as $sField) {
            $aBindings[$sField] = '%' . $sTerm . '%';

            $sWhere .= " OR `c`.`$sField` LIKE :" . $sField;
        }
        $sWhere = "`p`.`status` = :status AND (0 $sWhere) ";

        $sOrderBy = " ORDER BY `a`.`logged` DESC";

        $sLimit = "";
        if((is_numeric($mixedParams) && ($iLimit = (int)$mixedParams)) || (is_array($mixedParams) && isset($mixedParams['limit']) && ($iLimit = (int)$mixedParams['limit'])))
            $sLimit = $this->prepareAsString(" LIMIT ?", $iLimit);

        $aPreferred = [];
        if(($iContext = (int)($mixedParams['search_params']['cp'] ?? 0)) < 0 && ($oContext = BxDolProfile::getInstance(abs($iContext))) !== false) {
            $aPreferred = bx_srv($oContext->getModule(), 'fans', [$oContext->getContentId(), true]);
        } 
        else if(($iCntId = $mixedParams['search_params']['ci'] ?? false) && ($aCntModule = $mixedParams['search_params']['cm'] ?? false)) {
            $aContent = bx_srv($aCntModule, 'get_info', [$iCntId, false]);

            if(!bx_srv('system', 'is_module_context', [$aCntModule])) {
                if(($sK = 'allow_view_to') && ($iContext = $aContent[$sK] ?? 0) < 0 && ($oContext = BxDolProfile::getInstance(abs($iContext))) !== false)
                    $aPreferred = bx_srv($oContext->getModule(), 'fans', [$oContext->getContentId(), true]);
                else
                    $aPreferred = BxDolConnection::getObjectInstance('sys_profiles_friends')->getConnectedContentByType(bx_get_logged_profile_id(), $aBindings['type'], true);
            }
            else 
                $aPreferred = bx_srv($aCntModule, 'fans', [$iCntId, true]);
        }

        if($aPreferred) {
            $sSelect .= ", IF(`p`.`id` IN (" . $this->implode_escape($aPreferred) . "), 1, 0) AS `profile_weight`";
            $sOrderBy = " ORDER BY `profile_weight` DESC, `a`.`logged` DESC";
        }

        /**
         * @hooks
         * @hookdef hook-profile-search_by_term 'profile', 'search_by_term' - hook to modify a list of profiles found by term
         * - $unit_name - equals `profile`
         * - $action - equals `search_by_term`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string] profile module name
         *      - `table` - [string] db table name
         *      - `select` - [string] by ref, 'select' part of SQL query, can be overridden in hook processing
         *      - `join` - [string] by ref, 'join' part of SQL query, can be overridden in hook processing
         *      - `where` - [string] by ref, 'where' part of SQL query, can be overridden in hook processing
         *      - `order_by` - [string] by ref, 'order' part of SQL query, can be overridden in hook processing
         *      - `limit` - [string] by ref, 'limit' part of SQL query, can be overridden in hook processing
         * @hook @ref hook-profile-search_by_term
         */
        bx_alert('profile', 'search_by_term', 0, 0, [
            'module' => $this->_oConfig->getName(), 
            'params' => $mixedParams['search_params'] ?? '',
            'table' => $this->_oConfig->CNF['TABLE_ENTRIES'], 

            'select' => &$sSelect,  
            'join' => &$sJoin, 
            'where' => &$sWhere, 
            'order_by' => &$sOrderBy,
            'limit' => &$sLimit,

            'select_ref' => &$sSelect,  
            'join_ref' => &$sJoin, 
            'where_ref' => &$sWhere, 
            'order_by_ref' => &$sOrderBy,
            'limit_ref' => &$sLimit
        ]);

        return $this->getAll("SELECT " . $sSelect . " FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` AS `c` " . $sJoin . " WHERE " . $sWhere . $sOrderBy . $sLimit, $aBindings);
    }

    protected function _getEntriesBySearchIds($aParams, &$aMethod, &$sSelectClause, &$sJoinClause, &$sWhereClause, &$sOrderClause, &$sLimitClause)
    {
        $CNF = &$this->_oConfig->CNF;

       
        $aMethod['params'][1] = array_merge($aMethod['params'][1], array(
            'profile_type' => $this->_oConfig->getName()
        ));  
        
        $sJoinClause .= " LEFT JOIN `sys_profiles` AS `tp` ON `" . $CNF['TABLE_ENTRIES'] . "`.`" . $CNF['FIELD_ID'] . "`=`tp`.`content_id` AND `tp`.`type`=:profile_type ";
        
        $sWhereClause .= " AND `tp`.`status`='active'";
        
        if(isset($aParams['search_params']['online'])) {
            $aMethod['params'][1] = array_merge($aMethod['params'][1], array(
                'online_time' => (int)getParam('sys_account_online_time')
            ));

            $sJoinClause .= "
            	INNER JOIN `sys_accounts` AS `ta` ON `tp`.`account_id`=`ta`.`id` 
            	INNER JOIN `sys_sessions` AS `ts` ON `tp`.`account_id`=`ts`.`user_id` 
                ";

            $sWhereClause .= " AND `ta`.`profile_id`=`tp`.`id` AND `ts`.`date` > (UNIX_TIMESTAMP() - 60 * :online_time)";

            unset($aParams['search_params']['online']);
        }

        parent::_getEntriesBySearchIds($aParams, $aMethod, $sSelectClause, $sJoinClause, $sWhereClause, $sOrderClause, $sLimitClause);        
    }
    
    public function getEntriesNumByParams ($aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;
        
        $sSql = "SELECT COUNT(*) FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` 
            INNER JOIN `sys_profiles` ON `" . $CNF['TABLE_ENTRIES'] . "`.`" . $CNF['FIELD_ID'] . "`=`sys_profiles`.`content_id` AND `sys_profiles`.`type`=?
            WHERE 1";
        
        foreach($aParams as $aValue){
            if (!$this->isValidOperator($aValue['operator'])) {
                throw new Exception('Invalid operator in getEntriesNumByParams method');
            }
            $sSql .= ' AND ' . (isset($aValue['table'])? '`' . $aValue['table'] .'`.' : '') . '`' . $aValue['key'] ."` " . $aValue['operator'] . " '" . $aValue['value'] . "'";
        }
        
        $sQuery = $this->prepare($sSql, $this->_oConfig->getName());
        return $this->getOne($sQuery);
    }
}

/** @} */
