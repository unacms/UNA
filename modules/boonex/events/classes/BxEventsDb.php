<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Events Events
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Groups module database queries
 */
class BxEventsDb extends BxBaseModGroupsDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getContentInfoByIntervalId ($iIntervalId)
    {
        $iContentId = $this->getOne("SELECT `event_id` FROM `bx_events_intervals` WHERE `interval_id` = :interval", array(
            'interval' => $iIntervalId,
        ));
        if (!$iContentId)
            return 0;
        return $this->getContentInfoById ($iContentId);
    }

    public function getContentInfoById ($iContentId, $bForceGet = false)
    {
        // a row primed in the open row scope (@see primeContentInfos)
        $aRow = [];
        if (!$bForceGet && $this->_getScopedRow($this->_oConfig->CNF['TABLE_ENTRIES'] . '#info', 'id', $iContentId, $aRow))
            return $aRow;

        $sQuery = $this->prepare ("SELECT `c`.*, `p`.`account_id`, `p`.`id` AS `profile_id`, `p`.`status` AS `profile_status`, MAX(`i`.`repeat_stop`) AS `repeat_stop` FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` AS `c`
            INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = ?)
            LEFT JOIN `bx_events_intervals` as `i` ON (`c`.`id` = `i`.`event_id`)
            WHERE `c`.`id` = ?
            GROUP BY `c`.`id`", $this->_oConfig->getName(), $iContentId);
        return $this->getRow($sQuery);
    }

    /**
     * In the open row scope (BxDolDb::openRowScope): these events' rows as getContentInfoById
     * reads them, in one query, so getContentInfoById of each reads none; and what the profile
     * base primes (getContentInfoByProfileId of their profiles).
     */
    public function primeContentInfos($aContentIds)
    {
        parent::primeContentInfos($aContentIds);
        if (!self::$_aRowScopes)
            return;

        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        $aIds = [];
        $aRow = [];
        foreach ((array)$aContentIds as $mId)
            if (($iId = (int)$mId) > 0 && !$this->_getScopedRow($sTable . '#info', 'id', $iId, $aRow))
                $aIds[$iId] = $iId;
        if (!$aIds)
            return;

        $aRows = $this->getAllWithKey("SELECT `c`.*, `p`.`account_id`, `p`.`id` AS `profile_id`, `p`.`status` AS `profile_status`, MAX(`i`.`repeat_stop`) AS `repeat_stop` FROM `" . $sTable . "` AS `c`
            INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type)
            LEFT JOIN `bx_events_intervals` as `i` ON (`c`.`id` = `i`.`event_id`)
            WHERE `c`.`id` IN (" . $this->implode_escape(array_values($aIds)) . ")
            GROUP BY `c`.`id`", 'id', ['type' => $this->_oConfig->getName()]);
        $aPrimed = [];
        foreach ($aIds as $iId)
            $aPrimed[$iId] = $aRows[$iId] ?? [];
        $this->_setScopedRows($sTable . '#info', 'id', $aPrimed);
    }

    // Any open-ended rule keeps the series open, regardless of form order.
    public function refreshRepeatEnd(int $iId): void
    {
        $this->query("UPDATE `bx_events_data` SET `date_max` = (
            SELECT CASE WHEN MIN(`repeat_stop`) = 0 THEN 0
                ELSE GREATEST(`bx_events_data`.`date_end`, COALESCE(MAX(`repeat_stop`), 0)) END
            FROM `bx_events_intervals` WHERE `event_id` = `bx_events_data`.`id`
        ) WHERE `id` = :id", ['id' => $iId]);
    }

    public function deleteIntervalById ($iIntervalId)
    {
        return $this->query("DELETE FROM `bx_events_intervals` WHERE `interval_id` = :interval", array(
            'interval' => $iIntervalId,
        ));
    }
    
    public function getIntervals ($iContentId) 
    {
        return $this->getAllWithKey("SELECT * FROM `bx_events_intervals` WHERE `event_id` = :event_id", 'interval_id', array(
            'event_id' => $iContentId,
        ));
    }

    public function getEntriesBy($aParams = [])
    {
        if(isset($aParams['type']) && !in_array($aParams['type'], ['past']))
            return parent::getEntriesBy($aParams); 
            
        $CNF = &$this->_oConfig->CNF;

    	$aMethod = ['name' => 'getAll', 'params' => [0 => 'query', 1 => []]];
        $sSelectClause = $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";

        $sSelectClause = "`" . $CNF['TABLE_ENTRIES'] . "`.*";

        switch($aParams['type']) {
            case 'past':
                if(!empty($aParams['date_from'])) {
                    $aMethod['params'][1]['date_from'] = (int)$aParams['date_from'];

                    $sWhereClause .= " AND `" . $CNF['TABLE_ENTRIES'] . "`.`" . $CNF['FIELD_DATE_END'] . "` >= :date_from";
                }

                $aMethod['params'][1]['date_to'] = !empty($aParams['date_to']) ? (int)$aParams['date_to'] : time();

                $sWhereClause .= " AND `" . $CNF['TABLE_ENTRIES'] . "`.`" . $CNF['FIELD_DATE_END'] . "` < :date_to";
                break;
        }

        if(!empty($sOrderClause))
            $sOrderClause = 'ORDER BY ' . $sOrderClause;

        if(!empty($sLimitClause))
            $sLimitClause = 'LIMIT ' . $sLimitClause;

        $aMethod['params'][0] = "SELECT " . $sSelectClause . " FROM `" . $CNF['TABLE_ENTRIES'] . "` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " " . $sOrderClause . " " . $sLimitClause;
        return call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);
    }

    private function getCalendarStarts($aBindings, $sJoin, $sWhere, $bIncludeOngoing)
    {
        // Include earlier starts once at the left edge of the buffered calendar.
        // Reminder queries still use the start time alone.
        $sStart = '`bx_events_data`.`date_start` >= :timestamp_min';
        if ($bIncludeOngoing) {
            $sStart = "($sStart OR `bx_events_data`.`date_end` > :overlap_min)";
            $aBindings['overlap_min'] = $aBindings['timestamp_min'];
        }

        // search for regular events
        $a = $this->getAllWithKey("SELECT DISTINCT `bx_events_data`.`id`, `bx_events_data`.`event_name` AS `title`, `bx_events_data`.`event_desc` AS `description`,
        `bx_events_data`.`threshold` AS `threshold`, `bx_events_data`.`date_start`, `bx_events_data`.`date_end`, `bx_events_data`.`timezone`, `bx_events_data`.`reminder`, 0 AS `repeating`
            FROM `bx_events_data` $sJoin
            WHERE `bx_events_data`.`status`='active' AND `bx_events_data`.`status_admin`='active' AND $sStart AND `bx_events_data`.`date_start` <= :timestamp_max $sWhere
        ", 'id', $aBindings);

        return $a ?: [];
    }

    // Rules describe local calendar days. Anchor every N years to the first event,
    // and let the time zone resolve the offset on the actual occurrence date.
    private function getRepeatStarts(array $aRows, DateTime $oDay): array
    {
        $aStarts = [];
        $sDay = $oDay->format('Y-m-d');
        foreach ($aRows as $aRow) {
            $iId = $aRow['id'];
            if (isset($aStarts[$iId])) {
                continue;
            }

            $oZone = new DateTimeZone($aRow['timezone'] ?: 'UTC');
            $oFirst = (new DateTimeImmutable('@' . $aRow['date_start']))->setTimezone($oZone);
            $iYears = (int)$oDay->format('Y') - (int)$oFirst->format('Y');
            if ($sDay <= $oFirst->format('Y-m-d') || $iYears % max(1, (int)$aRow['repeat_year']) !== 0) {
                continue;
            }

            $oStart = new DateTimeImmutable($sDay . ' ' . $oFirst->format('H:i:s'), $oZone);
            $aRow['start_utc'] = $oStart->getTimestamp();
            $aRow['end_utc'] = $aRow['start_utc'] + max(0, $aRow['date_end'] - $aRow['date_start']);
            unset($aRow['repeat_year']);
            $aStarts[$iId] = $aRow;
        }
        return $aStarts;
    }

    public function getEntriesByDate($sDateFrom, $sDateTo, $iEventId = 0, $aSQLPart = array())
    {
        $CNF = &$this->_oConfig->CNF;

        // validate input data
        if (false === ($oDateFrom = date_create($sDateFrom, new DateTimeZone('UTC'))))
            return array();
        if (false === ($oDateTo = date_create($sDateTo, new DateTimeZone('UTC'))))
            return array();
        if ($oDateFrom > $oDateTo)
            return array();

        // every day takes two queries: read 62 days at most, a calendar shows six weeks at a time
        if ($oDateFrom->diff($oDateTo)->days > 62)
            $oDateTo = (clone($oDateFrom))->add(new DateInterval("P62D"));

        $sModule = $this->_oConfig->getName();
        $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS']);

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
            // ISO week numbers wrap at the year boundary. Count Mondays from the first day.
            $iWeekOfMonth = 1 + intdiv((int)$oDateMonthBegin->format('N') + (int)$oDateIter->format('j') - 2, 7);
            $aBindings = array(
                'timestamp_min' => $oDateMin->getTimestamp(),
                'timestamp_max' => $oDateMax->getTimestamp(),
            );
            $aBindingsRepeating = array(
                'timestamp_min' => $oDateMin->getTimestamp(),
                'timestamp_max' => $oDateMax->getTimestamp(),
                'month' => $oDateIter->format('n'),
                'week_of_month' => $iWeekOfMonth,
                'day_of_month' => $oDateIter->format('j'),
                'day_of_week' => $oDateIter->format('N'),
            );
            $sJoin = isset($aSQLPart['join']) ? $aSQLPart['join'] : '';
            $sWhere = isset($aSQLPart['where']) ? $aSQLPart['where'] : '';
            if ((int)$iEventId) {
                $aBindings['event'] = (int)$iEventId;
                $aBindingsRepeating['event'] = (int)$iEventId;
                $sWhere .= " AND `bx_events_data`.`id` = :event ";
            }

            $bIncludeOngoing = $oDateIter == $oDateFrom && !empty($aSQLPart['include_ongoing']);
            $a = $this->getCalendarStarts($aBindings, $sJoin, $sWhere, $bIncludeOngoing);

            $aRepeating = $this->getAll("SELECT DISTINCT `bx_events_data`.`id`, `bx_events_data`.`event_name` AS `title`, `bx_events_data`.`event_desc` AS `description`, `bx_events_data`.`threshold` AS `threshold`, `bx_events_data`.`date_start`, `bx_events_data`.`date_end`, `bx_events_data`.`timezone`, `bx_events_data`.`reminder`, 1 AS `repeating`, `i`.`repeat_year`
                FROM `bx_events_data`
                LEFT JOIN `bx_events_intervals` AS `i` ON (
                    `bx_events_data`.`id` = `i`.`event_id`
                    AND
                    `bx_events_data`.`date_start` < :timestamp_max
                    AND
                    (0 = `i`.`repeat_stop` OR `i`.`repeat_stop` >= :timestamp_min)
                    AND (
                        (0 = `i`.`repeat_month` OR :month = `i`.`repeat_month`)
                        AND 
                        (0 = `i`.`repeat_week_of_month` OR :week_of_month = `i`.`repeat_week_of_month`)
                        AND 
                        (0 = `i`.`repeat_day_of_month` OR :day_of_month = `i`.`repeat_day_of_month`)
                        AND 
                        (0 = `i`.`repeat_day_of_week` OR :day_of_week = `i`.`repeat_day_of_week`)
                    )
                ) $sJoin 
                WHERE `bx_events_data`.`status`='active' AND `bx_events_data`.`status_admin`='active' AND `i`.`interval_id` IS NOT NULL $sWhere
            ", $aBindingsRepeating);

            $a = array_merge($this->getRepeatStarts($aRepeating ?: [], $oDateIter), $a);
            foreach ($a as $k => $r) {
                $a[$k]['start_utc'] = $r['start_utc'] ?? (int)$r['date_start'];
                $a[$k]['end_utc'] = $r['end_utc'] ?? (int)$r['date_end'];
                $a[$k]['start'] = gmdate('c', $a[$k]['start_utc']);
                $a[$k]['end'] = gmdate('c', $a[$k]['end_utc']);
                $a[$k]['url'] = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $this->_oConfig->CNF['URI_VIEW_ENTRY'] . '&id=' . $r['id']));
                if(bx_is_api()) {
                    $a[$k]['url'] = bx_api_get_relative_url($a[$k]['url']);
                    $a[$k]['location_data'] = $oMetatags->locationGet($r['id']);
                    $a[$k]['location'] = $oMetatags->locationsString($r['id'], false);
                }
                else {
                    if(($oEvent = BxDolProfile::getInstanceByContentAndType($r['id'], $sModule)) !== false)
                        $a[$k]['extendedProps'] = [
                            'class' => 'bx-events-calendar-unit',
                            'card' => $oEvent->getUnit()
                        ];
                }
            }

            // merge with all other events
            $aEntries = array_merge($aEntries, $a);

            // go to the next day
            $oDateIter = $oDateIter->add(new DateInterval("P1D"));
        }

        return $aEntries;
    }

    public function checkIn($iProfileId, $iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->query("INSERT INTO `" . $CNF['TABLE_CHECK_IN'] . "` SET `profile_id` = :profile_id, `event_id` = :event_id ON DUPLICATE KEY UPDATE `event_id` = :event_id", [
            'profile_id' => $iProfileId,
            'event_id' => $iId
        ]) !== false;
    }
    
    public function isCheckedIn($iProfileId, $iId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->getOne("SELECT `id` FROM `" . $CNF['TABLE_CHECK_IN'] . "` WHERE `profile_id` = :profile_id AND `event_id` = :event_id LIMIT 1", [
            'profile_id' => $iProfileId,
            'event_id' => $iId
        ]) > 0;
    }

    public function getSessions($aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

    	$aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];

        $sSelectClause = "`ts`.*";
        $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";
        switch($aParams['sample']) {
            case 'id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = [
                    'id' => $aParams['id']
                ];

                $sWhereClause = " AND `ts`.`id`=:id";
                break;
            
             case 'event_id':
                $aMethod['params'][1] = [
                    'event_id' => $aParams['event_id']
                ];

                $sWhereClause = " AND `ts`.`event_id`=:event_id";
                $sOrderClause = "`ts`.`" . !empty($aParams['order_by']) ? $aParams['order_by'] : "order" . "` ASC";
                break;
        }

        if(!empty($sOrderClause))
            $sOrderClause = 'ORDER BY ' . $sOrderClause;

        if(!empty($sLimitClause))
            $sLimitClause = 'LIMIT ' . $sLimitClause;

        $aMethod['params'][0] = "SELECT " . $sSelectClause . " FROM `" . $CNF['TABLE_SESSIONS'] . "` AS `ts` " . $sJoinClause . " WHERE 1" . $sWhereClause . " " . $sOrderClause . " " . $sLimitClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function getSessionOrderMax($iEventId)
    {
        $CNF = &$this->_oConfig->CNF;

        return (int)$this->getOne("SELECT MAX(`order`) FROM `" . $CNF['TABLE_SESSIONS'] . "` WHERE `event_id`=:event_id", [
            'event_id' => $iEventId
        ]);
    }
    
    public function deleteSessions($aWhere)
    {
        $CNF = &$this->_oConfig->CNF;

        if(empty($aWhere) || !is_array($aWhere))
            return false;

        return (int)$this->query("DELETE FROM `" . $CNF['TABLE_SESSIONS'] . "` WHERE " . $this->arrayToSQL($aWhere, ' AND ')) > 0;
    }
}

/** @} */
