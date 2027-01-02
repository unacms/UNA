const { test, expect } = require('@playwright/test');
const { login, discardHelpTour } = require('../../lib/util');
const { email } = require('../../fixtures/bx_posts/post1');

test('A member can fill an address and keep manual edits during a location request', async ({ page }) => {
    await login(page, email);
    await discardHelpTour(page);
    await page.addInitScript(() => {
        const calls = [];
        Object.defineProperty(navigator, 'geolocation', { value: {
            getCurrentPosition: (success, failure) => calls.push({ success, failure })
        } });
        window.locationRequests = calls;
    });
    await page.route('**/search?*', route => route.fulfill({
        headers: { 'Access-Control-Allow-Origin': '*' },
        json: [{ lat: '-33.8', lon: '151.2' }]
    }));
    await page.route('**/reverse?*', route => route.fulfill({
        headers: { 'Access-Control-Allow-Origin': '*' },
        json: { address: { country_code: 'au', city: 'Sydney', state: 'NSW', road: 'Ferry Street' } }
    }));
    await page.goto('create-post');
    const field = page.locator('.bx-form-input-location-cont').first();
    const city = field.locator('[name=location_city]');
    const button = field.locator('.bx-location-current button');
    const latitude = field.locator('[name=location_lat]');
    const deliver = () => page.evaluate(() => window.locationRequests.shift().success({
        coords: { latitude: -33.86, longitude: 151.21 }
    }));

    await expect(button).toBeVisible();
    await city.focus();
    expect(await page.evaluate(() => window.locationRequests.length)).toBe(0);
    await button.press('Enter');
    await deliver();
    await expect(city).toHaveValue('Sydney');
    await expect(field.locator('[name=location_country]')).toHaveValue('AU');
    await expect(latitude).toHaveValue('-33.86');

    await button.click();
    await page.evaluate(() => window.locationRequests.shift().failure({ code: 1 }));
    await expect(city).toHaveValue('Sydney');
    await expect(latitude).toHaveValue('-33.86');
    await expect(button).toBeEnabled();

    await button.click();
    await city.fill('Melbourne');
    await deliver();
    await expect(city).toHaveValue('Melbourne');
    await expect(latitude).toHaveValue('');

    // Returning to the original text before leaving the field can suppress change.
    await city.fill('Sydney');
    await city.blur();
    await expect(latitude).toHaveValue('-33.8');
});
