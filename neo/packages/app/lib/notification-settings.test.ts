import assert from 'node:assert/strict';
import { test } from 'node:test';
import { notificationSettings } from './notification-settings.ts';

const row = { title: { value: 'New comments' }, switcher: { data: 0 } };

test('RC5 keeps group headings and separate member row IDs per delivery without checkboxes', () => {
    assert.deepEqual(notificationSettings([
        { delivery: 'site', items: ['Activity', { ...row, id: 17 }] },
        { delivery: 'email', items: [{ ...row, id: '22', switcher: { data: '1' } }] },
    ]), [
        { title: 'site', items: [
            { type: 'header', title: 'Activity' },
            { type: 'item', title: 'New comments', id: 17, value: 0 },
        ] },
        { title: 'email', items: [{ type: 'item', title: 'New comments', id: 22, value: 1 }] },
    ]);
});

test('uses the row ID first and accepts older checkbox-only rows', () => {
    const checkbox = { data: '19' };
    const [delivery] = notificationSettings([{ delivery: 'push', items: [
        { ...row, id: 18, checkbox }, { ...row, checkbox },
    ] }]);
    assert.ok(delivery);
    assert.deepEqual(delivery.items.map(item => item.type === 'item' && item.id), [18, 19]);
});

test('does not invent IDs or switch values when the server omits a field', () => {
    assert.deepEqual(notificationSettings([{ delivery: 'site', items: [
        row, { ...row, id: 0 }, { ...row, id: 'invalid' }, { ...row, id: 8, switcher: undefined },
    ] }]), [{ title: 'site', items: [] }]);
    assert.deepEqual(notificationSettings([]), []);
});
