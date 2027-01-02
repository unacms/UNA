import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resolveHeaderTitleOverride, guestSectionCover, profileCoverOffset, savedProfileCoverPosition, pageCoverArtHints, guestHeaderTitleClass, isPageCoverShown, isPageCoverHiddenOn, isPageTitleShown, isPageTitleHiddenOn, isPageTitleOn, resolvePageTitleMode, blockRepeatingPageTitle } from './page-cover.ts';

test('disabled or missing', () => {
    assert.equal(isPageCoverShown(0, false), false);
    assert.equal(isPageCoverShown(0, true), false);
    assert.equal(isPageCoverShown(undefined, true), false);
    assert.equal(isPageCoverShown('', false), false);
});

test('enabled for all', () => {
    assert.equal(isPageCoverShown(1, false), true);
    assert.equal(isPageCoverShown('1', true), true);
});

test('visitors only', () => {
    assert.equal(isPageCoverShown(2, false), true);
    assert.equal(isPageCoverShown(2, true), false);
});

test('members only', () => {
    assert.equal(isPageCoverShown(3, false), false);
    assert.equal(isPageCoverShown(3, true), true);
});

test('set in code as a boolean', () => {
    assert.equal(isPageCoverShown(true, false), true);
    assert.equal(isPageCoverShown(false, true), false);
});

test('hidden on a screen size', () => {
    assert.equal(isPageCoverHiddenOn(['phone'], 'phone', false), true);
    assert.equal(isPageCoverHiddenOn(['phone'], 'desktop', false), false);
    assert.equal(isPageCoverHiddenOn([], 'phone', false), false);
    assert.equal(isPageCoverHiddenOn(undefined, 'phone', true), false, 'an older UNA sends nothing');
});

test('the apps are the mobile app too', () => {
    assert.equal(isPageCoverHiddenOn(['mobile-app'], 'phone', true), true);
    assert.equal(isPageCoverHiddenOn(['mobile-app'], 'phone', false), false, 'not on the web');
    assert.equal(isPageCoverHiddenOn(['tablet'], 'tablet', true), true);
});

test('the title has settings of its own', () => {
    assert.equal(isPageTitleShown({ cover: 0, title_show: 1 }, false), true, 'title without the cover');
    assert.equal(isPageTitleShown({ cover: 1, title_show: 0 }, true), false, 'cover without the title');
    assert.equal(isPageTitleShown({ cover: 1, title_show: 3 }, false), false, 'members only');
    assert.equal(isPageTitleShown({ cover: 1, title_show: 2 }, false), true, 'guests only');
    assert.equal(isPageTitleHiddenOn({ cover_hidden_on: ['phone'], title_hidden_on: ['desktop'] }, 'phone', false), false);
    assert.equal(isPageTitleHiddenOn({ cover_hidden_on: [], title_hidden_on: ['desktop'] }, 'desktop', false), true);
    assert.equal(isPageTitleHiddenOn({ title_hidden_on: ['mobile-app'] }, 'tablet', true), true, 'the apps');
});

test('an older UNA: the title follows the cover', () => {
    assert.equal(isPageTitleShown({ cover: 2 }, false), true);
    assert.equal(isPageTitleShown({ cover: 2 }, true), false);
    assert.equal(isPageTitleShown(null, true), false);
    assert.equal(isPageTitleHiddenOn({ cover_hidden_on: ['tablet'] }, 'tablet', false), true);
    assert.equal(isPageTitleOn({ cover: 1, cover_hidden_on: ['desktop'] }, true, 'desktop', false), false);
    assert.equal(isPageTitleOn({ cover: 1, title_show: 1, title_hidden_on: [] , cover_hidden_on: ['desktop'] }, true, 'desktop', false), true);
});

test('resolvePageTitleMode keeps semantic sr-only h1 when cover/title is off without own heading', () => {
    assert.equal(resolvePageTitleMode({ name: 'Contact', cover: 0 }, false, false), 'sr-only');
    assert.equal(resolvePageTitleMode({ name: 'Contact', cover: 1 }, false, false), 'visible');
    assert.equal(resolvePageTitleMode({ name: 'Sign up', cover: 0 }, false, true), 'none');
    assert.equal(resolvePageTitleMode({ name: 'Missing', cover: 1, page_status: 404 }, false, false), 'none');
    assert.equal(resolvePageTitleMode({ name: '', cover: 1 }, false, false), 'none');
});


test('the initial guest header respects both web tiers and legacy cover settings', () => {
    assert.equal(guestHeaderTitleClass({ title_show: 1 }), 'lg:hidden');
    assert.equal(guestHeaderTitleClass({ title_show: 1, title_hidden_on: ['tablet'] }), 'sm:hidden');
    assert.equal(guestHeaderTitleClass({ cover: 1, cover_hidden_on: ['phone'] }), 'hidden sm:flex lg:hidden');
    assert.equal(guestHeaderTitleClass({ title_show: 1, title_hidden_on: ['phone', 'tablet'] }), null);
    assert.equal(guestHeaderTitleClass({ title_show: 0, cover: 1 }), null);
    assert.equal(guestHeaderTitleClass({ title_show: 1 }, false), null);
    assert.equal(guestHeaderTitleClass(null, true), 'lg:hidden');
});

test('a guest Home cover owns the initial heading unless explicitly overridden', () => {
    const home = { cover: 2 };
    assert.equal(guestHeaderTitleClass(home, null, {}), null);
    assert.equal(guestHeaderTitleClass(home, null, null), 'lg:hidden');
    assert.equal(guestHeaderTitleClass(home, true, {}), 'lg:hidden');
});

