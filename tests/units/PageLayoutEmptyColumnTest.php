<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A page column whose cell has no blocks for the viewer (Discussions on a forum with no categories) is hidden on the
 * site, and the main column takes its room, instead of leaving an empty third of the row.
 */
#[Group('units')]
class PageLayoutEmptyColumnTest extends PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false) {
            self::fail($sPath . ' is not readable.');
        }

        return str_replace("\r\n", "\n", $s);
    }

    public function testEmptyColumnIsHiddenAndMainColumnGrows(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        // Hidden on the site, kept in Studio's builder and while editing in place (a place to drop a block).
        $this->assertStringContainsString(
            "html:not(.bx-page-inplace-edit-on) body:not(.bx-std) .bx-layout-col:not(:has(.bx-layout-cell > *)) {\n        @apply hidden;\n    }",
            $sCss
        );

        // The cell may be wrapped (.theiaStickySidebar), so no child combinator from the column.
        $this->assertStringNotContainsString('.bx-layout-col:not(:has(> .bx-layout-cell', $sCss);

        // The main column may grow; it does only when a column beside it is gone. A column alone in its row
        // (1 column half) never grows, or the centred half would fill the row.
        $this->assertStringContainsString(
            "    body:not(.bx-std) :is(.bx-layout-row, .bx-layout-gap):has(> :nth-child(2)) > :is(.bx-layout-column-wide, .bx-layout-column-half),\n"
            . "    html:not(.bx-page-inplace-edit-on) body:not(.bx-std) :is(.bx-layout-row, .bx-layout-gap):has(> :is(.bx-layout-column-wide, .bx-layout-column-half)):not(:has(> :is(.bx-layout-column-wide, .bx-layout-column-half) .bx-layout-cell > *)) > .bx-layout-col {\n"
            . "        flex-grow: 1;\n"
            . "    }",
            $sCss
        );

        // A partial row must keep the configured column width while the sidebar is in transit.
        $this->assertStringNotContainsString('.bx-layout-column-half):not(:only-child)', $sCss);
        $this->assertStringContainsString('):has(>:nth-child(2))>:is(.bx-layout-column-wide,.bx-layout-column-half)', self::read('scripts/tailwind.max.css'));

        // :has() cannot nest: a browser drops the whole rule with a nested one.
        $this->assertDoesNotMatchRegularExpression('/:has\([^()]*:has\(/', $sCss);
    }

    public function testEmptyGroupedColumnsFreeTheRowInBothStylesheets(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('.bx-layout-row > .bx-layout-gap:not(:has(.bx-layout-cell > *))', $sCss);
        $this->assertStringContainsString(':not(:has(> .bx-layout-gap .bx-layout-cell > *)) > .bx-layout-col', $sCss);

        // The full bundle ships as-is. Check the built rules as well as the source.
        $sMax = self::read('scripts/tailwind.max.css');
        $this->assertStringContainsString('.bx-layout-col:not(:has(.bx-layout-cell>*)){display:none}', $sMax);
        $this->assertStringContainsString('.bx-layout-row>.bx-layout-gap:not(:has(.bx-layout-cell>*)){display:none}', $sMax);
        $this->assertStringContainsString(':not(:has(>.bx-layout-gap .bx-layout-cell>*))>.bx-layout-col{flex-grow:1}', $sMax);
    }

    public function testGuestPostKeepsItsSidebarBelowTheArticleThroughTabletWidths(): void
    {
        // The layout template switches to fractional widths at md. Only a
        // folded guest post keeps a single column until the desktop breakpoint.
        $sCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString(
            "@media (width < theme('screens.lg')) {\n"
            . "    .bx-layout-topbottom-area-bar-right:has(.bx-post-article) {\n"
            . "        --bx-post-phone: 1;", $sCss
        );

        $sMax = self::read('scripts/tailwind.max.css');
        $this->assertTrue(str_contains($sMax,
            '@media (width < 1024px){.bx-layout-topbottom-area-bar-right:has(.bx-post-article){--bx-post-phone:1}}'
        ), 'The shipped guest layout must fold below lg.');
        $this->assertTrue(str_contains($sMax,
            '>.bx-layout-row:has(>.bx-layout-bar-right-content){flex-direction:column}'
        ), 'The sidebar must follow the article.');
        $this->assertTrue(str_contains($sMax,
            '>.bx-layout-row:has(>.bx-layout-bar-right-content){>.bx-layout-col{width:100%}}'
        ), 'Both folded columns must span the row.');
    }

    public function testHalfColumnRowHasOneColumn(): void
    {
        // Requiring a second child above is what keeps this half centred.
        $sHtml = self::read('template/_row_1_column_half.html');
        $this->assertSame(1, substr_count($sHtml, 'class="bx-layout-col '));
        $this->assertStringContainsString('bx-layout-column-half max-w-full md:w-1/2 mx-auto', $sHtml);
    }

    public function testTwoColumnLayoutsMarkTheirMainColumn(): void
    {
        foreach ([
            'template/layout_bar_left.html',
            'template/layout_bar_right.html',
            'template/layout_top_area_bar_left.html',
            'template/layout_top_area_bar_right.html',
            'template/layout_topbottom_area_bar_left.html',
            'template/layout_topbottom_area_bar_right.html',
        ] as $sPath) {
            $this->assertMatchesRegularExpression('/class="bx-layout-col [^"]*bx-layout-column-wide/', self::read($sPath), $sPath);
            $this->assertMatchesRegularExpression('/class="bx-layout-col [^"]*bx-layout-column-thin/', self::read($sPath), $sPath);
        }
    }
}
