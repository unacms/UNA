<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PageBlockCollapseTest extends BxDolIntegrationTestCase
{
    private int $block = 0;
    private BxDolPageQuery $query;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `active`, `order`)
            VALUES ('sys_about', 1, 'system', '_About', 11, 2147483647, 'html', 'Collapse test', 1, 999)");
        $this->block = (int)$db->lastId();
        $this->query = new BxDolPageQuery(BxDolPageQuery::getPageObject('sys_about'));
    }

    protected function tearDown(): void
    {
        if ($this->block) {
            $db = BxDolDb::getInstance();
            $db->query("DELETE FROM `sys_pages_blocks_collapsed` WHERE `block_id` = :id", ['id' => $this->block]);
            $db->query("DELETE FROM `sys_pages_blocks` WHERE `id` = :id", ['id' => $this->block]);
        }
        parent::tearDown();
    }

    private function configure(array $fields): void
    {
        $db = BxDolDb::getInstance();
        $db->query("UPDATE `sys_pages_blocks` SET " . $db->arrayToSQL($fields) . " WHERE `id` = :id", ['id' => $this->block]);
    }

    public function testOptInDoesNotOverrideVisibilityOrApplyToOtherPages(): void
    {
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(0, 1));
        $this->configure(['collapse_for_levels' => 5, 'visible_for_levels' => 3]);
        $this->assertArrayHasKey($this->block, $this->query->getCollapsibleBlocks(0, 1));
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(1, 2));
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(2, 4));

        $other = new BxDolPageQuery(BxDolPageQuery::getPageObject('sys_home'));
        $this->assertArrayNotHasKey($this->block, $other->getCollapsibleBlocks(0, 1));
        $this->configure(['active' => 0]);
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(0, 1));
        $this->configure(['active' => 1, 'cell_id' => 0]);
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(0, 1));
    }

    public function testReplaysAreIdempotentAndProfilesStayIndependent(): void
    {
        $this->configure(['collapse_for_levels' => 4]);
        $this->assertTrue($this->query->setBlockCollapsed(17, $this->block, true));
        $this->assertTrue($this->query->setBlockCollapsed(17, $this->block, true));
        $this->assertSame(1, (int)$this->query->getCollapsibleBlocks(17, 4)[$this->block]);
        $this->assertSame(0, (int)$this->query->getCollapsibleBlocks(18, 4)[$this->block]);
        $this->assertArrayNotHasKey($this->block, $this->query->getCollapsibleBlocks(17, 1));

        $this->assertTrue($this->query->setBlockCollapsed(18, $this->block, true));
        $this->assertTrue($this->query->setBlockCollapsed(17, $this->block, false));
        $this->assertTrue($this->query->setBlockCollapsed(17, $this->block, false));
        $this->assertSame(1, (int)$this->query->getCollapsibleBlocks(18, 4)[$this->block]);
        $this->assertSame(0, (int)$this->query->getCollapsibleBlocks(17, 4)[$this->block]);
    }

    public function testSharedMarkupHasOnlyTheOptInMarker(): void
    {
        $page = BxDolPage::getObjectInstance('sys_about');
        $this->configure(['collapse_for_levels' => 1]);
        $vars = $this->bxCallProtected($page, '_getPageCodeVars');
        $html = implode('', array_filter($vars, 'is_string'));
        $this->assertStringContainsString('bx-block-collapsible', $html);
        $this->assertStringNotContainsString('data-bx-block-collapse=', $html);
        $code = $this->bxCallProtected($page, '_getBlockCollapseCode');
        $this->assertStringContainsString('data-bx-block-collapse=', $code);
        $this->assertStringContainsString('"profile":0', html_entity_decode($code));
        $this->assertStringContainsString('"token":""', html_entity_decode($code));
    }
}
