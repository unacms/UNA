/** Shared by Next's image optimizer and the web and native image loaders. */
const deviceSizes = [640, 750, 828, 1080, 1200, 1920];
const imageSizes = [16, 32, 48, 64, 96, 128, 256, 384];
const widths = [...imageSizes, ...deviceSizes].sort((a, b) => a - b);

/**
 * Next only accepts an exact configured width. A layout cap can fall between
 * two variants, so choose the largest supported width within the budget.
 * @param {number} width
 * @param {number} [maxWidth]
 * @returns {number}
 */
function optimizerWidth(width, maxWidth) {
    const limit = maxWidth && maxWidth > 0 ? Math.min(width, maxWidth) : width;
    for (let i = widths.length - 1; i > 0; i--) {
        if (widths[i] <= limit) return widths[i];
    }
    return widths[0];
}

module.exports = { deviceSizes, imageSizes, widths, optimizerWidth };
