const { test, expect } = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

const photos = path.resolve(__dirname, '../../../../modules/boonex/photos');
const template = fs.readFileSync(path.join(photos, 'template/entry-photo.html'), 'utf8');
const viewer = template.match(/<bx-photo-panorama[^>]*>[\s\S]*?<\/bx-photo-panorama>/)[0];

test('360° is optional and preserves the flat image when WebGL is unavailable', async ({ page }) => {
    // Exercise the real template with local images. No site, GPU or upload required.
    const sources = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.height = 150;
        return [300, 240].map(width => {
            canvas.width = width;
            return canvas.toDataURL();
        });
    });
    await page.setContent(sources.map(src => viewer
        .replace('__entry_photo__', src)
        .replace(/<bx_text:([^ ]+) \/>/g, '$1')).join(''));
    const views = page.locator('bx-photo-panorama');
    const wide = views.first();
    await expect(wide.locator('img')).toBeVisible();
    await expect(wide.locator('button')).toBeHidden();

    await page.evaluate(() => {
        window.contexts = [];
        HTMLCanvasElement.prototype.getContext = function (type) {
            window.contexts.push(type);
            return null;
        };
    });
    await page.addScriptTag({ path: path.join(photos, 'js/panorama.js') });
    await expect(wide.locator('button')).toBeVisible();
    await expect(views.last().locator('button')).toBeHidden();
    expect(await page.evaluate(() => window.contexts)).toEqual([]);

    await wide.locator('button').click();
    expect(await page.evaluate(() => window.contexts)).toEqual(['webgl']);
    await expect(wide.locator('img')).toBeVisible();
    await expect(wide.locator('img')).toHaveAttribute('src', sources[0]);
    await expect(wide.locator('canvas')).toBeHidden();
    await expect(wide.getByRole('status')).toBeVisible();
    await expect(wide.locator('button')).toBeHidden();
});

test('a separate storage domain keeps its flat image without a second request', async ({ page }) => {
    const data = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        return canvas.toDataURL().split(',')[1];
    });
    const src = 'https://storage.example.test/photo.png';
    let requests = 0;
    await page.route(src, route => {
        requests++;
        return route.fulfill({ body: Buffer.from(data, 'base64'), contentType: 'image/png' });
    });
    await page.setContent(viewer.replace('__entry_photo__', src).replace(/<bx_text:([^ ]+) \/>/g, '$1'));
    await page.addScriptTag({ path: path.join(photos, 'js/panorama.js') });
    const image = page.locator('bx-photo-panorama img');
    await expect(image).toBeVisible();
    await expect(image).toHaveJSProperty('naturalWidth', 300);
    await expect(page.locator('bx-photo-panorama button')).toHaveAttribute('data-open', /.+/);
    await expect(page.locator('bx-photo-panorama button')).toBeHidden();
    expect(requests).toBe(1);
});
