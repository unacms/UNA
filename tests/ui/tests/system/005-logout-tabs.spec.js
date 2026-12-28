const { test, expect } = require("@playwright/test");
const { login } = require("../../lib/util");

test("Sign-out in another tab refreshes clean pages and protects unsaved forms", async ({ page, context }) => {
    await login(page, process.env.userAdminEmail, process.env.userAdminPwd);
    const clean = await context.newPage();
    await clean.goto("about");
    await expect(clean.locator("body")).toHaveClass(/bx-user-authorized/);

    // A form loaded after the page, as in a creation popup. No content module required.
    await page.evaluate(() => {
        const form = document.createElement("form");
        form.id = "test-draft";
        form.method = "post";
        form.append(document.createElement("textarea"), document.createElement("button"));
        document.body.append(form);
        form.querySelector("button").addEventListener("click", () => {
            form.dataset.clicked = "yes";
        });
        form.addEventListener("submit", event => {
            event.preventDefault();
            form.dataset.submitted = "yes";
        });
    });
    const draft = page.locator("#test-draft");
    await draft.locator("textarea").fill("Unsaved text");

    const logout = await context.newPage();
    await logout.goto("logout.php");
    await page.evaluate(() => document.querySelector("#test-draft").requestSubmit());
    await expect(draft).not.toHaveAttribute("data-submitted", "yes");
    await draft.locator("button").evaluate(button => button.click());
    await expect(draft).not.toHaveAttribute("data-clicked", "yes");
    await expect(draft.locator("textarea")).toHaveValue("Unsaved text");
    await expect(page.getByText(/You signed out in another tab/)).toBeVisible();

    await clean.evaluate(() => window.dispatchEvent(new Event("focus")));
    await expect(clean.locator("body")).toHaveClass(/bx-user-unauthorized/);
    await expect(draft.locator("textarea")).toHaveValue("Unsaved text");
});
