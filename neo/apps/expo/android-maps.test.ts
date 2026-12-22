/// <reference types="node" />
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import { getConfig } from '@expo/config';

test('Expo publishes Android Maps availability without exposing the build key', () => {
    const loader = createRequire(import.meta.url);
    const configPath = loader.resolve('./app.config.js');
    const previous = process.env.GOOGLE_MAPS_API_KEY;
    try {
        for (const key of ['test-maps-placeholder', undefined, '', '   ']) {
            if (key === undefined) delete process.env.GOOGLE_MAPS_API_KEY;
            else process.env.GOOGLE_MAPS_API_KEY = key;
            // Each native build evaluates app.config.js in a fresh process.
            delete loader.cache[configPath];
            const { exp } = getConfig(import.meta.dirname, { isPublicConfig: true, skipPlugins: true });
            assert.equal(exp.extra?.hasAndroidMapsKey, Boolean(key?.trim()));
            assert.equal(exp.android?.config, undefined);
            assert.ok(!JSON.stringify(exp).includes('test-maps-placeholder'));
        }
    } finally {
        delete loader.cache[configPath];
        if (previous === undefined) delete process.env.GOOGLE_MAPS_API_KEY;
        else process.env.GOOGLE_MAPS_API_KEY = previous;
    }
});
