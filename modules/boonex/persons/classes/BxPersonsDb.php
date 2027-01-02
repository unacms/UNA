<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Persons module database queries
 */
class BxPersonsDb extends BxBaseModProfileDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    /**
     * Rank public people who follow a common active profile ahead of the usual featured pool.
     * Keep the match list local to this browse. The shared profile is never added to the card.
     */
    public function getRecommendedPeopleConditions(int $iViewer): array
    {
        $sAnonymous = '';
        // A disabled Anonymous Follow installation can still hold private connections.
        if (BxDolModuleQuery::getInstance()->getModuleByName('bx_anon_follow')) {
            $sAnonymous = " AND NOT EXISTS (SELECT 1 FROM `bx_anon_follow_subscriptions` AS `hidden`
                WHERE `hidden`.`content` = `mine`.`content` AND `hidden`.`initiator` IN (`mine`.`initiator`, `other`.`initiator`))";
        }

        $sFollows = BxDolConnection::getObjectInstance('sys_profiles_subscriptions')->getTable();
        $sBans = BxDolConnection::getObjectInstance('sys_profiles_bans')->getTable();
        $aShared = $this->getColumn("SELECT DISTINCT `other`.`initiator`
            FROM `{$sFollows}` AS `mine`
            INNER JOIN `sys_profiles` AS `target` ON `target`.`id` = `mine`.`content` AND `target`.`status` = 'active'
            INNER JOIN `{$sFollows}` AS `other` ON `other`.`content` = `mine`.`content` AND `other`.`initiator` <> `mine`.`initiator`
            INNER JOIN `sys_profiles` AS `person` ON `person`.`id` = `other`.`initiator` AND `person`.`type` = 'bx_persons' AND `person`.`status` = 'active'
            INNER JOIN `bx_persons_data` AS `card` ON `card`.`id` = `person`.`content_id` AND `card`.`allow_view_to` = :public
            WHERE `mine`.`initiator` = :viewer $sAnonymous
              AND NOT EXISTS (SELECT 1 FROM `{$sFollows}` AS `known` WHERE `known`.`initiator` = `mine`.`initiator` AND `known`.`content` = `other`.`initiator`)
            LIMIT " . BX_CONNECTIONS_LIST_LIMIT, ['viewer' => $iViewer, 'public' => BX_DOL_PG_ALL]);

        $sMatch = $aShared ? '`sys_profiles`.`id` IN (' . $this->implode_escape(array_map('intval', $aShared)) . ')' : '';
        $sWhere = " AND NOT EXISTS (SELECT 1 FROM `{$sBans}` WHERE `initiator` = $iViewer AND `content` = `sys_profiles`.`id`)
            AND NOT EXISTS (SELECT 1 FROM `{$sBans}` WHERE `content` = $iViewer AND `initiator` = `sys_profiles`.`id`)";
        $sEligible = '`bx_persons_data`.`featured` <> 0';
        if ($sMatch !== '') {
            $sEligible .= ' OR (`bx_persons_data`.`allow_view_to` = ' . (int)BX_DOL_PG_ALL . ' AND ' . $sMatch . ')';
        }

        return [
            'restriction' => $sWhere . ' AND (' . $sEligible . ')',
            'order' => ' ORDER BY ' . ($sMatch ? '(' . $sMatch . ') DESC, ' : '') . 'RAND() ',
        ];
    }
}

/** @} */
