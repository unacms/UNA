<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SnippetLabelsTest extends BxDolIntegrationTestCase
{
    public function testLabelsAndOtherTagsShareLinksAndSplitBeforeLimiting(): void
    {
        $oMetatags = new class(['object' => 'test_labels']) extends BxTemplMetatags {
            public array $keywords = ['apple', 'berry', 'apricot', 'École', 'oak', 'pear', 'acorn', 'plum'];
            public function keywordsGet($iId)
            {
                return $this->keywords;
            }
            protected function getSnippetLabelIndex()
            {
                return array_fill_keys(['école', 'oak', 'pear', 'plum'], true);
            }
        };

        $sTags = $oMetatags->getSnippetKeywords(1, false, 3);
        $sLabels = $oMetatags->getSnippetKeywords(1, true, 3);
        $this->assertSame(3, substr_count($sTags, 'class="bx-metatags-keyword"'));
        $this->assertSame(3, substr_count($sLabels, 'class="bx-metatags-keyword"'));
        $this->assertStringContainsString('>apple<', $sTags);
        $this->assertStringNotContainsString('>apple<', $sLabels);
        $this->assertStringNotContainsString('>oak<', $sTags);
        $this->assertStringContainsString('>oak<', $sLabels);

        $oMetatags->keywords = ['École'];
        $this->assertSame('', $oMetatags->getSnippetKeywords(1, false, 3));
        $this->assertSame($oMetatags->getKeywordsList(1, 3), $oMetatags->getSnippetKeywords(1, true, 3));
        $this->assertStringContainsString('>École<', $oMetatags->getSnippetKeywords(1, true, 3));
        $oMetatags->keywords = ['<example>'];
        $this->assertSame('', $oMetatags->getSnippetKeywords(1, true, 3));
        $this->assertStringNotContainsString('<example>', $oMetatags->getSnippetKeywords(1, false, 3));
        $oMetatags->keywords = [];
        $this->assertSame('', $oMetatags->getSnippetKeywords(1, true, 3));
    }

    public function testMigrationKeepsCustomMenuItemsAndRequiresOneTagsItem(): void
    {
        $pdo = BxDolDb::getLink();
        $sTable = 'test_snippet_labels_' . bin2hex(random_bytes(8));
        $sSql = file_get_contents(__DIR__ . '/../../../modules/boonex/posts/migrations/2026122858_enable_snippet_labels.sql');
        $sSql = str_replace('`sys_menu_items`', "`$sTable`", $sSql);
        $pdo->exec("CREATE TABLE `$sTable` LIKE sys_menu_items");
        try {
            $sMenu = "INSERT INTO `$sTable` SET set_name='bx_posts_snippet_meta', module='bx_posts',
                visible_for_levels=4, hidden_on='phone', `order`=7, name='tags'";
            $sRead = "SELECT active, active_api, visible_for_levels, hidden_on, `order` FROM `$sTable` WHERE name='labels'";
            BxDolMigrationsHelper::sql($sSql);
            $this->assertFalse($pdo->query($sRead)->fetchColumn());

            $pdo->exec($sMenu);
            $pdo->exec($sMenu);
            BxDolMigrationsHelper::sql($sSql);
            $this->assertFalse($pdo->query($sRead)->fetchColumn());

            $pdo->exec("DELETE FROM `$sTable` LIMIT 1");
            BxDolMigrationsHelper::sql($sSql);
            $this->assertSame([[0, 0, 4, 'phone', 8]], $pdo->query($sRead)->fetchAll(PDO::FETCH_NUM));
            $pdo->exec("UPDATE `$sTable` SET active=1, `order`=99 WHERE name='labels'");
            BxDolMigrationsHelper::sql($sSql);
            $this->assertSame([[1, 0, 4, 'phone', 99]], $pdo->query($sRead)->fetchAll(PDO::FETCH_NUM));
        }
        finally {
            $pdo->exec("DROP TABLE `$sTable`");
        }
    }
}
