const { test, expect } = require('@playwright/test');

test('Autocomplete previews use the supplied photo without adding a second link', async ({ page }) => {
    await page.goto('login');
    await page.waitForFunction(() => typeof window.bx_autocomplete_fields === 'function');
    await page.route('**/test-suggestions*', route => route.fulfill({ json: [
        { label: 'Mia & <Team>', value: 73, thumb: '/test-portrait', unit: '<a href="/test-profile">Profile</a>' },
        { label: 'Mia Jones', value: 74 },
    ] }));
    await page.route('**/test-portrait', route => route.fulfill({
        contentType: 'image/svg+xml',
        body: '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"><circle cx="16" cy="16" r="16"/></svg>',
    }));
    await page.evaluate(() => {
        for (const id of ['photos', 'plain']) {
            const box = document.createElement('div');
            box.id = id;
            const input = document.createElement('input');
            input.setAttribute('type', 'text');
            box.append(input);
            document.body.prepend(box);
            window.bx_autocomplete_fields(id, '/test-suggestions', id, id === 'photos', false);
        }
    });

    const input = page.locator('#photos input[type=text]');
    await expect(input).toHaveClass(/ui-autocomplete-input/);
    await input.fill('Mia');
    const rows = page.locator('.ui-autocomplete:visible .ui-menu-item');
    await expect(rows).toHaveCount(2);
    await expect(rows.first()).toHaveText('Mia & <Team>');
    await expect(rows.first().locator('a')).toHaveCount(0);
    await expect(rows.first().locator('img')).toHaveAttribute('alt', '');
    await expect(rows.last().locator('img')).toHaveCount(0);
    await input.press('ArrowDown');
    await input.press('Enter');
    await expect(page.locator('#photos input[type=hidden]')).toHaveValue('73');
    await expect(page.locator('#photos .val')).toContainText('Mia & <Team>');

    const plain = page.locator('#plain input[type=text]');
    await expect(plain).toHaveClass(/ui-autocomplete-input/);
    await plain.fill('Mia');
    await expect(rows).toHaveCount(2);
    await expect(rows.locator('img')).toHaveCount(0);
});
