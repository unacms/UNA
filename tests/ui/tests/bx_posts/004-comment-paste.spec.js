const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");
const { email, uri } = require("../../fixtures/bx_posts/post1.js");

test("Pasted pictures use the current comment's attachments", async ({ page }) => {
    await login(page, email);
    await discardHelpTour(page);
    await page.goto(uri);
    const form = page.locator("form:has(.cmts-uploader)").first();
    const editor = form.locator(".ql-editor");
    await form.waitFor({ state: "attached" });
    if (!(await editor.isVisible())) {
        await page.locator(".cmt-body-min:visible").first().click();
    }
    await editor.click();

    // Exercise the real uploader without leaving files behind on the test site.
    const uploads = [];
    await page.route("**/storage_uploader.php", route => {
        const body = route.request().postDataBuffer();
        uploads.push(body.includes("sys_cmts_images") && body.includes("clipboard.png"));
        return route.fulfill({ json: { success: 1, id: 123 } });
    });
    await page.route("**/storage_uploader.php?*a=restore_ghosts&*", route =>
        route.fulfill({ json: { o: [123], g: { 123: { file_id: 123 } } } })
    );

    const nativePastes = await editor.evaluate(async element => {
        const canvas = document.createElement("canvas");
        const image = await new Promise(resolve => canvas.toBlob(resolve));
        function paste(text, withImage) {
            const data = new DataTransfer();
            if (text) data.setData("text/plain", text);
            if (withImage) data.items.add(new File([image], "clipboard.png", { type: "image/png" }));
            element.dispatchEvent(new ClipboardEvent("paste", {
                bubbles: true, cancelable: true, clipboardData: data,
            }));
        }

        // Observe pastes handed to the editor without letting it embed a test image.
        const received = [];
        element.addEventListener("paste", event => {
            received.push(event.clipboardData.getData("text/plain"));
            event.stopImmediatePropagation();
            event.preventDefault();
        }, true);
        paste("Text", false);
        paste("Caption", true);
        const uploader = element.closest("form").querySelector(".cmts-uploader");
        uploader.classList.remove("cmts-uploader");
        paste("", true);
        uploader.classList.add("cmts-uploader");
        paste("", true);
        return received;
    });
    expect(nativePastes).toEqual(["Text", "Caption", ""]);
    await expect(form.locator('input[name="cmt_image[]"][value="123"]')).toHaveCount(1);
    await expect(editor.locator("img")).toHaveCount(0);
    expect(uploads).toEqual([true]);
});
