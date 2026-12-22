<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelineProfileFeedTest extends BxDolIntegrationTestCase
{
    public function testSinglePersonProfileFeedPerClient(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Timeline and Persons must be installed.');

        $this->assertProfileFeeds('bx_persons_view_profile');
    }

    public function testSingleOrganizationProfileFeedPerClient(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName('bx_organizations'))
            $this->markTestSkipped('Timeline and Organizations must be installed.');

        $this->assertProfileFeeds('bx_organizations_view_profile');
    }

    private function assertProfileFeeds(string $sObject): void
    {
        $aFeeds = BxDolDb::getInstance()->getAll(
            "SELECT `cell_id`, `active`, `active_api` FROM `sys_pages_blocks`
             WHERE `object`=:object AND `module`='bx_timeline'
               AND `title_system`='_bx_timeline_page_block_title_system_view_profile' AND `type`='service'",
            ['object' => $sObject]
        );
        $this->assertSame(1, array_sum(array_column($aFeeds, 'active')));
        $this->assertSame(1, array_sum(array_column($aFeeds, 'active_api')));
        foreach ($aFeeds as $aFeed)
            if ($aFeed['active_api'])
                $this->assertSame(1, (int)$aFeed['cell_id']);
    }
}
