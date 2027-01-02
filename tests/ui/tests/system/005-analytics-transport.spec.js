const { test, expect } = require('@playwright/test');

for (const transport of ['beacon', 'fetch']) {
    test('Analytics declares a JSON pageview over ' + transport, async ({ page, baseURL }) => {
        // Exercise only the local tracker, without storing hits or changing site options.
        const fixture = new URL('/analytics-fixture', baseURL).href;
        const endpoint = new URL('/m/analytics/collect', baseURL).href;
        await page.route(fixture, route => route.fulfill({
            contentType: 'text/html',
            body: '<title>Tracker test</title><script src="/modules/boonex/analytics/js/tracker.js" data-bx-analytics-endpoint="/m/analytics/collect"></script>',
        }));
        await page.route(endpoint, route => route.fulfill({ status: 204 }));
        await page.addInitScript(({ fixture, transport }) => {
            if (location.href !== fixture) return;
            // Real visits ignore browser automation. Simulate a visitor only on this fixture.
            Object.defineProperty(navigator, 'webdriver', { value: false });
            if (transport === 'fetch') navigator.sendBeacon = () => false;
        }, { fixture, transport });

        const pending = page.waitForRequest(endpoint);
        await page.goto(fixture);
        const request = await pending;
        expect(request.method()).toBe('POST');
        expect(request.resourceType()).toBe(transport === 'fetch' ? 'fetch' : 'ping');
        expect(request.headers()['content-type']).toBe('application/json');
        expect(request.postDataJSON()).toMatchObject({
            platform: 'core-web',
            hits: [{ type: 'pageview', url: fixture, title: 'Tracker test' }],
        });
    });
}
