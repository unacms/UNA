<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountTestCase.php';

#[Group('integration')]
class AccountSuspensionTest extends BxDolAccountTestCase
{
    public function testDeadlineMustStillBeDueAndOwnedByThisAccount(): void
    {
        $aAccount = $this->bxCreateLifecycleAccount();
        $this->bxLoginAsAdmin();
        $oProfile = BxDolProfile::getInstanceAccountProfile($aAccount['id']);
        $oQuery = BxDolProfileQuery::getInstance();
        $iEnd = time() + 3600;
        $iPast = time() - 60;
        $this->assertFalse($oProfile->setAccountSuspension($iPast));
        $this->assertTrue($oProfile->setAccountSuspension($iEnd));
        $this->assertSame(BX_PROFILE_STATUS_SUSPENDED, $oProfile->getStatus());
        $this->assertFalse($oProfile->setAccountSuspension(null, $iEnd));

        // Simulate a worker reading an expired hold just before staff extend it.
        $this->makeDue($aAccount['id'], $iPast);
        $aDue = array_column($oQuery->getDueAccountSuspensions(), 'account_suspended_until', 'id');
        $this->assertSame($iPast, (int)$aDue[$oProfile->id()]);
        $this->assertTrue($oProfile->setAccountSuspension($iEnd + 60));
        $this->assertFalse($oProfile->setAccountSuspension(null, $iPast));
        $this->assertTrue($oProfile->setAccountSuspension(0));
        $this->assertFalse($oProfile->setAccountSuspension(null, $iPast));
        $this->assertSame(BX_PROFILE_STATUS_SUSPENDED, $oProfile->getStatus());
        $this->assertFalse($oProfile->setAccountSuspension($iEnd), 'A timed hold must not replace an indefinite suspension.');
        $this->assertTrue($oProfile->setAccountSuspension(null));

        $this->assertTrue($oProfile->setAccountSuspension($iEnd));
        $this->makeDue($aAccount['id'], $iPast);
        $this->assertTrue($oProfile->setAccountSuspension(null, $iPast));
        $this->assertFalse($oProfile->setAccountSuspension(null, $iPast));
        $this->assertSame(BX_PROFILE_STATUS_ACTIVE, $oProfile->getStatus());
    }

    public function testIndependentProfileDecisionsSurviveManualAndTimedRelease(): void
    {
        $oAccount = $this->bxAccount('user');
        $aProfiles = $oAccount->getProfiles();
        if (!$aProfiles)
            $this->markTestSkipped('The test user has no switchable profile.');

        $iAccount = (int)$oAccount->id();
        $iRoot = (int)BxDolProfile::getInstanceAccountProfile($iAccount)->id();
        $iMember = (int)array_key_first($aProfiles);
        $oQuery = BxDolProfileQuery::getInstance();
        $aBackup = $oQuery->getProfilesByAccount($iAccount);
        try {
            foreach ([0, time() + 3600] as $iEnd) {
                foreach (['pending', 'suspended', 'active'] as $sPrior) {
                    $oQuery->changeStatus($iRoot, 'active');
                    $oQuery->changeStatus($iMember, $sPrior);
                    $aChanged = $oQuery->setAccountSuspension($iAccount, $iRoot, $aProfiles, $iEnd, null);
                    $this->assertContains($iRoot, $aChanged);
                    $this->assertSame($sPrior === 'active', in_array($iMember, $aChanged));
                    $this->assertSame($sPrior === 'pending' ? 'pending' : 'suspended', $oQuery->getInfoById($iMember)['status']);
                    $iExpected = $iEnd ? time() - 60 : null;
                    if ($iExpected)
                        $this->makeDue($iAccount, $iExpected);
                    $this->assertContains($iRoot, $oQuery->setAccountSuspension($iAccount, $iRoot, $aProfiles, null, $iExpected));
                    $this->assertSame($sPrior, $oQuery->getInfoById($iMember)['status']);
                }
            }

            $oQuery->setAccountSuspension($iAccount, $iRoot, $aProfiles, time() + 3600, null);
            $oQuery->changeStatus($iMember, 'suspended');
            $this->assertNull($oQuery->getInfoById($iMember)['account_suspended_until']);
            $this->assertNotContains($iMember, $oQuery->setAccountSuspension($iAccount, $iRoot, $aProfiles, null, null));
            $this->assertSame('suspended', $oQuery->getInfoById($iMember)['status']);
        } finally {
            foreach ($aBackup as $aRow) {
                $oQuery->changeStatus($aRow['id'], $aRow['status']);
                BxDolDb::getInstance()->query('UPDATE `sys_profiles` SET `account_suspended_until` = :until WHERE `id` = :id',
                    ['until' => $aRow['account_suspended_until'], 'id' => $aRow['id']]);
            }
        }
    }

    private function makeDue(int $iAccount, int $iPast): void
    {
        BxDolDb::getInstance()->query("UPDATE `sys_profiles` SET `account_suspended_until` = ?
            WHERE `account_id` = ? AND `account_suspended_until` > 0", [$iPast, $iAccount]);
    }
}
