<?php

use PHPUnit\Framework\TestCase;

class CreatePostDefaultsTest extends TestCase
{
    public function testComposerUsesStudioIconsAndStartsWithUpdate(): void
    {
        $sTimeline = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/install/sql/enable.sql');
        $sPosts = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/posts/install/sql/enable.sql');
        $this->assertStringContainsString("IFNULL(MIN(`order`), 1) - 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_create_post'", $sTimeline);
        $this->assertMatchesRegularExpression("/\('sys_create_post', 'bx_timeline', 'create-item', [^\n]*'square-pen', [^\n]*@iCreatePostOrder\);/", $sTimeline);
        $this->assertMatchesRegularExpression("/\('sys_create_post', 'bx_posts', 'create-post', [^\n]*'file-pen',/", $sPosts);
        $this->assertStringNotContainsString('function _getMenuIcon', file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/scripts/BxBaseMenuCreatePost.php'));
    }

    public function testHeaderImageImmediatelyPrecedesTheTitleOnlyOnCreate(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/posts/install/sql/install.sql');
        foreach (['add', 'edit'] as $sMode) {
            preg_match_all("/\('bx_posts_entry_{$sMode}', '([^']+)', [0-9]+, [01], ([0-9]+)\)/", $sSql, $aMatches);
            $aOrders = array_combine($aMatches[1], array_map('intval', $aMatches[2]));
            $this->assertCount(count($aOrders), array_unique($aOrders));
            if ($sMode === 'add')
                $this->assertSame($aOrders['title'] - 1, $aOrders['covers']);
            else
                $this->assertGreaterThan($aOrders['title'], $aOrders['covers']);
        }
    }
}
