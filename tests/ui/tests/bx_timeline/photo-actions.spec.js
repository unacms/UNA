const { test, expect } = require('@playwright/test');
const path = require('node:path');

for (const footer of [false, true]) {
    test(`photo preview restores the original controls after both images load (footer=${footer})`, async ({ page }) => {
        const actions = '<div class="bx-tl-item-activity"><button>Share</button></div>';
        await page.setContent(`
            <div class="bx-tl-item">
                <a name="timeline-event-42"></a>
                <div class="bx-tl-item-owner"><div class="bx-tl-item-manage"><button>Manage</button></div></div>
                <div class="bx-tl-item-content"><a id="photo">Photo</a></div>
                ${footer ? '<div class="bx-tl-item-footer">' + actions + '</div>' : actions}
                <div class="bx-tl-item-comments-holder"></div>
            </div>
            <div id="preview">
                <div class="bx-tl-item" data-photo-event="42" hidden><div>Feed item</div></div>
                <div class="bx-tl-bview-images"><img class="bx-tl-bview-image"><img class="bx-tl-bview-image"></div>
            </div>
        `);
        for (const file of ['plugins_public/jquery/jquery.min.js', 'modules/boonex/timeline/js/main.js', 'modules/boonex/timeline/js/view.js'])
            await page.addScriptTag({ path: path.resolve(__dirname, '../../../..', file) });

        const result = await page.evaluate(() => {
            const card = document.querySelector('.bx-tl-item');
            const original = Array.from(card.querySelectorAll('*'));
            const view = Object.create(BxTimelineView.prototype);
            BxTimelineMain.call(view);
            view._oRequestParams = { view: 'item', type: 'view_item' };
            view.initFlickityImages = () => {};
            window.bx_append_url_params = url => url;
            // The popup can invoke onLoad for each image. Deliver both callbacks deterministically.
            const preview = document.querySelector('#preview');
            $.fn.dolPopupAjax = function(options) {
                preview.id = options.id.value;
                preview.querySelectorAll('img').forEach(image => {
                    image.onload = () => options.onLoad(preview);
                    image.dispatchEvent(new Event('load'));
                });
                preview.onclose = options.onBeforeHide;
            };
            $.fn.dolPopupHide = function() {
                this.each(function() {
                    this.onclose();
                    this.remove();
                });
            };
            view.showItem(document.querySelector('#photo'), 42, 'photo');
            view._closePhotoPreview(43);
            const buttons = preview.querySelectorAll('button').length;
            view._closePhotoPreview(42);
            const restored = Array.from(card.querySelectorAll('*'));
            return {
                buttons, closed: !preview.isConnected,
                restored: restored.length === original.length && original.every((node, i) => node === restored[i]),
            };
        });
        expect(result).toEqual({ buttons: 2, closed: true, restored: true });
    });
}
