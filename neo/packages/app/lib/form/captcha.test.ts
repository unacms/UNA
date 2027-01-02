import { test } from 'node:test';
import assert from 'node:assert/strict';
import { captchaConfig, captchaDocument } from './captcha.ts';

test('accept only known widgets and safe public keys', () => {
    for (const provider of ['unrecognized', 'https://example.invalid', 'constructor', null]) {
        assert.equal(captchaConfig(provider, 'public-key'), null);
        assert.equal(captchaDocument(provider, 'public-key'), null);
    }
    for (const key of [undefined, [], '', 'bad key', '</script>', "a'b"]) {
        assert.equal(captchaDocument('recaptcha', key), null);
    }
});

test('web and native share the configured public provider and challenge mode', () => {
    for (const [provider, host, api, invisible] of [
        ['recaptcha', 'www.google.com', 'grecaptcha', false],
        ['recaptcha-invisible', 'www.google.com', 'grecaptcha', true],
        ['hcaptcha', 'js.hcaptcha.com', 'hcaptcha', false],
    ]) {
        const config = captchaConfig(provider, 'site_key-01');
        assert.ok(config);
        assert.equal(new URL(config.script).host, host);
        assert.equal(config.api, api);
        assert.equal(config.invisible, invisible);
        const html = captchaDocument(provider, config.sitekey);
        assert.ok(html);
        assert.ok(html.includes(config.script));
        assert.ok(html.includes(config.sitekey));
        assert.ok(html.includes(invisible ? "size: 'invisible'" : "size: 'compact'"));
    }
});
