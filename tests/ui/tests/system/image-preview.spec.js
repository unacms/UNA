const { test, expect } = require('@playwright/test');

test('Image popups link to the displayed preview and remove stale links', async ({ page }) => {
    await page.goto('/');
    const image = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        const popup = document.createElement('div');
        popup.className = 'bx-popup-wrapper bx-popup-trans-wrapper';
        popup.id = 'preview-test';
        popup.style.display = 'none';
        popup.innerHTML = `
            <div class="bx-popup-gap"><div class="bx-popup bx-popup-trans">
                <div class="bx-popup-content"><img alt="Photo">
                    <div data-image-action hidden><a target="_blank" rel="noopener noreferrer">View image</a></div>
                </div>
            </div></div>`;
        document.body.append(popup);
        return canvas.toDataURL();
    });
    const url = new URL('/preview-test.png?size=preview&v=3', page.url()).href;
    await page.route(url, route => route.fulfill({
        contentType: 'image/png',
        body: Buffer.from(image.split(',')[1], 'base64')
    }));
    const popup = page.locator('#preview-test');
    const action = popup.locator('[data-image-action] a');
    await popup.evaluate((node, src) => $(node).dolPopupImage(src), url);
    await expect(action).toBeVisible();
    await expect(action).toHaveAttribute('href', url);
    await popup.locator('img').click();
    await expect(popup).toBeHidden();

    await popup.evaluate((node, src) => $(node).dolPopupImage(src), image);
    await expect(popup).toBeVisible();
    await expect(popup.locator('img')).toHaveAttribute('src', image);
    await expect(action).toBeHidden();
    await expect(action).not.toHaveAttribute('href');
});
