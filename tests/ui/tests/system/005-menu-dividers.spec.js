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
            <li class="bx-menu-divider" role="presentation"><hr class="border-l" aria-orientation="vertical"></li>
            <li class="bx-menu-item">C</li>
            <li class="bx-menu-item">D</li>
            <li class="bx-menu-item bx-menu-item-more-auto">More
                <div id="popup"><ul id="sub" class="bx-menu-submenu-more-auto"></ul></div>
            </li>
        </ul></div>`);
    await page.addStyleTag({ path: path.join(root, 'template/css/menu_divider.css') });
    await page.addScriptTag({ path: path.join(root, 'plugins_public/jquery/jquery.min.js') });
    await page.addScriptTag({ path: path.join(root, 'inc/js/classes/BxDolMenuMoreAuto.js') });
    await page.evaluate(() => {
        new BxDolMenuMoreAuto({ sObject: 'sys_site', aHtmlIds: { main: 'row', more_auto_popup: 'popup' } }).init();
    });
    const order = selector => page.locator(selector + ' > li:visible').evaluateAll(items =>
        items.map(item => item.querySelector(':scope > hr')?.getAttribute('aria-orientation') || item.firstChild.textContent.trim()));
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

test('Artificer popups and block menus keep the divider visible', async ({ page }) => {
    const root = path.resolve(__dirname, '../../../..');
    const fs = require('node:fs');
    const separator = file => fs.readFileSync(path.join(root, 'template', file), 'utf8')
        .match(/<bx_if:divider_before>(.*?)<\/bx_if:divider_before>/)[1]
        .replace(/<bx_include_auto:(menu_divider_\w+\.html) \/>/, (_, name) =>
            fs.readFileSync(path.join(root, 'template', name), 'utf8'));
    await page.setContent(`
        <body class="bx-artificer">
            <div class="bx-popup"><ul class="bx-menu-ver">
                <li>First</li>${separator('menu_vertical.html')}<li>Last</li>
            </ul></div>
            <div class="bx-db-menu"><ul class="bx-menu-hor flex">
                <li class="bx-stl-mil-sm">First</li>${separator('menu_horizontal.html')}<li>Last</li>
            </ul></div>
        </body>`);
    await page.addStyleTag({ path: path.join(root, 'plugins_public/tailwind/css/tailwind.min.css') });
    await page.addStyleTag({ path: path.join(root, 'modules/boonex/artificer/data/template/system/css/menu.css') });
    await page.addStyleTag({ path: path.join(root, 'template/css/menu_divider.css') });
    const borders = await page.locator('[aria-orientation]').evaluateAll(items => items.map(item => {
        const style = getComputedStyle(item);
        return [style.borderTopWidth, style.borderLeftWidth];
    }));
    expect(borders).toEqual([['1px', '0px'], ['0px', '1px']]);
});
