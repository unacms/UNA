<?php

/**
 * Narrow discussion list containers wrap row actions beneath the text via CSS container queries
 * so titles remain readable in thin sidebars.
 */
class ForumNarrowListTest extends BxDolTestCase
{
    public function testForumCssDeclaresListContainerAndNarrowWrapRules()
    {
        $sCss = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/forum/template/css/main.css');
        $this->assertNotFalse($sCss);

        $this->assertStringContainsString('container-type: inline-size;', $sCss);
        $this->assertStringContainsString('container-name: bx-list;', $sCss);
        $this->assertStringContainsString('@container bx-list (max-width: 420px)', $sCss);
        $this->assertStringContainsString('flex: 1 1 100%;', $sCss);
        $this->assertStringContainsString('padding-inline-start: 2.625rem;', $sCss);
    }
}
