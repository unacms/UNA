import test from 'node:test';
import assert from 'node:assert/strict';
import {
    fileFieldOptions,
    fileFieldsFormValues,
    isFileFieldKey,
    isFileFieldVisible,
    setFileField,
    type FieldFile,
    type FileField,
} from './file-fields.ts';

const field = (name: string) => FIELDS.find((item) => item.name === name)!;
const FIELDS: FileField[] = [
    { name: 'type', type: 'select', value: 'version', values: [{ key: 'version', value: 'version' }, { key: 'update', value: 'update' }] },
    { name: 'version', type: 'text', value: '', show_if: { type: 'version' } },
    { name: 'version-from', type: 'select', value: '', values_from: 'version', show_if: { type: 'update' } },
    { name: 'version-to', type: 'select', value: '', values_from: 'version', show_if: { type: 'update' } },
    { name: 'package', type: 'main', value: '', show_if: { type: 'version' } },
];

const v1: FieldFile = { file_id: 1, fields: { type: 'version', version: '1.0', package: '1' } };
const v2: FieldFile = { file_id: 2, fields: { type: 'version', version: '1.1' } };
const update: FieldFile = { file_id: 12, fields: { type: 'update', 'version-from': '1.0', 'version-to': '1.1' } };

test('form values of every uploaded file', () => {
    assert.deepEqual(fileFieldsFormValues(FIELDS, [v1, update, { uploadId: 'x' }]), {
        'type-1': 'version', 'type-12': 'update',
        'version-1': '1.0', 'version-12': '',
        'version-from-1': '', 'version-from-12': '1.0',
        'version-to-1': '', 'version-to-12': '1.1',
        package: '1',
    });
    assert.deepEqual(fileFieldsFormValues(undefined, [v1]), {}, 'an older UNA sends no fields');
    assert.equal(fileFieldsFormValues(FIELDS, '').package, '0');
});

test('a new file is a version and not the main one', () => {
    const values = fileFieldsFormValues(FIELDS, [{ file_id: 5 }]);
    assert.equal(values['type-5'], 'version');
    assert.equal(values.package, '0');
});

test('fields follow the type', () => {
    assert.ok(isFileFieldVisible(FIELDS, v1, field('version')));
    assert.ok(!isFileFieldVisible(FIELDS, v1, field('version-to')));
    assert.ok(isFileFieldVisible(FIELDS, update, field('version-to')));
});

test('an update chooses from the versions of the other files', () => {
    const values = (file: FieldFile, files: FieldFile[]) => fileFieldOptions(FIELDS, files, file, field('version-from')).map((o) => o.value);
    assert.deepEqual(values(update, [v1, v2, update]), ['', '1.0', '1.1']);
    assert.deepEqual(values(update, [update]), ['', '1.0'], 'the stored value stays');
    assert.equal(fileFieldOptions(FIELDS, [v1, update], update, field('version-from'))[0]!.label, '----', 'the empty option is not blank');
});

test('one main file, and an update is never it', () => {
    let files = setFileField([v1, v2], v2, field('package'), '1');
    assert.equal(fileFieldsFormValues(FIELDS, files).package, '2');
    assert.equal(files[0]!.fields!.package, '');
    assert.equal(v1.fields!.package, '1', 'the previous state is not mutated');

    files = setFileField(files, files[1]!, field('type'), 'update');
    assert.equal(fileFieldsFormValues(FIELDS, files).package, '0');
});

test('keys of the fields', () => {
    for (const key of ['type-1', 'version-12', 'version-from-12', 'package']) assert.ok(isFileFieldKey(FIELDS, key), key);
    for (const key of ['title', 'type', 'version-from', 'package-1']) assert.ok(!isFileFieldKey(FIELDS, key), key);
    assert.ok(!isFileFieldKey(undefined, 'type-1'));
});
