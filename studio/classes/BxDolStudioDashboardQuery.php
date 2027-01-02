<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

class BxDolStudioDashboardQuery extends BxDolStudioPageQuery
{
    const USERS_STATS_TTL = 600; // seconds the Users block's figures are cached, see getUsersStats

    function __construct()
    {
        parent::__construct();
    }

    /**
     * Only registered sources using the standard folder format can be inspected here.
     */
    public function getLocalLogSources()
    {
        $sDefault = getParam('sys_logs_storage_default') ?: 'Folder';
        return $this->getPairs("SELECT `object`, `title` FROM `sys_objects_logs`
            WHERE `active` = 1 AND (`logs_storage` = 'Folder'
                OR (`logs_storage` IN ('', 'Auto') AND :storage = 'Folder'))
            ORDER BY `id`", 'object', 'title', ['storage' => $sDefault]);
    }

    /**
     * A module's storage use split by where its files live: its objects on the Local engine and those on any remote engine.
     * @return array ['local' => ['size' => bytes, 'objects' => count], 'remote' => ['size' => bytes, 'objects' => count]]
     */
    public function getModuleStorageSizes($sModule)
    {
        $aResult = array('local' => array('size' => 0, 'objects' => 0), 'remote' => array('size' => 0, 'objects' => 0));

        $sSql = "SELECT IF(`engine` = 'Local', 'local', 'remote') AS `scope`, SUM(`current_size`) AS `size`, COUNT(*) AS `objects` FROM `sys_objects_storage` WHERE `object` LIKE " . $this->escape($sModule . '%') . " GROUP BY `scope`";
        foreach($this->getAll($sSql) as $aRow)
            $aResult[$aRow['scope']] = array('size' => (int)$aRow['size'], 'objects' => (int)$aRow['objects']);

        return $aResult;
    }

    /**
     * The storage objects under a name prefix, each with its engine and counters (the dashboard splits the system module's by hand).
     */
    public function getStorageObjects($sPrefix)
    {
        return $this->getAll("SELECT `object`, `engine`, `current_size`, `current_number` FROM `sys_objects_storage` WHERE `object` LIKE " . $this->escape($sPrefix . '%') . " ORDER BY `object`");
    }

    /**
     * Users block (BxBaseStudioDashboard::serviceGetBlockUsers): every account.
     */
    public function getAccountsCount()
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_accounts`");
    }

    /**
     * Accounts seen since a moment: their last activity or login is at or after it.
     */
    public function getAccountsActiveCount($iSince)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_accounts` WHERE `active` >= :since_active OR `logged` >= :since_logged", ['since_active' => (int)$iSince, 'since_logged' => (int)$iSince]);
    }

    /**
     * Accounts online now: with a session touched within the online window, the way BxDolAccountQuery::isOnline counts one.
     */
    public function getAccountsOnlineCount()
    {
        return (int)$this->getOne("SELECT COUNT(DISTINCT `ta`.`id`) FROM `sys_accounts` AS `ta` INNER JOIN `sys_sessions` AS `ts` ON `ta`.`id` = `ts`.`user_id` WHERE `ts`.`date` > (UNIX_TIMESTAMP() - 60 * :minutes)", ['minutes' => (int)getParam('sys_account_online_time')]);
    }

    /**
     * Profiles of a type whose account is online now, the way getAccountsOnlineCount counts an account.
     */
    public function getProfilesOnlineCount($sType)
    {
        return (int)$this->getOne("SELECT COUNT(DISTINCT `tp`.`id`) FROM `sys_profiles` AS `tp` INNER JOIN `sys_sessions` AS `ts` ON `tp`.`account_id` = `ts`.`user_id` WHERE `tp`.`type` = :type AND `ts`.`date` > (UNIX_TIMESTAMP() - 60 * :minutes)", ['type' => $sType, 'minutes' => (int)getParam('sys_account_online_time')]);
    }

