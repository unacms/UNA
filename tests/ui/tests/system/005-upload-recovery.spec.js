const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");

test.beforeEach(async ({ page }) => {
    await login(page, process.env.userAdminEmail, process.env.userAdminPwd);
    await discardHelpTour(page);
    await page.goto("timeline-view-home");
});

const attachment = "#bx_timeline_post [id$='-div-bx_timeline_html5_file']";
const submit = "#bx_timeline_post button[type=submit]";

async function selectFile(page, size) {
    await page.locator(attachment + " input[type=file]").setInputFiles({
        name: "upload-recovery.txt",
        mimeType: "text/plain",
        buffer: Buffer.alloc(size, 65),
    });
}

test("Timeline unlocks after a rejected upload and leaves link attachments enabled", async ({ page }) => {
    let reject;
    const response = new Promise(resolve => { reject = resolve; });
    await page.route("**/storage_uploader.php", async route => {
        await response;
        await route.fulfill({ json: { error: "Rejected by storage" } });
    });
    const button = page.locator(submit).first();
    await expect(button).toBeEnabled();
    await selectFile(page, 64);
    try {
        await expect(button).toBeDisabled();
    } finally {
        reject();
    }
    await expect(button).toBeEnabled();
    await expect(page.locator("#bx_timeline_post .add-link .bx-btn-disabled")).toHaveCount(0);
});

test("FilePond cancellation during a later part releases Timeline and cancels staging", async ({ page }) => {
    let requests = 0;
    let release;
    const held = new Promise(resolve => { release = resolve; });
    await page.route("**/storage_uploader.php", async route => {
        requests++;
        if (requests === 1)
            return route.fulfill({ json: { transfer: "test", offset: 4194304 } });
        if (requests === 2) {
            await held;
            return route.abort();
        }
        return route.fulfill({ json: { cancelled: true } });
    });

    const button = page.locator(submit).first();
    await selectFile(page, 4194304 + 256);
    try {
        await expect.poll(() => requests).toBe(2);
        await expect(button).toBeDisabled();
        // Timeline uses a hidden picker. Invoke the same FilePond abort
        // method used by the processing control in a visible picker.
        await page.locator(attachment).evaluate(el => FilePond.find(el).getFile().abortProcessing());
        await expect.poll(() => requests).toBe(3);
        await expect(button).toBeEnabled();
    } finally {
        release();
    }
});
