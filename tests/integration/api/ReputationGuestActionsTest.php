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

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testProfileSummariesReachAppsForTheViewedProfile(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_reputation'))
            $this->markTestSkipped('Reputation is not installed.');

        $iProfile = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
        $this->assertGreaterThan(0, $iProfile);
        $this->bxBecomeGuest();
        $_GET['api'] = 1;

        // The trigger supplies profile modules installed after Reputation.
        $aTriggers = BxDolPageQuery::getPageTriggers('trigger_page_profile_view_entry');
        $aSummary = array_values(array_filter($aTriggers, static fn($a) => $a['module'] === 'bx_reputation'
            && $a['title_system'] === '_bx_reputation_page_block_title_system_summary'));
        $this->assertCount(1, $aSummary);
        $this->assertSame(1, (int)$aSummary[0]['active_api']);

        foreach(['bx_persons_view_profile', 'bx_organizations_view_profile'] as $sPage) {
            if(!BxDolPageQuery::getPageObject($sPage))
                continue;

            $aBlocks = BxDolPageQuery::getPageBlocksApi($sPage);
            $aMatches = array_filter($aBlocks, static fn($a) => $a['module'] === 'bx_reputation'
                && $a['content'] === $aSummary[0]['content']);
            $this->assertCount(1, $aMatches, $sPage);
        }

        BxDolPage::setBlockProcessing(['object' => 'bx_persons_view_profile']);
        $oModule = BxDolModule::getInstance('bx_reputation');
        $this->bxSetProtected($oModule, '_bIsApi', true, BxBaseModGeneralModule::class);
        $aBlock = $oModule->serviceGetBlockSummary($iProfile)[0];
        $this->assertSame('reputation_summary', $aBlock['type']);
        $this->assertSame($iProfile, (int)$aBlock['data']['author_data']['id']);
        $this->assertArrayHasKey('points', $aBlock['data']);
        $this->assertIsArray($aBlock['data']['levels']);
    }

}
