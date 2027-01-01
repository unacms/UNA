const { test, expect } = require('@playwright/test');
const path = require('node:path');

async function prepareCheckout(page) {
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

    return counts;
}

test('Recurring checkout preserves the quantity and restores the shared prompt', async ({ page }) => {
    const counts = await prepareCheckout(page);
    await page.evaluate(() => window.startCart());
    await expect.poll(() => counts).toEqual(['4']);
    await page.evaluate(() => window.startPurchase());
    await expect.poll(() => counts).toEqual(['4', '1']);

    const input = page.locator('[name="bx-popup-prompt-value"]');
    const ok = page.locator('#bx-popup-prompt .popup_prompt_ok');
    const label = await input.getAttribute('aria-label');
    // An earlier, unrelated prompt has its own close handlers.
    await page.evaluate(() => $(document).dolPopupPrompt({ message: 'First prompt', onClickOk() {} }));
    await expect(input).toBeFocused();
    await page.locator('#bx-popup-prompt .popup_prompt_cancel').click();
    await expect(input).toBeHidden();

    await page.evaluate(() => window.startPurchase(5));
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await expect(input).toHaveValue('1');
    for (const value of ['', '0', '-1', '2.5', '3abc', '6']) {
        await input.fill(value);
        await expect(ok).toBeDisabled();
    }
    await input.press('Enter');
    await expect(page.locator('#bx-popup-prompt')).toHaveAttribute('aria-modal', 'true');
    await expect(ok).toHaveClass(/bx-btn-disabled/);
    await page.locator('#bx-popup-prompt .popup_prompt_cancel').click();
    await expect(input).toBeHidden();
    await expect.poll(() => input.getAttribute('aria-label')).toEqual(label);
    await expect(ok).toBeEnabled();
    await expect(ok).not.toHaveClass(/bx-btn-disabled/);
    expect(counts).toEqual(['4', '1']);

    await page.evaluate(() => window.startPurchase(5));
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await input.fill('3');
    await input.press('Enter');
    await expect(input).toBeHidden();
    await expect.poll(() => counts).toEqual(['4', '1', '3']);
});

test('Quantity replaces the payment provider selector and keeps the modal usable', async ({ page }) => {
    const counts = await prepareCheckout(page);
    await page.evaluate(() => {
        const wrapper = $('<div>', { id: 'provider-selector', class: 'bx-popup-wrapper' }).hide().appendTo('body');
        const content = $('<div>', { class: 'bx-popup-content' }).appendTo(wrapper);
        const button = $('<button>', { text: 'Stripe' }).appendTo(content);
        button.on('click', () => new BxPaymentProviderStripeV3({
            sActionUrl: '/test-payment/', sProvider: 'stripe_v3', iItemCount: 1, iQuantityMax: 5, sQuantityLabel: 'Quantity',
        }).subscribe(button));
        wrapper.dolPopup({ closeOnOuterClick: true });
    });
    const selector = page.locator('#provider-selector');
    await expect(selector).toHaveClass(/bx-popup-active/);
    await selector.locator('button').evaluate(button => {
        const prompt = $.fn.dolPopupPrompt;
        window.quantityPrompts = 0;
        $.fn.dolPopupPrompt = function(...args) {
            window.quantityPrompts++;
            return prompt.apply(this, args);
        };
        button.click();
        button.click();
    });
    const input = page.locator('[name="bx-popup-prompt-value"]');
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await expect(input).toBeFocused();
    expect(await page.evaluate(() => window.quantityPrompts)).toBe(1);
    await input.click();
    await expect(page.locator('#provider-selector')).toBeHidden();
    await expect(page.locator('#bx-popup-fog')).toBeVisible();
    await input.press('Escape');
    await expect(input).toBeHidden();
    await expect(page.locator('#bx-popup-fog')).toBeHidden();
    expect(counts).toEqual([]);

    await page.evaluate(() => $('#provider-selector').dolPopup({ closeOnOuterClick: true }));
    await page.locator('#provider-selector button').click();
    await expect(input).toHaveAccessibleName('Quantity (1–5)');
    await input.fill('3');
    await input.press('Enter');
    await expect.poll(() => counts).toEqual(['3']);
    await expect(input).toBeHidden();
    await expect(page.locator('#bx-popup-fog')).toBeHidden();
    await expect(page.locator('#provider-selector button')).not.toHaveClass(/bx-btn-disabled/);
});
