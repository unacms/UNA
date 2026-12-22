import { test } from 'node:test';
import assert from 'node:assert/strict';
import { runInNewContext } from 'node:vm';
import { themePrepaint } from './theme-prepaint.ts';

function paint(raw: string | null | Error, fallback: unknown = 'auto') {
    const attrs: Record<string, string> = {};
    let key;
    runInNewContext(themePrepaint(fallback), {
        localStorage: { getItem(name: string) {
            key = name;
            if (raw instanceof Error) throw raw;
            return raw;
        } },
        document: { documentElement: { setAttribute(name: string, value: string) { attrs[name] = value; } } },
    });
    assert.equal(key, 'neo:v1:layout-settings');
    return attrs;
}

test('saved light and dark preferences override the configured theme on both selectors', () => {
    for (const theme of ['dark', 'light']) {
        assert.deepEqual(paint(JSON.stringify({ theme }), theme === 'dark' ? 'light' : 'dark'), { theme, 'data-theme': theme });
    }
});

test('System leaves both selectors unset even with a fixed default', () => {
    assert.deepEqual(paint('{"theme":"auto"}', 'dark'), {});
    assert.deepEqual(paint(null), {});
});

test('absent, blocked and malformed storage respect the site default', () => {
    for (const raw of [null, 'null', '{', new Error('blocked')]) {
        assert.deepEqual(paint(raw, 'dark'), { theme: 'dark', 'data-theme': 'dark' });
    }
});

test('unrecognized themes cannot supply script or DOM values', () => {
    const invalid = '</script><script>';
    assert.ok(!themePrepaint(invalid).includes(invalid));
    assert.deepEqual(paint(JSON.stringify({ theme: invalid }), invalid), {});
});
