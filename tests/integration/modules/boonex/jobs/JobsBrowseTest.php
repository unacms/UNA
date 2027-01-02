<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class JobsBrowseTest extends BxDolIntegrationTestCase
{
    private $oJobs;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_jobs'))
            $this->markTestSkipped('Jobs is not installed.');

        $this->oJobs = BxDolModule::getInstance('bx_jobs');
    }

    public function testBrowsePagesHaveTheirMatchingAppBlocks(): void
    {
        $aPages = [
            'bx_jobs_home' => 'browse_recent_profiles',
            'bx_joined_jobs' => 'browse_joined_entries',
            'bx_jobs_invite' => 'entity_invite',
            'bx_jobs_join_profile' => 'entity_join',
        ];
        foreach ($aPages as $sObject => $sMethod) {
            $aMethods = [];
            foreach (BxDolPageQuery::getPageBlocksApi($sObject) as $aBlock) {
                if ($aBlock['module'] !== 'bx_jobs' || $aBlock['type'] !== 'service')
                    continue;
                $aService = unserialize($aBlock['content'], ['allowed_classes' => false]);
                $aMethods[] = $aService['method'] ?? '';
            }
            $this->assertContains($sMethod, $aMethods, $sObject);
        }
    }

    public function testBrowseSelectsJobDetailsFromTheProfileJoin(): void
    {
        foreach (['recent', 'top'] as $sMode) {
            $oBrowse = $this->oJobs->getObjectBrowse($sMode);
            $aFields = $oBrowse->aCurrent['join']['profile']['joinFields'];
            $this->assertSame([], array_diff(['desc', 'date_start', 'date_end', 'pay_hourly', 'pay_total', 'votes', 'rate'], $aFields));
        }
    }

    public function testDeniedJobKeepsOnlyThePrivatePlaceholder(): void
    {
        $oJobs = $this->createPartialMock(get_class($this->oJobs), ['serviceCheckAllowedViewForProfile']);
        $oJobs->_aModule = $this->oJobs->_aModule;
        $oJobs->expects($this->once())->method('serviceCheckAllowedViewForProfile')->willReturn('denied');
        $aResult = $oJobs->decodeDataAPI([
            'id' => 42, 'desc' => 'Details', 'pay_hourly' => 20, 'pay_total' => 200,
            'date_start' => 100, 'date_end' => 200, 'rate' => 3, 'votes' => 1,
        ]);
        $this->assertSame('sys_private', $aResult['module']);
        $this->assertSame([], array_intersect(['description', 'pay_hourly', 'pay_total', 'date_start', 'date_end', 'votes', 'votes_avg'], array_keys($aResult)));
    }

    public function testJobDetailsUseThePermittedFieldsHook(): void
    {
        $aResult = ['id' => 1];
        $aRow = [
            'desc' => '<p>Role</p>', 'date_start' => 100, 'date_end' => 200,
            'pay_hourly' => 25.5, 'pay_total' => 0, 'votes' => 2, 'rate' => 4,
        ];
        $oMethod = new ReflectionMethod($this->oJobs, 'decodeDataAPICommonFields');
        $oMethod->invokeArgs($this->oJobs, [&$aResult, $aRow, []]);
        $this->assertSame('Role', $aResult['description'] ?? null);
        $this->assertArrayNotHasKey('date_start ', $aResult);
        foreach (['date_start', 'date_end', 'pay_hourly', 'pay_total', 'votes'] as $sKey)
            $this->assertSame($aRow[$sKey], $aResult[$sKey]);
        $this->assertSame(4, $aResult['votes_avg']);
    }
}
