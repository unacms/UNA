const { test, expect } = require("@playwright/test");

test("Opening a submenu keeps its slider open without swallowing outside clicks", async ({ page }) => {
    await page.goto("/");
    await page.evaluate(() => {
        const menu = document.createElement("div");
        menu.id = "test-slide";
        menu.className = "bx-sliding-menu-main";
        menu.style.display = "none";
        menu.innerHTML = '<a href="#open" aria-haspopup="dialog" aria-expanded="false">Open</a>' +
            '<a href="#destination">Destination</a>';
        document.body.append(menu);
        const child = document.createElement("div");
        child.className = "bx-popup-applied";
        child.id = "test-child";
        child.textContent = "Submenu";
        document.body.append(child);
        $(child).data("bx-popup-trigger", $(menu).find("a").first());
        bx_menu_slide_inline("#test-slide", document.body, "site");
    });
    const menu = page.locator("#test-slide");
    await expect(menu).toBeVisible();
    await menu.locator("[aria-haspopup]").dispatchEvent("click");
    await page.locator("#test-child").dispatchEvent("touchend");
    await page.locator("#test-child").dispatchEvent("click");
    await menu.evaluate(el => $(el).finish());
    await expect(menu).toBeVisible();
    await page.locator("#test-child").evaluate(el => $(el).removeData("bx-popup-trigger"));
    await page.locator("#test-child").dispatchEvent("click");
    await expect(menu).toBeHidden();
    await page.evaluate(() => bx_menu_slide_inline("#test-slide", document.body, "site"));
    await expect(menu).toBeVisible();
    await menu.locator('a[href="#destination"]').dispatchEvent("click");
    await expect(menu).toBeHidden();
});
