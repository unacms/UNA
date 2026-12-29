const { test, expect } = require("@playwright/test");
const path = require("node:path");
const fs = require("node:fs");
const timeline = path.resolve(__dirname, "../../../../modules/boonex/timeline");
const more = fs.readFileSync(path.join(timeline, "template/show_more.html"), "utf8")
    .replace("__style_prefix__", "bx-tl")
    .replace("__js_object__", "timelineView")
    .replace("<bx_text:_see_more />", "Show more");

test("Timeline measures clipped posts without fetching hidden photos", async ({ page }) => {
    const requests = [];
    await page.route("**/timeline-lazy-*.svg", async route => {
        requests.push(new URL(route.request().url()).pathname);
        await route.fulfill({
            contentType: "image/svg+xml",
            body: '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="140"></svg>',
        });
    });
    await page.goto("/");
    await page.addStyleTag({ path: path.join(timeline, "template/css/view.css") });
    await page.addScriptTag({ path: path.join(timeline, "js/main.js") });
    await page.addScriptTag({ path: path.join(timeline, "js/view.js") });
    await page.evaluate(template => {
        const item = document.createElement("div");
        item.className = "bx-tl-view";
        item.style.cssText = "position:fixed;top:0;left:0;width:200px;z-index:99999;background:white";
        const post = (id, height) => '<div class="bx-tl-item"><div class="bx-tl-item-text">' +
            '<div id="' + id + '" class="bx-tl-content"><div style="height:' + height + 'px"></div>' +
            '<img loading="lazy" src="/timeline-lazy-' + id + '.svg"></div></div></div>';
        item.innerHTML = post("hidden", 300) + post("visible", 170) + template;
        document.body.prepend(item);
        window.timelineView = Object.create(BxTimelineView.prototype);
        BxTimelineMain.call(window.timelineView);
        window.timelineView.initSeeMore($(item), true);
    }, more);

    await expect.poll(() => page.locator("#visible img").evaluate(el => el.naturalHeight)).toBe(140);
    await expect(page.locator("#hidden + .bx-tl-content-show-more button")).toHaveCount(1);
    await expect(page.locator("#visible + .bx-tl-content-show-more button")).toHaveCount(0);
    expect(requests).toEqual(["/timeline-lazy-visible.svg"]);

    await page.locator("#hidden + .bx-tl-content-show-more button").click();
    await expect.poll(() => page.locator("#hidden img").evaluate(el => el.naturalHeight)).toBe(140);
    expect(requests).toEqual(["/timeline-lazy-visible.svg", "/timeline-lazy-hidden.svg"]);
});
