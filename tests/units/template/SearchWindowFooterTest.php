<?php

/**
 * The search window's footer (the keys hint and "Open full results") belongs to the popup: the results page is the full
 * results, so it has no link to itself, and Esc closes only the popup, so the windows in a page (results, Explore) have
 * no keys hint. NEO does the same (search-window.tsx: no footer in `page` mode).
 */
class SearchWindowFooterTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testFooterIsLeftOutOnTheResultsPage(): void
    {
        $s = self::read('template/search_window.html');
        $this->assertMatchesRegularExpression('#<bx_if:footer><div class="bx-search-window-footer .*?bx-search-window-full.*?</div></bx_if:footer>#s', $s, 'The footer, its link included, is drawn only when `footer` is on.');
        $this->assertStringContainsString('<span class="bx-search-window-keys __keys_class__">', $s);

        $s = self::read('template/scripts/BxBaseSearchWindow.php');
        $this->assertStringContainsString("'condition' => \$this->_sMode != 'page',", $s, 'No footer on the results page.');
        $this->assertStringContainsString("'keys_class' => \$bPage ? 'hidden' : 'hidden md:inline',", $s, 'The keys hint is the popup\'s alone.');
    }

    public function testEmptyGuestExploreDoesNotReserveExtraRowsBeforeSetup(): void
    {
        $s = self::read('template/search_window.html');
        $this->assertMatchesRegularExpression('#bx-search-window-results.*?>__results__</div>\s*<bx_if:footer>#', $s);
        $sCss = self::read('template/css/page_layouts.css');
        $sScope = '.bx-user-unauthorized .bx-search-window[data-mode="explore"] ';
        $this->assertStringContainsString($sScope . '.bx-search-window-chips-wrap:has(.bx-search-window-chips > .bx-search-window-chip-wrap:only-child .bx-search-window-chip-add)', $sCss);
        $this->assertStringContainsString($sScope . '.bx-search-window-results:empty + .bx-search-window-footer', $sCss);
    }

    public function testNeoResultsPageHasNoFooter(): void
    {
        $this->assertStringContainsString("{mode !== 'page' && hasQuery && (", self::read('neo/packages/app/ui/molecules/search-window/search-window.tsx'));
        $this->assertStringContainsString('mode="page"', self::read('neo/packages/app/components/page-layout/navigator-search.tsx'));
    }
}
