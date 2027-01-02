const { test, expect } = require("@playwright/test");

test.beforeEach(async ({ page }) => {
    await page.goto("login");
    await page.waitForFunction(() => !!window.jQuery?.fn.dolPopupImage);
});

test("ending a pinch keeps the image open and tapping still closes it", async ({ page }) => {
    await page.evaluate(() => {
        const image = $("<img>").attr("alt", "Cover");
        const popup = $("<div>", { id: "test-photo", class: "bx-popup-wrapper" })
            .hide().append(image).appendTo(document.body);
        popup.dolPopupImage(sUrlRoot + "template/images/cover02-2x.jpg");
    });
    const image = page.locator("#test-photo img");
    await expect(image).toBeVisible();
    await image.dispatchEvent("touchend");
    await image.evaluate(el => new Promise(resolve => $(el).closest(".bx-popup-wrapper").promise().done(() => resolve())));
    await expect(image).toBeVisible();
    await image.click();
    await expect(image).toBeHidden();
});

test("inline pictures zoom by keyboard while image links keep their destination", async ({ page }) => {
    await page.evaluate(() => {
        const body = $('<div class="bx-base-text-text" data-bx-image-viewer="View image" data-close-title="Close">')
            .appendTo(document.body);
        const photo = $("<img>", { src: sUrlRoot + "template/images/cover02-2x.jpg", alt: "Lake" });
        body.append(photo, $("<a>", { href: "#about" }).append(photo.clone()));
        body.bxProcessHtml().bxProcessHtml();
    });
    const photo = page.getByRole("button", { name: "Lake", exact: true });
    await photo.evaluate(image => image.decode());
    await expect(page.locator(".bx-base-text-text a img")).not.toHaveAttribute("role", "button");
    await expect(page.locator(".bx-base-text-text a")).toHaveAttribute("href", "#about");
    await photo.focus();
    await photo.press("Enter");
    const viewer = page.locator(".pswp");
    await expect(viewer).toHaveCount(1);
    await expect(viewer).toBeVisible();
    // PhotoSwipe binds controls after the opening transition.
    await expect(viewer).toHaveClass(/pswp--zoom-allowed/);
    await expect(viewer).toBeFocused();
    await viewer.locator(".pswp__button--zoom").click();
    await expect(viewer).toHaveClass(/pswp--zoomed-in/);
    await page.keyboard.press("Escape");
    await expect(viewer).toBeHidden();
    await expect(photo).toBeFocused();
});
