import { test } from 'node:test';
import assert from 'node:assert/strict';
import { env } from './env.web.ts';

test('web Maps uses only the public browser key, even when an Android key exists', (t) => {
    const previous = process.env;
    t.after(() => { process.env = previous; });
    process.env = { ...previous, GOOGLE_MAPS_API_KEY: 'android-placeholder' };
    delete process.env.NEXT_PUBLIC_GOOGLE_MAPS_API_KEY;
    assert.equal(env('GOOGLE_MAPS_API_KEY'), undefined);
    process.env.NEXT_PUBLIC_GOOGLE_MAPS_API_KEY = 'browser-placeholder';
    assert.equal(env('GOOGLE_MAPS_API_KEY'), 'browser-placeholder');
});
