const { test, expect } = require("@playwright/test");
const path = require("node:path");
const fs = require("node:fs");
const timeline = path.resolve(__dirname, "../../../../modules/boonex/timeline");
const template = fs.readFileSync(path.join(timeline, "template/show_more.html"), "utf8")
    .replaceAll("__style_prefix__", "bx-tl")
    .replace("__js_object__", "timelineView")
    .replace("<bx_text:_see_more />", "See more")
    .replace("<bx_text:_sys_show_less />", "Show less");

test("Timeline toggles only the chosen text and restores its original height", async ({ page }) => {
    await page.goto("/");
    await page.addStyleTag({ path: path.join(timeline, "template/css/view.css") });
    await page.addScriptTag({ path: path.join(timeline, "js/main.js") });
    await page.addScriptTag({ path: path.join(timeline, "js/view.js") });
    await page.evaluate(template => {
        const feed = document.createElement("div");
        feed.className = "bx-tl-view";
        feed.style.cssText = "position:relative;z-index:99999;margin-top:100px";
        const text = (name, height) => '<div class="bx-tl-item-text"><div id="' + name +
            '" class="bx-tl-content" style="max-height:120px"><div style="height:' + height + 'px">' + name + '</div></div></div>';
        feed.innerHTML = '<div class="bx-tl-item">' + text("original", 600) + text("quoted", 500)
            + text("short", 40) + "</div>" + template;
        document.body.prepend(feed);
        window.timelineView = Object.create(BxTimelineView.prototype);
        BxTimelineMain.call(window.timelineView);
        window.timelineView.initSeeMore($(feed), true);
    }, template);

    const button = page.locator("#original + .bx-tl-content-show-more button");
    const text = page.locator("#original");
    await expect(button).toHaveAccessibleName("See more");
    await expect(page.locator("#short + .bx-tl-content-show-more")).toHaveCount(0);
    await button.focus();
    await page.keyboard.press("Enter");
    await expect(text).toHaveCSS("max-height", "none");
    await expect(page.locator("#quoted")).toHaveCSS("max-height", "120px");
    await expect(button).toHaveAccessibleName("Show less");
    await expect(button).toHaveAttribute("aria-expanded", "true");
    await expect(button).toBeFocused();
    // A later overflow callback must not clone a second control or restore the fade.
    await text.evaluate(el => window.timelineView.onFindOverflow($(el).addClass("bx-tl-overflow")));
    await expect(text).not.toHaveClass(/bx-tl-overflow/);
    await expect(page.locator("#original ~ .bx-tl-content-show-more")).toHaveCount(1);
    await page.keyboard.press("Space");
    await expect(text).toHaveCSS("max-height", "120px");
    await expect(button).toHaveAttribute("aria-expanded", "false");
    await expect(button).toHaveAccessibleName("See more");
    await button.click();
    await expect(text).toHaveCSS("max-height", "none");
});
