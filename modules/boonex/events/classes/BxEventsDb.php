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

    // The preference belongs to the confirmed RSVP, never to a posted profile ID.
    public function getReminderChoice($iEventPid, $iViewer)
    {
        return $this->getRow("SELECT f.id AS fan_id, r.hours FROM bx_events_fans f
            LEFT JOIN bx_events_personal_reminders r ON r.fan_id = f.id
            WHERE f.content = :event AND f.initiator = :viewer AND f.mutual = 1",
            ['event' => $iEventPid, 'viewer' => $iViewer]);
    }

    public function setReminderChoice($iEventPid, $iViewer, $iFan, $iHours)
    {
        $aBindings = ['event' => $iEventPid, 'viewer' => $iViewer, 'fan' => $iFan];
        $sWhere = "f.id = :fan AND f.content = :event AND f.initiator = :viewer AND f.mutual = 1";
        if ($iHours === null)
            $mResult = $this->query("DELETE r FROM bx_events_personal_reminders r
                JOIN bx_events_fans f ON f.id = r.fan_id WHERE $sWhere", $aBindings);
        else
            $mResult = $this->query("INSERT INTO bx_events_personal_reminders (fan_id, hours)
                SELECT f.id, :hours FROM bx_events_fans f WHERE $sWhere
                ON DUPLICATE KEY UPDATE last_start = IF(hours = :same, last_start, 0), hours = :lead",
                $aBindings + ['hours' => $iHours, 'same' => $iHours, 'lead' => $iHours]);

        $aSaved = $this->getReminderChoice($iEventPid, $iViewer);
        return $mResult !== false && $aSaved && (int)$aSaved['fan_id'] === $iFan
            && ($aSaved['hours'] === null ? null : (int)$aSaved['hours']) === $iHours;
    }

    // Resolve event profiles in batches. Do not look up individual profiles for events with no reminders.
    public function personalReminderLeads($aIds)
    {
        $aLeads = [];
        foreach (array_chunk(array_unique(array_map('intval', $aIds)), 200) as $aBatch) {
            $sIds = $this->implode_escape($aBatch);
            $aRows = $this->getAll("SELECT DISTINCT p.content_id, r.hours FROM bx_events_personal_reminders r
                JOIN bx_events_fans f ON f.id = r.fan_id AND f.mutual = 1
                JOIN sys_profiles p ON p.id = f.content AND p.type = :type AND p.status = 'active'
                WHERE p.content_id IN ($sIds) AND r.hours > 0", ['type' => $this->_oConfig->getName()]);
            foreach ($aRows as $aRow)
                $aLeads[$aRow['content_id']][] = (int)$aRow['hours'];
        }
        return $aLeads;
    }

    public function getReminderBatch($iEventPid, $iAfter, $bDefault, $iPersonal)
    {
        $sFilter = $bDefault ? 'r.fan_id IS NULL' : '0';
        $aBindings = ['pid' => $iEventPid, 'after' => $iAfter];
        if ($iPersonal > 0) {
            $sFilter .= ' OR r.hours = :hours';
            $aBindings['hours'] = $iPersonal;
        }
        return $this->getAll("SELECT f.id, f.initiator, r.hours FROM bx_events_fans f
            JOIN sys_profiles p ON p.id = f.initiator AND p.status = 'active'
            LEFT JOIN bx_events_personal_reminders r ON r.fan_id = f.id
            WHERE f.content = :pid AND f.mutual = 1 AND f.id > :after AND ($sFilter)
            ORDER BY f.id LIMIT 100", $aBindings);
    }

    public function claimReminder($iFan, $iHours, $iStart)
    {
        return $this->query("UPDATE bx_events_personal_reminders r
            JOIN bx_events_fans f ON f.id = r.fan_id AND f.mutual = 1
            SET r.last_start = :start WHERE r.fan_id = :fan AND r.hours = :hours AND r.last_start <> :previous",
            ['start' => $iStart, 'fan' => $iFan, 'hours' => $iHours, 'previous' => $iStart]) === 1;
    }

    public function releaseReminder($iFan, $iHours, $iStart)
    {
        $this->query("UPDATE bx_events_personal_reminders SET last_start = 0
            WHERE fan_id = :fan AND hours = :hours AND last_start = :start",
            ['fan' => $iFan, 'hours' => $iHours, 'start' => $iStart]);
    }

    public function pruneReminderChoices($iFan = 0)
    {
        $sFilter = $iFan ? 'fan_id = :fan AND' : '';
        return $this->query("DELETE FROM bx_events_personal_reminders WHERE $sFilter NOT EXISTS
            (SELECT 1 FROM bx_events_fans f WHERE f.id = bx_events_personal_reminders.fan_id AND f.mutual = 1)
            LIMIT 500", $iFan ? ['fan' => $iFan] : []);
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

        // Only starts on this day replace a generated occurrence of the same series.
        $aStarting = $bIncludeOngoing && $a
            ? array_filter($a, static fn($aRow) => $aRow['date_start'] >= $aBindings['timestamp_min'])
            : $a;
        return [$a, array_keys($aStarting ?: [])];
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
            $iWeekOfMonth = $oDateIter->format('W') - $oDateMonthBegin->format('W') + 1;
            $aBindings = array(
                'timestamp_min' => $oDateMin->getTimestamp(),
                'timestamp_max' => $oDateMax->getTimestamp(),
            );
            $aBindingsRepeating = array(
                'timestamp_min' => $oDateMin->getTimestamp(),
                'timestamp_max' => $oDateMax->getTimestamp(),
                'year_start' => $oDateFrom->format('Y'),
                'year' => $oDateIter->format('Y'),
                'month' => $oDateIter->format('n'),
                'week_of_month' => $iWeekOfMonth > 0 ? $iWeekOfMonth : $oDateIter->format('W') + 1,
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
            [$a, $aStartingIds] = $this->getCalendarStarts($aBindings, $sJoin, $sWhere, $bIncludeOngoing);
            if ($aStartingIds) {
                $sWhere .= " AND `bx_events_data`.`id` NOT IN(" . $this->implode_escape($aStartingIds) . ") ";
            }

            $aRepeating = $this->getAllWithKey("SELECT DISTINCT `bx_events_data`.`id`, `bx_events_data`.`event_name` AS `title`, `bx_events_data`.`event_desc` AS `description`, `bx_events_data`.`threshold` AS `threshold`, `bx_events_data`.`date_start`, `bx_events_data`.`date_end`, `bx_events_data`.`timezone`, `bx_events_data`.`reminder`, 1 AS `repeating`
                FROM `bx_events_data`
                LEFT JOIN `bx_events_intervals` AS `i` ON (
                    `bx_events_data`.`id` = `i`.`event_id`
                    AND
                    `bx_events_data`.`date_start` < :timestamp_max
                    AND
                    (0 = `i`.`repeat_stop` OR `i`.`repeat_stop` >= :timestamp_min)
                    AND (
                        (0 = `i`.`repeat_year` OR 0 = (:year - :year_start) % `i`.`repeat_year`)
                        AND 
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
            ", 'id', $aBindingsRepeating);

            $a = array_merge($aRepeating ? $aRepeating : array(), $a ? $a : array());

            // prepare variables for each event            
            foreach ($a as $k => $r) {
                $oDateStart = new DateTime('@' . $r['date_start']);
                $oDateEnd = new DateTime('@' . $r['date_end']);
                $oDuration = $oDateStart->diff($oDateEnd);

                if ($r['repeating']) {
                    // since repeating interval values are stored in specific timezones then we need to convert it
                    $oTz = new DateTimeZone($r['timezone'] ? $r['timezone'] : 'UTC');
                    $sHoursStart = $oDateStart->format('H:i:s');
                    $iSecondsStart = (clone($oDateStart))->setTimezone($oTz)->format('H') * 3600 + $oDateStart->format('i') * 60 +  $oDateStart->format('s');
                    $iSecondsOffset = $oTz->getOffset($oDateIter);

                    $sCurrentDay = $oDateIter->format('Y-m-d');
                    if ($iSecondsOffset > 0 && $iSecondsOffset > $iSecondsStart)
                        $sCurrentDay = (clone($oDateIter))->sub(new DateInterval("P1D"))->format('Y-m-d');
                    if ($iSecondsOffset < 0 && -$iSecondsOffset > (86400 - $iSecondsStart))
                        $sCurrentDay = (clone($oDateIter))->add(new DateInterval("P1D"))->format('Y-m-d');

                    $oStart = date_create($sCurrentDay . ' ' . $sHoursStart);
                    $oEnd = $oStart ? clone($oStart) : null;
                    $oEnd = $oEnd ? $oEnd->add($oDuration) : null;
                } 
                else {
                    $oStart = $oDateStart;
                    $oEnd = $oDateEnd;
                }

                $a[$k]['start'] = $oStart ? $oStart->format('c') : 0;
                $a[$k]['end'] = $oEnd ? $oEnd->format('c') : 0;
                $a[$k]['start_utc'] = $oDateStart ? $oDateStart->getTimestamp() : 0;
                $a[$k]['end_utc'] = $oDateEnd ? $oDateEnd->getTimestamp() : 0;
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
