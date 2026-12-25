import { test } from 'node:test';
import assert from 'node:assert/strict';
import { drawnFields } from './form-field-list.ts';

const field = (key: string | null, type: string) => ({ key, props: { type } });

test('a top-level reset, which has no field, is left out and the form is still drawn', () => {
    const title = field('title', 'text');
    const submit = field('do_submit', 'submit');
    assert.deepEqual(drawnFields([title, null, submit, undefined]), [title, submit]);
    assert.deepEqual(drawnFields([null]), []);
});

test('an unnamed field is left out, except the end of a block', () => {
    const end = field(null, 'block_end');
    assert.deepEqual(drawnFields([field(null, 'text'), field('', 'text'), end]), [end]);
});
