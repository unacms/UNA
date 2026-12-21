// Derive the site bundle from the finished build. Studio and the installer use the original.
const fs = require('node:fs');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');

const source = 'plugins_public/tailwind/css/tailwind.min.css';
const root = postcss.parse(fs.readFileSync(source, 'utf8'), { from: source });
root.walkRules(rule => {
    if (!rule.selector.includes('.bx-std'))
        return;

    // Every alternative must require the Studio class directly. Keep shared selectors,
    // lookalikes such as .bx-std-grid and conditions inside :not(), :is() and :has().
    const selectors = selectorParser().astSync(rule.selector);
    if (selectors.nodes.every(selector => selector.nodes.some(node => node.type === 'class' && node.value === 'bx-std')))
        rule.remove();
});

// Keep this internal variant outside the directory scanned for Studio's stylesheet picker.
fs.writeFileSync('plugins_public/tailwind/tailwind.site.min.css', root.toString());
