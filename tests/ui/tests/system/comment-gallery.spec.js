const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('Comment galleries leave downloads alone and open only the displayed image', async ({ page }) => {
    const root = path.resolve(__dirname, '../../../..');
    await page.setContent(`
        <base href="https://gallery.example.invalid/">
        <div id="comments">
            <div class="pswp-gallery">
                <a href="one.png" data-pswp-src="one.png" data-pswp-width="30" data-pswp-height="30" title="View image">One</a>
                <a href="notes.pdf">Notes</a>
                <a href="two.png?size=big&v=2" data-pswp-src="two.png?size=big&v=2" data-pswp-width="30" data-pswp-height="30" title="Second image">Two</a>
                <a href="untitled.png" data-pswp-src="untitled.png" data-pswp-width="30" data-pswp-height="30">Untitled</a>
            </div>
        </div>
        <div class="pswp-gallery" id="other"><a href="three.png" data-pswp-src="three.png">Three</a></div>
    `);
    await page.context().route('https://gallery.example.invalid/**', route => route.fulfill({
        contentType: 'image/png',
        body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64')
    }));
    await page.addStyleTag({ path: path.join(root, 'plugins_public/tailwind/css/tailwind.min.css') });
    await page.addStyleTag({ path: path.join(root, 'plugins_public/photo-swipe/photoswipe.css') });
    for (const file of ['plugins_public/jquery/jquery.min.js', 'plugins_public/photo-swipe/photoswipe.umd.min.js',
        'plugins_public/photo-swipe/photoswipe-lightbox.umd.min.js', 'inc/js/classes/BxDolCmts.js'])
        await page.addScriptTag({ path: path.join(root, file) });

    const intercepted = await page.evaluate(() => {
        const comments = Object.create(BxDolCmts.prototype);
        comments._cmtsInitGallery($('#comments'));
        comments._cmtsInitGallery($('#comments .pswp-gallery'));
        const clicks = [];
        const observe = event => {
            clicks.push(event.defaultPrevented);
            event.preventDefault();
        };
        document.addEventListener('click', observe);
        document.querySelector('a[href="notes.pdf"]').click();
        document.querySelector('#other a').click();
        document.removeEventListener('click', observe);
        return clicks;
    });
    expect(intercepted).toEqual([false, false]);
    await page.getByText('One', { exact: true }).click();
    const action = page.locator('.pswp__top-bar a');
    await expect(action).toHaveText('View image');
    await expect(action).toHaveJSProperty('href', 'https://gallery.example.invalid/one.png');
    await expect(action).toHaveAttribute('rel', 'noopener noreferrer');
    await expect(page.locator('.pswp__counter')).toHaveText('1 / 3');
    await page.waitForFunction(() => window.pswp?.opener.isOpen);
    await page.keyboard.press('ArrowRight');
    await expect(action).toHaveText('Second image');
    await expect(action).toHaveJSProperty('href', 'https://gallery.example.invalid/two.png?size=big&v=2');
    const opened = page.waitForEvent('popup');
    await action.click();
    const tab = await opened;
    await tab.waitForURL('https://gallery.example.invalid/two.png?size=big&v=2');
    await tab.close();
    await page.keyboard.press('ArrowRight');
    await expect(page.locator('.pswp__counter')).toHaveText('3 / 3');
    await expect(action).not.toHaveAttribute('href');
    await expect(action).toBeHidden();
    await page.keyboard.press('ArrowRight');
    await expect(action).toBeVisible();
    await expect(action).toHaveText('View image');
    await page.keyboard.press('Escape');
    await expect(page.locator('.pswp')).toHaveCount(0);
});
