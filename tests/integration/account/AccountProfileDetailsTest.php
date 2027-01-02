<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/../BxDolIntegrationTestCase.php';

#[Group('integration')]
class AccountProfileDetailsTest extends BxDolIntegrationTestCase
{
    public function testOnlyOwnProfilesReceiveLabels(): void
    {
        $this->bxLoginAsUser();
        $oProfile = BxDolProfile::getInstance();
        $this->assertNotFalse($oProfile);
        $aLevel = BxDolAcl::getInstance()->getMemberMembershipInfo($oProfile->id());
        $aDetails = BxBaseMenuAccountPopup::getProfileDetails([$oProfile]);
        $this->assertStringContainsString(_t($aLevel['name']), $aDetails[$oProfile->id()]);
        if (bx_is_srv($oProfile->getModule(), 'module_sample')) {
            $sKey = bx_srv($oProfile->getModule(), 'module_sample');
            if ($sKey)
                $this->assertStringContainsStringIgnoringCase(_t($sKey), $aDetails[$oProfile->id()]);
        }

        $this->bxBecomeGuest();
        $this->assertSame([], BxBaseMenuAccountPopup::getProfileDetails([$oProfile]));
        $this->bxLoginAsAdmin();
        $this->assertSame([], BxBaseMenuAccountPopup::getProfileDetails([$oProfile]));
    }

    public function testBatchMatchesCurrentLevelsIncludingAutomaticLevels(): void
    {
        $this->bxLoginAsUser();
        $aProfiles = [];
        foreach (BxDolProfileQuery::getInstance()->getProfilesByAccount(getLoggedId()) as $aInfo) {
            $oProfile = BxDolProfile::getInstance($aInfo['id']);
            if ($oProfile)
                $aProfiles[] = $oProfile;
        }
        $this->assertNotEmpty($aProfiles);
        $oAcl = BxDolAcl::getInstance();
        $aTitles = $oAcl->getProfileLevelTitles($aProfiles);
        foreach ($aProfiles as $oProfile) {
            $aLevel = $oAcl->getMemberMembershipInfo($oProfile->id());
            $this->assertSame(_t($aLevel['name']), $aTitles[$oProfile->id()]);
        }
    }

    public function testAssignedLevelsAreReadTogether(): void
    {
        $oQuery = BxDolAclQuery::getInstance();
        $aIds = [];
        foreach (['admin', 'user'] as $sKind) {
            $aProfiles = BxDolProfileQuery::getInstance()->getProfilesByAccount($this->bxAccount($sKind)->id());
            $aIds = array_merge($aIds, array_column($aProfiles, 'id'));
        }

        $this->assertSame([], $oQuery->getCurrentLevelNames([]));
        $iBefore = BxDolDb::getQueriesCounter();
        $aNames = $oQuery->getCurrentLevelNames($aIds);
        $this->assertSame(1, BxDolDb::getQueriesCounter() - $iBefore);
        foreach ($aIds as $iId) {
            $aCurrent = $oQuery->getLevelCurrent($iId);
            $this->assertArrayHasKey($iId, $aNames);
            $this->assertSame($aCurrent['name'], $aNames[$iId]);
        }
    }

    public function testCompactMenuIncludesTheDetailsInTheAccessibleName(): void
    {
        $this->bxLoginAsUser();
        $oProfile = BxDolProfile::getInstance();
        $aInfo = BxBaseMenuAccountPopup::getProfileDetails([$oProfile]);
        $aRows = bx_srv('system', 'account_profile_switcher_compact', [false, 0, 1], 'TemplServiceProfiles');
        $this->assertSame(1, $aRows['count']);
        $this->assertStringContainsString('bx-map-switch-details', $aRows['content']);
        $sLabel = htmlspecialchars($aInfo[$oProfile->id()]);
        $this->assertStringContainsString('>' . $sLabel . '</span>', $aRows['content']);
        $this->assertStringContainsString(', ' . $sLabel . '"', $aRows['content']);
    }
}
