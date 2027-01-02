import test from 'node:test';
import assert from 'node:assert/strict';
import { acceptPagePart, deferredView, documentRequest, insertDeferredBlocks, profileDocument, sameProfileConductor } from './deferred-blocks.ts';

test('restore cell positions without reordering adjacent blocks by numeric id', () => {
    const common = { center: [{ id: 5 }, { id: 2 }], sidebar: [], other: [{ id: 42 }] };
    const measured = { center: [{ id: 9 }, { id: 7 }, { id: 3 }, { id: 1 }], sidebar: [{ id: '8' }] };
    const merged = insertDeferredBlocks(common, measured, {
        center: { 9: 0, 7: 1, 3: 1, 1: 2 }, sidebar: { 8: 0 },
    });
    assert.deepEqual(merged.center?.map(b => b.id), [9, 5, 7, 3, 2, 1]);
    assert.deepEqual(merged.sidebar, [{ id: '8' }]);
    assert.equal(merged.other, common.other);
    assert.deepEqual(common.center, [{ id: 5 }, { id: 2 }]);
});

test('ignore missing blocks and additions outside this document', () => {
    const common = { main: [{ id: 1 }] };
    const slots = { main: { 2: 0 } };
    assert.deepEqual(insertDeferredBlocks(common, {}, slots), common);
    assert.deepEqual(insertDeferredBlocks(common, { main: [{ id: 3 }], extra: [{ id: 4 }] }, slots), common);
});

test('same page parameters in both requests and no transport fields in page data', () => {
    const query = { q: 'a+b &neo_screen=desktop#', filter: ['1', '2'] };
    const request = documentRequest('page/posts', {
        ...query, blocks: 'system:wide', _rsc: 'x', cookieString: 'ignored', path: 'ignored', neo_full: '1',
    });
    const params = new URL(request + '&neo_screen=phone', 'https://example.test').searchParams;
    assert.deepEqual(params.getAll('neo_screen'), ['phone']);
    assert.deepEqual(params.getAll('params[]'), ['page/posts', 'system:wide', JSON.stringify(query)]);
    assert.equal(documentRequest('home', {}), '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=home');
});

test('profile conductor adopts and removes measured blocks without resetting the local cover', () => {
    const phone = { deferred_blocks: {}, elements: {}, cover_block: { count: 2 }, timestamp: 1 };
    const desktop = { ...phone, elements: { sidebar: [{ id: 8 }] } };
    const refreshed = { ...phone, cover_block: { count: 3 }, timestamp: 2 };
    const shown = profileDocument(refreshed, desktop);
    assert.equal(shown.cover_block, refreshed.cover_block);
    assert.equal(shown.timestamp, refreshed.timestamp);
    assert.equal(shown.elements, desktop.elements);
    assert.equal(sameProfileConductor({ data: refreshed }, { data: shown }), false);
    assert.equal(sameProfileConductor({ data: shown }, { data: { ...shown } }), true);
    assert.equal(profileDocument(shown, phone).elements, phone.elements);
    assert.equal(profileDocument(refreshed, { ...desktop, deferred_blocks: {} }), refreshed);
    assert.equal(profileDocument({ ...refreshed, deferred_blocks: undefined }, desktop).elements, phone.elements);
});

test('a Wiki reload keeps the latest displayed document whichever response finishes first', () => {
    const document = { title: 'original' };
    const page = { title: 'original with sidebar' };
    const response = { document, page, key: 'wide' };
    for (const first of [null, response]) {
        const shown = deferredView(document, first, 'wide');
        assert.equal(shown.page, first ? page : document);
        const local = acceptPagePart(first, { document, page: shown.page, owned: true });
        assert.equal(acceptPagePart(local, response), local);
        assert.equal(deferredView(document, local, 'narrow').page, shown.page);
        assert.equal(deferredView(document, local, 'narrow').request, false);
        const next = { ...document };
        assert.equal(deferredView(next, local, 'wide').page, next);
        assert.equal(deferredView(next, local, 'wide').request, true);
    }
});
