<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AccountsProfileSearchTest extends BxDolIntegrationTestCase
{
    private const GRID = 'bx_accounts_administration';

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_accounts'))
            $this->markTestSkipped('Accounts are not installed.');
    }

    private function search(string $sFilter): array
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!' . self::GRID]);
        $oGrid = BxDolGrid::getObjectInstance(self::GRID);
        $this->assertNotFalse($oGrid);
        $aOptions = $this->bxGetProtected($oGrid, '_aOptions', BxDolGrid::class);
        $aOptions['show_total_count'] = 1;
        $this->bxSetProtected($oGrid, '_aOptions', $aOptions, BxDolGrid::class);

        $aRows = (new ReflectionMethod($oGrid, '_getData'))->invoke($oGrid, $sFilter, '', 'ASC', 0, 50);
        $this->assertIsArray($aRows);
        $this->assertSame(count($aRows), min(50, (int)$this->bxGetProtected($oGrid, '_iTotalCount', BxDolGrid::class)));
        return array_map('intval', array_column($aRows, 'id'));
    }

    public function testSearchFindsTheAccountForEachOfItsProfiles(): void
    {
        $aAdmin = $this->bxLoginAsAdmin();
        $iOwner = (int)getLoggedId();
        $aProfiles = $this->bxAccount('admin')->getProfilesIds(false, false);
        $this->assertNotEmpty($aProfiles);
        foreach($aProfiles as $iProfile) {
            $this->assertSame([$iOwner], $this->search('profile: ' . $iProfile));
            $this->assertContains($iOwner, $this->search((string)$iProfile));
            $this->assertSame([], $this->search('locked#-##-#profile:' . $iProfile));
        }
        $this->assertContains($iOwner, $this->search($aAdmin['email']));
    }

    public function testOperatorFilterStillExcludesMemberAccounts(): void
    {
        $this->bxLoginAsAdmin();
        $aProfiles = $this->bxAccount('user')->getProfilesIds(false, false);
        $this->assertNotEmpty($aProfiles);
        $sFilter = 'profile:' . reset($aProfiles);
        $this->assertSame([(int)$this->bxAccount('user')->id()], $this->search($sFilter));
        $this->assertSame([], $this->search('#-#operators#-#' . $sFilter));
    }

    public function testGuestsCannotOpenTheGrid(): void
    {
        $this->bxBecomeGuest();
        unset($GLOBALS['bxDolClasses']['BxDolGrid!' . self::GRID]);
        $this->assertFalse(BxDolGrid::getObjectInstance(self::GRID));
    }
}
