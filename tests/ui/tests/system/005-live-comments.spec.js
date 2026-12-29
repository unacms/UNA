const { test, expect } = require("@playwright/test");
const fs = require("node:fs");
const path = require("node:path");

const root = path.resolve(__dirname, "../../../..");
const template = fs.readFileSync(path.join(root, "template/comments_lu_button.html"), "utf8");

test("Repeated live comments replace only their own New content button and process the icon", async ({ page }) => {
    await page.goto("/");
    await page.addScriptTag({ path: path.join(root, "inc/js/classes/BxDolCmts.js") });

    const button = (id) => template
        .replace("__style_prefix__", "cmt")
        .replace("__class__", "")
        .replace("__onclick_show__", "goToComment(" + id + ")")
        .replace("<bx_text_attribute:_cmt_txt_link_show />", "Show")
        .replace("<bx_text:_cmt_txt_new_content />", "New content");

    await page.evaluate(([first, second]) => {
        for (const id of ["other-thread", "current-thread", "undefined"]) {
            const div = document.createElement("div");
            div.id = id;
            document.body.appendChild(div);
        }
        const deliver = (root, code) => window.BxDolCmts.prototype.showLiveUpdate.call({
            _sRootId: root,
            _sSP: "cmt",
        }, { code });
        deliver("#other-thread", first);
        deliver("#current-thread", first);
        deliver("#current-thread", second);
    }, [button(1), button(2)]);

    const current = page.locator("#current-thread .cmt-lu-button");
    await expect(current).toHaveCount(1);
    await expect(current.locator(".bx-btn")).toHaveAttribute("onclick", "goToComment(2)");
    await expect(current.locator("svg.sys-icon")).toBeVisible();
    await expect(page.locator("#other-thread .cmt-lu-button .bx-btn")).toHaveAttribute("onclick", "goToComment(1)");
    await expect(page.locator("#undefined")).toHaveCount(1);
});
