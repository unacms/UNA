const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('One-time purchases submit one valid count and release the shared prompt', async ({ page }) => {
    const requests = [];
    await page.route('**/test-payment/add_to_cart/**', async route => {
        requests.push(new URL(route.request().url()).pathname);
        await route.fulfill({ json: { code: 1 } });
    });
    await page.goto('/');
    await page.waitForFunction(() => typeof window.jQuery?.fn.dolPopupPrompt === 'function');
    for (const file of ['main', 'cart'])
        await page.addScriptTag({ path: path.resolve(__dirname, '../../../../modules/boonex/payment/js', file + '.js') });

    await page.evaluate(() => {
        const cart = new BxPaymentCart({ sActionUrl: '/test-payment/' });
        window.chooseUnits = () => cart.chooseQuantity(5, 18, 60, 12);
    });
    const input = page.locator('#bx-popup-prompt [name="bx-popup-prompt-value"]');
    const ok = page.locator('#bx-popup-prompt .popup_prompt_ok');
    await page.evaluate(() => window.chooseUnits());
    await expect(input).toHaveValue('1');
    for (const invalid of ['', '0', '-1', '1e1', '2.5', '13']) {
        await input.fill(invalid);
        await expect(ok).toBeDisabled();
        await input.press('Enter');
        await expect(input).toBeVisible();
    }
    await input.press('Escape');
    await expect(input).toBeHidden();
    await expect(ok).toBeEnabled();
    await expect(input).not.toHaveAttribute('inputmode', 'numeric');
    expect(requests).toEqual([]);

    await page.evaluate(() => window.chooseUnits());
    await expect(input).toHaveValue('1');
    await input.fill('3');
    await input.press('Enter');
    await expect(input).toBeHidden();
    await expect.poll(() => requests).toEqual(['/test-payment/add_to_cart/5/18/60/3/']);
});
