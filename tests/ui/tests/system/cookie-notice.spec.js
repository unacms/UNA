const { test, expect } = require("@playwright/test");
const path = require("node:path");

test("cookie notice remains dismissible after an out-of-band navigation swap", async ({ page }) => {
    // Use UNA's bundled HTMX without changing the site's Privacy setting for other tests.
    const root = path.resolve(__dirname, "../../../..");
    const notice = `<div id="sys-cookie-notice">
        <template data-bx-dismiss-cookie-notice="/"><button>Dismiss</button></template>
    </div>`;
    await page.route("**/notice-start", route => route.fulfill({
        contentType: "text/html",
        body: `<div id="bx-informer-strip">${notice}</div>
            <button hx-get="notice-next" hx-target="#content">Next</button><main id="content"></main>`,
    }));
    await page.route("**/notice-next", route => route.fulfill({
        contentType: "text/html",
        body: `<div id="bx-informer-strip" hx-swap-oob="true">${notice}</div>Second page`,
    }));

    await page.goto("notice-start");
    await page.addScriptTag({ path: path.join(root, "plugins_public/htmx/htmx.min.js") });
    await page.addScriptTag({ path: path.join(root, "inc/js/classes/BxDolCookieNotice.js") });
    const dismiss = page.getByRole("button", { name: "Dismiss" });
    await expect(dismiss).toBeVisible();
    await page.locator("#sys-cookie-notice").evaluate(node => node.setAttribute("data-original", "true"));
    await page.getByRole("button", { name: "Next" }).click();
    await expect(page.locator("#content")).toContainText("Second page");
    await expect(page.locator("#sys-cookie-notice[data-original]")).toHaveCount(0);
    await dismiss.click();
    await expect(page.locator("#sys-cookie-notice")).toHaveCount(0);
});
