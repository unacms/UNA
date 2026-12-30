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

    await page.route("**/code-sample", route => route.fulfill({
        contentType: "text/html",
        body: '\n<section id="sample-htmx"><pre class="language-js"><code>const value = 42;</code></pre></section>',
    }));
    await page.evaluate(() => {
        const host = document.createElement("div");
        host.innerHTML = '<button id="load-code" hx-get="/code-sample" hx-target="#destination" hx-swap="outerHTML">Load</button><div id="destination"></div>';
        document.body.appendChild(host);
        // Exercise the core listener independently of the template's before-settle hook.
        const process = window.jQuery.fn.bxProcessHtml;
        window.jQuery.fn.bxProcessHtml = function(...args) {
            return this.is("#sample-htmx") ? this : process.apply(this, args);
        };
        document.addEventListener("htmx:after:settle", () => {
            const section = document.createElement("section");
            section.id = "sample-ajax";
            section.innerHTML = '<pre class="language-js"><code>const value = 42;</code></pre>';
            document.body.appendChild(section);
            window.jQuery(section).bxProcessHtml();
        }, { once: true });
        window.htmx.process(host);
    });
    await page.locator("#load-code").click();
    await expect(page.locator("#sample-ajax .token.keyword")).toHaveText("const");
    await expect(page.locator("#sample-htmx .token.keyword")).toHaveText("const");
    expect(requests).toBe(1);
});
