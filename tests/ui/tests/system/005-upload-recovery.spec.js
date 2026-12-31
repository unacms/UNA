const { test, expect } = require("@playwright/test");
const { login, discardHelpTour } = require("../../lib/util.js");

test.beforeEach(async ({ page }) => {
    await login(page, process.env.userAdminEmail, process.env.userAdminPwd);
    await discardHelpTour(page);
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
    await page.goto("timeline-view-home");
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
    // Model a part size smaller than the file limit even on servers
    // whose upload_max_filesize caps both at the same value.
    const partSize = 256 * 1024;
    await page.route("**/timeline-view-home", async route => {
        const response = await route.fetch();
        const html = await response.text();
        await route.fulfill({
            response,
            body: html.replace(/('uploadPartSize':\s*)[1-9]\d*/g, (_, key) => key + partSize),
        });
    });
    await page.goto("timeline-view-home");
    let requests = 0;
    let release;
    const held = new Promise(resolve => { release = resolve; });
    await page.route("**/storage_uploader.php", async route => {
        requests++;
        if (requests === 1)
            return route.fulfill({ json: { transfer: "test", offset: partSize } });
        if (requests === 2) {
            await held;
            return route.abort();
        }
        return route.fulfill({ json: { cancelled: true } });
    });

    const button = page.locator(submit).first();
    await selectFile(page, partSize + 256);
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

test("Replacing a cover in progress keeps the new file and aborts the old upload", async ({ page }) => {
    await page.goto("create-post");
    const cover = page.locator("#bx-form-element-covers");
    const input = cover.locator("input[type=file]").first();
    const uploads = [];
    let release;
    const held = new Promise(resolve => { release = resolve; });
    await page.route("**/storage_uploader.php", async route => {
        const body = route.request().postDataBuffer();
        uploads.push(body.toString("latin1").match(/filename="([^"]+)"/)?.[1]);
        if (uploads.length === 1) {
            await held;
            return route.abort();
        }
        return route.fulfill({ json: { success: true, id: 42 } });
    });

    const choose = filename => input.setInputFiles(
        require("path").join(__dirname, "../../fixtures/bx_posts", filename)
    );
    try {
        await choose("post12_cover.jpg");
        await expect.poll(() => uploads).toEqual(["post12_cover.jpg"]);
        // A preview can finish loading after the original selection has
        // been removed. Replay that delayed callback on the real picker.
        await cover.locator(".filepond--root").evaluate(el => {
            const picker = FilePond.find(el);
            const original = picker.getFile();
            picker.on("removefile", (error, file) => {
                if (!error && file.id === original.id)
                    picker.onaddfile(null, original);
            });
        });
        const aborted = page.waitForEvent("requestfailed", request =>
            request.url().endsWith("/storage_uploader.php")
        );
        const restored = page.waitForRequest(request =>
            request.url().includes("storage_uploader.php") &&
            request.url().includes("restore_ghosts")
        );
        await choose("post13_cover.jpg");
        await Promise.all([aborted, restored]);
        await expect.poll(() => uploads).toEqual(["post12_cover.jpg", "post13_cover.jpg"]);
        await expect(cover.locator(".filepond--item")).toHaveCount(0);
    } finally {
        release();
    }
});

test("Timeline waits for a second attachment still being validated", async ({ page }) => {
    await page.goto("timeline-view-home");
    const picker = page.locator(attachment);
    const button = page.locator(submit).first();
    await picker.evaluate(el => {
        const pond = FilePond.find(el);
        pond.beforeAddFile = file => file.filename === "slow.txt"
            ? new Promise(resolve => { el.finishValidation = () => resolve(true); })
            : true;
        pond.on("processfile", () => { el.processed = true; });
    });
    let requests = 0;
    await page.route("**/storage_uploader.php", route =>
        route.fulfill({ json: { success: true, id: ++requests } })
    );
    await picker.locator("input[type=file]").setInputFiles(["fast.txt", "slow.txt"].map(name => ({
        name,
        mimeType: "text/plain",
        buffer: Buffer.from(name),
    })));
    await expect.poll(() => picker.evaluate(el => !!el.finishValidation && !!el.processed)).toBe(true);
    await expect(button).toBeDisabled();
    await picker.evaluate(el => el.finishValidation());
    await expect.poll(() => requests).toBe(2);
    await expect(button).toBeEnabled();
});
