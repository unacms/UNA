// Build the standard UNA stylesheet. The v3 maximum build reads the same source.
const fs = require('node:fs');
const path = require('node:path');
const postcss = require('postcss');
const { compile, optimize } = require('@tailwindcss/node');
// Resolve v4's base stylesheet alongside its compiler. The v3 CLI and its plugins
// stay pinned at the root to reproduce the maximum build for older templates.
const compilerRequire = require('node:module').createRequire(require.resolve('@tailwindcss/node'));
const { Scanner } = require('@tailwindcss/oxide');

const root = path.resolve(__dirname, '../..');

function prepare(source) {
    const sheet = postcss.parse(source);
    sheet.walkAtRules('tailwind', rule => rule.remove());

    // In v4, ! belongs to the utility and the old separate opacity modifiers are gone.
    const shared = new Set();
    sheet.walkAtRules('apply', rule => {
        const names = rule.params.split(/\s+/);
        const important = names.at(-1) === '!important';
        if (important) names.pop();
        const kept = [];
        for (const name of names) {
            if (name.startsWith('bx-')) shared.add(name);
            if (name === 'text-opacity-100' || /^(focus:)?ring-opacity-100$/.test(name)) continue;
            kept.push(important ? name + '!' : name);
        }
        if (kept.length) rule.params = kept.join(' ');
        else rule.remove();
    });

    // Only single-class rules used as mixins need @utility registration.
    const utilities = [];
    sheet.walkRules(rule => {
        if (!rule.selector.startsWith('.') || !shared.delete(rule.selector.slice(1))) return;
        const utility = postcss.atRule({ name: 'utility', params: rule.selector.slice(1) });
        for (const child of rule.nodes) utility.append(child.clone());
        utilities.push(utility);
    });
    if (shared.size) throw new Error('Missing shared utilities: ' + [...shared].join(', '));
    sheet.prepend(...utilities);
    return sheet.toString();
}

// Studio and theme stylesheets are unlayered. Emit UNA's original cascade order so
// their selectors keep competing by specificity with the corresponding shared rules.
function restoreCascade(css) {
    const sheet = postcss.parse(css);
    const layers = ['theme', 'base', 'components', 'utilities'];
    const groups = sheet.nodes.filter(node => node.name === 'layer' && layers.includes(node.params));
    if (layers.some(name => !groups.some(group => group.params === name))) {
        throw new Error('Unexpected Tailwind layer structure');
    }
    const anchor = groups[0];
    for (const name of layers) {
        for (const group of groups.filter(node => node.params === name)) anchor.before(group.nodes);
    }
    for (const group of groups) group.remove();
    return sheet.toString();
}

async function generate(base = root) {
    const config = require(path.join(base, 'tailwind.config.js'));
    const source = fs.readFileSync(path.join(base, 'template/css/tailwind.css'), 'utf8');
    const css = '@import "' + compilerRequire.resolve('tailwindcss/index.css') + '" source(none);\n' +
        '@config "./tailwind.config.js";\n';
    // Retain the v3 defaults for controls without explicit color utilities.
    const defaults = `@layer base {
        *, ::before, ::after { border-color: theme('colors.gray.200'); }
        input::placeholder, textarea::placeholder { color: theme('colors.gray.400'); opacity: 1; }
    }`;
    // Bare numeric flex utilities in v4 ignore the legacy JS theme. Preserve the
    // site's configured grow and shrink factors on layouts such as Lucid's toolbar.
    const flex = Object.entries(config.theme.extend.flex).map(([name, value]) =>
        `.flex-${name} { flex: ${value}; }`
    ).join('');
    const compiler = await compile(css + defaults + prepare(source) + '@layer utilities {' + flex + '}', { base, onDependency() {} });
    const scanner = new Scanner({ sources: compiler.sources });
    const compiled = compiler.build([...scanner.scan(), ...config.safelist]);
    const result = optimize(compiled, { minify: true });
    return restoreCascade(result.code);
}

module.exports = { prepare, restoreCascade, generate };
if (require.main === module) {
    generate().then(css => {
        const dir = path.join(root, 'plugins_public/tailwind/css');
        fs.mkdirSync(dir, { recursive: true });
        fs.writeFileSync(path.join(dir, 'tailwind.min.css'), css);
    });
}
