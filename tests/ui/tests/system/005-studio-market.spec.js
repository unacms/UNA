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

test("Popular keeps its pager usable after loading a page and after a failed request", async ({ page }) => {
    await page.goto("login");
    await preLogin(page, process.env.userAdminEmail, process.env.userAdminPwd);
    await page.waitForURL((url) => !url.pathname.endsWith("/login"));
    await page.goto("studio/store.php?page=downloaded");

    // Use the local Market shell so the test needs neither a Market account nor a live catalogue.
    const block = page.locator(".bx-std-block-content:has(.bx-std-paginate)").first();
    const markup = (start) => `<div class="bx-std-products">Page ` + (start / 2 + 1) + `</div>
        <div class="bx-std-paginate"><div class="bx-paginate bx-paginate-simple">
            <a class="bx-btn bx-paginate-btn-prev" href="#" onclick="oBxDolStudioStore.changePagePaginate(this, 'popular', null, 0, 2); return false"><i class="sys-icon chevron-left"></i></a>
            <a class="bx-btn bx-paginate-btn-next" href="#" onclick="oBxDolStudioStore.changePagePaginate(this, 'popular', null, 2, 2); return false"><i class="sys-icon chevron-right"></i></a>
        </div></div>`;
    await block.evaluate((element, html) => { $(element).html(html).bxProcessHtml(); }, markup(0));
    const next = block.locator(".bx-paginate-btn-next");
    const prev = block.locator(".bx-paginate-btn-prev");
    const starts = [];
    await page.route("**/studio/store.php?*str_action=get-products-by-page*", (route) => {
        const params = new URL(route.request().url()).searchParams;
        const start = Number(params.get("str_start"));
        starts.push(start);
        if (starts.length === 2) return route.abort();
        return route.fulfill({ json: { code: 0, content: markup(start) } });
    });
    await expect(next.locator("svg")).toBeVisible();
    // Repeated activation while the request is pending must not fetch the page twice.
    await next.evaluate((link) => {
        link.click();
        link.click();
    });
    await expect(block.locator(".bx-std-products")).toHaveText("Page 2");
    await expect(prev.locator("svg")).toBeVisible();
    await expect(next.locator("svg")).toBeVisible();
    await prev.click();
    await expect.poll(() => starts.length).toBe(2);
    await expect(prev).not.toHaveAttribute("aria-disabled", "true");
    await expect(prev.locator("svg")).toBeVisible();
    await prev.click();
    await expect(block.locator(".bx-std-products")).toHaveText("Page 1");
    await expect(next.locator("svg")).toBeVisible();
    expect(starts).toEqual([2, 0, 0]);
});
