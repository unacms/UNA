const { test, expect } = require("@playwright/test");

test("Only a fixed sliding menu holds page scrolling", async ({ page }) => {
    await page.goto("/");
    const before = await page.evaluate(() => {
        document.documentElement.dataset.motion = "reduce";
        const host = document.createElement("div");
        host.className = "bx-page-block-container";
        host.innerHTML = '<div class="bx-db-header"></div>' +
            '<div class="bx-sliding-menu-main" id="test-site-slider" style="display:none">' +
            '<div style="height:200vh">Scrollable menu</div></div>';
        document.body.append(host);
        const initial = getComputedStyle(document.documentElement).overflowY;
        bx_menu_slide_inline("#test-site-slider", document.body, "site");
        $("#test-site-slider").finish();
        return initial;
    });
    const menu = page.locator("#test-site-slider");
    const root = page.locator("html");
    await expect(root).toHaveCSS("overflow-y", "hidden");
    await expect(menu).toHaveCSS("overscroll-behavior-y", "contain");
    const geometry = await menu.evaluate(el => {
        el.scrollTop = el.scrollHeight;
        return { scroll: el.scrollTop, bottom: el.getBoundingClientRect().bottom - innerHeight };
    });
    expect(geometry.scroll).toBeGreaterThan(0);
    expect(geometry.bottom).toBeLessThanOrEqual(1);

    await page.evaluate(() => {
        document.documentElement.classList.add("bx-popup-lock");
        bx_menu_slide_close_all_opened();
        $("#test-site-slider").finish();
    });
    await expect(menu).toBeHidden();
    await expect(root).toHaveClass(/\bbx-popup-lock\b/);
    await root.evaluate(el => el.classList.remove("bx-popup-lock"));
    await expect(root).toHaveCSS("overflow-y", before);

    await page.evaluate(() => {
        bx_menu_slide_inline("#test-site-slider", document.body, "block");
        $("#test-site-slider").finish();
    });
    await expect(menu).toBeVisible();
    await expect(root).toHaveCSS("overflow-y", before);
});

test("Removing an open slider restores page scrolling", async ({ page }) => {
    await page.goto("/");
    const root = page.locator("html");
    const initial = await root.evaluate(el => getComputedStyle(el).overflowY);
    await page.evaluate(() => {
        const menu = document.createElement("div");
        menu.id = "test-disposable-slider";
        menu.style.display = "none";
        menu.textContent = "Example";
        document.body.append(menu);
        bx_menu_slide_inline("#test-disposable-slider", document.body, "site");
    });
    await expect(root).toHaveCSS("overflow-y", "hidden");
    await page.locator("#test-disposable-slider").evaluate(el => el.remove());
    await expect(root).toHaveCSS("overflow-y", initial);
});

test("A menu response arriving after dismissal stays closed", async ({ page }) => {
    await page.goto("/");
    const root = page.locator("html");
    const initial = await root.evaluate(el => getComputedStyle(el).overflowY);
    let release;
    const waiting = new Promise(resolve => { release = resolve; });
    await page.route("**/menu.php?o=example_slider*", async route => {
        await waiting;
        await route.fulfill({ contentType: "text/html", body: "Loaded menu" });
    });
    const request = page.waitForRequest("**/menu.php?o=example_slider*");
    await page.evaluate(() => {
        bx_menu_slide("example_slider", document.body, "site", { id: "example_slider" });
        $("#bx-sliding-menu-wrapper-example_slider").finish();
    });
    await request;
    const menu = page.locator("#bx-sliding-menu-wrapper-example_slider");
    await expect(menu).toBeVisible();
    await page.evaluate(() => {
        bx_menu_slide_close_all_opened();
        $("#bx-sliding-menu-wrapper-example_slider").finish();
    });
    release();
    await expect(menu).toContainText("Loaded menu");
    await expect(menu.locator(".bx-loading-ajax")).toHaveCount(0);
    await expect(menu).toBeHidden();
    await expect(root).toHaveCSS("overflow-y", initial);
});
