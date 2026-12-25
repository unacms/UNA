import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import {
    isDragHandleCell,
    partitionMobileCardColumns,
    resolveGridStatusTone,
    splitRowActions,
} from './grid-status.ts';

describe('resolveGridStatusTone', () => {
    it('maps explicit status values across all semantic tones', () => {
        assert.equal(resolveGridStatusTone({ rawStatus: 'active' }), 'success');
        assert.equal(resolveGridStatusTone({ rawStatus: 'Published' }), 'success');
        assert.equal(resolveGridStatusTone({ rawStatus: 'pending' }), 'warning');
        assert.equal(resolveGridStatusTone({ rawStatus: 'draft' }), 'warning');
        assert.equal(resolveGridStatusTone({ rawStatus: 'suspended' }), 'danger');
        assert.equal(resolveGridStatusTone({ rawStatus: 'failed' }), 'danger');
        assert.equal(resolveGridStatusTone({ rawStatus: 'hidden' }), 'neutral');
    });

    it('detects status tones for status_admin / status text columns', () => {
        assert.equal(resolveGridStatusTone({ text: 'Active', column: 'status_admin', cellType: 'text' }), 'success');
        assert.equal(resolveGridStatusTone({ text: 'Pending', column: 'status', cellType: 'text' }), 'warning');
        assert.equal(resolveGridStatusTone({ text: 'Suspended', column: 'status', cellType: 'text' }), 'danger');
    });

    it('ignores non-status text columns', () => {
        assert.equal(resolveGridStatusTone({ text: 'Active', column: 'title', cellType: 'text' }), null);
        assert.equal(resolveGridStatusTone({ text: 'Pending review', column: 'author', cellType: 'text' }), null);
    });
});

describe('splitRowActions', () => {
    it('keeps up to 2 actions inline without overflow', () => {
        const res = splitRowActions([
            { name: 'edit', type: 'link' },
            { name: 'delete', type: 'callback' },
        ]);
        assert.equal(res.visible.length, 2);
        assert.equal(res.folded.length, 0);
    });

    it('keeps 2 direct actions + trailing menu trigger without double-wrapping', () => {
        const res = splitRowActions([
            { name: 'edit', type: 'link' },
            { name: 'delete', type: 'callback' },
            { name: 'settings', type: 'menu' },
        ]);
        assert.equal(res.visible.length, 3);
        assert.equal(res.folded.length, 0);
    });

    it('caps direct triggers at 2 and folds remaining actions into overflow', () => {
        const res = splitRowActions([
            { name: 'edit', type: 'link' },
            { name: 'delete', type: 'callback' },
            { name: 'audit', type: 'link' },
            { name: 'clear_reports', type: 'callback' },
        ]);
        assert.deepEqual(res.visible.map((a) => a.name), ['edit', 'delete']);
        assert.deepEqual(res.folded.map((a) => a.name), ['audit', 'clear_reports']);
    });
});

describe('partitionMobileCardColumns', () => {
    it('extracts checkbox, primary, status, actions, and meta columns cleanly', () => {
        const columns = [
            { name: 'checkbox', label: '' },
            { name: 'switcher', label: 'Active' },
            { name: 'title', label: 'Title' },
            { name: 'added', label: 'Added' },
            { name: 'author', label: 'Author' },
            { name: 'actions', label: ' ' },
        ];
        const parts = partitionMobileCardColumns(columns, {
            title: { type: 'link' },
            author: { type: 'profile' },
        });
        assert.equal(parts.checkboxCol?.name, 'checkbox');
        assert.equal(parts.primaryCol?.name, 'title');
        assert.equal(parts.statusCol?.name, 'switcher');
        assert.equal(parts.actionsCol?.name, 'actions');
        assert.deepEqual(parts.metaCols.map((c) => c.name), ['added', 'author']);
    });

    it('shows an order number in the card but not a drag handle', () => {
        const columns = [{ name: 'title' }, { name: 'order' }, { name: 'added' }];
        const metaNames = (order?: { type?: string }) =>
            partitionMobileCardColumns(columns, { title: { type: 'text' }, order }).metaCols.map((c) => c.name);

        assert.deepEqual(metaNames({ type: 'text' }), ['order', 'added']);
        assert.deepEqual(metaNames({ type: 'order' }), ['added']);
        assert.deepEqual(metaNames(undefined), ['added']);
    });
});

describe('isDragHandleCell', () => {
    it('tells a drag handle from an order number', () => {
        assert.equal(isDragHandleCell({ type: 'order' }), true);
        assert.equal(isDragHandleCell({ type: 'text' }), false);
        assert.equal(isDragHandleCell(undefined), false);
    });
});
