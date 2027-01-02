const { test, expect } = require("@playwright/test");
const path = require("node:path");

test("Classic search cards wrap within their results area and honor width settings", async ({ page }) => {
    await page.goto("/");
    for (const file of ["profile/template/css/main.css", "profile/template/css/unit_card.css", "text/template/css/main.css"]) {
        await page.addStyleTag({ path: path.resolve(__dirname, "../../../../modules/base", file) });
    }

    await page.addStyleTag({ path: path.resolve(__dirname, "../../../../template/css/search_cards.css") });
    const dimensions = await page.evaluate(() => {
        const host = document.createElement("div");
        host.className = "bx-layout-column-fullwidth";
        host.id = "bx-search-results-keyword";
        host.style.cssText = "--bx-search-card-min-width: 290px; --bx-search-card-max-width: 380px";
        document.body.append(host);
        const measure = (wrapper, card) => {
            const row = document.createElement("div");
            row.className = "bx-search-result-block " + wrapper;
            host.append(row);
            for (let i = 0; i < 3; i++) {
                const el = document.createElement("div");
                el.className = card;
                el.textContent = "Result " + i;
                row.append(el);
            }
            return [240, 640, 1280].map(width => {
                row.style.width = width + "px";
                return [...row.children].map(el => el.offsetWidth);
            });
        };
        return [
            measure("bx-base-pofile-units-wrapper bx-base-puw-gallery", "bx-base-pofile-unit-with-cover bx-base-pofile-card box-border"),
            measure("bx-base-text-unit-gallery-wrapper", "bx-base-text-unit-gallery bx-base-content-card box-border"),
        ];
    });
    for (const sizes of dimensions) {
        expect(sizes).toEqual([[240, 240, 240], [320, 320, 380], [380, 380, 380]]);
    }
});
