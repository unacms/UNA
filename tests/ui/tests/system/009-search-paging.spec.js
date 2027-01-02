const { test, expect } = require("@playwright/test");

test("Paging brings the updated block into view only after its contents arrive", async ({ page }) => {
    await page.goto("/");
    await page.evaluate(() => {
        document.documentElement.dataset.motion = "reduce";
        const block = document.createElement("div");
        block.id = "bx-page-block-91862";
        block.className = "bx-page-block-container";
        block.style.cssText = "margin-top: 100vh; height: 200vh";
        const pager = document.createElement("div");
        pager.className = "bx-search-result-block-pagination";
        pager.style.paddingTop = "125vh";
        const button = document.createElement("button");
        button.textContent = "Next sample page";
        button.onclick = () => loadDynamicBlockAutoPaginate(button, 3, 3);
        pager.append(button);
        block.append(pager);
        document.body.append(block);
        button.scrollIntoView({ block: "center", behavior: "instant" });
    });

    let release;
    const waiting = new Promise(resolve => { release = resolve; });
    await page.route("**/*pageBlock=91862*", async route => {
        await waiting;
        await route.fulfill({ contentType: "text/html", body: "<h2>Sample page two</h2>" });
    });
    const block = page.locator("#bx-page-block-91862");
    const request = page.waitForRequest("**/*pageBlock=91862*");
    await page.getByRole("button", { name: "Next sample page" }).click();
    await request;
    const pendingTop = await block.evaluate(el => el.getBoundingClientRect().top);
    release();
    expect(pendingTop).toBeLessThan(0);
    await expect(block.getByRole("heading", { name: "Sample page two" })).toBeInViewport();
    await expect.poll(() => block.evaluate(el => el.getBoundingClientRect().top)).toBeGreaterThanOrEqual(-1);
});
