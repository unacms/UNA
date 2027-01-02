const test = require('node:test');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const { prepare, restoreCascade, generate } = require('./generate.cjs');

test('the shared source can still use v3 directives and important syntax', () => {
    const css = prepare(`@tailwind base;
        @layer components {
            .bx-row { @apply flex; }
            .sample { @apply bx-row text-opacity-100 focus:ring-opacity-100 p-2 !important; }
        }`);
    assert.match(css, /@utility bx-row\s*{/);
    assert.match(css, /\.bx-row\s*{/);
    assert.ok(css.includes('@apply bx-row! p-2!;'));
    assert.doesNotMatch(css, /@tailwind|opacity-100/);
    assert.throws(() => prepare('.sample { @apply bx-unknown; }'), /bx-unknown/);
});

test('keep repeated layers in order, leaving unrelated layers alone', () => {
    const css = restoreCascade('@layer properties{.p{}}@layer theme{.t{}}@layer components{.c{}}' +
        '@layer base{.b{}}@layer utilities{.u{}}@layer base{.d{}}');
    assert.equal(css, '@layer properties{.p{}}.t{}.b{}.d{}.c{}.u{}');
    assert.throws(() => restoreCascade('@layer theme{.t{}}'), /layer structure/);
});

test('compile the actual UNA source with Studio tokens, dark mode and dynamic utilities', async () => {
    const css = await generate();
    assert.ok(css.includes('tailwindcss v4.'));
    for (const expected of [
        '.rounded-lg{border-radius:var(--bx-radius-lg)',
        '.bg-blue-500{background-color:rgb(var(--bx-accent-500) / 1)',
        '.w-4\\/6{width:66.6667%',
        '.flex-initial{', '.flex-2{flex:2 2', '.bg-gray-50\\/80', '.bg-white\\/50', '.bg-yellow-500\\/50',
        '.focus\\:ring-blue-500\\/20:focus', '.focus\\:border-blue-500\\/70:focus',
        '.aspect-w-16', '.dark *)', '.bx-menu-label{', '--bx-radius-size:',
    ]) assert.ok(css.includes(expected), expected);
    assert.doesNotMatch(css, /@(apply|config|utility|tailwind)\b|@layer (theme|base|components|utilities)\{/);
});

test('the site bundle drops Studio-only conditions and keeps shared rules and named layers', t => {
    const cwd = fs.mkdtempSync(path.join(os.tmpdir(), 'una-site-css-'));
    t.after(() => fs.rmSync(cwd, { recursive: true, force: true }));
    const dir = path.join(cwd, 'plugins_public/tailwind');
    fs.mkdirSync(path.join(dir, 'css'), { recursive: true });
    const source = path.join(dir, 'css/tailwind.min.css');
    const input = '@supports (color:red){@media screen{.bx-std .a{color:red}}}' +
        '@container (width > 12rem){.bx-std .b{color:red}}' +
        '@supports (color:blue){.bx-std .c,.shared{color:blue}}' +
        '@layer theme{.bx-std .d{color:red}}:not(.bx-std) .e{color:green}';
    fs.writeFileSync(source, input);
    execFileSync(process.execPath, [require.resolve('../tailwind-site.js')], { cwd });
    assert.equal(fs.readFileSync(source, 'utf8'), input);
    assert.equal(fs.readFileSync(path.join(dir, 'tailwind.site.min.css'), 'utf8'),
        '@supports (color:blue){.bx-std .c,.shared{color:blue}}@layer theme{}:not(.bx-std) .e{color:green}');
});

test('fixed-width icons and loading placeholders retain a nonzero flex basis', () => {
    for (const file of [
        'studio/template/page_breadcrumb.html', 'template/block_async_profile_units.html',
        'modules/boonex/notifications/template/setting_title.html',
        'modules/boonex/timeline/template/block_async_outline.html',
    ]) {
        const markup = fs.readFileSync(path.resolve(__dirname, '../..', file), 'utf8');
        assert.doesNotMatch(markup, /\bflex-0\b/, file);
        assert.match(markup, /\bflex-initial\b/, file);
    }
});

test('the maximum stylesheet keeps the v3 palette, dark logo variants and focused uploads', () => {
    const css = fs.readFileSync(path.resolve(__dirname, '../tailwind.max.css'), 'utf8');
    assert.ok(css.includes('tailwindcss v3.'));
    for (const selector of [
        '.dark\\:lg\\:block', '.dark\\:lg\\:hidden',
        '.focus\\:ring-blue-500\\/20:focus', '.focus\\:border-blue-500\\/70:focus',
    ]) assert.ok(css.includes(selector), selector);
    assert.ok(!css.includes('--tw-prose-body:oklch('));
});
