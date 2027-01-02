<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolAuthenticatorQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }

    public function credential(int $iId)
    {
        return $this->getRow("SELECT * FROM `sys_account_authenticators` WHERE `account_id` = :id", ['id' => $iId]);
    }

    public function enroll(int $iId, string $sSecret, int $iStep, string $sRecovery): bool
    {
        return 1 === $this->query("INSERT IGNORE INTO `sys_account_authenticators`
            (`account_id`, `secret`, `last_step`, `recovery`) VALUES (:id, :secret, :step, :recovery)",
            ['id' => $iId, 'secret' => $sSecret, 'step' => $iStep, 'recovery' => $sRecovery]);
    }

    // A concurrent sign-in or a change of credential must invalidate the old proof.
    public function advance(array $aRow, int $iStep): bool
    {
        return 1 === $this->query("UPDATE `sys_account_authenticators` SET `last_step` = :step
            WHERE `account_id` = :id AND `secret` = :secret AND `last_step` < :next",
            ['step' => $iStep, 'id' => $aRow['account_id'], 'secret' => $aRow['secret'], 'next' => $iStep]);
    }

    public function redeem(array $aRow, string $sRemaining): bool
    {
        return 1 === $this->query("UPDATE `sys_account_authenticators` SET `recovery` = :remaining
            WHERE `account_id` = :id AND `secret` = :secret AND `recovery` = :previous",
            ['remaining' => $sRemaining, 'id' => $aRow['account_id'], 'secret' => $aRow['secret'], 'previous' => $aRow['recovery']]);
    }

    public function remove(array $aRow): bool
    {
        return 1 === $this->query("DELETE FROM `sys_account_authenticators` WHERE `account_id` = :id AND `secret` = :secret",
            ['id' => $aRow['account_id'], 'secret' => $aRow['secret']]);
    }
}
