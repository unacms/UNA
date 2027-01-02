const { test, expect } = require("@playwright/test");

test("Field feedback keeps descriptions and never submits the surrounding form", async ({ page }) => {
    const checks = [];
    page.on("request", request => {
        if (new URL(request.url()).pathname.endsWith("/form.php") && request.method() === "POST")
            checks.push(Object.fromEntries(new URLSearchParams(request.postData())));
    });
    await page.goto("login");
    // The CI install has no Contact module. Use an injected form as a popup would.
    await page.evaluate(() => {
        const form = $('<form id="field-feedback-test">').prependTo("body");
        for (const [name, rule] of [
            ["subject", { func: "Length", bounds: [3, 5] }],
            ["email", { func: "Email" }],
        ]) {
            const row = $('<div class="bx-form-element-wrapper">')
                .attr("data-bx-field-check", JSON.stringify({ ...rule, error: "Check " + name }))
                .appendTo(form);
            $('<input type="text" aria-describedby="help">').attr("name", name).appendTo(row);
            $('<div class="bx-form-warn">').hide().appendTo(row);
        }
        $('<div id="help">Help</div>').appendTo(form);
        form.processWebForms();
        form.processWebForms();
    });
    const form = page.locator("#field-feedback-test");
    const subject = form.locator("[name=subject]");
    const email = form.locator("[name=email]");
    await subject.fill("ab");
    await email.focus();
    await expect(email).toBeFocused();
    await expect(subject).toHaveAttribute("aria-invalid", "true");
    await expect(subject).toHaveAttribute("aria-describedby", /^help bx-form-warn-\d+$/);
    await subject.fill("abc😀😀");
    await email.focus();
    await expect(subject).toHaveAttribute("aria-describedby", "help");
    await expect(subject).not.toHaveAttribute("aria-invalid");
    await email.fill("invalid");
    await subject.focus();
    await expect(form.getByRole("alert")).toHaveText("Check email");
    expect(checks).toEqual([{ a: "check_email_format", email: "invalid" }]);
    await form.evaluate(element => element.reset());
    await expect(form.getByRole("alert")).toHaveCount(0);
    await expect(email).toHaveAttribute("aria-describedby", "help");
});
