<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Card Wave 4 (Manage & Grid Row Consolidation — UNA + NEO) + ItemRenderer equal-height fix:
 * Verifies:
 * - Part 0: NEO ItemRenderer unit wrapper carries `sm:h-full` so multi-column cards stretch evenly.
 * - Part A: UNA Manage Grids (Archetype 5): hairline rounded-xl surface, 56px rows, hairline dividers,
 *   calm hover, retired zebra stripes, 12px muted headers, tabular-nums, 36x36 thumbs / 32x32 avatars,
 *   full-width flex title truncation (no 25-char PHP chop), semantic status pills & aligned switches,
 *   max-2 visible 32x32 circular ghost row triggers + canonical MenuRow `…` overflow popup,
 *   contextual bulk pill bar, and <768px stacked mobile cards with zero horizontal overflow.
 * - Part B: NEO Manage Grids (Archetype 5): rounded-xl hairline table, 12px muted headers, 56px rows,
 *   36x36 thumbs / 32x32 circular avatars, flex-truncated titles, semantic status pills, max-2 visible
 *   32x32 ghost triggers + `…` MenuRow overflow, contextual bulk bar, and <768px mobile stacked cards.
 */
#[Group('units')]
class CardWave4ManageGridTest extends PHPUnit\Framework\TestCase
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

    public function testNeoItemRendererUsesSmHFullForEqualHeightCards(): void
    {
        $sItemRenderer = self::read('neo/packages/app/components/item-renderer.js');
        $this->assertStringContainsString('<View key={`${routeIndex ?? route?.index}-${item.id}`} className="sm:h-full">', $sItemRenderer);
    }

    public function testUnaManageGridSurfaceRowsTypographyAndMobileCards(): void
    {
        $sGridCss = self::read('template/css/grid.css');
        // Hairline rounded-xl surface, 56px rows, retired zebra stripes, hairline dividers, calm hover
        $this->assertStringContainsString('border-radius: calc(0.75rem * var(--bx-radius-scale, 1));', $sGridCss);
        $this->assertStringContainsString('min-height: 3.5rem;', $sGridCss);
        $this->assertStringContainsString('tr.bx-def-color-bg-hl {', $sGridCss);
        $this->assertStringContainsString('rgba(10, 10, 12, 0.06)', $sGridCss);
        $this->assertStringContainsString('rgba(255, 255, 255, 0.08)', $sGridCss);
        $this->assertStringContainsString('rgba(10, 10, 12, 0.03)', $sGridCss);
        $this->assertStringContainsString('rgba(255, 255, 255, 0.04)', $sGridCss);
        $this->assertStringContainsString('font-variant-numeric: tabular-nums;', $sGridCss);
        // Leading 36x36 content thumbs & 32x32 circular profile avatars
        $this->assertStringContainsString('width: 2.25rem;', $sGridCss);
        $this->assertStringContainsString('height: 2.25rem;', $sGridCss);
        $this->assertStringContainsString('border-radius: calc(0.5rem * var(--bx-radius-scale, 1));', $sGridCss);
        $this->assertStringContainsString('width: 2rem;', $sGridCss);
        $this->assertStringContainsString('height: 2rem;', $sGridCss);
        // Semantic status pills & aligned switches
        $this->assertStringContainsString('.bx-grid-status-pill-success', $sGridCss);
        $this->assertStringContainsString('.bx-grid-status-pill-warning', $sGridCss);
        $this->assertStringContainsString('.bx-grid-status-pill-danger', $sGridCss);
        $this->assertStringContainsString('.bx-grid-status-pill-neutral', $sGridCss);
        $this->assertStringContainsString('.bx-grid-table td .bx-switcher-cont', $sGridCss);
        // 32x32 circular ghost row triggers + canonical overflow MenuRow
        $this->assertStringContainsString('.bx-grid-cell-single-actions-wrapper .bx-btn.bx-grid-action-btn', $sGridCss);
        $this->assertStringContainsString('.bx-grid-overflow-item', $sGridCss);
        // Contextual bulk bar + mobile <768px stacked cards
        $this->assertStringContainsString('.bx-grid-has-selection .bx-grid-footer-bulk', $sGridCss);
        $this->assertStringContainsString('@media (max-width: 767px)', $sGridCss);
        $this->assertStringContainsString('content: attr(data-col-label);', $sGridCss);
        // Existing test invariants preserved
        $this->assertStringContainsString('.bx-grid-table .bx-grid-cell-hug {', $sGridCss);
        $this->assertStringContainsString('.bx-grid-cell-clamp {', $sGridCss);
        $this->assertStringContainsString('body:not(.bx-std) .bx-forum-grid .bx-grid-table-wrapper {', $sGridCss);

        $sGridAgCss = self::read('template/css/grid_ag.css');
        $this->assertStringContainsString('border-radius: calc(0.75rem * var(--bx-radius-scale, 1));', $sGridAgCss);

        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertSame(0, preg_match('/border(?:-[a-z]+)*-radius:\s*[\d.]+(?:rem|px);/', $sTailwind, $a), 'No fixed radius in tailwind.css: ' . ($a[0] ?? ''));
    }

    public function testUnaManageGridsDrop25CharChopAndAddThumbsPillsAndOverflow(): void
    {
        $sTextGrid = self::read('modules/base/text/classes/BxBaseModTextGridAdministration.php');
        $this->assertStringNotContainsString('strmaxtextlen($sTitle, (int)$aField[\'chars_limit\'])', $sTextGrid);
        $this->assertStringContainsString('_getEntryThumb($aRow)', $sTextGrid);
        $this->assertStringContainsString("parseHtmlByName('grid_title_link.html'", $sTextGrid);
        $this->assertStringContainsString('bx_html_attribute($sTitleAttr)', $sTextGrid);
        $this->assertStringContainsString("\$aLinkData['thumb'] = \$sThumb;", $sTextGrid);

        $sTextCommon = self::read('modules/base/text/classes/BxBaseModTextGridCommon.php');
        $this->assertStringContainsString('$this->_getStatusPill($sRawStatus, $sLabel)', $sTextCommon);

        foreach ([
            'modules/boonex/polls/classes/BxPollsGridAdministration.php',
            'modules/boonex/polls/classes/BxPollsGridCommon.php',
        ] as $sPath) {
            $sPoll = self::read($sPath);
            $this->assertStringNotContainsString('strmaxtextlen(', $sPoll, $sPath);
        }

        $sGeneralAdmin = self::read('modules/base/general/classes/BxBaseModGeneralGridAdministration.php');
        $this->assertStringContainsString('protected $_iMaxVisibleRowActions = 2;', $sGeneralAdmin);
        $this->assertStringContainsString("parseHtmlByName('grid_status_pill.html'", $sGeneralAdmin);
        $this->assertStringContainsString("parseHtmlByName('grid_actions_overflow.html'", $sGeneralAdmin);
        $this->assertStringContainsString("parseHtmlByName('grid_actions_overflow_menu.html'", $sGeneralAdmin);
        $this->assertStringContainsString("\$a['icon'] = 'ellipsis';", $sGeneralAdmin);

        $sBaseGrid = self::read('template/scripts/BxBaseGrid.php');
        $this->assertStringContainsString('data-col-label', $sBaseGrid);
        $this->assertStringContainsString('bx-grid-action-btn', $sBaseGrid);
        $this->assertStringContainsString('bx-grid-bulk-btn', $sBaseGrid);
        $this->assertStringContainsString('bx-grid-overflow-item', $sBaseGrid);
        $this->assertStringContainsString(".prop('checked', this.checked).trigger('change')", $sBaseGrid);

        $sGridHtml = self::read('template/grid.html');
        $this->assertStringContainsString('bx-grid-footer-bulk', $sGridHtml);
        $this->assertStringContainsString('bx-grid-bulk-count', $sGridHtml);
        $this->assertStringNotContainsString('style="float:left;"', $sGridHtml);
        $this->assertStringNotContainsString('style="float:right;"', $sGridHtml);

        $sGridJs = self::read('inc/js/classes/BxDolGrid.js');
        $this->assertStringContainsString('BxDolGrid.prototype._updateBulkSelectionState', $sGridJs);
        $this->assertStringContainsString('bx-grid-has-selection', $sGridJs);

        $sTitleLink = self::read('modules/base/text/template/grid_title_link.html');
        $this->assertStringContainsString('bx-grid-title-cell flex items-center gap-2.5 min-w-0', $sTitleLink);
        $this->assertStringContainsString('w-9 h-9 rounded-lg object-cover', $sTitleLink);
        $this->assertStringContainsString('bx-grid-title-link flex-1 min-w-0 truncate', $sTitleLink);

        $sStatusPill = self::read('template/grid_status_pill.html');
        $this->assertStringContainsString('bx-grid-status-pill', $sStatusPill);
        $this->assertStringContainsString('rounded-full px-2 py-0.5 text-xs font-medium', $sStatusPill);

        $sOverflow = self::read('template/grid_actions_overflow.html');
        $this->assertStringContainsString('w-8 h-8 rounded-full', $sOverflow);
        $this->assertStringContainsString('sys-icon ellipsis', $sOverflow);
    }

    public function testNeoManageGridConsolidation(): void
    {
        $sTable = self::read('neo/packages/app/components/elements/grid/table.js');
        $this->assertStringContainsString('border border-border/60 rounded-xl overflow-hidden', $sTable);
        $this->assertStringContainsString('text-xs font-medium text-muted-foreground', $sTable);
        $this->assertStringContainsString('LAYOUT_BREAKPOINTS.md', $sTable);
        $this->assertStringContainsString('<GridMobileCard', $sTable);

        $sRow = self::read('neo/packages/app/components/elements/grid/row.js');
        $this->assertStringContainsString('min-h-14', $sRow);
        $this->assertStringContainsString('web:hover:bg-neutral-950/[0.03] web:dark:hover:bg-neutral-50/[0.04]', $sRow);
        $this->assertStringContainsString('export const GridMobileCard', $sRow);

        $sCell = self::read('neo/packages/app/components/elements/grid/cell.js');
        $this->assertStringContainsString('w-9 h-9 rounded-lg', $sCell);
        $this->assertStringContainsString('pickUnaDisplaySrc', $sCell);
        $this->assertStringNotContainsString('src_orig', $sCell);
        $this->assertStringContainsString('displaySize="sm" showOnline', $sCell);
        $this->assertStringContainsString('tabular-nums', $sCell);
        $this->assertStringContainsString('StatusPill', $sCell);
        $this->assertStringContainsString('splitRowActions(actions, ROW_ACTIONS_VISIBLE)', $sCell);

        $sRowBtn = self::read('neo/packages/app/components/elements/grid/row-grid-button.tsx');
        $this->assertStringContainsString("surface: 'w-8 h-8 min-w-8 rounded-full'", $sRowBtn);
        $this->assertStringContainsString('align="end"', $sRowBtn);
        $this->assertStringContainsString('void openRowAction(', $sRowBtn);
        $this->assertStringContainsString('void runRowCallback(', $sRowBtn);
        $this->assertStringContainsString('void runMenuCallback(', $sRowBtn);

        $sToolbar = self::read('neo/packages/app/components/elements/grid/toolbar.js');
        $this->assertStringContainsString('selectedCount > 0 && actionsBulk.length > 0', $sToolbar);
        $this->assertStringContainsString('clearSelected', $sToolbar);
        $this->assertStringContainsString("borderShape: 'capsule'", $sToolbar);

        $sStatusLib = self::read('neo/packages/app/lib/grid-status.ts');
        $this->assertStringContainsString('export function resolveGridStatusTone', $sStatusLib);
        $this->assertStringContainsString('export function splitRowActions', $sStatusLib);
        $this->assertStringContainsString('export function partitionMobileCardColumns', $sStatusLib);
    }

    public function testAgGridOrderColumnThumbAndCardIconHydration(): void
    {
        $sGridPhp = self::read('template/scripts/BxBaseGrid.php');
        $this->assertStringContainsString('protected function _isOrderColumn ($sKey)', $sGridPhp);
        $this->assertStringContainsString("return \$sCustomMethod === '_getCellOrder' || !method_exists(\$this, \$sCustomMethod);", $sGridPhp);

        $sGridAgJs = self::read('inc/js/classes/BxDolGridAg.js');
        $this->assertStringContainsString('BxDolGridAg.prototype._refreshIcons = function ()', $sGridAgJs);
        $this->assertStringContainsString('window.bx_iconset_init_lucide', $sGridAgJs);
        $this->assertStringContainsString('bx-grid-ag-thumb', $sGridAgJs);

        $sGridAgCss = self::read('template/css/grid_ag.css');
        $this->assertStringContainsString('.bx-grid-ag-thumb', $sGridAgCss);
        $this->assertStringContainsString('body:not(.bx-std) .bx-grid-ag-actions .bx-btn', $sGridAgCss);
        $this->assertStringContainsString('body:not(.bx-std) .bx-grid-ag-card-actions .bx-btn', $sGridAgCss);
    }
}
