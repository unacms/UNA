const { test, expect } = require("@playwright/test");

test("Only formatted code loads Prism, once across concurrent fragments", async ({ page }) => {
    let requests = 0;
    page.on("request", request => {
        if (new URL(request.url()).pathname.endsWith("/prism/prism.js"))
            requests++;
    });

    await page.goto("login");
    await page.evaluate(() => new Promise(resolve => window.jQuery(() => resolve())));
    expect(await page.evaluate(() => typeof window.Prism)).toBe("undefined");
    expect(requests).toBe(0);

    await page.evaluate(() => {
        for (const event of ["ajax", "htmx"]) {
            const section = document.createElement("section");
            section.id = "sample-" + event;
            section.innerHTML = '<pre class="language-js"><code>const value = 42;</code></pre>';
            document.body.appendChild(section);
            if (event === "ajax")
                window.jQuery(section).bxProcessHtml();
            else
                section.dispatchEvent(new CustomEvent("htmx:afterSwap", { bubbles: true }));
        }
    });

    await expect(page.locator("#sample-ajax .token.keyword")).toHaveText("const");
    await expect(page.locator("#sample-htmx .token.keyword")).toHaveText("const");
    expect(requests).toBe(1);
});
