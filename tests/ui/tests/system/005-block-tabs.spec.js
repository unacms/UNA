const { test, expect } = require('@playwright/test');
const { readFileSync } = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../..');

test('a block can switch between tabs, a selected label and an icon without replacing its links', async ({ page }) => {
    await page.goto('login');
    await page.addStyleTag({ path: path.join(root, 'template/css/block_tabs.css') });
    // No installed module or particular membership is needed to exercise the fit and popup handlers.
    const toggle = readFileSync(path.join(root, 'template/designbox_menu_toggle.html'), 'utf8')
        .replace('__id__', 'fixture-popup')
        .replace('<bx_text_attribute:_sys_menu_item_title_system_more />', 'More');
    await page.evaluate(toggle => {
        document.body.insertAdjacentHTML('afterbegin', `
            <div id="fixture" class="bx-db-menu" style="width: 600px">
                <div class="bx-db-menu-tab">
                    <ul class="bx-menu-hor flex flex-row">
                        <li class="bx-menu-item"><a href="#one">Recently added entries</a></li>
                        <li class="bx-menu-item bx-menu-tab-active"><a href="#two" aria-label="Popular"><span class="bx-menu-item-title">Popular</span></a></li>
                        <li class="bx-menu-item"><a href="#three">Recently updated entries</a></li>
                    </ul>
                    ${toggle}
                </div>
            </div>
            <div class="bx-popup-wrapper" role="dialog" id="fixture-popup" style="display:none">
                <div class="bx-popup"><div class="bx-popup-content"><div class="bx-db-menu-popup"></div></div></div>
            </div>
        `);
    }, toggle);
    await page.addScriptTag({ path: path.join(root, 'inc/js/classes/BxDolBlockTabs.js') });
    const row = page.locator('#fixture');
    const resize = width => row.evaluate((element, width) => { element.style.width = width + 'px'; }, width);
    const button = row.locator('button');
    const popup = page.locator('#fixture-popup');
    const active = row.locator('a[href="#two"]');
    await expect(active).toBeVisible();
    await expect(button).toBeHidden();
    await active.focus();
    await resize(200);
    await expect(button).toBeFocused();
    await expect(button.locator('span')).toBeVisible();
    await expect(button).toHaveAccessibleName('Popular');
    await button.press('Enter');
    await expect(popup.getByRole('link')).toHaveCount(3);
    await expect(button).toHaveAttribute('aria-expanded', 'true');
    await expect(popup.getByRole('link').first()).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(button).toHaveAttribute('aria-expanded', 'false');
    await expect(button).toBeFocused();
    await resize(65);
    await expect(button.locator('span')).toBeHidden();
    await expect(button).toHaveAccessibleName('Popular');
    await resize(600);
    await expect(active).toBeFocused();
    await expect(button).toBeHidden();
    await expect(row.getByRole('link')).toHaveCount(3);
});
