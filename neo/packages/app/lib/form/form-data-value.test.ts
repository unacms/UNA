import { test } from 'node:test';
import assert from 'node:assert/strict';
import { formDataValue } from './form-data-value.ts';

test('a list, an empty value and a plain object become the strings a browser sends', () => {
    assert.equal(formDataValue(['1', '2']), '1,2');
    assert.equal(formDataValue([]), '');
    assert.equal(formDataValue(null), 'null');
    assert.equal(formDataValue(undefined), 'undefined');
    assert.equal(formDataValue(1), '1');
    assert.equal(formDataValue('text'), 'text');
    assert.equal(formDataValue({ lat: false }), '[object Object]');
});

test('a file is passed as it is', () => {
    const blob = new Blob(['a']);
    const local = { uri: 'file:///photo.jpg', name: 'photo.jpg', type: 'image/jpeg' };
    const expoFile = { bytes: async () => new Uint8Array() };
    for (const file of [blob, local, expoFile]) assert.equal(formDataValue(file), file);
});
