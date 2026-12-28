const { test, expect } = require("@playwright/test");
const { preLogin } = require("../../lib/util");

test("Market distinguishes scheduled and completed installs and recovers on failure", async ({ page }) => {
    await page.goto("login");
    await preLogin(page, process.env.userAdminEmail, process.env.userAdminPwd);
    await page.waitForURL((url) => !url.pathname.endsWith("/login"));
    await page.goto("studio/store.php?page=downloaded");

    // Only exercise the card. Never send an install request to the site.
    let reply;
    await page.route("**/studio/store.php*", async (route) => {
        if (route.request().method() !== "POST") return route.continue();
        const action = new URLSearchParams(route.request().postData()).get("str_action");
        if (action !== "install") return route.abort();
        reply = route;
    });

    const card = page.locator(".bx-std-product-gallery").first();
    const install = card.locator(".bx-std-pcb-install button.bx-btn-primary");
    const queued = card.locator(".bx-std-pcb-queued button");
    const installed = card.locator(".bx-std-pcb-installed button");

    for (const result of ["network", 1, 2, 0]) {
        // CI may have installed every package. Reset just this card to its available state.
        await card.locator(".bx-std-pc-buttons").evaluateAll((rows) => {
            for (const row of rows)
                row.style.display = row.classList.contains("bx-std-pcb-install") ? "" : "none";
        });
        reply = null;
        await install.click();
        await expect.poll(() => Boolean(reply)).toBe(true);
        await expect(install).toBeDisabled();
        await expect(install).toHaveAttribute("aria-disabled", "true");
        if (result === "network") await reply.abort();
        else await reply.fulfill({ json: { code: result, message: "" } });

        if (result === "network" || result === 1) {
            await expect(install).toBeEnabled();
            await expect(install).toBeVisible();
        } else {
            await expect(install).toBeHidden();
            const state = result === 2 ? queued : installed;
            await expect(state).toBeVisible();
            await expect(state).toBeDisabled();
            await expect(result === 2 ? installed : queued).toBeHidden();
        }
    }
});
