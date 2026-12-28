const test = require('node:test');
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
        '.aspect-w-16', '.dark *)', '.bx-menu-label{', '--bx-radius-size:',
    ]) assert.ok(css.includes(expected), expected);
    assert.doesNotMatch(css, /@(apply|config|utility|tailwind)\b|@layer (theme|base|components|utilities)\{/);
});
