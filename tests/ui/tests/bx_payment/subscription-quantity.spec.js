const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('Recurring checkout preserves the quantity and restores the shared prompt', async ({ page }) => {
    const counts = [];
    await page.route('**/test-payment/**', async route => {
        counts.push(new URLSearchParams(route.request().postData()).get('item_count'));
        await route.fulfill({ json: {} });
    });

    await page.goto('/');
    await page.waitForFunction(() => typeof window.jQuery?.fn.dolPopupPrompt === 'function');
    for (const file of ['main', 'cart', 'stripe_v3'])
        await page.addScriptTag({ path: path.resolve(__dirname, '../../../../modules/boonex/payment/js', file + '.js') });

    await page.evaluate(() => {
        window.Stripe = () => ({});
        const button = document.createElement('button');
        button.type = 'button';
        document.body.prepend(button);
        const options = { sActionUrl: '/test-payment/', sProvider: 'stripe_v3', iItemCount: 1 };
        const cart = new BxPaymentCart(options);
        window.startCart = () => cart.subscribe(button, 1, '', 2, 3, 4);
        window.startPurchase = max => new BxPaymentProviderStripeV3({
            ...options, iQuantityMax: max, sQuantityLabel: 'Quantity',
        }).subscribe(button);
    });

    await page.evaluate(() => window.startCart());
    await expect.poll(() => counts).toEqual(['4']);
    await page.evaluate(() => window.startPurchase());
    await expect.poll(() => counts).toEqual(['4', '1']);

    const input = page.locator('[name="bx-popup-prompt-value"]');
    const ok = page.locator('#bx-popup-prompt .popup_prompt_ok');
    const label = await input.getAttribute('aria-label');
    await page.evaluate(() => window.startPurchase(5));
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await expect(input).toHaveValue('1');
    for (const value of ['', '0', '-1', '2.5', '3abc', '6']) {
        await input.fill(value);
        await expect(ok).toBeDisabled();
    }
    await page.locator('#bx-popup-prompt .popup_prompt_cancel').click();
    await expect(input).toBeHidden();
    await expect.poll(() => input.getAttribute('aria-label')).toEqual(label);
    await expect(ok).toBeEnabled();
    expect(counts).toEqual(['4', '1']);

    await page.evaluate(() => window.startPurchase(5));
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await input.fill('3');
    await input.press('Enter');
    await expect(input).toBeHidden();
    await expect.poll(() => counts).toEqual(['4', '1', '3']);
});