test('page cover art follows the supplied desktop breakpoint and colour scheme', () => {
    assert.deepEqual(pageCoverArtHints('day', 'night', 960), [
        { src: 'day', media: '(min-width: 960px) and (prefers-color-scheme: light)' },
        { src: 'night', media: '(min-width: 960px) and (prefers-color-scheme: dark)' },
    ]);
});

test('a shared or missing cover never needs duplicate requests', () => {
    for (const [light, dark] of [['art', 'art'], ['art', ''], ['', 'art']]) {
        assert.deepEqual(pageCoverArtHints(light, dark, 1200), [{ src: 'art', media: '(min-width: 1200px)' }]);
    }
    assert.deepEqual(pageCoverArtHints(undefined, undefined, 960), []);
});

test('profile cover repositioning uses the saved vertical percentage and keeps the image centred horizontally', () => {
    assert.equal(savedProfileCoverPosition('{"x":10,"y":"75.25"}'), '50% 75.25%');
    assert.equal(savedProfileCoverPosition('{"y":"0"}'), '50% 0%');
    assert.equal(savedProfileCoverPosition('{"y":100}'), '50% 100%');
});

test('explicit profile focus reaches web and native, without opting legacy covers into new crops', () => {
    const saved = '{"focus":true,"x":0,"y":"72.5"}';
    assert.deepEqual(profileCoverOffset(saved), { left: '0%', top: '72.5%' });
    assert.deepEqual(profileCoverOffset(saved, true), profileCoverOffset(saved));
    assert.equal(savedProfileCoverPosition(saved), '0% 72.5%');
    assert.deepEqual(profileCoverOffset('{"focus":true,"x":100,"y":0}'), { left: '100%', top: '0%' });
    assert.equal(profileCoverOffset('{"x":0,"y":90}'), undefined);
    assert.equal(savedProfileCoverPosition('{"focus":true,"x":"bad","y":90}'), '50% 90%');
    assert.equal(profileCoverOffset('{"focus":true,"x":50,"y":101}'), undefined);
});

test('missing or malformed profile cover positions leave the default crop alone', () => {
    for (const value of [undefined, null, '', '{', 'null', '{}', '{"y":""}', '{"y":false}', '{"y":"75% top"}', '{"y":[25]}']) {
        assert.equal(savedProfileCoverPosition(value), undefined);
    }
});

test('a guest section uses only the selected tab’s welcome cover', () => {
    const cover = { title: 'Welcome', actions: [{ link: '/login' }] };
    const page = { cover_home: cover, cover: 2 };
    assert.equal(guestSectionCover(page, null), cover);
    assert.equal(guestSectionCover({ cover_home: cover }, null), cover);
    assert.equal(guestSectionCover({ cover: 1 }, null), undefined);
    assert.equal(guestSectionCover({ ...page, cover: 0 }, null), undefined);
    assert.equal(guestSectionCover({ ...page, cover: 3 }, null), undefined);
    assert.equal(guestSectionCover({ ...page, page_status: 403 }, null), undefined);
    assert.equal(guestSectionCover({ ...page, user: { id: 1 } }, null), undefined);
    assert.equal(guestSectionCover(page, { id: 1 }), undefined);
});

test('header preference, own heading and custom title take precedence in that order', () => {
    assert.equal(resolveHeaderTitleOverride(true, true, null), true);
    assert.equal(resolveHeaderTitleOverride(false, false, 'Section'), false);
    assert.equal(resolveHeaderTitleOverride(undefined, true, 'Section'), false);
    assert.equal(resolveHeaderTitleOverride(null, false, 'Section'), true);
    assert.equal(resolveHeaderTitleOverride(undefined, false, ''), undefined);
    assert.equal(resolveHeaderTitleOverride(null, false, null), null);
});

test('blockRepeatingPageTitle finds the first block that says the page title again', () => {
    const page = (blocks: unknown[], title = 'Create Group') => ({ cover_title: title, elements: { cell_top: [], cell_center: blocks } });
    const form = { id: 12, title: 'Create group', content: [{ type: 'form' }] };
    assert.equal(blockRepeatingPageTitle(page([form])), '12');
    assert.equal(blockRepeatingPageTitle({ name: 'Create Group', elements: { cell_1: [form] } }), '12');
    assert.equal(blockRepeatingPageTitle(page([form], 'Groups')), undefined);
    assert.equal(blockRepeatingPageTitle(page([{ id: 1, title: 'Other', content: [1] }, form])), undefined, 'not right under the title');
});

test('blockRepeatingPageTitle skips blocks desktop does not show', () => {
    const form = { id: 12, title: 'Create Group', content: [{ type: 'form' }] };
    const elements = { cell_1: [{ id: 1, title: 'A' }, { id: 4, title: 'D', content: [] }, { id: 2, title: 'B', content: [1], hidden: true }, { id: 3, title: 'C', content: [1], hidden_on: ['desktop'] }, form] };
    assert.equal(blockRepeatingPageTitle({ name: 'Create Group', elements }), '12');
});

test('blockRepeatingPageTitle compares titles as shown', () => {
    const plain = (title: string) => title.replace(/&amp;/g, '&');
    const elements = { cell_1: [{ id: 5, title: 'Q&A', content: [1] }] };
    assert.equal(blockRepeatingPageTitle({ name: 'Q&amp;A', elements }, plain), '5');
    assert.equal(blockRepeatingPageTitle({ name: '', elements: { cell_1: [{ id: 5, title: '', content: [1] }] } }), undefined);
    assert.equal(blockRepeatingPageTitle(null), undefined);
});
