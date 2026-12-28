const { test, expect } = require("@playwright/test");
const { login, discardHelpTour, prepareUri } = require("../../lib/util.js");
const person = require("../../fixtures/bx_persons/person7/person7.js");

test("A cover upload reports progress and can be retried after a network error", async ({ page }) => {
    await login(page, person.email);
    await discardHelpTour(page);
    const name = person.data.find(field => field.name === "fullname").val;
    await page.goto("view-persons-profile/" + prepareUri(name).toLowerCase());

    const picker = page.waitForEvent("filechooser");
    await page.locator(".bx-base-pofile-cover-image .bx-image-edit-buttons-upload").click();
    await (await picker).setFiles(person.avatar);
    const submit = page.locator(".bx-crop-upload");
    await expect(submit).toBeVisible();
    await expect(submit).not.toHaveClass(/bx-btn-disabled/);

    // Hold the upload without saving anything to this shared profile.
    let fail;
    const pending = new Promise(resolve => { fail = resolve; });
    await page.route("**/storage_uploader.php*", async route => {
        if (route.request().method() !== "POST")
            return route.continue();
        await pending;
        await route.abort();
    }, { times: 1 });

    const progress = page.locator(".bx-crop-progress");
    await expect(progress).toBeHidden();
    await submit.click();
    try {
        await expect(progress).toBeVisible();
        await expect(progress).toHaveAccessibleName(/.+/);
    } finally {
        fail();
    }
    await expect(progress).toBeHidden();
    await expect(submit).toBeVisible();
});
