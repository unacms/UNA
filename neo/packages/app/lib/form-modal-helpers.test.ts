import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    extractRedirectRequestUrl,
    getFormModalErrorMessage,
    hasRenderableModalBlocks,
    hasTimelineFeedForm,
    normalizePageRequestUrl,
    resolveFormModalPage,
} from './form-modal-helpers.ts';

test('normalizePageRequestUrl rewrites page.php?i= links to page/<uri>', () => {
    assert.equal(normalizePageRequestUrl('page.php?i=timeline-view'), 'page/timeline-view');
    assert.equal(
        normalizePageRequestUrl('/page.php?i=timeline-view&profile_id=42'),
        'page/timeline-view?profile_id=42',
    );
    assert.equal(
        normalizePageRequestUrl('https://api.unacms.com/page.php?i=create-post'),
        'page/create-post',
    );
    assert.equal(normalizePageRequestUrl('timeline-view'), 'timeline-view');
    assert.equal(normalizePageRequestUrl(''), '');
});

test('extractRedirectRequestUrl strips origin and normalizes redirects', () => {
    assert.equal(extractRedirectRequestUrl('https://api.unacms.com/pulse'), 'pulse');
    assert.equal(extractRedirectRequestUrl('/page.php?i=timeline-view'), 'page/timeline-view');
    assert.equal(extractRedirectRequestUrl(''), null);
    assert.equal(extractRedirectRequestUrl(null), null);
});

test('hasTimelineFeedForm is true only when bx_timeline actually renders the feed form', () => {
    assert.equal(
        hasTimelineFeedForm({
            module: 'bx_timeline',
            elements: {
                cell_1: [{ content: [{ type: 'form', name: 'feed' }] }],
            },
        }),
        true,
    );
    assert.equal(
        hasTimelineFeedForm({
            module: 'bx_timeline',
            elements: {
                cell_1: [{ content: [{ type: 'msg', data: 'Not allowed' }] }],
            },
        }),
        false,
    );
    assert.equal(
        hasTimelineFeedForm({
            module: 'bx_timeline',
            elements: {},
        }),
        false,
    );
    assert.equal(
        hasTimelineFeedForm({
            module: 'bx_posts',
            elements: {
                cell_1: [{ content: [{ type: 'form', name: 'feed' }] }],
            },
        }),
        false,
    );
});

test('hasRenderableModalBlocks detects non-empty block content', () => {
    assert.equal(hasRenderableModalBlocks(null), false);
    assert.equal(hasRenderableModalBlocks({ elements: {} }), false);
    assert.equal(hasRenderableModalBlocks({ elements: { cell_1: [{ content: [] }] } }), false);
    assert.equal(
        hasRenderableModalBlocks({ elements: { cell_1: [{ content: [{ type: 'form' }] }] } }),
        true,
    );
});

test('getFormModalErrorMessage extracts trimmed error strings', () => {
    assert.equal(getFormModalErrorMessage({ error: '  Page not found  ' }), 'Page not found');
    assert.equal(getFormModalErrorMessage({ error: '' }), null);
    assert.equal(getFormModalErrorMessage({ error: true }), null);
});

test('resolveFormModalPage follows redirect responses up to maxHops without looping', async () => {
    const calls: string[] = [];
    const { response, resolvedUrl } = await resolveFormModalPage(
        'page.php?i=timeline-view',
        async (url) => {
            calls.push(url);
            if (url === 'page/timeline-view') {
                return { data: { redirect: 'https://api.unacms.com/pulse' } };
            }
            return {
                data: {
                    module: 'bx_timeline',
                    elements: { cell_1: [{ content: [{ type: 'form', name: 'feed' }] }] },
                },
            };
        },
    );

    assert.deepEqual(calls, ['page/timeline-view', 'pulse']);
    assert.equal(resolvedUrl, 'pulse');
    assert.equal(hasTimelineFeedForm(response.data), true);
});

test('resolveFormModalPage stops on self-redirect loop', async () => {
    const calls: string[] = [];
    await resolveFormModalPage('pulse', async (url) => {
        calls.push(url);
        return { data: { redirect: 'https://api.unacms.com/pulse' } };
    });
    assert.deepEqual(calls, ['pulse']);
});
