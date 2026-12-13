import { test } from 'node:test';
import assert from 'node:assert/strict';
import { hasHomeFeed, pickFeedType, resolveFeedList, unaDefaultFeed, unaFeedsFromPage } from './feed-switcher.ts';

const ownList = [{ name: 'foryou', icon: 'Sparkle', title: 'For you', showTitle: true }];

const una = {
    items: [
        { name: 'feed', title: 'Feed' },
        { name: 'public', title: 'Public' },
        { name: 'hot', title: 'Hot' },
    ],
    default: 'feed',
};

test("UNA's feeds replace the app's list, in UNA's order and words", () => {
    assert.deepEqual(resolveFeedList(una, ownList), [
        { name: 'account', icon: 'Binoculars', title: 'Feed', showTitle: true },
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
    assert.equal(resolveFeedList({ items: [{ name: 'feed', title: 'Feed' }] }, ownList).length, 1);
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
