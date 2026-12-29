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
    const studioOnly = selectors.nodes.every(selector => selector.nodes.some(node => node.type === 'class' && node.value === 'bx-std'));
    if (!studioOnly)
        return;

    // Prune conditions emptied by this removal. Even an empty layer can set cascade order.
    let parent = rule.parent;
    rule.remove();
    while (parent.type === 'atrule' && ['media', 'supports', 'container'].includes(parent.name) && parent.nodes.length === 0) {
        const condition = parent;
        parent = condition.parent;
        condition.remove();
    }
});

// Keep this internal variant outside the directory scanned for Studio's stylesheet picker.
fs.writeFileSync('plugins_public/tailwind/tailwind.site.min.css', root.toString());
