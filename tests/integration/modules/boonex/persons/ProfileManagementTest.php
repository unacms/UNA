<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileManagementTest extends BxDolIntegrationTestCase
{
    private const ACTION = 'manage-persons-profile';
    private const GRID = 'bx_persons_administration';

    private function person()
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('People are not installed.');

        $oProfile = BxDolProfile::getInstanceByAccount($this->bxAccount('user')->id());
        if(!$oProfile || $oProfile->getModule() !== 'bx_persons')
            $this->markTestSkipped('The test member has no person profile.');

        return $oProfile;
    }

    private function menu($oPerson)
    {
        $oModule = BxDolModule::getInstance($oPerson->getModule());
        $oMenu = BxDolMenu::getObjectInstance('bx_persons_view_actions_all', $oModule->_oTemplate);
        $oMenu->setContentId($oPerson->getContentId());
        return $oMenu;
    }

    private function rows($oGrid, string $sFilter): array
    {
        return (new ReflectionMethod($oGrid, '_getData'))->invoke($oGrid, $sFilter, '', 'ASC', 0, 20);
    }

    public function testStaffCanReachTheExactPersonFromMore(): void
    {
        $oPerson = $this->person();
        $this->bxLoginAsAdmin();
        $oMenu = $this->menu($oPerson);
        $this->assertContains(self::ACTION, $oMenu->getMenuItemsNames());
        $sItem = $oMenu->getMenuItem(self::ACTION)['item'];
        $oModule = BxDolModule::getInstance($oPerson->getModule());
        $this->assertSame('profile:' . $oPerson->id(), $oModule->getProfileAdministrationFilter($oPerson->getContentId(), 'Same Name'));
        $this->assertStringContainsString('persons-administration', $sItem);
        $this->assertStringContainsString('filter=profile:' . $oPerson->id(), urldecode($sItem));
    }

    public function testExactFilterMatchesOnlyTheRequestedProfileAndCanBeCleared(): void
    {
        $oPerson = $this->person();
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance(self::GRID);
        $sFilter = 'profile:' . $oPerson->id();
        foreach([$sFilter, '#-##-#' . $sFilter] as $sValue) {
            $aRows = $this->rows($oGrid, $sValue);
            $this->assertCount(1, $aRows);
            $this->assertSame((int)$oPerson->id(), (int)$aRows[0]['profile_id']);
            $this->assertSame((int)$oPerson->getContentId(), (int)$aRows[0]['id']);
        }

        $this->assertSame([], $this->rows($oGrid, 'profile:0'));
        $this->assertSame([], $this->rows($oGrid, $sFilter . 'junk'));
        $this->assertNotEmpty($this->rows($oGrid, $oPerson->getDisplayName()));
        $this->assertNotEmpty($this->rows($oGrid, ''));
    }

    public function testGuestAndOrdinaryMemberDoNotGetStaffActions(): void
    {
        $oPerson = $this->person();
        // Grid factories cache successful lookups for a request. Start with a fresh guest lookup.
        unset($GLOBALS['bxDolClasses']['BxDolGrid!' . self::GRID]);
        $this->bxBecomeGuest();
        $this->assertNotContains(self::ACTION, $this->menu($oPerson)->getMenuItemsNames());
        $this->assertFalse(BxDolGrid::getObjectInstance(self::GRID));
        $this->bxLoginAsUser();
        $this->assertNotContains(self::ACTION, $this->menu($oPerson)->getMenuItemsNames());
        $this->assertFalse(BxDolGrid::getObjectInstance(self::GRID));
    }
}
