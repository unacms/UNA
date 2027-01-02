<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AntispamDashboardTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_antispam'))
            $this->markTestSkipped('Antispam is not installed.');
    }

    public function testDashboardHasOneLinkPerToolWithThePageAndGridPermissions(): void
    {
        $this->bxLoginAsAdmin();
        $oMenu = BxDolMenu::getObjectInstance('sys_account_dashboard_manage_tools');
        $this->assertNotFalse($oMenu);
        $aItems = array_count_values($oMenu->getMenuItemsNames());
        foreach(['block_log', 'ip_table', 'dnsbl'] as $sTool) {
            $aPage = BxDolPageQuery::getPageObject('bx_antispam_' . $sTool);
            $aGrid = BxDolGridQuery::getGridObject('bx_antispam_grid_' . $sTool);
            $this->assertSame(1, $aItems[$aPage['uri']] ?? 0);
            $aItem = $oMenu->getMenuItem($aPage['uri']);
            $this->assertSame('bx_antispam', $aItem['module']);
            $this->assertSame((int)$aPage['visible_for_levels'] & (int)$aGrid['visible_for_levels'], (int)$aItem['visible_for_levels']);
            $this->assertStringContainsString(BxDolPermalinks::getInstance()->permalink($aPage['url']), $aItem['link']);
            $this->assertEmpty($aItem['active_api']);
        }
    }

    public function testGuestSeesNoAntispamTools(): void
    {
        $this->bxBecomeGuest();
        $aNames = BxDolMenu::getObjectInstance('sys_account_dashboard_manage_tools')->getMenuItemsNames();
        $this->assertSame([], array_values(preg_grep('/^antispam-/', $aNames)));
    }
}
