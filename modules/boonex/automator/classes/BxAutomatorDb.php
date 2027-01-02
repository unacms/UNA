<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxAutomatorDb extends BxDolModuleDb
{
    private const EVENTS = ['welcome' => 'added', 'inactive' => 'logged'];

    public function getProgress($sRule)
    {
        return $this->getRow("SELECT * FROM `bx_automator_progress` WHERE `rule` = :rule", ['rule' => $sRule]);
    }

    // Changing a delay never rewinds a processed range or mails an old backlog.
    public function startRule($sRule, $iDays, $iCutoff)
    {
        $this->query("INSERT INTO `bx_automator_progress` (`rule`, `days`, `stamp`)
            VALUES (:rule, :days, :stamp)
            ON DUPLICATE KEY UPDATE `days` = VALUES(`days`),
                `account` = IF(`stamp` < VALUES(`stamp`), 0, `account`),
                `stamp` = GREATEST(`stamp`, VALUES(`stamp`))",
            ['rule' => $sRule, 'days' => $iDays, 'stamp' => $iCutoff]);
    }

    public function getBatch($aProgress, $iCutoff, $iLimit)
    {
        $sField = self::EVENTS[$aProgress['rule']];
        // Both source timestamps are indexed. Page through all events, including
        // ineligible accounts, to bound work even when nobody subscribes.
        return $this->getAll("SELECT `id`, `$sField` AS `stamp` FROM `sys_accounts`
            WHERE (`$sField` > :stamp OR (`$sField` = :same AND `id` > :account))
                AND `$sField` <= :cutoff AND `$sField` > 0
            ORDER BY `$sField`, `id` LIMIT " . (int)$iLimit, [
                'stamp' => $aProgress['stamp'], 'same' => $aProgress['stamp'],
                'account' => $aProgress['account'], 'cutoff' => $iCutoff,
            ]);
    }

    // A second cron process must not take the same event, even on nontransactional tables.
    public function advance($aProgress, $iStamp, $iAccount)
    {
        return $this->query("UPDATE `bx_automator_progress` SET `stamp` = :next, `account` = :id
            WHERE `rule` = :rule AND `days` = :days AND `stamp` = :stamp AND `account` = :account",
            ['next' => $iStamp, 'id' => $iAccount] + $aProgress) === 1;
    }

    public function getRecipient($sRule, $iAccount, $iStamp, $iCutoff)
    {
        $sField = self::EVENTS[$sRule];
        $sActivity = '';
        $aBindings = ['id' => $iAccount, 'stamp' => $iStamp];
        if ($sRule === 'inactive') {
            $sActivity = " AND a.`active` <= :activity AND NOT EXISTS (
                SELECT 1 FROM `sys_sessions` s WHERE s.`user_id` = a.`id` AND s.`date` > :session)";
            $aBindings += ['activity' => $iCutoff, 'session' => $iCutoff];
        }
        return $this->getOne("SELECT a.`email` FROM `sys_accounts` a
            INNER JOIN `sys_profiles` p ON p.`account_id` = a.`id` AND p.`type` = 'system' AND p.`status` = 'active'
            WHERE a.`id` = :id AND a.`$sField` = :stamp AND a.`locked` = 0
                AND a.`email_confirmed` = 1 AND a.`receive_news` = 1 AND a.`email` <> '' $sActivity LIMIT 1", $aBindings);
    }
}
