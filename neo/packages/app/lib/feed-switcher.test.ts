import { test } from 'node:test';
import { settingsFeed } from '../settings/feed.js';
import assert from 'node:assert/strict';
import { blockFeeds, emptyHomeState, homeFeedBlocks, switchedParams, hasHomeFeed, pickFeedType, resolveFeedList, unaDefaultFeed, unaFeedsFromPage } from './feed-switcher.ts';

const ownList = [{ name: 'foryou', icon: 'Sparkle', title: 'For you', showTitle: true }];

const una = {
    items: [
        { name: 'feed', title: 'Following' },
        { name: 'public', title: 'Public' },
        { name: 'hot', title: 'Hot' },
    ],
    default: 'feed',
};

test('the fallback uses the same tabs and default as a fresh UNA install', () => {
    const { list, default_feed } = settingsFeed.feed;
    assert.deepEqual(list, resolveFeedList(una, []));
    assert.equal(default_feed, unaDefaultFeed(una));
});

test("UNA's feeds replace the app's list, in UNA's order and words", () => {
    assert.deepEqual(resolveFeedList(una, ownList), [
        { name: 'account', icon: 'Binoculars', title: 'Following', showTitle: true },
        { name: 'public', icon: 'Egg', title: 'Public', showTitle: true },
        { name: 'hot', icon: 'Flame', title: 'Hot', showTitle: true },
    ]);
});

test("a project's own entry keeps its icon", () => {
    const list = resolveFeedList({ items: [{ name: 'feed_and_hot', title: 'For you' }] }, [{ name: 'foryou', icon: 'Star', title: 'Mine', showTitle: false }]);
    assert.deepEqual(list, [{ name: 'foryou', icon: 'Star', title: 'For you', showTitle: false }]);
});

test('without UNA feeds, with none NEO knows, or when the project opts out, the app keeps its list', () => {
    assert.equal(resolveFeedList(null, ownList), ownList);
    assert.equal(resolveFeedList({ items: [{ name: 'something_new' }] }, ownList), ownList);
    assert.equal(resolveFeedList(una, ownList, false), ownList);
});

test('one feed from UNA is one feed here: no switcher', () => {
    assert.equal(resolveFeedList({ items: [{ name: 'feed', title: 'Following' }] }, ownList).length, 1);
});

test("the default is UNA's, in NEO's names", () => {
    assert.equal(unaDefaultFeed(una), 'account');
    assert.equal(unaDefaultFeed({ items: [], default: 'feed_and_hot' }), 'foryou');
    assert.equal(unaDefaultFeed(null), '');
});

test('a saved feed that was turned off falls back to the default, then the first', () => {
    const list = resolveFeedList(una, ownList);
    assert.equal(pickFeedType('hot', list, 'account'), 'hot');
    assert.equal(pickFeedType('foryou', list, 'account'), 'account');
    assert.equal(pickFeedType('foryou', list, 'channels'), 'account');
    assert.equal(pickFeedType(null, list, ''), 'account');
});

test('the feeds are read from the first home feed block that has them', () => {
    const data = {
        elements: {
            cell_left: [{ source: 'system:profile' }],
            cell_center: [
                { source: 'bx_timeline:get_block_view_home', content: [{ type: 'browse', data: { feeds: una } }] },
                { source: 'bx_timeline:get_block_view_hot', content: { 0: { type: 'browse', data: { feeds: { items: [] } } } } },
            ],
        },
    };
    assert.equal(unaFeedsFromPage(data), una);
    assert.equal(unaFeedsFromPage({ elements: { cell_center: [{ source: 'bx_timeline:x', content: [{ data: {} }] }] } }), null);
    assert.equal(unaFeedsFromPage(null), null);
});

test('home keeps its content outside the feed when no menu feed can be rendered', () => {
    assert.equal(hasHomeFeed([], [{}]), false);
    assert.equal(hasHomeFeed(ownList, [{}]), true);
    assert.equal(hasHomeFeed(ownList, [], {}), false);
    assert.equal(hasHomeFeed(ownList, [], { foryou_feed: {} }), true);
});

test('a missing legacy menu permits project defaults, an empty or revoked menu does not', () => {
    assert.deepEqual(blockFeeds(undefined, ownList, true), ownList);
    assert.deepEqual(blockFeeds({ items: [] }, ownList, true), []);
    assert.deepEqual(blockFeeds({ items: [{ name: 'new' }] }, ownList, true), []);
    assert.deepEqual(blockFeeds(una, ownList, false), []);
    const items = blockFeeds({ items: [{ name: 'hot', title: 'Latest', icon: 'Sun' }] }, ownList, true);
    assert.equal(items[0]?.icon, 'Sun');
    assert.equal(pickFeedType('account', items, 'public'), 'hot');
});

test('switching resets the cursor and uses the new page size without changing another block', () => {
    const initial = { type: 'feed', start: 12, per_page: 12, feed_switcher: true, owner_id: 3 };
    const feeds = { ...una, page_sizes: { public: 24 } };
    assert.deepEqual(switchedParams(initial, feeds, 'public'), {
        ...initial, start: 0, type: 'public', per_page: 24, per_page_default: 24,
    });
    assert.equal(switchedParams(initial, feeds, 'account'), initial);
    assert.equal(switchedParams(initial, undefined, 'hot'), initial);
    assert.equal(switchedParams(initial, null, 'hot'), initial);
    assert.equal(initial.start, 12);
});

test('only legacy Home sources group together and hidden sources never host the composer', () => {
    const source = (id: string) => ({ source: 'bx_timeline:get_block_view_' + id, designbox_id: 0,
        content: [{ type: 'browse', data: { unit: 'feed' } }] });
    const composer = { source: 'system:get_create_post_form' };
    const hot = source('hot');
    const feed = source('account');
    const rows = [hot, feed, composer];
    assert.deepEqual(homeFeedBlocks(rows, b => b === composer), [{ block: composer }]);
    assert.deepEqual(homeFeedBlocks(rows, b => b !== hot), [{ block: composer }, { block: feed, legacy: { account: feed } }]);
    const fixed = [composer, hot, source('profile')];
    assert.deepEqual(homeFeedBlocks(fixed, () => true), fixed.map(block => ({ block })));
    const combined = { source: 'bx_timeline:get_block_views_timeline',
        content: [{ type: 'browse', data: { unit: 'feed', params: { feed_switcher: true } } }] };
    const custom = [combined, ...rows, combined];
    assert.deepEqual(homeFeedBlocks(custom, () => true), custom.map(block => ({ block })));
});

test('an empty Home offers setup help only to operators', () => {
    const blank = { ready: true, hasCover: false, hasBlocks: false, operator: false };
    assert.equal(emptyHomeState(blank), 'empty');
    assert.equal(emptyHomeState({ ...blank, operator: true }), 'operator');
    assert.equal(emptyHomeState({ ...blank, ready: false }), null);
    assert.equal(emptyHomeState({ ...blank, hasCover: true }), null);
    assert.equal(emptyHomeState({ ...blank, hasBlocks: true }), null);
});
