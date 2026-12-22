/// <reference types="node" />
import assert from 'node:assert/strict';
import { createRequire, registerHooks } from 'node:module';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { getConfig } from '@expo/config';

test('Expo publishes Maps availability after applying the fork config, without exposing the key', () => {
    const loader = createRequire(import.meta.url);
    const configPath = loader.resolve('../app.config.js');
    const previous = process.env.GOOGLE_MAPS_API_KEY;
    const placeholder = 'test-maps-placeholder';
    let forkKey: string | undefined;
    // Resolve only the optional fork file. A local fork may supply its own key.
    const fixture = new URL('./mock-fork-config.json', import.meta.url);
    const hooks = registerHooks({
        resolve(specifier, context, next) {
            if (specifier !== 'app/customization/config/app.config.js') return next(specifier, context);
            return { url: fixture.href, format: 'json', shortCircuit: true };
        },
        load(url, context, next) {
            if (url !== fixture.href) return next(url, context);
            const config = forkKey === undefined ? {} : { android: { config: { googleMaps: { apiKey: forkKey } } } };
            return { source: JSON.stringify(config), format: 'json', shortCircuit: true };
        },
    });
    try {
        for (const [key, override, expected] of [
            [placeholder, undefined, true],
            [undefined, undefined, false],
            ['', undefined, false],
            ['  ', undefined, false],
            [undefined, placeholder, true],
            [placeholder, '', false],
        ] satisfies [string | undefined, string | undefined, boolean][]) {
            if (key === undefined) delete process.env.GOOGLE_MAPS_API_KEY;
            else process.env.GOOGLE_MAPS_API_KEY = key;
            forkKey = override;
            delete loader.cache[configPath];
            delete loader.cache[fileURLToPath(fixture)];
            const { exp } = getConfig(import.meta.dirname + '/..', { isPublicConfig: true, skipPlugins: true });
            assert.equal(exp.extra?.hasAndroidMapsKey, expected);
            assert.equal(exp.android?.config, undefined);
            assert.ok(!JSON.stringify(exp).includes(placeholder));
        }
    } finally {
        hooks.deregister();
        delete loader.cache[configPath];
        delete loader.cache[fileURLToPath(fixture)];
        if (previous === undefined) delete process.env.GOOGLE_MAPS_API_KEY;
        else process.env.GOOGLE_MAPS_API_KEY = previous;
    }
});
