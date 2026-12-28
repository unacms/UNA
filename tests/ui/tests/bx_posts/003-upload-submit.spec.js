const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");
const { cover } = require("../../fixtures/bx_posts/post1.js");

// Stop at the last capture listener so a probe never actually creates a post.
async function canSubmit(page) {
    return page.locator("button[name=do_publish]").evaluate(button => {
        const form = button.form;
        let reached = false;
        const stop = event => {
            reached = true;
            event.preventDefault();
            event.stopImmediatePropagation();
        };
        form.addEventListener("submit", stop, true);
        form.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
        form.removeEventListener("submit", stop, true);
        return reached;
    });
}

test("Post submission waits for the photo upload and its form fields", async ({ page }) => {
    await login(page, process.env.userRegularEmail);
    await discardHelpTour(page);
    await page.goto("create-post");
    await expect(page.locator("main a.photo_html5")).toBeVisible();
    await page.evaluate(() => {
        window.uploadWarnings = [];
        window.bx_alert = message => window.uploadWarnings.push(message);
    });
    expect(await canSubmit(page)).toBe(true);

    // Hold both responses independently. No file is written to the server.
    let upload;
    let restore;
    await page.route("**/storage_uploader.php", route => { upload = route; });
    await page.route("**/storage_uploader.php?*a=restore_ghosts&*", route => { restore = route; });
    async function uploadPhoto() {
        upload = restore = null;
        const picker = page.waitForEvent("filechooser");
        await page.locator("main a.photo_html5").click();
        await (await picker).setFiles(cover);
        await expect.poll(() => !!upload).toBe(true);
        expect(await canSubmit(page)).toBe(false);
        await upload.fulfill({ json: { success: 1, id: 123 } });
        await expect.poll(() => !!restore).toBe(true);
        expect(await canSubmit(page)).toBe(false);
    }

    await uploadPhoto();
    await restore.abort();
    await expect.poll(() => page.evaluate(() => window.uploadWarnings.length)).toBe(3);
    expect(await canSubmit(page)).toBe(true);

    await uploadPhoto();
    await restore.fulfill({ json: { o: [123], g: { 123: { file_id: 123 } } } });
    await expect(page.locator('input[name="pictures[]"][value="123"]')).toHaveCount(1);
    expect(await canSubmit(page)).toBe(true);
});
