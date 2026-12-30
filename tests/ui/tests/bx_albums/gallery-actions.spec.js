const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('Gallery actions respect the UNA overlay and keep keyboard input in open menus', async ({ page }) => {
    const root = path.resolve(__dirname, '../../../..');
    await page.goto('/');
    // Use the site's actual overlay and modal levels, with PhotoSwipe loaded last.
    for (const css of ['modules/base/text/template/css/media_gallery_actions.css', 'plugins_public/photo-swipe/photoswipe.css'])
        await page.addStyleTag({ path: path.join(root, css) });
    for (const js of ['plugins_public/photo-swipe/photoswipe.umd.min.js', 'plugins_public/photo-swipe/photoswipe-lightbox.umd.min.js',
        'inc/js/classes/BxDolMenuMoreAuto.js', 'modules/base/text/js/media_gallery_actions.js'])
        await page.addScriptTag({ path: path.join(root, js) });

    await page.evaluate(() => {
        document.body.innerHTML = `
            <div class="bx-layout-wrapper">
                <button data-media-id="42">Photo</button>
                <div class="bx-page-block-container" id="bx-page-block-41">
                    <ul data-media-actions="42"><li>
                        <button>Actions</button>
                        <div class="bx-popup-wrapper bx-popup-responsive bx-popup-trans-wrapper" id="overflow" style="display:none">
                            <div class="bx-popup-gap"><div class="bx-popup bx-popup-trans">
                                <div class="bx-popup-content"><button>Share photo</button></div>
                            </div></div>
                        </div>
                    </li></ul>
                </div>
            </div>
        `;
        const src = document.createElement('canvas').toDataURL();
        const viewer = new PhotoSwipeLightbox({
            pswpModule: PhotoSwipe,
            mainClass: 'bx-def-z-index-overlay',
            showHideAnimationType: 'none',
            dataSource: [42, 43].map(id => ({ 'media-id': id, src, width: 300, height: 150, url: location.href }))
        });
        viewer.init();
        bx_media_gallery_actions(viewer, document.querySelector('[data-media-id]'));
        viewer.loadAndOpen(0);
    });

    const bar = page.locator('.pswp__media-actions');
    await expect(bar.getByText('Actions')).toBeVisible();
    const trigger = bar.getByText('Actions');
    await trigger.evaluate(button => {
        const menu = Object.create(BxDolMenuMoreAuto.prototype);
        menu._aHtmlIds = { more_auto_popup: 'overflow' };
        menu.more(button);
    });
    const overflow = page.locator('#overflow');
    await expect(overflow).toBeVisible();
    await expect.poll(() => overflow.evaluate(menu =>
        menu.getBoundingClientRect().bottom <= menu.parentNode.querySelector('button').getBoundingClientRect().top
    )).toBe(true);
    await overflow.evaluate(menu => $(menu).dolPopupHide());
    await expect(overflow).toBeHidden();
    const layers = await page.evaluate(() => {
        const dialog = document.createElement('div');
        dialog.className = 'bx-popup-applied bx-def-z-index-modal';
        dialog.id = 'edit-photo';
        dialog.style.cssText = 'position:fixed;inset:25%';
        document.body.append(dialog);
        const gallery = document.querySelector('.pswp');
        return {
            higher: Number(getComputedStyle(dialog).zIndex) > Number(getComputedStyle(gallery).zIndex),
            onTop: dialog.contains(document.elementFromPoint(innerWidth / 2, innerHeight / 2)),
        };
    });
    expect(layers).toEqual({ higher: true, onTop: true });
    // The popup exists, but focus has not moved to it yet.
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('Escape');
    await expect(bar.getByText('Actions')).toBeVisible();
    await page.evaluate(() => document.querySelector('#edit-photo').remove());
    await page.keyboard.press('Escape');
    await expect(page.locator('.pswp')).toHaveCount(0);
    await expect(page.locator('#bx-page-block-41 [data-media-actions]')).toHaveCount(1);
});
