const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");
const { email } = require("../../fixtures/bx_persons/person7/person7.js");

test("Trust a destination only after confirmation, and revoke from a direct visit", async ({ page, context }) => {
    await login(page, email);
    await page.goto("about");
    await discardHelpTour(page);
    await context.route("https://example.invalid/**", route => route.fulfill({ contentType: "text/plain", body: "Destination" }));
    await page.evaluate(() => {
        const wrapper = document.createElement("div");
        const link = document.createElement("a");
        link.id = "test-external-link";
        link.textContent = "External article";
        link.href = "https://example.invalid/";
        wrapper.append(link);
        document.body.append(wrapper);
        bx_redirect_for_external_links($(wrapper));
    });

    async function visit(url) {
        const link = page.locator("#test-external-link");
        await link.evaluate((a, target) => { a.href = target; }, url);
        const opened = context.waitForEvent("page");
        await link.click();
        return opened;
    }

    const url = "https://example.invalid/post?a=1&b=2#section";
    const checkbox = '.sys-block-redirect input[type="checkbox"]';
    const yes = ".sys-block-redirect .bx-btn-primary";
    const first = await visit(url);
    await expect(first.locator(checkbox)).not.toBeChecked();
    const confirmation = first.url();
    await first.locator(checkbox).check();
    await first.locator(yes).click();
    await expect(first).toHaveURL(url);
    await first.close();

    const next = await visit("https://example.invalid/another");
    await expect(next).toHaveURL("https://example.invalid/another");
    await next.close();

    const other = await visit("https://example.invalid:8443/post");
    await expect(other.locator(checkbox)).toBeVisible();
    await expect(other.locator(checkbox)).not.toBeChecked();
    await other.close();

    const direct = await context.newPage();
    await direct.goto(confirmation);
    await expect(direct.locator(checkbox)).toBeChecked();
    await direct.locator(checkbox).uncheck();
    await direct.locator(yes).click();
    await expect(direct).toHaveURL(url);
    await direct.close();

    const revoked = await visit(url);
    await expect(revoked.locator(checkbox)).toBeVisible();
    await expect(revoked.locator(checkbox)).not.toBeChecked();
    await revoked.close();
});
