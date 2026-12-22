<?php

class NarrowGuestResultsTest extends BxDolTestCase
{
    public function testForumGridItemCanShrinkBelowItsIntrinsicWidth(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/forum/template/unit_gallery.html');
        $this->assertMatchesRegularExpression('/<div [^>]*class="[^"]*\bbx-forum-unit-gallery\b[^"]*\bmin-w-0\b/', $sTemplate);
    }

    public function testSortAndFilterCanWrapWithoutWrappingTheActionGroups(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/files/template/files_browser_toolbar.html');
        $this->assertSame(1, preg_match('/<div class="([^"]+)">\s*__sorting_dropdown__\s*__filter_box__\s*<\/div>/', $sTemplate, $aMatch));
        $aClasses = explode(' ', $aMatch[1]);
        foreach (['inline-flex', 'flex-wrap', 'max-w-full'] as $sClass) {
            $this->assertContains($sClass, $aClasses);
        }
        $this->assertStringContainsString('class="bx-files-toolbar-controls-group"', $sTemplate);
    }
}
