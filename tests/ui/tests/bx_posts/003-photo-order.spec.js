const { test, expect } = require("@playwright/test");
const fs = require("node:fs");
const { login, discardHelpTour } = require("../../lib/util.js");
const { cover } = require("../../fixtures/bx_posts/post1.js");

test("Post photos follow selection order even when uploads finish out of order", async ({ page }) => {
    await login(page, process.env.userRegularEmail);
    await discardHelpTour(page);
    await page.goto("create-post");

    const photos = page.locator("#bx-form-element-pictures");
    const items = photos.locator('input[name="pictures[]"]');
    const values = () => items.evaluateAll(nodes => nodes.map(node => node.value));
    const saved = [];
    await page.route("**/storage_uploader.php", async route => {
        const first = route.request().postDataBuffer().includes("first.jpg");
        await route.fulfill({ json: { success: 1, id: first ? 42 : 41 } });
    });
    await page.route("**/storage_uploader.php?*a=restore_ghosts&*", route =>
        route.fulfill({ json: { o: [41, 42], g: { 41: { file_id: 41, storage_object: "bx_posts_photos" }, 42: { file_id: 42, storage_object: "bx_posts_photos" } } } })
    );
    await page.route("**/storage_uploader.php?*a=reorder_ghosts&*", async route => {
        const form = new URLSearchParams(route.request().postData());
        saved.push(form.getAll("ghosts[]"));
        await route.fulfill({ json: [] });
    });

    const picker = page.waitForEvent("filechooser");
    await page.locator("main a.photo_html5").click();
    const buffer = fs.readFileSync(cover);
    await (await picker).setFiles(["first.jpg", "second.jpg"].map(name =>
        ({ name, buffer, mimeType: "image/jpeg" })
    ));
    await expect.poll(values).toEqual(["42", "41"]);
    await expect.poll(() => saved).toEqual([["42", "41"]]);
    await expect(photos.locator(".bx-uploader-ghost-reorder")).toHaveCount(2);
});
