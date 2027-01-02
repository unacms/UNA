<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class HomeServiceBlocksTest extends BxDolIntegrationTestCase
{
    private PDO $pdo;
    private string $mode;
    private string $table;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = BxDolDb::getLink();
        $this->mode = $this->pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $this->pdo->exec("SET SESSION sql_mode=''");
        // MySQL cannot reopen a temporary table on both sides of the migration's self-join.
        $this->table = 'test_home_blocks_' . bin2hex(random_bytes(8));
        $this->pdo->exec("CREATE TABLE `{$this->table}` LIKE sys_pages_blocks");
    }

    protected function tearDown(): void
    {
        $this->pdo->exec("DROP TABLE IF EXISTS `{$this->table}`");
        $this->pdo->exec('SET SESSION sql_mode=' . $this->pdo->quote($this->mode));
        parent::tearDown();
    }

    private function migrate(string $sModule): void
    {
        $sSql = file_get_contents(__DIR__ . "/../../../modules/boonex/$sModule/migrations/2026122854_enable_home_service_blocks.sql");
        BxDolMigrationsHelper::sql(str_replace('`sys_pages_blocks`', "`{$this->table}`", $sSql));
    }

    private function addBlock(string $sModule, string $sTitle, string $sContent): void
    {
        $oInsert = $this->pdo->prepare("INSERT INTO `{$this->table}` SET `object`='sys_home', `cell_id`=1,
            `module`=?, `title`=?, `type`='service', `content`=?, `copyable`=0, `active`=0, `order`=4");
        $oInsert->execute([$sModule, $sTitle, $sContent]);
    }

    private function rows(): array
    {
        return $this->pdo->query("SELECT * FROM `{$this->table}` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    private function addLatest(): void
    {
        $this->addBlock('bx_groups', '_bx_groups_page_block_title_latest_profiles',
            serialize(['module' => 'bx_groups', 'method' => 'browse_recent_profiles']));
    }

    public function testMoveOnceAndKeepIdentityAndService(): void
    {
        $this->addLatest();
        $aBefore = $this->rows()[0];
        $this->migrate('groups');
        $aAfter = $this->rows()[0];
        $this->assertSame($aBefore['id'], $aAfter['id']);
        $this->assertSame($aBefore['content'], $aAfter['content']);
        $this->assertSame('', $aAfter['object']);
        $this->assertSame(0, (int)$aAfter['cell_id']);
        $this->assertSame(1, (int)$aAfter['copyable']);
        $this->migrate('groups');
        $this->assertSame([$aAfter], $this->rows());
    }

    public function testKeepSiteAndAppOverridesAndAmbiguousDuplicates(): void
    {
        foreach (["active=1", "active_api=1", "config_api='{}'", "hidden_on='phone'", "cell_id=2",
                  "title='Custom'", "content='custom'", "class='custom'", "visible_for_levels=2", "padding_size='large'"] as $sChange) {
            $this->addLatest();
            $this->pdo->exec("UPDATE `{$this->table}` SET $sChange");
            $aBefore = $this->rows();
            $this->migrate('groups');
            $this->assertSame($aBefore, $this->rows(), $sChange);
            $this->pdo->exec("DELETE FROM `{$this->table}`");
        }
        $this->addLatest();
        $this->addLatest();
        $aBefore = $this->rows();
        $this->migrate('groups');
        $this->assertSame($aBefore, $this->rows());
    }

    public function testDuplicateRemovalRequiresMatchingCopyableService(): void
    {
        $sContent = serialize(['module' => 'bx_posts', 'method' => 'browse_public', 'params' => [false, false]]);
        $this->addBlock('bx_posts', '_bx_posts_page_block_title_recent_entries', $sContent);
        $this->pdo->exec("UPDATE `{$this->table}` SET object='sys_explore', copyable=1, content='custom'");
        $this->addBlock('bx_posts', '_bx_posts_page_block_title_recent_entries', $sContent);
        $aBefore = $this->rows();
        $this->migrate('posts');
        $this->assertSame($aBefore, $this->rows());
        $this->pdo->prepare("UPDATE `{$this->table}` SET content=? WHERE object='sys_explore'")->execute([$sContent]);
        $aCopy = $this->rows()[0];
        $this->migrate('posts');
        $this->migrate('posts');
        $this->assertSame([$aCopy], $this->rows());
    }
}
