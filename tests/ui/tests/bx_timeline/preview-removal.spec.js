const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('deleting a Timeline preview keeps its URL and frees the attachment slot', async ({ page }) => {
    await page.goto('login');
    const dir = path.resolve(__dirname, '../../../../modules/boonex/timeline/js');
    for (const file of ['main.js', 'post.js'])
        await page.addScriptTag({ path: path.join(dir, file) });

    const first = 'https://example.org/one';
    const second = 'https://example.org/two';
    const requested = [];
    let deleted = false;
    await page.route('**/preview-fixture/add_attach_link/', route => {
        requested.push(new URLSearchParams(route.request().postData()).get('url'));
        const id = requested.length;
        return route.fulfill({ json: {
            id,
            item: `<div id="card-${id}"><button type="button">Remove</button><input type="hidden" name="link[]" value="${id}"></div>`
        } });
    });
    await page.route('**/preview-fixture/delete_attach_link/', route => route.fulfill({
        json: { code: deleted ? 0 : 1, url: first + '/' }
    }));
    await page.evaluate(first => {
        const options = {
            sActionUrl: '/preview-fixture/', iLimitAttachLinks: 1,
            aHtmlIds: { attach_link_item: 'card-', attach_link_form_field: 'attachments-' }
        };
        // Edit forms use the view's tracker but call the post controller for deletion.
        const post = new BxTimelinePost(options);
        const tracker = new BxTimelineMain();
        tracker._sActionsUrl = options.sActionUrl;
        tracker._aHtmlIds = options.aHtmlIds;
        tracker._iLimitAttachLinks = 1;
        const form = $('<form id="preview-fixture"><textarea></textarea><input type="hidden" name="preview_removed" value="0"><div id="attachments-0"></div></form>').prependTo('#bx-content-wrapper');
        form.on('click', 'button', function () { post.deleteAttachLink(this, 1); });
        form.find('textarea').val('Before ' + first + ' after');
        tracker.initTrackerInsertSpace(form.attr('id'));
        window.scanPreview = () => tracker.parseContent(form, 0, form.find('textarea').val(), true);
        window.scanPreview();
    }, first);

    const form = page.locator('#preview-fixture');
    const ids = form.locator('input[name="link[]"]');
    const flag = form.locator('[name="preview_removed"]');
    const remove = form.getByRole('button', { name: 'Remove' });
    await Promise.all([
        page.waitForResponse('**/preview-fixture/delete_attach_link/'),
        remove.click(),
    ]);
    await expect(ids).toHaveValue('1');
    await expect(flag).toHaveValue('0');

    deleted = true;
    await remove.click();
    await expect(ids).toHaveCount(0);
    await expect(form.locator('#card-1')).toHaveCount(0);
    await expect(flag).toHaveValue('1');
    await expect(form.locator('textarea')).toHaveValue('Before ' + first + ' after');

    await form.locator('textarea').fill(first + ' and ' + second);
    await page.evaluate(() => window.scanPreview());
    await expect(ids).toHaveValue('2');
    expect(requested).toEqual([first, second]);

    // After reopening a post, a plain link must not use its only preview slot.
    await page.evaluate(({ first, second }) => {
        const form = $('#preview-fixture');
        form.find('#card-2').remove();
        const tracker = form.data('bx_link_tracker');
        tracker.initTrackerInsertSpace(form.attr('id'), 42);
        tracker.parseContent(form, 42, first, false);
        tracker.parseContent(form, 42, first + ' and ' + second, true);
    }, { first, second });
    await expect(ids).toHaveValue('3');
    expect(requested).toEqual([first, second, second]);
});
