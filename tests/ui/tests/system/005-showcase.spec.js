const { test, expect } = require("@playwright/test");
const fs = require("node:fs");
const path = require("node:path");

const file = (name) => path.resolve(__dirname, "../../../..", name);

async function checkEndpoints(page, previous, next) {
    await expect(previous).toBeHidden();
    await expect(previous).toBeDisabled();
    for (const [button, reverse] of [[next, previous], [previous, next]]) {
        await expect(button).toBeVisible();
        const { x, y, width, height } = await button.boundingBox();
        const point = [x + width / 2, y + height / 2];
        for (let i = 0; i < 8 && await button.isVisible(); i++)
            await page.mouse.click(...point);

        await expect(button).toBeDisabled();
        await expect(button).toBeHidden();
        await expect(reverse).toBeVisible();
        await page.mouse.click(...point);
        await page.mouse.click(...point);
        await expect(button).toBeHidden();
        expect(new URL(page.url()).hash).toBe("");
    }
}

test.beforeEach(async ({ page }) => {
    await page.setViewportSize({ width: 1366, height: 800 });
    await page.emulateMedia({ reducedMotion: "reduce" });
    // Use the installed site's scripts without depending on any featured content.
    await page.goto("login");
    await page.addStyleTag({ content: ".test-card { display:block; height:100px; width:100%; }" });
});

for (const direction of ["ltr", "rtl"]) {
    test("Showcase protects card links at both ends in " + direction, async ({ page }) => {
        await page.addStyleTag({ path: file("plugins_public/flickity/flickity.css") });
        await page.addStyleTag({ path: file("template/css/showcase.css") });
        await page.addScriptTag({ path: file("plugins_public/flickity/flickity.pkgd.min.js") });
        await page.evaluate((dir) => {
            document.body.innerHTML = `<div id="showcase" dir="${dir}" style="width:80%;margin:auto">` +
                '<a class="test-card" style="width:25%" href="#opened">Card</a>'.repeat(7) + '</div>';
            bx_showcase_init("#showcase", ".test-card");
        }, direction);
        await checkEndpoints(page, page.locator(".previous"), page.locator(".next"));
        await expect(page.locator("#showcase .test-card").first()).toBeInViewport();
        await page.locator("#showcase .test-card").first().click();
        await expect(page).toHaveURL(/#opened$/);
    });

    test("Discussion controls stay outside the scrollable cards in " + direction, async ({ page }) => {
        const template = fs.readFileSync(file("modules/boonex/forum/template/unaca.html"), "utf8");
        await page.addStyleTag({ path: file("modules/boonex/forum/template/css/carusel.css") });
        await page.evaluate(({ dir, template }) => {
            document.body.dir = dir;
            document.body.innerHTML = template.replace("__content__", '<div class="unaca-t">' +
                '<div><a class="test-card" href="#opened">Card</a></div>'.repeat(7) + '</div>');
        }, { dir: direction, template });
        await expect(page.locator(".unaca-cc")).toBeHidden();
        await page.evaluate(() => document.documentElement.dataset.motion = "full");
        await expect(page.locator(".unaca-t")).toHaveCSS("scroll-behavior", "smooth");
        await page.emulateMedia({ reducedMotion: "no-preference" });
        await page.evaluate(() => document.documentElement.dataset.motion = "reduce");
        await expect(page.locator(".unaca-t")).toHaveCSS("scroll-behavior", "auto");
        await page.addScriptTag({ path: file("modules/boonex/forum/js/carusel.js") });
        await expect(page.locator(".unaca-ready")).toBeVisible();
        await checkEndpoints(page, page.locator(".unaca-c-b"), page.locator(".unaca-c-f"));
        await page.locator(".test-card").first().click();
        await expect(page).toHaveURL(/#opened$/);
    });
}
