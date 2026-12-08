<?php

/**
 * Site grid toolbars (AG and classic) and small form controls share one 36px / 10px scaled control scale.
 */
class GridToolbarAlignmentTest extends BxDolTestCase
{
    public function testAgGridBulkToggleUsesSmallButtonClass()
    {
        $sHtml = file_get_contents(BX_DIRECTORY_PATH_BASE . 'grid_ag.html');
        $this->assertNotFalse($sHtml);
        $this->assertMatchesRegularExpression('/class="[^"]*bx-btn[^"]*bx-btn-small[^"]*bx-grid-ag-bulk-toggle/', $sHtml);
    }

    public function testSmallFormInputsAndSiteGridToolbarsShareSmallControlRadius()
    {
        $sTailwind = file_get_contents(BX_DIRECTORY_PATH_BASE . 'css/tailwind.css');
        $sGridAg = file_get_contents(BX_DIRECTORY_PATH_BASE . 'css/grid_ag.css');
        $sGrid = file_get_contents(BX_DIRECTORY_PATH_BASE . 'css/grid.css');

        $this->assertStringContainsString('bx-form-input-select.bx-form-input-small', $sTailwind);
        $this->assertMatchesRegularExpression('/bx-form-input-text\.bx-form-input-small[\s\S]{0,200}rounded-\[calc\(10px_\*_var\(--bx-radius-scale\)\)\]/', $sTailwind);

        $this->assertStringContainsString('body:not(.bx-std) .bx-grid-ag-view.bx-std-segmented', $sGridAg);
        $this->assertStringContainsString('calc(10px * var(--bx-radius-scale, 1))', $sGridAg);
        $this->assertStringContainsString('calc(6px * var(--bx-radius-scale, 1))', $sGridAg);

        $this->assertStringContainsString('body:not(.bx-std) .bx-grid-header .bx-grid-header-controls-independent .bx-btn', $sGrid);
        $this->assertStringContainsString('calc(10px * var(--bx-radius-scale, 1))', $sGrid);
    }
}