    /**
     * The profile apps (people, organizations) by module name. Enabled ones only, like the Users block's rows: a disabled app's profiles
     * stay active but are not shown.
     */
    protected function getProfileApps()
    {
        return array_column(BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules_subtypes', 'value' => BX_DOL_MODULE_SUBTYPE_PROFILE, 'active' => 1]), 'name');
    }

    /**
     * Every active profile with the permission level it holds, the way BxDolAclQuery::getLevelCurrent resolves it: its latest membership
     * that has started and not expired, else Standard; and since when (the membership's start, else the account's creation). A pending or
     * suspended profile is on its status' pseudo level, so it is left out. Only the profiles of the profile apps (people, organizations) hold
     * a level: contexts (groups, events, spaces, channels) have none and would all be counted as Standard. Shared by the level queries
     * below as a derived table.
     */
    protected function getLevelMembersSql()
    {
        bx_import('BxDolAcl');

        $aTypes = $this->getProfileApps();
        $sWhereType = !empty($aTypes) ? "`tp`.`type` IN (" . $this->implode_escape($aTypes) . ")" : "1 = 0";

        return "SELECT `tp`.`id`, `tp`.`account_id`, COALESCE(`tm`.`IDLevel`, " . (int)MEMBERSHIP_ID_STANDARD . ") AS `level`, COALESCE(UNIX_TIMESTAMP(`tm`.`DateStarts`), `ta`.`added`) AS `since`
            FROM `sys_profiles` AS `tp`
            INNER JOIN `sys_accounts` AS `ta` ON `ta`.`id` = `tp`.`account_id`
            LEFT JOIN `sys_acl_levels_members` AS `tm` ON `tm`.`IDMember` = `tp`.`id` AND `tm`.`DateStarts` = (SELECT MAX(`tm2`.`DateStarts`) FROM `sys_acl_levels_members` AS `tm2` WHERE `tm2`.`IDMember` = `tp`.`id` AND `tm2`.`DateStarts` <= NOW() AND (`tm2`.`DateExpires` IS NULL OR `tm2`.`DateExpires` > NOW()))
            WHERE " . $sWhereType . " AND `tp`.`status` = 'active'";
    }

    /**
     * The permission levels a profile can hold, in their order: the active ones without the pseudo levels of not being logged in, having no
     * profile, or an unconfirmed, pending or suspended one.
     * @return array of ['ID', 'Name' (a language key), 'Icon']
     */
    public function getLevels()
    {
        bx_import('BxDolAcl');
        $aPseudo = [MEMBERSHIP_ID_NON_MEMBER, MEMBERSHIP_ID_ACCOUNT, MEMBERSHIP_ID_UNCONFIRMED, MEMBERSHIP_ID_PENDING, MEMBERSHIP_ID_SUSPENDED];
        return $this->getAll("SELECT `ID`, `Name`, `Icon` FROM `sys_acl_levels` WHERE `Active` = 'yes' AND `ID` NOT IN (" . implode(',', array_map('intval', $aPseudo)) . ") ORDER BY `Order` ASC, `ID` ASC");
    }

    /**
     * Every level's current members by the day they joined it. One query for all the levels and periods the block shows: the level of a
     * profile is worked out over the whole table, which takes the same time for one level as for all of them.
     * @return array level id => [day (YYYY-MM-DD) => count]
     */
    public function getLevelsMembersByDay()
    {
        $aResult = [];
        foreach($this->getAll("SELECT `level`, FROM_UNIXTIME(`since`, '%Y-%m-%d') AS `day`, COUNT(*) AS `count` FROM (" . $this->getLevelMembersSql() . ") AS `t` GROUP BY `level`, `day` ORDER BY `level`, `day`") as $aRow) {
            $aResult[(int)$aRow['level']][(string)$aRow['day']] = (int)$aRow['count'];
        }

        return $aResult;
    }

    /**
     * Current members per level whose account is online now, the way getAccountsOnlineCount counts an account.
     * @return array level id => count, without the levels nobody of whom is online
     */
    public function getLevelsOnlineCount()
    {
        return $this->getPairs("SELECT `t`.`level`, COUNT(DISTINCT `t`.`id`) AS `count` FROM (" . $this->getLevelMembersSql() . ") AS `t` INNER JOIN `sys_sessions` AS `ts` ON `ts`.`user_id` = `t`.`account_id` WHERE `ts`.`date` > (UNIX_TIMESTAMP() - 60 * :minutes) GROUP BY `t`.`level`", 'level', 'count', ['minutes' => (int)getParam('sys_account_online_time')]);
    }

    /**
     * When the first account was added; 0 without accounts.
     */
    public function getAccountsFirstAdded()
    {
        return (int)$this->getOne("SELECT MIN(`added`) FROM `sys_accounts` WHERE `added` > 0");
    }

    /**
     * Accounts by the day they were added.
     * @return array day (YYYY-MM-DD) => count
     */
    public function getAccountsAddedByDay()
    {
        return $this->getEntriesAddedByDay('sys_accounts', 'added');
    }

    /**
     * Accounts by the day they were last seen (their latest activity or login).
     * @return array day (YYYY-MM-DD) => count
     */
    public function getAccountsSeenByDay()
    {
        return $this->getPairs("SELECT FROM_UNIXTIME(GREATEST(`active`, `logged`), '%Y-%m-%d') AS `day`, COUNT(*) AS `count` FROM `sys_accounts` WHERE GREATEST(`active`, `logged`) > 0 GROUP BY `day` ORDER BY `day`", 'day', 'count');
    }

    /**
     * Rows of a table (a module's content table: a profile type's profiles) by the day they were added.
     * @return array day (YYYY-MM-DD) => count
     */
    public function getEntriesAddedByDay($sTable, $sField)
    {
        $sTable = preg_replace('/[^a-zA-Z0-9_]/', '', $sTable);
        $sField = preg_replace('/[^a-zA-Z0-9_]/', '', $sField);
        return $this->getPairs("SELECT FROM_UNIXTIME(`" . $sField . "`, '%Y-%m-%d') AS `day`, COUNT(*) AS `count` FROM `" . $sTable . "` WHERE `" . $sField . "` > 0 GROUP BY `day` ORDER BY `day`", 'day', 'count');
    }

    /**
     * The Users block's figures, which scan the accounts and profiles tables: kept in the DB cache for USERS_STATS_TTL seconds (Studio >
     * Dashboard > Cache clears them). Numbers only, no titles: every admin gets them, in any language. Who is online now is not here, it
     * is counted live.
     * @param array $aProfileTables the enabled profile apps with a content table: module name => ['table' => name, 'field' => its added field]
     * @return array ['accounts' => count, 'first' => when the first account was added, 'types' => getProfilesByType(),
     *         'days' => ['accounts' / 'active' / 'profiles_<module>' / 'level_<id>' => [day => count]]]
     */
    public function getUsersStats($aProfileTables)
    {
        // the enabled apps are a part of the name: turning one on or off shows at once
        $sCache = 'studio_dashboard_users_' . hash('sha256', json_encode([$aProfileTables, $this->getProfileApps()]));
        $aStats = $this->getCache($sCache, '', self::USERS_STATS_TTL);
        if(is_array($aStats)) {
            return $aStats;
        }

        $aDays = [
            'accounts' => $this->getAccountsAddedByDay(),
            'active' => $this->getAccountsSeenByDay()
        ];
        foreach($aProfileTables as $sModule => $aTable) {
            $aDays['profiles_' . $sModule] = $this->getEntriesAddedByDay($aTable['table'], $aTable['field']);
        }
        foreach($this->getLevelsMembersByDay() as $iLevel => $aLevelDays) {
            $aDays['level_' . $iLevel] = $aLevelDays;
        }

        $aStats = [
            'accounts' => $this->getAccountsCount(),
            'first' => $this->getAccountsFirstAdded(),
            'types' => $this->getProfilesByType(),
            'days' => $aDays
        ];
        $this->setCache($sCache, $aStats, self::USERS_STATS_TTL);

        return $aStats;
    }

    /**
     * Profiles per type (the module that owns them), the system's own left out, with how many of them are active.
     * @return array of ['type', 'total', 'active']
     */
    public function getProfilesByType()
    {
        return $this->getAll("SELECT `type`, COUNT(*) AS `total`, SUM(`status` = 'active') AS `active` FROM `sys_profiles` WHERE `type` <> 'system' GROUP BY `type` ORDER BY `total` DESC, `type` ASC");
    }

    /**
     * Whether remote storage is in use: some storage object lives on a remote engine, or new objects would (the default engine option).
     */
    public function isRemoteStorageUsed()
    {
        if(getParam('sys_storage_default') != 'Local')
            return true;

        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_objects_storage` WHERE `engine` <> 'Local'") > 0;
    }
}

/** @} */
