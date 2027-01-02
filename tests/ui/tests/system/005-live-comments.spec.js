const { test, expect } = require("@playwright/test");
const fs = require("node:fs");
const path = require("node:path");

const root = path.resolve(__dirname, "../../../..");
const template = fs.readFileSync(path.join(root, "template/comments_lu_button.html"), "utf8");

const button = (onclick, classes = "") => template
    .replace("__style_prefix__", "cmt")
    .replace("__class__", classes)
    .replace("__onclick_show__", onclick)
    .replace("<bx_text_attribute:_cmt_txt_link_show />", "Show")
    .replace("<bx_text:_cmt_txt_new_content />", "New content");

test("Repeated live comments replace only their own New content button and process the icon", async ({ page }) => {
    await page.goto("/");
    await page.addScriptTag({ path: path.join(root, "inc/js/classes/BxDolCmts.js") });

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
    }, [button("goToComment(1)"), button("goToComment(2)")]);

    const current = page.locator("#current-thread .cmt-lu-button");
    await expect(current).toHaveCount(1);
    await expect(current.locator(".bx-btn")).toHaveAttribute("onclick", "goToComment(2)");
    await expect(current.locator("svg.sys-icon")).toBeVisible();
    await expect(page.locator("#other-thread .cmt-lu-button .bx-btn")).toHaveAttribute("onclick", "goToComment(1)");
    await expect(page.locator("#undefined")).toHaveCount(1);
});

test("A hidden thread receives one socket button with its icon and retains the template", async ({ page }) => {
    await page.goto("/");
    await page.addScriptTag({ path: path.join(root, "inc/js/classes/BxDolCmts.js") });

    const socketTemplate = button("goToComment('{cmt_anchor}', '{cmt_id}')", "hidden");

    await page.evaluate((html) => {
        const root = document.createElement("div");
        root.id = "socket-thread";
        root.hidden = true;
        const list = document.createElement("div");
        list.className = "cmts";
        const childThread = document.createElement("section");
        childThread.innerHTML = html.replace("goToComment", "goToOtherComment");
        list.appendChild(childThread);
        list.insertAdjacentHTML("beforeend", html);
        root.appendChild(list);
        document.body.appendChild(root);

        const thread = { _sRootId: "#socket-thread", _sSP: "cmt", _iAuthorId: 5 };
        for (const id of [1, 2, 3]) {
            window.BxDolCmts.prototype.showLiveUpdateForSocket.call(thread, JSON.stringify({
                id, anchor: "comment-" + id, author_id: id === 1 ? 5 : 6,
            }));
        }
        root.hidden = false;
    }, socketTemplate);

    const shown = page.locator("#socket-thread > .cmt-lu-button");
    await expect(shown).toHaveCount(1);
    await expect(shown.locator(".bx-btn")).toHaveAttribute("onclick", "goToComment('comment-2', '2')");
    await expect(shown.locator("svg.sys-icon")).toBeVisible();
    await expect(page.locator("#socket-thread .cmts > .cmt-lu-button")).toBeHidden();
    await expect(page.locator("#socket-thread .cmts > .cmt-lu-button .bx-btn")).toHaveAttribute("onclick", "goToComment('{cmt_anchor}', '{cmt_id}')");
});
