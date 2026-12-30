const { test, expect } = require('@playwright/test');

const http = require('node:http');

// WebKit needs a real attachment response to start a download.
const archive = http.createServer((req, res) => {
    res.writeHead(200, {
        'Content-Type': 'application/zip',
        'Content-Disposition': 'attachment; filename="attachment.zip"',
    });
    res.end(Buffer.from([0x50, 0x4b, 5, 6, ...Array(18).fill(0)]));
});

test.beforeAll(() => new Promise((resolve, reject) => {
    archive.once('error', reject).listen(0, '127.0.0.1', resolve);
}));
test.afterAll(() => archive.close());

test.beforeEach(async ({ page }) => {
    await page.goto('login');
    await page.waitForFunction(() => !!window.jQuery);
    const base = await page.evaluate(() => sUrlRoot);
    for (const path of ['plugins_public/photo-swipe/photoswipe.umd.min.js',
        'plugins_public/photo-swipe/photoswipe-lightbox.umd.min.js', 'inc/js/classes/BxDolCmts.js']) {
        await page.addScriptTag({ url: base + path });
    }
    await page.addStyleTag({ url: base + 'plugins_public/photo-swipe/photoswipe.css' });
    // Both kinds of link have a thumbnail. Only the image advertises a PhotoSwipe source.
    await page.evaluate(download => {
        const thumb = sUrlRoot + 'template/images/cover02-2x.jpg';
        const root = $('<div id="test-comments">');
        document.body.replaceChildren(root[0]);
        const gallery = $('<div class="pswp-gallery">').appendTo(root);
        for (const isImage of [true, false, true]) {
            const link = $('<a>', {href: isImage ? thumb : download}).appendTo(gallery);
            if (isImage)
                link.attr({'data-pswp-src': thumb, 'data-pswp-width': 800, 'data-pswp-height': 400});
            link.append($('<img>', {src: thumb, width: 48, height: 24}));
        }
        BxDolCmts.prototype._cmtsInitGallery(root);
    }, `http://127.0.0.1:${archive.address().port}/attachment.zip`);
});

test('a comment file thumbnail downloads its attachment instead of opening the lightbox', async ({ page }) => {
    const [file] = await Promise.all([
        page.waitForEvent('download'),
        page.locator('#test-comments a[href$=".zip"] img').click(),
    ]);
    await expect(page.locator('.pswp')).toHaveCount(0);
    expect(file.suggestedFilename()).toBe('attachment.zip');
    expect(await file.failure()).toBeNull();
});

test('the gallery contains only images, including after an asynchronous comment refresh', async ({ page }) => {
    const bound = await page.evaluate(() => {
        const root = $('#test-comments');
        root.clone().attr('id', 'other-comments').appendTo(document.body);
        const content = root.html();
        root.empty();
        const bound = [];
        const init = PhotoSwipeLightbox.prototype.init;
        PhotoSwipeLightbox.prototype.init = function () {
            bound.push(this.options.gallery.parentElement.id);
            return init.call(this);
        };
        const comments = Object.create(BxDolCmts.prototype);
        comments._cmtsAppend('#test-comments', content);
        comments._cmtsInitGallery(root);
        PhotoSwipeLightbox.prototype.init = init;
        return bound;
    });
    expect(bound).toEqual(['test-comments']);
    await page.locator('#test-comments a[data-pswp-src] img').last().click();
    await expect(page.locator('.pswp')).toHaveCount(1);
    await expect(page.locator('.pswp__counter')).toHaveText('2 / 2');
    await page.waitForFunction(() => window.pswp?.opener?.isOpen);
    await page.keyboard.press('Escape');
    await expect(page.locator('.pswp')).toHaveCount(0);
});
