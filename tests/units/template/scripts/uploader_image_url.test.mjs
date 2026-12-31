// Run with node --test tests/units/template/scripts/uploader_image_url.test.mjs
import assert from 'node:assert/strict';
import { File } from 'node:buffer';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const code = readFileSync(new URL('../../../../inc/js/classes/BxDolUploader.js', import.meta.url), 'utf8');
const source = 'https://images.example.invalid/album?private-token=example';

function importer(fetch) {
    const context = { URL, File, fetch, createImageBitmap: async () => ({close() {}}) };
    vm.runInNewContext(code, context);
    return (value = source) => context.bxReadImageLink(value, new Map([['image/png', 'png']]), 4, new AbortController().signal);
}

test('only credential-free HTTPS links can reach fetch', async () => {
    let calls = 0;
    const read = importer(() => calls++);
    for (const value of ['data:image/png,foo', 'file:///abc', '/relative', 'http://example.invalid', 'https://user@example.invalid'])
        await assert.rejects(read(value));
    assert.equal(calls, 0);
});

test('uploads a file without the URL or credentials', async () => {
    const read = importer((url, options) => {
        assert.equal(url.href, source);
        assert.equal(options.credentials, 'omit');
        assert.equal(options.mode, 'cors');
        assert.equal(options.redirect, 'error');
        assert.equal(options.referrerPolicy, 'no-referrer');
        return new Response('1234', {headers: {'content-type': 'image/png; charset=binary'}});
    });
    const file = await read();
    assert.equal(file.name, 'image.png');
    assert.equal(file.type, 'image/png');
    assert.equal(await file.text(), '1234');
});

test('rejects failed requests, unaccepted types and oversized bodies even without a length header', async () => {
    for (const response of [
        new Response('x', {status: 404, headers: {'content-type': 'image/png'}}),
        new Response('x', {headers: {'content-type': 'image/jpeg'}}),
        new Response('x', {headers: {'content-type': 'image/png', 'content-length': '5'}}),
        new Response('12345', {headers: {'content-type': 'image/png'}}),
    ])
        await assert.rejects(importer(() => response)());
});

test('uses the lower byte limit and leaves FilePond validation errors to the uploader', async () => {
    const input = {value: source};
    const status = {};
    const button = {};
    const panel = {
        dataset: {size: 'size', failure: 'failed', loading: 'loading'},
        isConnected: true, open: true,
        querySelector: name => name === 'input' ? input : name === 'button' ? button : status
    };
    let added = 0;
    const pond = {maxFileSize: 3, addFile: async () => { added++; throw new Error('Validation failed'); }};
    const context = {
        File, URL, AbortController, ReadableStream, document: {getElementById: () => panel},
        fetch: async () => new Response('1234', {headers: {'content-type': 'image/png'}}),
        createImageBitmap: async () => ({close() {}})
    };
    context.window = context;
    vm.runInNewContext(code, context);
    for (const [storage, picker] of [[4, 3], [3, 4], [4, 4]]) {
        pond.maxFileSize = picker;
        context.bxInitImageLink('panel', pond, {maxFilesize: storage / 1024 / 1024, acceptedFiles: '.png'});
        await button.onclick();
        const transferred = storage === 4 && picker === 4;
        assert.equal(added, transferred ? 1 : 0);
        assert.equal(status.textContent, transferred ? '' : 'size');
        assert.equal(button.disabled, false);
    }
});
