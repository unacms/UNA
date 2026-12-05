import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resolveContentPageModalTitle } from './form-modal-title.ts';

test('preserves non-blank post title from getModalPostTitle', () => {
    assert.equal(
        resolveContentPageModalTitle("Alice's post", { name: 'View post', title: 'Meta title' }),
        "Alice's post"
    );
});

test('falls back to page name / cover_title / title when getModalPostTitle is blank (e.g. Edit profile)', () => {
    assert.equal(
        resolveContentPageModalTitle(' ', { name: 'Edit profile', title: 'Edit profile — Site' }),
        'Edit profile'
    );
    assert.equal(
        resolveContentPageModalTitle(' ', { name: '', cover_title: 'Edit group', title: 'Fallback' }),
        'Edit group'
    );
    assert.equal(
        resolveContentPageModalTitle('', { title: 'Account settings' }),
        'Account settings'
    );
});

test('decodes HTML entities via decode callback and keeps space fallback while loading', () => {
    assert.equal(
        resolveContentPageModalTitle(' ', { name: 'Edit &amp; save' }, (s) => s.replace('&amp;', '&')),
        'Edit & save'
    );
    assert.equal(resolveContentPageModalTitle(' ', 'loading'), ' ');
    assert.equal(resolveContentPageModalTitle('', 'loading'), ' ');
});
