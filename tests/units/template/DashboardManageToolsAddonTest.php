<?php

/**
 * Dashboard > Manage tools (BxBaseMenuDashboardManageTools): an item shows its addon only when a counter is above 0.
 * The addon template shows each counter only when it is above 0, so with all of them at 0 the item showed an empty
 * pill (Timeline with nothing hidden or reported). The rows of Artificer's grid shrink to their column, so a long
 * info line is cut with an ellipsis, and every row of a grid row is as tall as the tallest.
 */
class DashboardManageToolsAddonTest extends BxDolTestCase
{
    public function testAddonHiddenWhenEveryCounterIsZero(): void
    {
        $this->assertFalse(BxBaseMenuDashboardManageTools::hasAddonCounters([
            'counter1_value' => 0, 'counter2_value' => 0, 'counter3_value' => 0,
        ]));
        $this->assertFalse(BxBaseMenuDashboardManageTools::hasAddonCounters([
            'counter1_value' => '0', 'counter2_value' => '', 'counter3_value' => null,
        ]), 'Strings as the services return them.');
        $this->assertFalse(BxBaseMenuDashboardManageTools::hasAddonCounters([]));
    }

    public function testAddonShownWhenAnyCounterIsAboveZero(): void
    {
        foreach (['counter1_value', 'counter2_value', 'counter3_value'] as $sKey) {
            $aValues = ['counter1_value' => 0, 'counter2_value' => 0, 'counter3_value' => 0];
            $aValues[$sKey] = '3';
            $this->assertTrue(BxBaseMenuDashboardManageTools::hasAddonCounters($aValues), $sKey);
        }
    }

    public function testArtificerRowsShrinkAndShareTheirHeight(): void
    {
        $s = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/system/menu_floating_blocks_dash.html');

        $this->assertStringContainsString('<li class="min-w-0">', $s, 'A grid item that can shrink, so long text truncates.');
        $this->assertStringContainsString('bx-menu-floating-blocks-dash-item group h-full min-w-0 ', $s);
        $this->assertStringContainsString('<a class="group flex h-full items-center', $s);
        $this->assertStringContainsString('bx-menu-floating-blocks-info bx-def-font-small bx-def-font-grayed truncate', $s);

        $s = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-menu-floating-blocks-dash \.bx-stl-mii > \* \{\s*@apply w-5 h-5 m-0;/', $s, 'The glyph sits in the middle of its circle.');
    }
}
