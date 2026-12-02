import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { base64Url, handoffCodeFromUrl, handoffReturnUrl, handoffStartUrl } from './url.ts';

const CODE = 'a'.repeat(32) + '0123456789abcdef'.repeat(2);

test('the return address is the origin\'s /auth/complete', () => {
    assert.equal(handoffReturnUrl('https://neo.example'), 'https://neo.example/auth/complete');
    assert.equal(handoffReturnUrl('https://neo.example/'), 'https://neo.example/auth/complete');
    assert.equal(handoffReturnUrl('neo://app'), 'neo://app/auth/complete');
});

test('the start address gets the return address and the challenge, with or without a query', () => {
    assert.equal(
        handoffStartUrl('https://una.example/m/facebook_connect/app_start', 'neo://app/auth/complete', 'abc_-'),
        'https://una.example/m/facebook_connect/app_start?return=neo%3A%2F%2Fapp%2Fauth%2Fcomplete&challenge=abc_-',
    );
    assert.equal(
        handoffStartUrl('https://una.example/modules/?r=facebook_connect/app_start', 'https://neo.example/auth/complete', 'x'),
        'https://una.example/modules/?r=facebook_connect/app_start&return=https%3A%2F%2Fneo.example%2Fauth%2Fcomplete&challenge=x',
    );
});

test('the code is read only from the return address', () => {
    const ret = 'neo://app/auth/complete';
    assert.equal(handoffCodeFromUrl(`${ret}?code=${CODE}`, ret), CODE);
    assert.equal(handoffCodeFromUrl(`${ret}?code=${CODE}#_=_`, ret), CODE, 'Facebook adds #_=_');
    assert.equal(handoffCodeFromUrl(`neo://app/other?code=${CODE}`, ret), null);
    assert.equal(handoffCodeFromUrl(`${ret}?code=short`, ret), null);
    assert.equal(handoffCodeFromUrl(`${ret}?xcode=${CODE}`, ret), null);
});

test('base64url matches Node\'s, and the RFC 7636 S256 example', () => {
    for (const len of [0, 1, 2, 3, 31, 32, 33, 48]) {
        const bytes = new Uint8Array(len).map((_, i) => (i * 37 + 11) & 255);
        assert.equal(base64Url(bytes), Buffer.from(bytes).toString('base64url'));
    }
    const digest = createHash('sha256').update('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk').digest();
    assert.equal(base64Url(new Uint8Array(digest)), 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM');
});
