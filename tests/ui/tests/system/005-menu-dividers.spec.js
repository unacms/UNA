const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('More keeps the divider between its original links through repeated resizes', async ({ page }) => {
    const root = path.resolve(__dirname, '../../../..');
    await page.setViewportSize({ width: 480, height: 500 });
    await page.setContent(`
        <style>
            body, ul { margin: 0; padding: 0; }
            ul.bx-menu-main { display: flex; gap: 8px; }
            .bx-menu-item { width: 100px; flex: none; list-style: none; }
            .bx-menu-item-more-auto { width: 40px; }
            .border-l { border-left: 1px solid; }
            .bx-def-hr { border-top: 1px solid; }
        </style>
        <div><ul class="bx-menu-main" id="row">
            <li class="bx-menu-item">A</li>
            <li class="bx-menu-item">B</li>
            <li class="bx-menu-divider border-l" role="separator" aria-orientation="vertical"></li>
            <li class="bx-menu-item">C</li>
            <li class="bx-menu-item">D</li>
            <li class="bx-menu-item bx-menu-item-more-auto">More
                <div id="popup"><ul id="sub" class="bx-menu-submenu-more-auto"></ul></div>
            </li>
        </ul></div>`);
    await page.addStyleTag({ path: path.join(root, 'template/css/menu.css') });
    await page.addScriptTag({ path: path.join(root, 'plugins_public/jquery/jquery.min.js') });
    await page.addScriptTag({ path: path.join(root, 'inc/js/classes/BxDolMenuMoreAuto.js') });
    await page.evaluate(() => {
        new BxDolMenuMoreAuto({ sObject: 'sys_site', aHtmlIds: { main: 'row', more_auto_popup: 'popup' } }).init();
    });
    const order = selector => page.locator(selector + ' > li:visible').evaluateAll(items =>
        items.map(item => item.getAttribute('aria-orientation') || item.firstChild.textContent.trim()));
    for (const [width, row, more] of [
        [480, ['A', 'B', 'vertical', 'C', 'D'], []],
        [430, ['A', 'B', 'vertical', 'C', 'More'], ['D']],
        [300, ['A', 'B', 'More'], ['C', 'D']],
        [200, ['A', 'More'], ['B', 'horizontal', 'C', 'D']],
        [480, ['A', 'B', 'vertical', 'C', 'D'], []],
    ]) {
        await page.setViewportSize({ width, height: 500 });
        await expect.poll(() => order('#row')).toEqual(row);
        await expect.poll(() => order('#sub')).toEqual(more);
        await expect(page.getByRole('separator', { includeHidden: true })).toHaveCount(width === 300 ? 0 : 1);
    }
});
