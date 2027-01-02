<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module database queries
 */
class BxTasksDb extends BxBaseModTextDb
{
    protected $_aSqlMarkers;

    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);

        $this->_aSqlMarkers = [
            'logged_pid' => bx_get_logged_profile_id()
        ];
    }

    public function getExportTimeFields()
    {
        return $this->getFields('bx_tasks_time_track');
    }

    public function getContexts($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tc`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tc`.`id` = :id";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_CONTEXTS'] . "` AS `tc` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function getContextRepository($iId) 
    {
        $aContext = $this->getContexts([
            'sample' => 'id', 
            'id' => $iId
        ]);

        return !empty($aContext['gh_username']) && !empty($aContext['gh_repository']) ? $aContext : false;
    }

    public function getLists ($iContextId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getAll("SELECT * FROM `" . $CNF['TABLE_LISTS'] . "` WHERE `context_id` = :context_id", [
            'context_id' => $iContextId
        ]);
    }
	
    public function getList ($iId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getRow("SELECT * FROM `" . $CNF['TABLE_LISTS'] . "` WHERE `id` = :id", [
            'id' => $iId
        ]);
    }
    
    public function deleteList ($iId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        if($this->query("DELETE FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_TASKLIST'] . "`=:id", ['id' => $iId]) === false)
            return false;

        return (int)$this->query("DELETE FROM `" . $CNF['TABLE_LISTS'] . "` WHERE `id`=:id", [
            'id' => $iId
        ]) > 0;
    }

    /**
     * The lists of these ids (API v2: a page of tasks reads its lists at once).
     * @return array list id => row
     */
    public function getListsByIds($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        return $this->getAllWithKey("SELECT * FROM `" . $CNF['TABLE_LISTS'] . "` WHERE `id` IN (" . $this->implode_escape($aIds) . ")", 'id');
    }

    /**
     * How many active tasks of a context each of its lists has (0 is its inbox: tasks in no
     * list), and how many of them are not completed (API v2's TaskList counts).
     * @return array list id => ['total' => int, 'open' => int]
     */
    public function getListCounts($iContextId)
    {
        $CNF = &$this->_oConfig->CNF;

        $aRows = $this->getAll("SELECT `" . $CNF['FIELD_TASKLIST'] . "` AS `list_id`, COUNT(*) AS `total`, SUM(`" . $CNF['FIELD_COMPLETED'] . "` = 0) AS `open`
            FROM `" . $CNF['TABLE_ENTRIES'] . "`
            WHERE `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = :privacy AND `" . $CNF['FIELD_STATUS'] . "` = 'active' AND `" . $CNF['FIELD_STATUS_ADMIN'] . "` = 'active'
            GROUP BY `" . $CNF['FIELD_TASKLIST'] . "`", [
            'privacy' => (string)(-(int)$iContextId)
        ]);

        $aResult = [];
        foreach($aRows as $aRow)
            $aResult[(int)$aRow['list_id']] = ['total' => (int)$aRow['total'], 'open' => (int)$aRow['open']];

        return $aResult;
    }

    /**
     * Who is assigned to each of these tasks, the first assigned first (API v2: a page of tasks
     * reads its assignees at once).
     * @return array task id => profile ids
     */
    public function getAssigneesByTasks($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        $aResult = [];
        foreach($this->getAll("SELECT `content`, `initiator` FROM `" . $CNF['TABLE_ASSIGNMENTS'] . "` WHERE `content` IN (" . $this->implode_escape($aIds) . ") ORDER BY `added`, `id`") as $aRow)
            $aResult[(int)$aRow['content']][] = (int)$aRow['initiator'];

        return $aResult;
    }

    /**
     * The privacy values (a context's negative profile id, or a privacy group) of the tasks
     * assigned to a profile and/or added by one, each once (API v2: which of those a viewer
     * may see is decided per value, so a page reads only tasks it may show).
     * @return array of int
     */
    public function getPrivacyValuesOfTasks($mixedAssignees, $iAuthor)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = [];
        $sJoin = $sWhere = '';
        $aAssignees = array_values(array_filter(array_map('intval', (array)$mixedAssignees)));
        if($aAssignees)
            $sJoin = " INNER JOIN `" . $CNF['TABLE_ASSIGNMENTS'] . "` AS `ta` ON `ta`.`content` = `te`.`" . $CNF['FIELD_ID'] . "` AND `ta`.`initiator` IN (" . $this->implode_escape($aAssignees) . ")";
        if((int)$iAuthor) {
            $sWhere = " AND `te`.`" . $CNF['FIELD_AUTHOR'] . "` = :author";
            $aBindings['author'] = (int)$iAuthor;
        }

        return array_map('intval', $this->getColumn("SELECT DISTINCT `te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te`" . $sJoin . " WHERE 1" . $sWhere, $aBindings));
    }

    /**
     * The conditions of a tasks filter as SQL for a WHERE clause ("" for none, else starting
     * with " AND "), on the tasks table under the name or alias $sTable (API v2: a list of tasks
     * and its counts read the same conditions). $aFilter: `lists` (list ids, 0 the Inbox),
     * `completed` (0 or 1), `types`, `priorities`, `estimates`, `states` (pre-values),
     * `labels` (sticker values: a task with any of them), `assignees` (profile ids: a task
     * assigned to any of them), `author` (a profile id) and `filter` (a saved filter's row, as
     * getFilterById reads it: its conditions as the site's Tasks page applies them).
     */
    public function getTasksFilterSql($aFilter, $sTable)
    {
        $CNF = &$this->_oConfig->CNF;

        $sT = "`" . $sTable . "`";
        $aParts = [];

        $aIn = [
            'lists' => $CNF['FIELD_TASKLIST'],
            'types' => $CNF['FIELD_TYPE'],
            'priorities' => $CNF['FIELD_PRIORITY'],
            'estimates' => $CNF['FIELD_ESTIMATE'],
            'states' => $CNF['FIELD_STATE'],
        ];
        foreach($aIn as $sKey => $sField)
            if(isset($aFilter[$sKey]) && is_array($aFilter[$sKey]) && $aFilter[$sKey])
                $aParts[] = $sT . ".`" . $sField . "` IN (" . $this->implode_escape(array_map('intval', $aFilter[$sKey])) . ")";

        if(isset($aFilter['completed']) && $aFilter['completed'] !== null)
            $aParts[] = $sT . ".`" . $CNF['FIELD_COMPLETED'] . "` = " . ((int)$aFilter['completed'] ? 1 : 0);

        if(!empty($aFilter['labels']) && is_array($aFilter['labels'])) {
            // stickers are a set: bit (value - 1) for each value
            $iMask = 0;
            foreach($aFilter['labels'] as $iValue)
                if((int)$iValue >= 1 && (int)$iValue <= 31)
                    $iMask |= 1 << ((int)$iValue - 1);
            $aParts[] = "(" . $sT . ".`" . $CNF['FIELD_STICKERS'] . "` & " . $iMask . ") <> 0";
        }

        if(!empty($aFilter['assignees']) && is_array($aFilter['assignees']))
            $aParts[] = $sT . ".`" . $CNF['FIELD_ID'] . "` IN (SELECT `content` FROM `" . $CNF['TABLE_ASSIGNMENTS'] . "` WHERE `initiator` IN (" . $this->implode_escape(array_map('intval', $aFilter['assignees'])) . "))";

        if(!empty($aFilter['author']))
            $aParts[] = $sT . ".`" . $CNF['FIELD_AUTHOR'] . "` = " . (int)$aFilter['author'];

        if(!empty($aFilter['filter']) && is_array($aFilter['filter'])) {
            // the saved filter's own SQL, as getTasks applies it, over the tasks it keeps
            $this->_aSqlMarkers['logged_pid'] = (int)bx_get_logged_profile_id();
            $aConditions = $aFilter['filter']['conditions'] ?? [];
            $sJoin = ($aJoin = $aConditions['join'] ?? false) ? $this->_getSqlJoinFrom($aJoin) : '';
            $sWhere = ($aWhere = $aConditions['where'] ?? false) ? $this->_getSqlWhereFrom($aWhere) : '';
            $aParts[] = $sT . ".`" . $CNF['FIELD_ID'] . "` IN (SELECT `te`.`" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te` " . $sJoin . " WHERE " . ($sWhere !== '' ? $sWhere : '1') . ")";
        }

        return $aParts ? " AND " . implode(" AND ", $aParts) : "";
    }

    /**
     * How many active tasks with these privacy values (a context's negative profile id, a
     * privacy group) and the conditions of getTasksFilterSql (on the alias `te`) there are by
     * each state, priority, type, estimate, list ("privacy:list"), sticker set, context and assignee, and how many
     * of those are open, in one query (API v2's task counts).
     * @return array facet => value => ['total' => int, 'open' => int]
     */
    public function getTaskFacets($aPrivacy, $sFilterSql)
    {
        $CNF = &$this->_oConfig->CNF;

        $aPrivacy = array_values(array_unique(array_map('strval', array_map('intval', (array)$aPrivacy))));
        if(!$aPrivacy)
            return [];

        $sWhere = "`te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` IN (" . $this->implode_escape($aPrivacy) . ") AND `te`.`" . $CNF['FIELD_STATUS'] . "` = 'active' AND `te`.`" . $CNF['FIELD_STATUS_ADMIN'] . "` = 'active'" . $sFilterSql;
        if(($oCf = BxDolContentFilter::getInstance()) && $oCf->isEnabled())
            $sWhere .= $oCf->getSQLParts('te', $CNF['FIELD_CF']);

        $sFrom = " FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te`";
        $sCount = ", COUNT(*) AS `total`, SUM(`te`.`" . $CNF['FIELD_COMPLETED'] . "` = 0) AS `open`";
        $aSelects = [];
        foreach([
            'state' => $CNF['FIELD_STATE'],
            'priority' => $CNF['FIELD_PRIORITY'],
            'type' => $CNF['FIELD_TYPE'],
            'estimate' => $CNF['FIELD_ESTIMATE'],
            'stickers' => $CNF['FIELD_STICKERS'],
            'privacy' => $CNF['FIELD_ALLOW_VIEW_TO'],
        ] as $sFacet => $sField)
            $aSelects[] = "(SELECT '" . $sFacet . "' AS `facet`, `te`.`" . $sField . "` AS `value`" . $sCount . $sFrom . " WHERE " . $sWhere . " GROUP BY `te`.`" . $sField . "`)";
        // a list is a context's (each one's Inbox is 0): "privacy:list"
        $aSelects[] = "(SELECT 'list' AS `facet`, CONCAT(`te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "`, ':', `te`.`" . $CNF['FIELD_TASKLIST'] . "`) AS `value`" . $sCount . $sFrom . " WHERE " . $sWhere . " GROUP BY `te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "`, `te`.`" . $CNF['FIELD_TASKLIST'] . "`)";
        $aSelects[] = "(SELECT 'assignee' AS `facet`, `ta`.`initiator` AS `value`" . $sCount . $sFrom . " INNER JOIN `" . $CNF['TABLE_ASSIGNMENTS'] . "` AS `ta` ON `ta`.`content` = `te`.`" . $CNF['FIELD_ID'] . "` WHERE " . $sWhere . " GROUP BY `ta`.`initiator`)";

        $aResult = [];
        foreach($this->getAll(implode(" UNION ALL ", $aSelects)) as $aRow)
            $aResult[$aRow['facet']][(string)$aRow['value']] = ['total' => (int)$aRow['total'], 'open' => (int)$aRow['open']];

        return $aResult;
    }

    /**
     * The contexts a profile added tasks in or has tasks assigned in, as the Tasks page's
     * context menus read them (getContextsIdsByType), of every kind at once.
     * @return array of context profile ids
     */
    public function getTaskContextIdsOfProfile($iProfileId)
    {
        $CNF = &$this->_oConfig->CNF;

        return array_map('intval', $this->getColumn("SELECT DISTINCT -CAST(`te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` AS SIGNED) AS `context_id`
            FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te`
            LEFT JOIN `" . $CNF['TABLE_ASSIGNMENTS'] . "` AS `ta` ON `ta`.`content` = `te`.`" . $CNF['FIELD_ID'] . "` AND `ta`.`initiator` = :profile
            WHERE CAST(`te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` AS SIGNED) < 0 AND (`te`.`" . $CNF['FIELD_AUTHOR'] . "` = :profile OR `ta`.`initiator` IS NOT NULL)
            ORDER BY `context_id`", [
            'profile' => (int)$iProfileId
        ]));
    }

    /**
     * The lists of these contexts, each context's in the order they were made.
     * @return array context id => list rows
     */
    public function getListsByContexts($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        $aResult = [];
        foreach($this->getAll("SELECT * FROM `" . $CNF['TABLE_LISTS'] . "` WHERE `" . $CNF['FIELD_LIST_CONTEXT_ID'] . "` IN (" . $this->implode_escape($aIds) . ") ORDER BY `" . $CNF['FIELD_LIST_ID'] . "`") as $aRow)
            $aResult[(int)$aRow[$CNF['FIELD_LIST_CONTEXT_ID']]][] = $aRow;

        return $aResult;
    }

    /**
     * getListCounts of several contexts in one query.
     * @return array context id => list id => ['total' => int, 'open' => int]
     */
    public function getListCountsByContexts($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        $aPrivacy = array_map(function ($iId) { return (string)(-$iId); }, $aIds);
        $aRows = $this->getAll("SELECT `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` AS `privacy`, `" . $CNF['FIELD_TASKLIST'] . "` AS `list_id`, COUNT(*) AS `total`, SUM(`" . $CNF['FIELD_COMPLETED'] . "` = 0) AS `open`
            FROM `" . $CNF['TABLE_ENTRIES'] . "`
            WHERE `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` IN (" . $this->implode_escape($aPrivacy) . ") AND `" . $CNF['FIELD_STATUS'] . "` = 'active' AND `" . $CNF['FIELD_STATUS_ADMIN'] . "` = 'active'
            GROUP BY `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "`, `" . $CNF['FIELD_TASKLIST'] . "`");

        $aResult = [];
        foreach($aRows as $aRow)
            $aResult[-(int)$aRow['privacy']][(int)$aRow['list_id']] = ['total' => (int)$aRow['total'], 'open' => (int)$aRow['open']];

        return $aResult;
    }

    /**
     * The contexts' own values of these pre-lists (`type`, `sticker`), in their order.
     * @return array context id => list => value => row
     */
    public function getPreValuesByContexts($aIds, $aLists)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds || !$aLists)
            return [];

        $aResult = [];
        foreach($this->getAll("SELECT * FROM `" . $CNF['TABLE_PRE_VALUES'] . "` WHERE `context_id` IN (" . $this->implode_escape($aIds) . ") AND `list` IN (" . $this->implode_escape(array_values($aLists)) . ") ORDER BY `order` ASC, `id` ASC") as $aRow)
            $aResult[(int)$aRow['context_id']][$aRow['list']][(string)$aRow['value']] = $aRow;

        return $aResult;
    }

    /**
     * A profile's timers on these tasks (all of its timers for null).
     * @return array task id => timer row
     */
    public function getTimersOfProfile($iProfileId, $aTaskIds = null)
    {
        $CNF = &$this->_oConfig->CNF;

        $sWhere = '';
        if($aTaskIds !== null) {
            $aTaskIds = array_values(array_unique(array_filter(array_map('intval', (array)$aTaskIds))));
            if(!$aTaskIds)
                return [];
            $sWhere = " AND `content_id` IN (" . $this->implode_escape($aTaskIds) . ")";
        }

        return $this->getAllWithKey("SELECT * FROM `" . $CNF['TABLE_TIMERS'] . "` WHERE `profile_id` = :profile_id" . $sWhere . " ORDER BY `started` DESC, `id` DESC", 'content_id', [
            'profile_id' => (int)$iProfileId
        ]);
    }

    /**
     * A task's time records, the latest first, at most $iLimit.
     */
    public function getTimeTracksByTask($iTaskId, $iLimit)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getAll("SELECT * FROM `" . $CNF['TABLE_TIME_TRACK'] . "` WHERE `object_id` = :object_id ORDER BY `value_date` DESC, `id` DESC LIMIT " . (int)$iLimit, [
            'object_id' => (int)$iTaskId
        ]);
    }

    public function getTimeTrackById($iId)
    {
        return $this->getTimeTracks(['sample' => 'id', 'id' => (int)$iId]);
    }

    public function getTasks ($iContextId = 0, $iListId = false, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = [];
        $sSelectClause = "`te`.*";
        $sJoinClause = $sWhereClause = "";

        if(($sField = $CNF['FIELD_ALLOW_VIEW_TO']) && $iContextId) {
            $aBindings[$sField] = -$iContextId;
            $sWhereClause .= " AND `te`.`" . $sField . "` = :" . $sField;
        }

        if(($sField = $CNF['FIELD_TASKLIST']) && $iListId !== false) {
            $aBindings[$sField] = $iListId;
            $sWhereClause .= " AND `te`.`" . $sField . "` = :" . $sField;
        }

        if(($iFilter = (int)($aParams['filter'] ?? 0)) && ($aFilter = $this->getFilterById($iFilter))) {
            if(($aFltJoin = $aFilter['conditions']['join'] ?? false) && ($sFltJoin = $this->_getSqlJoinFrom($aFltJoin)) != '')
                $sJoinClause .= " " . $sFltJoin;

            if(($aFltWhere = $aFilter['conditions']['where'] ?? false) && ($sFltWhere = $this->_getSqlWhereFrom($aFltWhere)) != '')
                $sWhereClause .= " AND " . $sFltWhere;
        }

        if(($iProfileId = $aParams['for_profile'] ?? false)) {
            $aBindings['profile_id'] = (int)$iProfileId;
            $sJoinClause .= " LEFT JOIN `" . $CNF['TABLE_ASSIGNMENTS'] . "` AS `tafp` ON `te`.`id`=`tafp`.`content`";
            $sWhereClause .= " AND (`te`.`" . $CNF['FIELD_AUTHOR'] . "`=:profile_id OR `tafp`.`initiator`=:profile_id)";
        }

        if(($oCf = BxDolContentFilter::getInstance()) && $oCf->isEnabled())
            $sWhereClause .= $oCf->getSQLParts('te', $CNF['FIELD_CF']);

        if(($aParams['with_stats'] ?? false)) {
            $sSelectClause .= $this->prepareAsString(", (SELECT SUM(`value`) FROM `" . $CNF['TABLE_TIME_TRACK'] . "` WHERE `object_id`=`te`.`id` AND `author_id`=?) AS `time`, `tt`.`sum` AS `time_total`", bx_get_logged_profile_id());
            $sSelectClause .= ", (SELECT SUM(IFNULL(`value_billed`, `value`)) FROM `" . $CNF['TABLE_TIME_TRACK'] . "` WHERE `object_id`=`te`.`id`) AS `time_billed`";

            $sJoinClause .= " LEFT JOIN `" . $CNF['TABLE_TIME'] . "` AS `tt` ON `te`.`id`=`tt`.`object_id`";
        }

        return $this->getAll("SELECT DISTINCT " . $sSelectClause . " FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te`" . $sJoinClause . " WHERE 1" . $sWhereClause, $aBindings);
    }

    public function getEntriesByDate($sDateFrom, $sDateTo, $aSQLPart = array())
    {
        // validate input data
        if (false === ($oDateFrom = date_create($sDateFrom, new DateTimeZone('UTC'))))
            return array();
        if (false === ($oDateTo = date_create($sDateTo, new DateTimeZone('UTC'))))
            return array();
        if ($oDateFrom > $oDateTo)
            return array();

        // increase start and end date to cover timezones
        $oDateFrom = $oDateFrom->sub(new DateInterval("P1D"));
        $oDateTo = $oDateTo->add(new DateInterval("P1D"));

        // look throught all days in the interval
        $oDateIter = clone($oDateFrom);
        $aEntries = array();
        while ($oDateIter->format('Y-m-d') != $oDateTo->format('Y-m-d')) {

            $oDateMin = date_create($oDateIter->format('Y-m-d') . '00:00:00', new DateTimeZone('UTC'));
            $oDateMax = date_create($oDateIter->format('Y-m-d') . '23:59:59', new DateTimeZone('UTC'));
                
            // get all events for the specific day            
            $oDateMonthBegin = date_create($oDateIter->format('Y-m-01'), new DateTimeZone('UTC'));
            $iWeekOfMonth = $oDateIter->format('W') - $oDateMonthBegin->format('W') + 1;
            $aBindings = array(
                'timestamp_min' => $oDateMin->getTimestamp(),
                'timestamp_max' => $oDateMax->getTimestamp(),
              
            );

            $sWhere = isset($aSQLPart['where']) ? $aSQLPart['where'] : '';
            $a = $this->getAll("SELECT DISTINCT `bx_tasks_tasks`.`id`, `bx_tasks_tasks`.`title` AS `title`, `bx_tasks_tasks`.`due_date`
				FROM `bx_tasks_tasks`
                WHERE (`bx_tasks_tasks`.`due_date` >= :timestamp_min AND `bx_tasks_tasks`.`due_date` <= :timestamp_max ) $sWhere
            ", $aBindings);

            // prepare variables for each event
            $sCurrentDay = $oDateIter->format('Y-m-d');
            foreach ($a as $k => $r) {
                $oDateStart = new DateTime();
                $oDateStart->setTimestamp($r['due_date']);
                $oDateStart->setTimezone(new DateTimeZone('UTC'));
                $oDateEnd = new DateTime();
                $oDateEnd->setTimestamp($r['due_date']);
                $oDateEnd->setTimezone(new DateTimeZone('UTC'));
                $oDuration = $oDateStart->diff($oDateEnd);

                $sHoursStart = $oDateStart->format('H:i:s');

                $oStart = date_create($sCurrentDay . ' ' . $sHoursStart, new DateTimeZone('UTC'));
                $oEnd = $oStart ? clone($oStart) : null;
                $oEnd = $oEnd ? $oEnd->add($oDuration) : null;

                $a[$k]['start'] = $oStart ? $oStart->format('Y-m-d') : 0;
                $a[$k]['start_utc'] = $oStart ? $oStart->getTimestamp() : 0;
                $a[$k]['url'] = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $this->_oConfig->CNF['URI_VIEW_ENTRY'] . '&id=' . $r['id']));
            }

            // merge with all other events
            $aEntries = array_merge($aEntries, $a);

            // go to the next day
            $oDateIter = $oDateIter->add(new DateInterval("P1D"));
        }

        return $aEntries;
    }

    public function expireEntries()
    {
        $CNF = $this->_oConfig->CNF;

        $aResult = $this->getColumn("SELECT `id` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_DUE_DATE'] . "` <> 0 AND `" . $CNF['FIELD_DUE_DATE'] . "` < UNIX_TIMESTAMP()  AND `" . $CNF['FIELD_EXPIRED'] . "` = '0'");
        if(empty($aResult) || !is_array($aResult))
            return false;

        return count($aResult) == (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_EXPIRED'] . "` = '1' WHERE `id` IN (" . $this->implode_escape($aResult) . ")") ? $aResult : false;
    }

    public function getContextId($iContentId)
    {
        $CNF = $this->_oConfig->CNF;

        $aData = $this->getContentInfoById($iContentId);
        if($aData && is_array($aData) && ($iValue = (int)($aData[$CNF['FIELD_ALLOW_VIEW_TO']] ?? 0)) < 0)
            return abs($iValue);

        return 0;
    }

    public function getContextsIdsByType($sType, $iProfileId)
    {
        $CNF = $this->_oConfig->CNF;

        //--- Add own tasks
        $sQuery = '(SELECT `tp`.`id` FROM `' . $CNF['TABLE_ENTRIES'] . '` AS `tt` INNER JOIN `sys_profiles` AS `tp` ON ABS(`tt`.`allow_view_to`)=`tp`.`id` AND `tp`.`type`=:type WHERE `tt`.`author`=:author GROUP BY `tp`.`id`)';

        //--- Add assigned tasks
        $oAssignments = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTION']);
        $aSql = $oAssignments->getConnectedContentAsSQLParts('tt', 'id', $iProfileId);

        if($aSql && ($sJoin = $aSql['join'] ?? false))
            $sQuery .= ' UNION (SELECT `tp`.`id` FROM `' . $CNF['TABLE_ENTRIES'] . '` AS `tt` INNER JOIN `sys_profiles` AS `tp` ON ABS(`tt`.`allow_view_to`)=`tp`.`id` AND `tp`.`type`=:type ' . $sJoin . ' WHERE 1)';

        return $this->getColumn($sQuery, [
            'type' => $sType,
            'author' => $iProfileId
        ]);
    }

    public function getFilters($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tf`.*';
        $sJoinClause = $sWhereClause = '';
        $sOrderClause = '`tf`.`added` ASC, `tf`.`permanent` ASC';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tf`.`id` = :id";
                    break;

                case 'temporary':
                    $aMethod['name'] = 'getRow';

                    $sWhereClause .= " AND `tf`.`permanent` = '0'";

                    if(($iContextId = $aParams['context_id'] ?? false) !== false) {
                        $aMethod['params'][1]['context_id'] = $iContextId;
                        
                        $sWhereClause .= " AND `tf`.`context_id` = :context_id";
                    }

                    if(($iAuthor = $aParams['author'] ?? false) !== false) {
                        $aMethod['params'][1]['author'] = $iAuthor;

                        $sWhereClause .= " AND `tf`.`author` = :author";
                    }
                    break;

                case 'author':
                    $aMethod['params'][1] = [
                        'author' => $aParams['author']
                    ];

                    $sWhereClause = "AND `tf`.`author` = :author";

                    if(isset($aParams['active']) && $aParams['active'] === true)
                        $sWhereClause .= " AND `tf`.`active` <> '0'";
                    break;

                case 'active':
                    $sWhereClause .= " AND `tf`.`active` <> '0'";

                    if(($iContextId = $aParams['context_id'] ?? false) !== false) {
                        $aMethod['params'][1]['context_id'] = $iContextId;
                        
                        $sWhereClause .= " AND `tf`.`context_id` = :context_id";
                    }

                    if(($iAuthor = $aParams['author'] ?? false) !== false) {
                        $aMethod['params'][1]['author'] = $iAuthor;

                        $sWhereClause .= " AND `tf`.`author` = :author";
                    }

                    if(($iPermanent = $aParams['permanent'] ?? false) !== false) {
                        $aMethod['params'][1]['permanent'] = $iPermanent;

                        $sWhereClause .= " AND `tf`.`permanent` = :permanent";
                    }

                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_FILTERS'] . "` AS `tf` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }
    
    public function getFilterById($iId) 
    {
        $aFilter = $this->getFilters(['sample' => 'id', 'id' => $iId]);
        if(!$aFilter || !is_array($aFilter))
            return false;
     
        if(($sK = 'conditions') && $aFilter[$sK])
            $aFilter[$sK] = json_decode($aFilter[$sK], true);

        return $aFilter;
    }

    public function cleanFilters($iContextId, $iAuthor, $iLifetime = 3600) 
    {
        $CNF = &$this->_oConfig->CNF;

        $this->query("DELETE FROM `" . $CNF['TABLE_FILTERS'] . "` WHERE `context_id` = :context_id AND `author` = :author AND UNIX_TIMESTAMP() - `added` > :lifetime AND `permanent` = '0'", [
            'context_id' => $iContextId,
            'author' => $iAuthor,
            'lifetime' => $iLifetime
        ]);
    }

    public function getTemporaryFilterId($iContextId, $iAuthorId) 
    {
        $aFilter = $this->getFilters([
            'sample' => 'temporary', 
            'context_id' => $iContextId, 
            'author' => $iAuthorId
        ]);

        return $aFilter && is_array($aFilter) ? $aFilter['id'] : 0;
    }

    public function getTimeTracks($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`ttt`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `ttt`.`id` = :id";
                    break;
                
                case 'id_ext':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sSelectClause .= ", ABS(`te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "`) AS `context_id`";
                    $sJoinClause = "INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `ttt`.`object_id` = `te`.`" . $CNF['FIELD_ID'] . "`";
                    $sWhereClause = "AND `ttt`.`id` = :id";
                    break;

                case 'object_id':
                    $aMethod['params'][1] = [
                        'object_id' => $aParams['object_id']
                    ];

                    $sWhereClause = "AND `ttt`.`object_id` = :object_id";
                    $sOrderClause = "`ttt`.`value_date` DESC, `ttt`.`id` DESC";
                    break;

                case 'context_id':
                    $aMethod['params'][1] = [
                        'context' => -(int)$aParams['context_id']
                    ];

                    $sSelectClause .= ", `te`.`" . $CNF['FIELD_TITLE'] . "` AS `object_title`";
                    $sJoinClause = "INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `ttt`.`object_id` = `te`.`" . $CNF['FIELD_ID'] . "`";
                    $sWhereClause = "AND `te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = :context";

                    if(!empty($aParams['author_id'])) {
                        $aMethod['params'][1]['author_id'] = (int)$aParams['author_id'];
                        $sWhereClause .= " AND `ttt`.`author_id` = :author_id";
                    }
                    break;

                case 'context_period_sums':
                    $aMethod['params'][1] = [
                        'context' => -(int)$aParams['context_id']
                    ];

                    $sDate = "IF(`ttt`.`value_date` > 0, `ttt`.`value_date`, `ttt`.`date`)";
                    $sBilled = "IFNULL(`ttt`.`value_billed`, `ttt`.`value`)";
                    $sSelectClause = "`ttt`.`author_id`, `ttt`.`object_id`, `te`.`" . $CNF['FIELD_TITLE'] . "` AS `object_title`";
                    foreach($aParams['periods'] as $sName => $aPeriod) {
                        $sName = preg_replace('/[^a-z0-9_]/', '', $sName);
                        $aMethod['params'][1][$sName . '_from'] = (int)$aPeriod['from'];
                        $aMethod['params'][1][$sName . '_to'] = (int)$aPeriod['to'];

                        $sInPeriod = $sDate . " >= :" . $sName . "_from AND " . $sDate . " < :" . $sName . "_to";
                        $sSelectClause .= ", SUM(IF(" . $sInPeriod . ", `ttt`.`value`, 0)) AS `" . $sName . "`";
                        $sSelectClause .= ", SUM(IF(" . $sInPeriod . ", " . $sBilled . ", 0)) AS `" . $sName . "_billed`";
                        $sSelectClause .= ", SUM(IF(" . $sInPeriod . " AND `ttt`.`by_timer` = 1, `ttt`.`value_original`, 0)) AS `" . $sName . "_timer`";
                        $sSelectClause .= ", SUM(IF(" . $sInPeriod . ", `ttt`.`points`, 0)) AS `" . $sName . "_points`";
                    }

                    $sJoinClause = "INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `ttt`.`object_id` = `te`.`" . $CNF['FIELD_ID'] . "`";
                    $sWhereClause = "AND `te`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = :context";

                    if(!empty($aParams['author_id'])) {
                        $aMethod['params'][1]['author_id'] = (int)$aParams['author_id'];
                        $sWhereClause .= " AND `ttt`.`author_id` = :author_id";
                    }

                    $sWhereClause .= " GROUP BY `ttt`.`author_id`, `ttt`.`object_id`, `te`.`" . $CNF['FIELD_TITLE'] . "`";
                    break;

                case 'author_period_sum':
                    $aMethod['params'][1] = [
                        'author_id' => $aParams['author_id'],
                        'date_from' => $aParams['date_from'],
                        'date_to' => $aParams['date_to']
                    ];

                    $sSelectClause = '`ttt`.`object_id`, SUM(`ttt`.`value`) AS `value`, SUM(`ttt`.`points`) AS `points`';
                    $sWhereClause = "AND `ttt`.`author_id` = :author_id AND `ttt`.`value_date` >= :date_from AND `ttt`.`value_date` < :date_to GROUP BY `ttt`.`object_id`";
                    $sOrderClause = "`value` DESC";
                    break;

                case 'assignees':
                    $aMethod['name'] = 'getColumn';

                    $sSelectClause = 'DISTINCT `ttt`.`author_id`';
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_TIME_TRACK'] . "` AS `ttt` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function insertTimeTrack($aParamsSet)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet))
            return false;

        return $this->query("INSERT INTO `" . $CNF['TABLE_TIME_TRACK'] . "` SET " . $this->arrayToSQL($aParamsSet)) ? $this->lastId() : false;
    }

    public function updateTimeTrack($aParamsSet, $aParamsWhere)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet) || empty($aParamsWhere))
            return false;

        return $this->query("UPDATE `" . $CNF['TABLE_TIME_TRACK'] . "` SET " . $this->arrayToSQL($aParamsSet) . " WHERE " . $this->arrayToSQL($aParamsWhere, " AND ")) !== false;
    }

    public function getTimers($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tt`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tt`.`id` = :id";
                    break;

                case 'content_profile_ids':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'content_id' => $aParams['content_id'],
                        'profile_id' => $aParams['profile_id']
                    ];

                    $sWhereClause = "AND `tt`.`content_id` = :content_id AND `tt`.`profile_id` = :profile_id";
                    break;

                case 'profile_id':
                    $aMethod['params'][1] = [
                        'profile_id' => $aParams['profile_id']
                    ];

                    $sWhereClause = "AND `tt`.`profile_id` = :profile_id";

                    if(isset($aParams['active']) && $aParams['active'] === true) {
                        $aMethod['name'] = 'getRow';

                        $sWhereClause .= " AND `tt`.`started` <> '0'";
                    }
                    break;

                case 'content_id':
                    $aMethod['params'][1] = [
                        'content_id' => $aParams['content_id']
                    ];

                    $sWhereClause = "AND `tt`.`content_id` = :content_id";

                    if(isset($aParams['active']) && $aParams['active'] === true) {
                        $aMethod['name'] = 'getRow';

                        $sWhereClause .= " AND `tt`.`started` <> '0'";
                    }
                    break;

                //--- Timers running without a pause since `started_before` or earlier.
                case 'running_since':
                    $aMethod['params'][1] = [
                        'started_before' => (int)$aParams['started_before']
                    ];

                    $sWhereClause = "AND `tt`.`started` <> '0' AND `tt`.`started` <= :started_before";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT
                " . $sSelectClause . "
            FROM `" . $CNF['TABLE_TIMERS'] . "` AS `tt` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function isTimerStarted($iObjectId, $iAuthorId)
    {
        $aTimer = $this->getTimers([
            'sample' => 'content_profile_ids', 
            'content_id' => $iObjectId, 
            'profile_id' => $iAuthorId
        ]);

        return ($aTimer['started'] ?? 0) != 0;
    }

    public function insertTimer($aParamsSet)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet))
            return false;

        return $this->query("INSERT INTO `" . $CNF['TABLE_TIMERS'] . "` SET " . $this->arrayToSQL($aParamsSet)) ? $this->lastId() : false;
    }
    
    public function updateTimer($aParamsSet, $aParamsWhere)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet) || empty($aParamsWhere))
            return false;

        return $this->query("UPDATE `" . $CNF['TABLE_TIMERS'] . "` SET " . $this->arrayToSQL($aParamsSet) . " WHERE " . $this->arrayToSQL($aParamsWhere, " AND "));
    }

    /** Claim exactly the paused run we read. A retry or a concurrent resume must not log it again. */
    public function logPausedTimer(array $aTimer, array $aTrack, callable $fReport, ?callable $fInsert = null): bool
    {
        $oLink = self::getLink();
        if($oLink->inTransaction() || !$oLink->beginTransaction())
            return false;

        try {
            if($this->deleteTimer([
                'id' => (int)$aTimer['id'],
                'content_id' => (int)$aTrack['object_id'],
                'profile_id' => (int)$aTrack['author_id'],
                'started' => 0,
                'duration' => (int)$aTimer['duration']
            ]) !== 1)
                return false;

            $iTrack = $fInsert ? (int)$fInsert($aTrack) : $this->insertTimeTrack($aTrack);
            if(!$iTrack)
                return false;

            $iContext = $this->getContextId($aTrack['object_id']);
            if($iContext && !$this->insertBudget($iContext, 0, $aTrack['value'], 0, $aTrack['points']))
                return false;

            if(!$fReport($iTrack))
                return false;

            return $oLink->commit();
        }
        finally {
            if($oLink->inTransaction())
                $oLink->rollBack();
        }
    }

    public function deleteTimer($aParamsWhere)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsWhere))
            return false;

        return $this->query("DELETE FROM `" . $CNF['TABLE_TIMERS'] . "` WHERE " . $this->arrayToSQL($aParamsWhere, " AND "));
    }

    public function getBudgetTracks($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tbt`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tbt`.`id` = :id";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_BUDGET_TRACK'] . "` AS `tbt` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function getBudgetTrackById($iId)
    {
        return $this->getBudgetTracks(['sample' => 'id', 'id' => (int)$iId]);
    }

    /**
     * A context's budget entries, the newest first: those before an entry (0: from the newest)
     * whose note has $sText (HTML-escaped as notes are kept; empty: any), up to $iLimit.
     */
    public function getBudgetTracksByContext($iContextId, $iBeforeId, $iLimit, $sText = '')
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['context_id' => (int)$iContextId];
        $sWhereClause = '';
        if ((int)$iBeforeId > 0) {
            $sWhereClause .= " AND `id` < :before_id";
            $aBindings['before_id'] = (int)$iBeforeId;
        }
        if ($sText !== '') {
            $sWhereClause .= " AND `text` LIKE :text";
            $aBindings['text'] = '%' . addcslashes($sText, '%_\\') . '%';
        }

        return $this->getAll("SELECT * FROM `" . $CNF['TABLE_BUDGET_TRACK'] . "` WHERE `context_id` = :context_id" . $sWhereClause . " ORDER BY `id` DESC LIMIT " . (int)$iLimit, $aBindings);
    }

    public function deleteBudgetTrack($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("DELETE FROM `" . $CNF['TABLE_BUDGET_TRACK'] . "` WHERE `id` = :id", ['id' => (int)$iId]) > 0;
    }

    /**
     * Change a budget entry's hours from $iFrom to $iTo and its context's total (minutes) by the
     * difference, in one statement: the entry changes only while it still has $iFrom hours, so
     * of two changes made from the same reading one is refused and the total never gets a
     * difference that was not made. False when nothing changed: the entry is gone, has other
     * hours by now, or its context has no budget row.
     */
    public function changeBudgetTrackValue($iId, $iFrom, $iTo)
    {
        $CNF = &$this->_oConfig->CNF;

        // the difference is a number, not read from the row: a multi-table UPDATE sets its
        // columns in no promised order
        return (int)$this->query("UPDATE `" . $CNF['TABLE_BUDGET_TRACK'] . "` AS `tbt` INNER JOIN `" . $CNF['TABLE_BUDGET'] . "` AS `tb` ON `tb`.`context_id` = `tbt`.`context_id` SET `tbt`.`value` = :to, `tb`.`value_total` = `tb`.`value_total` + :delta WHERE `tbt`.`id` = :id AND `tbt`.`value` = :from", [
            'id' => (int)$iId,
            'from' => (int)$iFrom,
            'to' => (int)$iTo,
            'delta' => 60 * ((int)$iTo - (int)$iFrom),
        ]) > 0;
    }

    /**
     * Delete a budget entry only while it still has $iValue hours and $fPoints points (what the caller takes off the
     * total); false when it is gone or has other hours by now.
     */
    public function deleteBudgetTrackByValue($iId, $iValue, $fPoints = false)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = [
            'id' => (int)$iId,
            'value' => (int)$iValue
        ];

        $sWhereClause = '';
        if($fPoints !== false) {
            $aBindings['points'] = (float)$fPoints;

            $sWhereClause = " AND `points` = :points";
        }

        return (int)$this->query("DELETE FROM `" . $CNF['TABLE_BUDGET_TRACK'] . "` WHERE `id` = :id AND `value` = :value" . $sWhereClause, $aBindings) > 0;
    }

    public function getBudget($aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tb`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tb`.`id` = :id";
                    break;

                case 'context_id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'context_id' => $aParams['context_id']
                    ];

                    $sWhereClause = "AND `tb`.`context_id` = :context_id";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_BUDGET'] . "` AS `tb` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function isBudgetByContext($iContextId)
    {
        $aBudget = $this->getBudget([
            'sample' => 'context_id', 
            'context_id' => $iContextId
        ]);

        return $aBudget && is_array($aBudget);
    }

    public function insertBudget($iContextId, $iValueTotal = 0, $iValueSpent = 0, $iPointsTotal = 0, $iPointsSpent = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("INSERT INTO `" . $CNF['TABLE_BUDGET'] . "` (`context_id`, `value_total`, `value_spent`, `points_total`, `points_spent`) VALUES (:context_id, :value_total, :value_spent, :points_total, :points_spent) ON DUPLICATE KEY UPDATE `value_total`=`value_total`+:value_total, `value_spent`=`value_spent`+:value_spent, `points_total`=`points_total`+:points_total, `points_spent`=`points_spent`+:points_spent", [
            'context_id' => $iContextId,
            'value_total' => $iValueTotal,
            'value_spent' => $iValueSpent,
            'points_total' => $iPointsTotal,
            'points_spent' => $iPointsSpent
        ]) !== false;
    }

    public function updateBudgetTotal($iContextId, $iValue, $fPoints = 0)
    {
        $bResult = $this->updateBudgetValue('value_total', $iContextId, $iValue);
        if($fPoints)
            $bResult = $bResult && $this->updateBudgetValue('points_total', $iContextId, $fPoints);

        return $bResult;
    }

    public function updateBudgetSpent($iContextId, $iValue, $fPoints = 0)
    {
        $bResult = $this->updateBudgetValue('value_spent', $iContextId, $iValue);
        if($fPoints)
            $bResult = $bResult && $this->updateBudgetValue('points_spent', $iContextId, $fPoints);

        return $bResult;
    }

    public function updateBudgetValue($sField, $iContextId, $iValue)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("UPDATE `" . $CNF['TABLE_BUDGET'] . "` SET `" . $sField . "` = `" . $sField . "` + :value WHERE `context_id` = :context_id", [
            'context_id' => $iContextId,
            'value' => $iValue,
        ]) !== false;
    }

    public function getUsageRates($aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tur`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tur`.`id` = :id";
                    break;

                case 'context_profile_ids':
                    $aMethod['name'] = 'getOne';
                    $aMethod['params'][1] = [
                        'context_id' => $aParams['context_id'],
                        'profile_id' => $aParams['profile_id']
                    ];

                    $sSelectClause = "`tur`.`rate`";
                    $sWhereClause = "AND `tur`.`context_id` = :context_id AND `tur`.`profile_id` = :profile_id";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_USAGE_RATES'] . "` AS `tur` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    /*
     * Numbers of tasks (UNA-12). A community's row in bx_tasks_contexts keeps its current prefix and
     * the last number it gave; the row of id 0 does it for the tasks in no community. Every prefix a
     * community ever had stays in bx_tasks_prefixes, so no other community takes it and its old
     * numbers still find the tasks.
     */

    public function addContextRow($iContextId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("INSERT IGNORE INTO `" . $CNF['TABLE_CONTEXTS'] . "` (`id`) VALUES (:id)", [
            'id' => (int)$iContextId
        ]) !== false;
    }

    public function getContextPrefix($iContextId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (string)$this->getOne("SELECT `prefix` FROM `" . $CNF['TABLE_CONTEXTS'] . "` WHERE `id` = :id", [
            'id' => (int)$iContextId
        ]);
    }

    /**
     * The current prefixes of communities (id => prefix), for a page of tasks at once.
     */
    public function getContextsPrefixes($aContextIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aContextIds = array_unique(array_map('intval', $aContextIds));
        if(!$aContextIds)
            return [];

        return $this->getPairs("SELECT `id`, `prefix` FROM `" . $CNF['TABLE_CONTEXTS'] . "` WHERE `id` IN (" . $this->implode_escape($aContextIds) . ")", 'id', 'prefix');
    }

    /**
     * Sets a community's prefix, only while it is still $sPrior (another request may have set it).
     */
    public function updateContextPrefix($iContextId, $sPrefix, $sPrior)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_CONTEXTS'] . "` SET `prefix` = :prefix WHERE `id` = :id AND `prefix` = :prior", [
            'id' => (int)$iContextId,
            'prefix' => $sPrefix,
            'prior' => $sPrior
        ]) > 0;
    }

    /**
     * The community a prefix is (or was) of, false for a free one.
     */
    public function getPrefixContextId($sPrefix)
    {
        $CNF = &$this->_oConfig->CNF;

        $mixedResult = $this->getOne("SELECT `context_id` FROM `" . $CNF['TABLE_PREFIXES'] . "` WHERE `prefix` = :prefix", [
            'prefix' => $sPrefix
        ]);

        return $mixedResult === false || $mixedResult === null ? false : (int)$mixedResult;
    }

    /**
     * Keeps a prefix for a community: true when it is that community's now, false when another has it.
     */
    public function reservePrefix($sPrefix, $iContextId)
    {
        $CNF = &$this->_oConfig->CNF;

        $this->query("INSERT IGNORE INTO `" . $CNF['TABLE_PREFIXES'] . "` (`prefix`, `context_id`, `added`) VALUES (:prefix, :context_id, :added)", [
            'prefix' => $sPrefix,
            'context_id' => (int)$iContextId,
            'added' => time()
        ]);

        return $this->getPrefixContextId($sPrefix) === (int)$iContextId;
    }

    /**
     * The next number of a community's counter. LAST_INSERT_ID(expr) gives it to this connection
     * only, so two tasks added at once never get the same number.
     */
    public function getNextNumber($iContextId)
    {
        $CNF = &$this->_oConfig->CNF;

        if(!$this->query("UPDATE `" . $CNF['TABLE_CONTEXTS'] . "` SET `last_number` = LAST_INSERT_ID(`last_number` + 1) WHERE `id` = :id", ['id' => (int)$iContextId]))
            return 0;

        return (int)$this->getOne("SELECT LAST_INSERT_ID()");
    }

    /**
     * Takes a given number of a community, when none of its tasks has it: the counter goes on from
     * the highest one. Call it under the community's lock.
     */
    public function takeNumber($iContextId, $iNumber)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['id' => (int)$iContextId, 'number' => (int)$iNumber];
        if($this->getOne("SELECT `" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_NUMBER_CONTEXT'] . "` = :id AND `" . $CNF['FIELD_NUMBER'] . "` = :number LIMIT 1", $aBindings))
            return false;

        return $this->query("UPDATE `" . $CNF['TABLE_CONTEXTS'] . "` SET `last_number` = GREATEST(`last_number`, :number) WHERE `id` = :id", $aBindings) !== false;
    }

    /**
     * Gives a task its number, once: a number never changes, even when the task moves to another community.
     */
    public function setTaskNumber($iContentId, $iContextId, $iNumber)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_NUMBER'] . "` = :number, `" . $CNF['FIELD_NUMBER_CONTEXT'] . "` = :context_id WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_NUMBER'] . "` = 0", [
            'id' => (int)$iContentId,
            'context_id' => (int)$iContextId,
            'number' => (int)$iNumber
        ]) > 0;
    }

    /**
     * The tasks which have no number yet (added before numbers), the oldest first.
     */
    public function getTasksWithoutNumber($iLimit = 1000)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getAll("SELECT `" . $CNF['FIELD_ID'] . "` AS `id`, `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` AS `allow_view_to` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_NUMBER'] . "` = 0 ORDER BY `" . $CNF['FIELD_ADDED'] . "` ASC, `" . $CNF['FIELD_ID'] . "` ASC LIMIT " . (int)$iLimit);
    }

    /**
     * A task by its prefix, the community's current one or a former one, and its number.
     */
    public function getTaskIdByNumber($sPrefix, $iNumber)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->getOne("SELECT `te`.`" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_PREFIXES'] . "` AS `tp` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `te`.`" . $CNF['FIELD_NUMBER_CONTEXT'] . "` = `tp`.`context_id` AND `te`.`" . $CNF['FIELD_NUMBER'] . "` = :number WHERE `tp`.`prefix` = :prefix LIMIT 1", [
            'prefix' => $sPrefix,
            'number' => (int)$iNumber
        ]);
    }

    /**
     * The SEO links of a community's tasks (on every page of a task) take its prefix: una-12.
     */
    public function updateSeoLinksByNumberContext($iContextId, $sPrefix)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("UPDATE `sys_seo_links` AS `sl` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `sl`.`param_value` = CAST(`te`.`" . $CNF['FIELD_ID'] . "` AS CHAR) SET `sl`.`uri` = CONCAT(:prefix, '-', `te`.`" . $CNF['FIELD_NUMBER'] . "`) WHERE `sl`.`module` = :module AND `sl`.`param_name` = 'id' AND `te`.`" . $CNF['FIELD_NUMBER_CONTEXT'] . "` = :context_id AND `te`.`" . $CNF['FIELD_NUMBER'] . "` > 0", [
            'module' => $this->_oConfig->getName(),
            'context_id' => (int)$iContextId,
            'prefix' => mb_strtolower($sPrefix)
        ]) !== false;
    }

    /**
     * Keeps the SEO links of the tasks which have no number yet (made from their titles), before
     * their numbers become their links, so the former links still lead to them. Then moves those
     * links out of the way (~12, which no title makes): a title link `una-1` of one task would
     * otherwise stop another from getting `una-1` as its number's link.
     */
    public function saveFormerSeoLinks()
    {
        $CNF = &$this->_oConfig->CNF;

        $sJoin = "`sys_seo_links` AS `sl` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `te` ON `sl`.`param_value` = CAST(`te`.`" . $CNF['FIELD_ID'] . "` AS CHAR)";
        $sWhere = "`sl`.`module` = :module AND `sl`.`param_name` = 'id' AND `te`.`" . $CNF['FIELD_NUMBER'] . "` = 0";
        $aBindings = ['module' => $this->_oConfig->getName()];

        if($this->query("INSERT IGNORE INTO `" . $CNF['TABLE_FORMER_LINKS'] . "` (`page_uri`, `uri`, `content_id`) SELECT `sl`.`page_uri`, `sl`.`uri`, `te`.`" . $CNF['FIELD_ID'] . "` FROM " . $sJoin . " WHERE " . $sWhere . " AND `sl`.`uri` NOT LIKE '~%'", $aBindings) === false)
            return false;

        return $this->query("UPDATE " . $sJoin . " SET `sl`.`uri` = CONCAT('~', `sl`.`param_value`) WHERE " . $sWhere, $aBindings) !== false;
    }

    /**
     * A lock of a community's prefix and counter for this connection, while its prefix changes or
     * a task gets its number, so the links of its tasks always take the prefix it has.
     */
    public function lockPrefix($iContextId)
    {
        return (int)$this->getOne("SELECT GET_LOCK(" . $this->_getPrefixLockName() . ", 10)", ['name' => $this->_getPrefixLockSuffix($iContextId)]) === 1;
    }

    public function unlockPrefix($iContextId)
    {
        $this->getOne("SELECT RELEASE_LOCK(" . $this->_getPrefixLockName() . ")", ['name' => $this->_getPrefixLockSuffix($iContextId)]);
    }

    /**
     * Locks are per server: the connection's database keeps sites on one server apart (DATABASE(),
     * since BX_DATABASE_NAME is a list with several database servers), in 64 characters at most.
     */
    protected function _getPrefixLockName()
    {
        return "CONCAT(LEFT(MD5(IFNULL(DATABASE(), '')), 12), '_', :name)";
    }

    protected function _getPrefixLockSuffix($iContextId)
    {
        return $this->_oConfig->getName() . '_prefix_' . (int)$iContextId;
    }

    /**
     * The task a former SEO link of a page named, 0 for none.
     */
    public function getContentIdByFormerSeoLink($sPageUri, $sUri)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->getOne("SELECT `content_id` FROM `" . $CNF['TABLE_FORMER_LINKS'] . "` WHERE `page_uri` = :page_uri AND `uri` = :uri LIMIT 1", [
            'page_uri' => $sPageUri,
            'uri' => $sUri
        ]);
    }

    public function deleteFormerSeoLinks($iContentId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("DELETE FROM `" . $CNF['TABLE_FORMER_LINKS'] . "` WHERE `content_id` = :content_id", [
            'content_id' => (int)$iContentId
        ]) !== false;
    }

    /**
     * The SEO link of one task (on every page of it) after it got its number.
     */
    public function updateSeoLinksByTask($iContentId, $sUri)
    {
        return $this->query("UPDATE `sys_seo_links` SET `uri` = :uri WHERE `module` = :module AND `param_name` = 'id' AND `param_value` = :id", [
            'module' => $this->_oConfig->getName(),
            'id' => (string)(int)$iContentId,
            'uri' => $sUri
        ]) !== false;
    }

    public function getPreLists($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tpl`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'name':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'name' => $aParams['name']
                    ];

                    $sWhereClause = "AND `tpl`.`name` = :name";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_PRE_LISTS'] . "` AS `tpl` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function getPreValues($aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];
        $sSelectClause = '`tpv`.*';
        $sJoinClause = $sWhereClause = $sOrderClause = '';

        if(!empty($aParams))
            switch($aParams['sample']) {
                case 'value_to_use':
                    $aMethod['name'] = 'getOne';
                    $aMethod['params'][1] = [
                        'context_id' => $aParams['context_id'],
                        'list' => $aParams['list']
                    ];

                    $sSelectClause = "IF(ISNULL(MAX(CAST(`tpv`.`value` AS UNSIGNED))), 0, MAX(CAST(`tpv`.`value` AS UNSIGNED))) + 1";
                    $sWhereClause = "AND `tpv`.`context_id` = :context_id AND `tpv`.`list` = :list";
                    break;

                case 'id':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'id' => $aParams['id']
                    ];

                    $sWhereClause = "AND `tpv`.`id` = :id";
                    break;

                case 'context_list_value':
                    $aMethod['name'] = 'getRow';
                    $aMethod['params'][1] = [
                        'context_id' => $aParams['context_id'],
                        'list' => $aParams['list'],
                        'value' => $aParams['value']
                    ];

                    $sWhereClause = "AND `tpv`.`context_id` = :context_id AND `tpv`.`list` = :list AND `tpv`.`value` = :value";
                    break;

                case 'context_list':
                    $aMethod['name'] = 'getAllWithKey';
                    $aMethod['params'][1] = 'value';
                    $aMethod['params'][2] = [
                        'context_id' => $aParams['context_id'],
                        'list' => $aParams['list']
                    ];

                    $sWhereClause = "AND `tpv`.`context_id` = :context_id AND `tpv`.`list` = :list";
                    
                    if(($iActive = $aParams['active'] ?? false) !== false) {
                        $aMethod['params'][2]['active'] = (int)$iActive;

                        $sWhereClause .= " AND `tpv`.`active` = :active";
                    }

                    $sOrderClause = "`tpv`.`order` ASC";
                    break;
            }

        if(!empty($sOrderClause))
            $sOrderClause = "ORDER BY " . $sOrderClause;

        $aMethod['params'][0] = "SELECT 
                " . $sSelectClause . " 
            FROM `" . $CNF['TABLE_PRE_VALUES'] . "` AS `tpv` " . $sJoinClause . " 
            WHERE 1 " . $sWhereClause . " " . $sOrderClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    /**
     * Legend: 
     * grp - group
     * cnd - condition
     * cnds - conditions
     * 
     * t - table
     * f - field
     * o - operation
     * v - value
     * j - joining type (INNER, LEFT)
     * 
     * Addons:
     * +a - alias, like ta - table alias
     * +j - join, like tj - table join or fj - field join
     * +m - main, like tm - table main or fm - field main
     */
    protected function _getSqlJoinFrom($aCnd)
    {
        return $this->_getSqlClauseFrom('join', $aCnd);
    }

    protected function _getSqlJoinFromGroup($aGrp)
    {
        $sResult = "";
        if(empty($aGrp['cnds']) || !is_array($aGrp['cnds']))
            return $sResult;

        $sOprGrp = " ";
        foreach($aGrp['cnds'] as $aCnd)
            if(($sResultCnd = $this->_getSqlJoinFromCondition($aCnd)) != '')
                $sResult .= $sOprGrp . $sResultCnd;

        return trim($sResult, $sOprGrp);
    }

    protected function _getSqlJoinFromCondition($aCnd)
    {
    	$sResult = "";
    	if(!$this->_isJoinCondition($aCnd))
            return $sResult;

        $sFldJ = "`" . ($aCnd['taj'] ?? $aCnd['tj']) . "`.`" . $aCnd['fj'] . "`";

        $sFldM = "`" . $aCnd['fm'] . "`";
        if(($sTblAlsM = $aCnd['tam'] ?? ($aCnd['tm'] ?? false)))
            $sFldM = "`" . $sTblAlsM . "`." . $sFldM;

        return $aCnd['j'] . " JOIN `" . $aCnd['tj'] . "`" . (($sTblAlsJ = $aCnd['taj'] ?? false) ? " AS `" . $sTblAlsJ . "`" : "") . " ON (" . $sFldM . " = " . $sFldJ . ")";
    }

    protected function _getSqlWhereFrom($aCnd)
    {
        return $this->_getSqlClauseFrom('where', $aCnd);
    }

    protected function _getSqlWhereFromGroup($aGrp)
    {
        $sResult = "";
        if(!isset($aGrp['o'], $aGrp['cnds']) || empty($aGrp['cnds']) || !is_array($aGrp['cnds']))
            return $sResult;

        $sOprGrp = " " . $aGrp['o'] . " ";
        foreach($aGrp['cnds'] as $aCnd)
            if(($sResultCnd = $this->_getSqlWhereFrom($aCnd)) != '')
                $sResult .= $sOprGrp . $sResultCnd;

        if(($sResult = trim($sResult, $sOprGrp)) != '')
            $sResult = "(" . $sResult . ")";

    	return $sResult;
    }

    protected function _getSqlWhereFromCondition($aCnd)
    {
        $sResult = "";
        if(!$this->_isWhereCondition($aCnd))
            return $sResult;

        if(($sMethod = '_getSqlWhereFromCondition' . bx_gen_method_name($aCnd['f'])) && method_exists($this, $sMethod)) {
            $mixedResult = $this->$sMethod($aCnd);
            if(!$this->_isWhereCondition($mixedResult))
                return $mixedResult;

            $aCnd = $mixedResult;    
        }

        $sFld = "`" . $aCnd['f'] . "`";
        if(($sTbl = $aCnd['t'] ?? ''))
            $sFld = "`" . $sTbl . "`." . $sFld;

        switch($aCnd['o']) {
            case 'IN':
                if(empty($aCnd['v']) || !is_array($aCnd['v']))
                    break;

                $sResult .= $sFld . " IN (" . $this->implode_escape($aCnd['v']) . ")";
                break;
            
            case 'NOT IN':
                if(empty($aCnd['v']) || !is_array($aCnd['v']))
                    break;

                $sResult .= $sFld . " NOT IN (" . $this->implode_escape($aCnd['v']) . ")";
                break;

            case 'LIKE':
                $sResult .= $sFld . " LIKE " . $this->escape('%' . $aCnd['v'] . '%');
                break;

            default:
                $sResult .= $sFld . " " . $aCnd['o'] . " " . $this->escape($aCnd['v']);
        }

        return $sResult;
    }

    /*
     * Claims: the state says whether a task may be taken. Claiming a task moves it to In Progress for a
     * lease; released, or when the lease ends (returnExpiredClaims, by cron), it goes back to Todo.
     */

    /**
     * The SQL that a task (alias `t`) waits for none of the tasks it depends on: each of them is
     * completed, or gone.
     */
    protected function _sqlNotBlocked($sAlias = 't')
    {
        $CNF = &$this->_oConfig->CNF;

        return "NOT EXISTS (SELECT 1 FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` AS `d` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `dt` ON `dt`.`" . $CNF['FIELD_ID'] . "` = `d`.`depends_on` WHERE `d`.`task_id` = `" . $sAlias . "`.`" . $CNF['FIELD_ID'] . "` AND `dt`.`" . $CNF['FIELD_COMPLETED'] . "` = 0)";
    }

    /**
     * Claims a task for a profile until a time and moves it to In Progress, in one statement: only an
     * open task in Backlog or Todo that waits for no open task. So nobody claims a task twice, not
     * even one profile that two assistants share. Claimed by name, a task that waits for an answer
     * (askQuestion) goes on without one.
     * @return bool whether this call claimed it
     */
    public function claimTask($iId, $iProfileId, $iUntil)
    {
        $CNF = &$this->_oConfig->CNF;

        // MySQL refuses a subquery on the table an UPDATE changes (error 1093) unless it is
        // materialized first: a derived table with DISTINCT is, and it needs no correlation, as
        // it reads this one task's open dependencies
        $sBlocked = "SELECT DISTINCT `d`.`task_id` FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` AS `d` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `dt` ON `dt`.`" . $CNF['FIELD_ID'] . "` = `d`.`depends_on` WHERE `d`.`task_id` = :blocked_id AND `dt`.`" . $CNF['FIELD_COMPLETED'] . "` = 0";
        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` AS `t` SET `t`.`" . $CNF['FIELD_STATE'] . "` = :progress, `t`.`" . $CNF['FIELD_CLAIMED_BY'] . "` = :profile, `t`.`" . $CNF['FIELD_LEASE_UNTIL'] . "` = :until, `t`.`" . $CNF['FIELD_QUESTION'] . "` = 0 WHERE `t`.`" . $CNF['FIELD_ID'] . "` = :id AND `t`.`" . $CNF['FIELD_COMPLETED'] . "` = 0 AND `t`.`" . $CNF['FIELD_STATE'] . "` IN (" . $this->_sqlReadyStates() . ") AND NOT EXISTS (SELECT 1 FROM (" . $sBlocked . ") AS `b`)", [
            'id' => (int)$iId,
            'blocked_id' => (int)$iId,
            'progress' => BX_TASKS_STATE_IN_PROGRESS,
            'profile' => (int)$iProfileId,
            'until' => (int)$iUntil,
        ]) === 1;
    }

    /** The states a task may be claimed in: none, Backlog and Todo. */
    protected function _sqlReadyStates()
    {
        return implode(', ', [0, BX_TASKS_STATE_BACBLOG, BX_TASKS_STATE_TODO]);
    }

    /**
     * A new lease for the profile that holds a task, while its lease lasts.
     * @return bool whether it was renewed
     */
    public function renewClaim($iId, $iProfileId, $iUntil, $iNow)
    {
        $CNF = &$this->_oConfig->CNF;

        $this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_LEASE_UNTIL'] . "` = :until WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_COMPLETED'] . "` = 0 AND `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_IN_PROGRESS . " AND `" . $CNF['FIELD_CLAIMED_BY'] . "` = :profile AND `" . $CNF['FIELD_LEASE_UNTIL'] . "` >= :now", [
            'id' => (int)$iId,
            'profile' => (int)$iProfileId,
            'until' => (int)$iUntil,
            'now' => (int)$iNow,
        ]);

        return $this->_holds($iId, $iProfileId, $iUntil);
    }

    /** Whether a profile holds a task until that time (an UPDATE counts changed rows, not matched ones). */
    protected function _holds($iId, $iProfileId, $iUntil)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->getOne("SELECT COUNT(*) FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_CLAIMED_BY'] . "` = :profile AND `" . $CNF['FIELD_LEASE_UNTIL'] . "` = :until", [
            'id' => (int)$iId,
            'profile' => (int)$iProfileId,
            'until' => (int)$iUntil,
        ]) === 1;
    }

    /**
     * Gives a claimed task back before its lease ends, or once it has ended: nobody holds it, and it is
     * in Todo.
     * @param $iEndedBy only when the lease ended before this time; 0 for any
     * @return bool whether this call gave it back
     */
    public function returnClaim($iId, $iProfileId, $iEndedBy = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['id' => (int)$iId, 'profile' => (int)$iProfileId];
        $sWhere = '';
        if($iEndedBy) {
            $sWhere = " AND `" . $CNF['FIELD_LEASE_UNTIL'] . "` < :ended";
            $aBindings['ended'] = (int)$iEndedBy;
        }

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_TODO . ", `" . $CNF['FIELD_CLAIMED_BY'] . "` = 0, `" . $CNF['FIELD_LEASE_UNTIL'] . "` = 0 WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_COMPLETED'] . "` = 0 AND `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_IN_PROGRESS . " AND `" . $CNF['FIELD_CLAIMED_BY'] . "` = :profile" . $sWhere, $aBindings) === 1;
    }

    /**
     * Tasks in progress whose holder let the lease end.
     * @param $iContextId only those of this context; 0 for any
     * @param $iId only this task; 0 for any
     * @return array task id => profile id of the holder
     */
    public function getExpiredClaims($iNow, $iLimit = 100, $iContextId = 0, $iId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['now' => (int)$iNow];
        $sWhere = '';
        if($iContextId) {
            $sWhere .= " AND `" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = :privacy";
            $aBindings['privacy'] = -(int)$iContextId;
        }
        if($iId) {
            $sWhere .= " AND `" . $CNF['FIELD_ID'] . "` = :id";
            $aBindings['id'] = (int)$iId;
        }

        return array_map('intval', $this->getPairs("SELECT `" . $CNF['FIELD_ID'] . "` AS `id`, `" . $CNF['FIELD_CLAIMED_BY'] . "` AS `holder` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_CLAIMED_BY'] . "` <> 0 AND `" . $CNF['FIELD_LEASE_UNTIL'] . "` < :now AND `" . $CNF['FIELD_COMPLETED'] . "` = 0 AND `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_IN_PROGRESS . $sWhere . " ORDER BY `" . $CNF['FIELD_LEASE_UNTIL'] . "` ASC LIMIT " . (int)$iLimit, 'id', 'holder', $aBindings));
    }

    /**
     * Before a completed task is reopened: it goes to Todo, unless its state is one to be taken in
     * already (Backlog, Todo). One left Done, or in progress with nobody on it, could not be claimed.
     * @return bool whether the state changed
     */
    public function moveCompletedToTodo($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_TODO . " WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_COMPLETED'] . "` = 1 AND `" . $CNF['FIELD_STATE'] . "` NOT IN (" . $this->_sqlReadyStates() . ")", ['id' => (int)$iId]) === 1;
    }

    /** Nobody holds the task any more; its state stays. */
    public function releaseClaim($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_CLAIMED_BY'] . "` = 0, `" . $CNF['FIELD_LEASE_UNTIL'] . "` = 0 WHERE `" . $CNF['FIELD_ID'] . "` = :id", ['id' => (int)$iId]) !== false;
    }

    /**
     * The task waits for an answer to a question, a comment on it, and nobody holds it: only an
     * open task that nobody but this profile holds. A claimed one goes back to Todo.
     * @param $iCmtId the comment, or BX_TASKS_QUESTION_POSTING before it is posted (then setQuestion)
     * @return bool whether it waits now
     */
    public function askQuestion($iId, $iProfileId, $iCmtId, $iNow)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_QUESTION'] . "` = :question, `" . $CNF['FIELD_STATE'] . "` = IF(`" . $CNF['FIELD_CLAIMED_BY'] . "` <> 0 AND `" . $CNF['FIELD_STATE'] . "` = " . BX_TASKS_STATE_IN_PROGRESS . ", " . BX_TASKS_STATE_TODO . ", `" . $CNF['FIELD_STATE'] . "`), `" . $CNF['FIELD_CLAIMED_BY'] . "` = 0, `" . $CNF['FIELD_LEASE_UNTIL'] . "` = 0 WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_COMPLETED'] . "` = 0 AND (`" . $CNF['FIELD_CLAIMED_BY'] . "` IN (0, :profile) OR `" . $CNF['FIELD_LEASE_UNTIL'] . "` < :now)", [
            'id' => (int)$iId,
            'question' => (int)$iCmtId,
            'profile' => (int)$iProfileId,
            'now' => (int)$iNow,
        ]) === 1;
    }

    /**
     * The comment with the question is posted: the task waits for an answer to it, unless someone
     * claimed the task meanwhile.
     * @return bool whether it waits for this one now
     */
    public function setQuestion($iId, $iCmtId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_QUESTION'] . "` = :question WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_QUESTION'] . "` = " . BX_TASKS_QUESTION_POSTING, [
            'id' => (int)$iId,
            'question' => (int)$iCmtId,
        ]) === 1;
    }

    /**
     * The question was not posted: the task is as it was before askQuestion, unless someone claimed
     * it meanwhile.
     * @param $aContentInfo the task before
     */
    public function undoQuestion($iId, $aContentInfo)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_QUESTION'] . "` = :question, `" . $CNF['FIELD_STATE'] . "` = :state, `" . $CNF['FIELD_CLAIMED_BY'] . "` = :holder, `" . $CNF['FIELD_LEASE_UNTIL'] . "` = :until WHERE `" . $CNF['FIELD_ID'] . "` = :id AND `" . $CNF['FIELD_QUESTION'] . "` = " . BX_TASKS_QUESTION_POSTING, [
            'id' => (int)$iId,
            'question' => (int)$aContentInfo[$CNF['FIELD_QUESTION']],
            'state' => (int)$aContentInfo[$CNF['FIELD_STATE']],
            'holder' => (int)$aContentInfo[$CNF['FIELD_CLAIMED_BY']],
            'until' => (int)$aContentInfo[$CNF['FIELD_LEASE_UNTIL']],
        ]) === 1;
    }

    /**
     * The questions that open tasks wait with, in one query.
     * @param $iSystemId, $sTable the comments' object and table
     * @return array task id => the comment's row with its `cmt_unique_id`
     */
    public function getQuestionsByTasks($aIds, $iSystemId, $sTable)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        return $this->getAllWithKey("SELECT `t`.`" . $CNF['FIELD_ID'] . "` AS `task_id`, `c`.`cmt_id`, `c`.`cmt_author_id`, `c`.`cmt_text`, `c`.`cmt_time`, `i`.`id` AS `cmt_unique_id` FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `t` INNER JOIN `" . $sTable . "` AS `c` ON `c`.`cmt_id` = `t`.`" . $CNF['FIELD_QUESTION'] . "` AND `c`.`cmt_object_id` = `t`.`" . $CNF['FIELD_ID'] . "` LEFT JOIN `sys_cmts_ids` AS `i` ON `i`.`cmt_id` = `c`.`cmt_id` AND `i`.`system_id` = :system WHERE `t`.`" . $CNF['FIELD_ID'] . "` IN (" . $this->implode_escape($aIds) . ") AND `t`.`" . $CNF['FIELD_COMPLETED'] . "` = 0", 'task_id', ['system' => (int)$iSystemId]);
    }

    /**
     * The task waits for no answer any more.
     * @param $iCmtId only when it waits for the answer to this comment; 0 for any
     * @return bool whether it waited
     */
    public function clearQuestion($iId, $iCmtId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['id' => (int)$iId];
        $sWhere = "`" . $CNF['FIELD_QUESTION'] . "` <> 0";
        if($iCmtId) {
            $sWhere = "`" . $CNF['FIELD_QUESTION'] . "` = :question";
            $aBindings['question'] = (int)$iCmtId;
        }

        return (int)$this->query("UPDATE `" . $CNF['TABLE_ENTRIES'] . "` SET `" . $CNF['FIELD_QUESTION'] . "` = 0 WHERE `" . $CNF['FIELD_ID'] . "` = :id AND " . $sWhere, $aBindings) === 1;
    }

    /**
     * Tasks of a context that may be claimed now, the oldest first: open and active, in Backlog or
     * Todo, waiting for no open task and for no answer. `$mixedListId` null for
     * any list, 0 for the Inbox; `$iType` 0 for any type.
     * @return array of task ids
     */
    public function getReadyTaskIds($iContextId, $mixedListId, $iType, $iLimit)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = [
            'privacy' => -(int)$iContextId,
        ];
        $sWhere = '';
        if($mixedListId !== null) {
            $sWhere .= " AND `t`.`" . $CNF['FIELD_TASKLIST'] . "` = :list";
            $aBindings['list'] = (int)$mixedListId;
        }
        if($iType) {
            $sWhere .= " AND `t`.`" . $CNF['FIELD_TYPE'] . "` = :type";
            $aBindings['type'] = (int)$iType;
        }

        return array_map('intval', $this->getColumn("SELECT `t`.`" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `t` WHERE `t`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = :privacy AND `t`.`" . $CNF['FIELD_COMPLETED'] . "` = 0 AND `t`.`" . $CNF['FIELD_STATUS'] . "` = 'active' AND `t`.`" . $CNF['FIELD_STATUS_ADMIN'] . "` = 'active' AND `t`.`" . $CNF['FIELD_STATE'] . "` IN (" . $this->_sqlReadyStates() . ") AND `t`.`" . $CNF['FIELD_QUESTION'] . "` = 0 AND " . $this->_sqlNotBlocked('t') . $sWhere . " ORDER BY `t`.`" . $CNF['FIELD_ADDED'] . "` ASC, `t`.`" . $CNF['FIELD_ID'] . "` ASC LIMIT " . (int)$iLimit, $aBindings));
    }

    /*
     * Dependencies: a task waits for the tasks it depends on.
     */

    /**
     * The tasks each of these depends on, in the order they were added.
     * @return array task id => array of task ids
     */
    public function getDependenciesByTasks($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        $aResult = [];
        foreach($this->getAll("SELECT `task_id`, `depends_on` FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` WHERE `task_id` IN (" . $this->implode_escape($aIds) . ") ORDER BY `added`, `depends_on`") as $aRow)
            $aResult[(int)$aRow['task_id']][] = (int)$aRow['depends_on'];

        return $aResult;
    }

    /**
     * Which of these tasks wait for an open task.
     * @return array of task ids
     */
    public function getBlockedTaskIds($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        return array_map('intval', $this->getColumn("SELECT DISTINCT `d`.`task_id` FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` AS `d` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `dt` ON `dt`.`" . $CNF['FIELD_ID'] . "` = `d`.`depends_on` WHERE `d`.`task_id` IN (" . $this->implode_escape($aIds) . ") AND `dt`.`" . $CNF['FIELD_COMPLETED'] . "` = 0"));
    }

    /**
     * The open tasks this one waits for, in the order they were added.
     * @return array of tasks
     */
    public function getOpenDependencies($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getAll("SELECT `dt`.* FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` AS `d` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `dt` ON `dt`.`" . $CNF['FIELD_ID'] . "` = `d`.`depends_on` WHERE `d`.`task_id` = :id AND `dt`.`" . $CNF['FIELD_COMPLETED'] . "` = 0 ORDER BY `d`.`added`, `d`.`depends_on`", ['id' => (int)$iId]);
    }

    /**
     * The open tasks that wait for this one and for no other open task: those that are ready
     * once it is completed.
     * @return array of task ids
     */
    public function getUnblockedDependents($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return array_map('intval', $this->getColumn("SELECT `t`.`" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` AS `dd` INNER JOIN `" . $CNF['TABLE_ENTRIES'] . "` AS `t` ON `t`.`" . $CNF['FIELD_ID'] . "` = `dd`.`task_id` WHERE `dd`.`depends_on` = :id AND `t`.`" . $CNF['FIELD_COMPLETED'] . "` = 0 AND " . $this->_sqlNotBlocked('t'), ['id' => (int)$iId]));
    }

    /**
     * Every task a task waits for, through the tasks it depends on, up to a number of tasks.
     * @return array|null of task ids; null when there are more than that: the search did not end
     */
    public function getDependencyClosure($iId, $iMax)
    {
        $aSeen = [];
        $aQueue = [(int)$iId];
        while($aQueue && count($aSeen) < $iMax) {
            $aNext = [];
            foreach($this->getDependenciesByTasks($aQueue) as $aDependsOn)
                foreach($aDependsOn as $iDependsOn)
                    if(!isset($aSeen[$iDependsOn])) {
                        $aSeen[$iDependsOn] = true;
                        $aNext[] = $iDependsOn;
                    }
            $aQueue = $aNext;
        }

        return $aQueue ? null : array_keys($aSeen);
    }

    /**
     * One change of a context's dependencies at a time: the check for a cycle and the write are
     * one step (two changes at once could each pass the check and make a cycle together).
     * @return bool whether the lock was taken in time
     */
    public function lockDependencies($iContextId, $iSeconds = 10)
    {
        return (int)$this->getOne("SELECT GET_LOCK(" . $this->_getPrefixLockName() . ", :seconds)", ['name' => $this->_dependenciesLockSuffix($iContextId), 'seconds' => (int)$iSeconds]) === 1;
    }

    public function unlockDependencies($iContextId)
    {
        return $this->getOne("SELECT RELEASE_LOCK(" . $this->_getPrefixLockName() . ")", ['name' => $this->_dependenciesLockSuffix($iContextId)]);
    }

    /** Named as the prefix locks are (_getPrefixLockName): the database's hash, in 64 characters at most. */
    protected function _dependenciesLockSuffix($iContextId)
    {
        return $this->_oConfig->getName() . '_deps_' . (int)$iContextId;
    }

    /** Replaces the tasks a task depends on. */
    public function setDependencies($iId, $aDependsOn)
    {
        $CNF = &$this->_oConfig->CNF;

        $iId = (int)$iId;
        $aNew = array_values(array_unique(array_filter(array_map('intval', (array)$aDependsOn))));
        $aNow = $this->getDependenciesByTasks([$iId])[$iId] ?? [];

        if(($aGone = array_diff($aNow, $aNew)))
            $this->query("DELETE FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` WHERE `task_id` = :id AND `depends_on` IN (" . $this->implode_escape($aGone) . ")", ['id' => $iId]);
        foreach(array_diff($aNew, $aNow) as $iDependsOn)
            $this->query("INSERT IGNORE INTO `" . $CNF['TABLE_DEPENDENCIES'] . "` (`task_id`, `depends_on`, `added`) VALUES (:id, :depends_on, :added)", [
                'id' => $iId,
                'depends_on' => $iDependsOn,
                'added' => time(),
            ]);

        return true;
    }

    /*
     * Meta: a task's named values.
     */

    /**
     * Each task's named values, by name.
     * @return array task id => array name => value
     */
    public function getMetaByTasks($aIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        if(!$aIds)
            return [];

        $aResult = [];
        foreach($this->getAll("SELECT `task_id`, `name`, `value` FROM `" . $CNF['TABLE_TASK_META'] . "` WHERE `task_id` IN (" . $this->implode_escape($aIds) . ") ORDER BY `name`") as $aRow)
            $aResult[(int)$aRow['task_id']][$aRow['name']] = $aRow['value'];

        return $aResult;
    }

    /** Sets a task's named values; a null value removes that name. */
    public function setMeta($iId, $aValues)
    {
        $CNF = &$this->_oConfig->CNF;

        foreach($aValues as $sName => $mValue) {
            if($mValue === null)
                $this->query("DELETE FROM `" . $CNF['TABLE_TASK_META'] . "` WHERE `task_id` = :id AND `name` = :name", ['id' => (int)$iId, 'name' => (string)$sName]);
            else
                $this->query("INSERT INTO `" . $CNF['TABLE_TASK_META'] . "` (`task_id`, `name`, `value`, `changed`) VALUES (:id, :name, :value, :changed) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `changed` = VALUES(`changed`)", [
                    'id' => (int)$iId,
                    'name' => (string)$sName,
                    'value' => (string)$mValue,
                    'changed' => time(),
                ]);
        }

        return true;
    }

    /** What a deleted task leaves: its dependencies both ways, its named values and the marks of assistants. */
    public function deleteBoardData($iId)
    {
        $CNF = &$this->_oConfig->CNF;

        $this->query("DELETE FROM `" . $CNF['TABLE_DEPENDENCIES'] . "` WHERE `task_id` = :id OR `depends_on` = :other", ['id' => (int)$iId, 'other' => (int)$iId]);
        $this->query("DELETE FROM `" . $CNF['TABLE_TASK_META'] . "` WHERE `task_id` = :id", ['id' => (int)$iId]);
        BxDolAgentMark::remove($CNF['TABLE_ENTRIES'], $iId);
        BxDolAgentMark::remove($CNF['MARK_CLAIM'], $iId);
        return true;
    }

    protected function _isJoinCondition($mixedCnd)
    {
        return is_array($mixedCnd) && isset($mixedCnd['j'], $mixedCnd['tj'], $mixedCnd['fj'], $mixedCnd['fm']);
    }

    protected function _isWhereCondition($mixedCnd)
    {
        return is_array($mixedCnd) && isset($mixedCnd['f'], $mixedCnd['v'], $mixedCnd['o']);
    }

    protected function _getSqlClauseFrom($sType, $aCnd)
    {
        $sMethod = '';
        if(($aCnd['grp'] ?? false) === true)
            $sMethod = 'Group';
        else if(($aCnd['cnd'] ?? false) === true)
            $sMethod = 'Condition';

        if(!$sMethod || !method_exists($this, ($sMethod = '_getSql' . bx_gen_method_name($sType) . 'From' . $sMethod)))
            return '';

        $sResult = $this->$sMethod($aCnd);
        if($sResult && $this->_aSqlMarkers)
            $sResult = bx_replace_markers($sResult, $this->_aSqlMarkers);

        return $sResult;
    }
}

/** @} */
