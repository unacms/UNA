const { test, expect } = require("@playwright/test");
const path = require("node:path");

test("profile cover decodes a viewBox SVG into bounded pixels and respects the picker policy", async ({ page }) => {
    await page.addScriptTag({ path: path.resolve(__dirname, "../../../../inc/js/classes/BxDolUploader.js") });
    const result = await page.evaluate(async () => {
        const crop = new BxDolUploaderCrop("cover", "pictures", "test", {
            cover: { extensions: ["jpg", "svg", "gif"], width: 640, height: 400, dimension: 960 },
        });
        const avatar = new BxDolUploaderCrop("avatar", "pictures", "test", {});
        const svg = new File([
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 400"><rect width="800" height="400" fill="red"/></svg>',
        ], "cover.SVG", { type: "image/svg+xml" });
        const url = await new Promise(resolve => crop._readFile(svg, resolve));
        const image = new Image();
        image.src = url;
        await image.decode();
        const canvas = document.createElement("canvas");
        const ctx = canvas.getContext("2d");
        ctx.drawImage(image, 0, 0);
        return {
            accepted: [svg, { name: "a.gif" }, { name: "a.png" }, { name: "a.svg.txt" }].map(file => crop._isFileAllowed(file)),
            avatar: avatar._isFileAllowed(svg),
            raster: url.startsWith("data:image/png;base64,"),
            size: [image.naturalWidth, image.naturalHeight],
            pixel: [...ctx.getImageData(1, 1, 1, 1).data],
        };
    });
    expect(result).toEqual({
        accepted: [true, true, false, false],
        avatar: false,
        raster: true,
        size: [640, 320],
        pixel: [255, 0, 0, 255],
    });
});
