<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class ReputationGuestActionsTest extends BxDolIntegrationTestCase
{
    // The API page flag and the fixture template belong to this request only.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testOnlyOptedInGuestPagesUseStudioActionPaging(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_reputation'))
            $this->markTestSkipped('Reputation is not installed.');

        $this->bxBecomeGuest();
        $_GET['api'] = 1;
        $oModule = BxDolModule::getInstance('bx_reputation');
        $this->bxSetProtected($oModule, '_bIsApi', true, BxBaseModGeneralModule::class);
        $iLimit = (int)getParam($oModule->_oConfig->CNF['PARAM_ACTIONS_LIMIT']);
        $this->assertGreaterThan(0, $iLimit);

        // Model the template's extra row for detecting a next page.
        $oTemplate = new class($iLimit) {
            public function __construct(private int $iLimit) {}

            public function getBlockActions($iStart, $iLimit)
            {
                $aRows = range(1, $this->iLimit + 1);
                return array_slice($aRows, $iStart, $iLimit ? $iLimit + 1 : null);
            }
        };
        $this->bxModuleInstances($oModule, ['_oTemplate' => $oTemplate] + $this->bxModuleInstances($oModule));
        $_SERVER['HTTP_X_NEO_GUEST_PAGING'] = 'reputation_actions';
        $this->assertCount($iLimit + 1, $oModule->serviceGetBlockActions()[0]['data']);

        define('BX_API_PAGE', true);
        BxDolPage::setBlockProcessing(['object' => 'bx_reputation_info']);
        unset($_SERVER['HTTP_X_NEO_GUEST_PAGING']);
        $aLegacy = $oModule->serviceGetBlockActions()[0];
        $this->assertCount($iLimit + 1, $aLegacy['data']);
        $this->assertArrayNotHasKey('guest_pagination', $aLegacy);

        $_SERVER['HTTP_X_NEO_GUEST_PAGING'] = 'reputation_actions';
        $_GET['per_page'] = $iLimit + 10;
        $_GET['start'] = -10;
        $aFirst = $oModule->serviceGetBlockActions()[0];
        $this->assertSame(range(1, $iLimit), $aFirst['data']);
        $this->assertSame(['next'], array_keys($aFirst['guest_pagination']));
        $this->assertStringContainsString('start=' . $iLimit, $aFirst['guest_pagination']['next']['url']);
        $this->assertNotEmpty($aFirst['guest_pagination']['next']['label']);
        $this->assertSame(_t('_bx_reputation_txt_points_active'), $aFirst['headings']['active']);

        $_GET['start'] = $iLimit;
        $aLast = $oModule->serviceGetBlockActions()[0];
        $this->assertSame([$iLimit + 1], $aLast['data']);
        $this->assertSame(['prev'], array_keys($aLast['guest_pagination']));
        $this->assertStringContainsString('start=0', $aLast['guest_pagination']['prev']['url']);

        $_GET['start'] = $iLimit * 2;
        $aEmpty = $oModule->serviceGetBlockActions()[0];
        $this->assertSame([], $aEmpty['data']);
        $this->assertSame([], $aEmpty['guest_pagination']);
    }
}
