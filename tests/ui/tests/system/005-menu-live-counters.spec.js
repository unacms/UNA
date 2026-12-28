const { test, expect } = require("@playwright/test");

test("Shared menu counters update each copy and count a set once", async ({ page }) => {
    await page.goto("login");
    await page.waitForFunction(() => typeof window.bx_menu_show_live_update === "function");
    for (const width of [390, 768, 1280]) {
        await page.setViewportSize({width, height: 800});
        const result = await page.evaluate(() => {
            const media = bx_check_mq();
            const device = media === "mobile" ? "phone" : media;
            const fixture = document.createElement("div");
            fixture.className = "bx-media-" + device;
            fixture.innerHTML = `
                <ul class="bx-menu-object-test_source">
                    <li class="bx-menu-item bx-menu-item-inbox"><span class="bx-menu-item-addon">2</span></li>
                    <li class="bx-menu-item"><span class="bx-menu-item-addon">3</span></li>
                    <li class="bx-menu-item bx-def-media-${device}-hide"><span class="bx-menu-item-addon">99</span></li>
                </ul>
                <ul class="bx-menu-object-test_mirror">
                    <li class="bx-menu-live-set-test_shared bx-menu-live-item-inbox"></li>
                    <li class="bx-menu-live-set-test_shared bx-menu-live-item-other"><span class="bx-menu-item-addon">3</span></li>
                </ul>
                <ul class="bx-menu-object-unrelated"><li class="bx-menu-item-inbox"></li></ul>
                <ul class="bx-menu-object-toolbar"><li class="bx-menu-item-account"></li></ul>`;
            document.body.append(fixture);
            const update = (count) => {
                bx_menu_show_live_update({
                    count_old: 2, count_new: count,
                    mi_child: {menu_object: "test_source", menu_set: "test_shared", menu_item: "inbox"},
                    mi_parent: {menu_object: "toolbar", menu_item: "account"},
                    code: '<span class="bx-menu-item-addon">{count}</span>'
                });
                return Array.from(fixture.children, menu => {
                    const badge = menu.firstElementChild.querySelector(".bx-menu-item-addon");
                    return badge && getComputedStyle(badge).display !== "none" ? badge.textContent : null;
                });
            };
            const both = update(1);
            const cleared = update(0);
            fixture.firstElementChild.remove();
            const mirrorOnly = update(2);
            fixture.remove();
            return {both, cleared, mirrorOnly};
        });
        expect(result.both).toEqual(["1", "1", null, "4"]);
        expect(result.cleared).toEqual([null, null, null, "3"]);
        expect(result.mirrorOnly).toEqual(["2", null, "5"]);
    }
});
