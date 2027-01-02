const { test, expect } = require('@playwright/test');
const { preLogin } = require('../../lib/util');

test('Dashboard keeps the chosen release and shows app blockers before offering Resume', async ({ page }) => {
    await page.goto('login');
    await preLogin(page, process.env.userAdminEmail, process.env.userAdminPwd);
    await page.waitForURL(url => !url.pathname.endsWith('/login'));

    // Keep the real Dashboard and intercept every upgrade request, including the initial check.
    const posts = [];
    const series = {target: '99.0.0', active: false, available: false, message: ''};
    await page.route('**/studio/dashboard.php*', async route => {
        const request = route.request();
        const params = new URLSearchParams(request.postData() || new URL(request.url()).search);
        const action = params.get('dbd_action');
        if (action === 'check_for_upgrade')
            return route.fulfill({json: {code: 0, data: {series}}});
        if (!['upgrade_latest', 'upgrade_cancel', 'perform_upgrade'].includes(action))
            return route.continue();

        posts.push([action, params.get('dbd_target')]);
        series.active = action !== 'upgrade_cancel';
        series.available = false;
        series.message = posts.length === 1 ? 'Posts, Discussions <b>test</b>' : 'Updating';
        if (!series.active)
            series.target = '';
        return route.fulfill({json: null});
    });

    const checked = page.waitForResponse(response => response.url().includes('dbd_action=check_for_upgrade'));
    await page.goto('studio/dashboard.php');
    await checked;
    const panel = page.locator('#bx-dbd-version .bx-dbd-series');
    await expect(page.locator('#bx-dbd-version .bx-dbd-version-check')).toBeEnabled();
    await expect(panel).toHaveJSProperty('hidden', true);
    series.available = true;
    await page.locator('#bx-dbd-version .bx-dbd-version-check').click();
    await panel.locator('.bx-dbd-latest').click();
    await expect(panel).toContainText('Posts, Discussions <b>test</b>');
    await expect(panel.locator('b')).toHaveCount(0);
    const message = await panel.locator('.bx-dbd-series-message').boundingBox();
    const hero = await page.locator('#bx-dbd-version .bx-dbd-hero').boundingBox();
    const cancel = await panel.locator('.bx-dbd-cancel').boundingBox();
    expect(message.y).toBeGreaterThan(hero.y + hero.height);
    expect(cancel.y).toBeGreaterThan(message.y + message.height);
    await expect(panel.locator('.bx-dbd-resume')).toBeHidden();

    series.available = true;
    series.message = '';
    await page.locator('#bx-dbd-version .bx-dbd-version-check').click();
    await panel.locator('.bx-dbd-resume').click();
    await expect(panel).toContainText('Updating');
    await panel.locator('.bx-dbd-cancel').click();
    await expect(panel).toHaveJSProperty('hidden', true);
    expect(posts).toEqual([['upgrade_latest', '99.0.0'], ['upgrade_latest', '99.0.0'], ['upgrade_cancel', '99.0.0']]);
});
