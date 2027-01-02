const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");
const { email } = require("../../fixtures/bx_persons/person7/person7.js");

test("Account changes require confirmation before partial navigation", async ({ page }) => {
    await login(page, email);
    await page.goto("account-settings-info");
    await discardHelpTour(page);

    const name = page.locator("form#sys_account input[name=name]");
    const people = page.locator('a[hx-sync][href="persons-home"]:visible').first();
    const requests = [];
    page.on("request", request => {
        if (new URL(request.url()).pathname.endsWith("/persons-home")) {
            requests.push(request.resourceType());
        }
    });

    // Return through a submenu swap so both the links and the form have been replaced.
    await page.locator('a[hx-sync][href="account-settings-email"]:visible').first().click();
    await expect(name).toHaveCount(0);
    await page.locator('a[hx-sync][href="account-settings-info"]:visible').first().click();
    await name.fill("Unsaved name");
    await people.click();
    const cancel = page.getByRole("button", { name: "No", exact: true });
    await expect(cancel).toBeVisible();
    expect(requests).toEqual([]);
    await cancel.click();
    await expect(cancel).toBeHidden();
    await expect(name).toHaveValue("Unsaved name");
    await expect(page).toHaveURL(/\/account-settings-info$/);

    await people.press("Enter");
    const confirm = page.getByRole("button", { name: "Yes", exact: true });
    await expect(confirm).toBeVisible();
    expect(requests).toEqual([]);
    await confirm.click();
    await expect(page).toHaveURL(/\/persons-home$/);
    expect(requests).toEqual(["fetch"]);
});
