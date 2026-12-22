import test from 'node:test';
import assert from 'node:assert/strict';
import { classifyAttachments } from './market-attachments.ts';

const titles = (items: { title: string }[]) => items.map((item) => item.title);

test('type and versions come from UNA, not from the name', () => {
    const { latest, older, updates } = classifyAttachments([
        { file_name: 'archive-0mb-02.zip', kind: 'version', version: '1.9', url: '/a' },
        { file_name: 'x_update_7.0_8.0.zip', kind: 'version', version: '1.10', url: '/b' },
        { file_name: 'patch.zip', kind: 'update', version: '1.9', version_to: '1.10', url: '/c' },
    ]);
    assert.equal(latest?.title, '1.10');
    assert.equal(latest?.downloadUrl, '/b');
    assert.deepEqual(titles(older), ['1.9']);
    assert.deepEqual(titles(updates), ['from 1.9 to 1.10']);
});

test('the main file is the latest one, whatever its version', () => {
    const { latest, older } = classifyAttachments([
        { file_name: 'a.zip', kind: 'version', version: '2.0-beta' },
        { file_name: 'b.zip', kind: 'version', version: '1.0', is_main: true },
    ]);
    assert.equal(latest?.title, '1.0');
    assert.deepEqual(titles(older), ['2.0-beta']);
});

test('a file without a version is listed under its name', () => {
    assert.equal(classifyAttachments([{ file_name: 'a.zip', kind: 'version', version: '' }]).latest?.title, 'a.zip');
    assert.deepEqual(titles(classifyAttachments([{ file_name: 'u.zip', kind: 'update', version: '', version_to: '' }]).updates), ['u.zip']);
});

test('an older UNA: versions are read from the names', () => {
    const { latest, older, updates } = classifyAttachments([
        { file_name: 'mod-v1.2.zip' }, { file_name: 'plain.zip' }, { file_name: 'mod_update_1.1_1.2.zip' },
    ]);
    assert.equal(latest?.title, '1.2');
    assert.deepEqual(titles(older), ['plain.zip']);
    assert.deepEqual(titles(updates), ['from 1.1 to 1.2']);
});

test('no files', () => {
    assert.deepEqual(classifyAttachments(undefined), { latest: null, older: [], updates: [] });
});
