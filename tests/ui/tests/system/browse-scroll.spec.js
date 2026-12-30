const { test, expect } = require('@playwright/test');
const path = require('node:path');

// Short pages keep the pager in the viewport while the first batch is appended.
function block(start) {
    return `<div id="bx-page-block-7" class="bx-page-block-container">
        <div class="bx-search-result-block-pagination">
            <div class="bx-search-result-block" id="cards"><article id="item-${start}">${start}</article></div>
            <bx-browse-scroll style="display:block" data-block="7" data-loaded="Loaded">
                <div class="bx-paginate" bx-data-start="${start}" bx-data-perpage="1">
                    <a class="bx-paginate-btn-next" href="?category=4&start=${start + 1}&per_page=1">Next</a>
                </div>
                <output></output>
            </bx-browse-scroll>
        </div>
    </div>`;
}

for (const scenario of ['success', 'wrong offset', 'unavailable', 'custom pager']) {
    test('Scroll browse paging with ' + scenario, async ({ page }) => {
        const requests = [];
        const custom = scenario === 'custom pager';
        await page.route('**/browse?*', route => {
            const params = new URL(route.request().url()).searchParams;
            if (!params.has('dynamic'))
                return route.fulfill({ contentType: 'text/html', body: '<body style="height:200vh"><aside id="item-0"></aside>' + block(0) });
            requests.push(Object.fromEntries(params));
            return route.fulfill({
                contentType: 'text/html',
                status: scenario === 'unavailable' ? 503 : 200,
                body: block(scenario === 'wrong offset' ? 2 : 1).replace('<article', '<article id="item-0">Repeated</article><article')
            });
        });
        await page.goto('/browse?category=4');
        if (custom)
            await page.locator('output').evaluate(element => element.remove());
        await page.evaluate(() => { window.$ = () => ({ bxProcessHtml() {} }); });
        await page.addScriptTag({ path: path.resolve(__dirname, '../../../../modules/base/general/js/browse-scroll.js') });
        const original = await page.locator('article').elementHandle();
        const response = page.waitForResponse(r => r.url().includes('dynamic=tab'));
        await page.evaluate(() => scrollTo(0, 10));
        await (await response).finished();
        await expect(page.locator('bx-browse-scroll')).not.toHaveAttribute('aria-busy', 'true');
        const loaded = scenario === 'success' || custom;
        await expect(page.locator('article')).toHaveCount(loaded ? 2 : 1);
        expect(await original.evaluate(node => node.isConnected)).toBe(true);
        if (!custom)
            await expect(page.getByRole('status')).toHaveText(loaded ? 'Loaded' : '');
        await expect(page.getByRole('link')).toHaveAttribute('href', `?category=4&start=${loaded ? 2 : 1}&per_page=1`);
        expect(requests).toEqual([{ category: '4', start: '1', per_page: '1', dynamic: 'tab', pageBlock: '7' }]);
    });
}
