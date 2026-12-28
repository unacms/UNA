const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util");
const person = require("../../fixtures/bx_persons/person1/person1");

test("The in-place cover stays busy until its replacement loads", async ({ page }) => {
    await login(page, person.email, process.env.userAdminPwd);
    await discardHelpTour(page);
    await page.goto("view-persons-profile");

    const cover = page.locator(".bx-base-pofile-cover-image .bx-image-edit-buttons-upload").first();
    const avatar = page.locator(".bx-base-pofile-cover-thumb .bx-image-edit-buttons-upload").first();
    await expect(cover).toBeVisible();

    // Feed a temporary file id to the real in-place uploader. Stub the save so
    // the profile used by other tests keeps its original cover.
    const image = new URL("test-cover.jpg", page.url()).href;
    let release;
    const pending = new Promise(resolve => { release = resolve; });
    await page.route(image, async route => {
        await pending;
        await route.fulfill({ path: person.avatar, contentType: "image/jpeg" });
    });
    await page.route("**/updateImage/**", route => route.fulfill({ body: image }));
    const requested = page.waitForRequest(image);
    const update = () => cover.evaluate(button => {
        const id = button.closest(".bx-image-edit-buttons").nextElementSibling.firstElementChild.id;
        window.$(document.getElementById(id)).text("42").trigger("contentchange");
    });
    await update();
    await requested;
    await expect(cover).toHaveAttribute("aria-busy", "true");
    await expect(cover.locator(".bx-loading-ajax-btn")).toBeVisible();
    await expect(avatar.locator(".bx-loading-ajax-btn")).toHaveCount(0);
    release();
    await expect(cover).toHaveAttribute("aria-busy", "false");
    await expect(cover.locator(".bx-loading-ajax-btn")).toHaveCount(0);
    const source = page.locator("img.bx-base-pofile-cover-image").first();
    await expect(source).toHaveCSS("background-image", /test-cover\.jpg/);

    await page.route("**/updateImage/**", route => route.fulfill({ status: 403, body: "" }));
    await update();
    await expect(page.getByText("Error Uploading.", { exact: true })).toBeVisible();
    await expect(cover).toHaveAttribute("aria-busy", "false");
    await expect(cover.locator(".bx-loading-ajax-btn")).toHaveCount(0);
    await expect(source).toHaveCSS("background-image", /test-cover\.jpg/);
});
