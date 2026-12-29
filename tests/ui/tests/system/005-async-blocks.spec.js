const { test, expect } = require('@playwright/test');

test('lazy blocks wait for their own placeholder and load once when revealed', async ({ page }) => {
    const requests = [];
    await page.route('**/async-block-test?*', async route => {
        const id = new URL(route.request().url()).searchParams.get('pageBlock');
        requests.push(id);
        await route.fulfill({ contentType: 'text/html', body: 'Loaded ' + id });
    });
    await page.goto('login');
    await page.evaluate(() => {
        const container = document.createElement('div');
        container.style.cssText = 'position:fixed;top:0;left:0;width:100px';
        document.body.append(container);
        for (const id of ['10101', '10102']) {
            const block = document.createElement('div');
            block.id = 'bx-page-block-' + id;
            block.className = 'bx-page-block-container';
            block.hidden = id === '10102';
            const placeholder = document.createElement('div');
            placeholder.className = 'bx-db-placeholder-async';
            placeholder.textContent = id;
            block.append(placeholder);
            container.append(block);
        }
        window.loadDynamicBlockAsync('10101', '/async-block-test');
        window.loadDynamicBlockAsync('10102', '/async-block-test');
    });

    const hidden = page.locator('#bx-page-block-10102');
    await expect(page.locator('#bx-page-block-10101')).toHaveText('Loaded 10101');
    await expect(hidden).toHaveText('10102');
    expect(requests).toEqual(['10101']);
    await hidden.evaluate(block => { block.hidden = false; });
    await expect(hidden).toHaveText('Loaded 10102');
    expect(requests).toEqual(['10101', '10102']);
});
