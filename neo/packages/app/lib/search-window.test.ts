import test from 'node:test';
import assert from 'node:assert/strict';
import {
    guestSearchQuery,
    normalizeSearchQuery,
    searchQueryFromScope,
    hasSearchQuery,
    searchResultsHref,
    resolveSearchSubmitAction,
    pageHasSearchWindow,
    shouldActivateExploreSearch,
    exploreSearchFallbackQuery,
    withExploreSearchFallback,
    withSearchValue,
    withSearchFilter,
    searchFilters,
    isChipSet,
    filterMenuItems,
    applyFilterChoice,
    withoutChip,
    type FilterChip,
} from './search-window.ts';

test('only the query\'s own keys, as strings, without empty ones', () => {
    assert.deepEqual(normalizeSearchQuery({ keyword: ' garden ', section: 'bx_posts', context: 12, author: 0, title_only: true, api: 1, page: 'x' }), {
        keyword: 'garden',
        section: 'bx_posts',
        context: '12',
        title_only: '1',
    });
    assert.deepEqual(normalizeSearchQuery(null), {});
});

test('a page\'s or a button\'s scope', () => {
    assert.deepEqual(searchQueryFromScope({ section: 'bx_posts', context: 0, title: 'Search posts' }), { section: 'bx_posts' });
    assert.deepEqual(searchQueryFromScope({ context: 536 }, 'tomatoes'), { keyword: 'tomatoes', context: '536' });
    assert.deepEqual(searchQueryFromScope(undefined), {});
});

test('a query asks for something with words or a narrowing', () => {
    assert.equal(hasSearchQuery({}), false);
    assert.equal(hasSearchQuery({ section: 'bx_posts' }), false, 'a module alone is a scope, not a search');
    assert.equal(hasSearchQuery({ context: '5' }), true);
    assert.equal(hasSearchQuery({ keyword: 'a' }), true);
});

test('the results page\'s link keeps every chip, never the cursor (the bugs of the old search page)', () => {
    const href = searchResultsHref({ keyword: 'events & fun', section: 'bx_events', date_from: '2026-09-23', date_to: '2026-09-24', date_field: 'starts', cursor: 'abc' });
    assert.equal(href, '/search-keyword?keyword=events%20%26%20fun&section=bx_events&date_from=2026-09-23&date_to=2026-09-24&date_field=starts');
    assert.equal(searchResultsHref({}), '/search-keyword');
});

test('the server comment toggle survives a shared link and resets with its module', () => {
    const chip: FilterChip = { name: 'comments', type: 'toggle', caption: 'Also search comments', value: 1 };
    const initial = { keyword: 'garden', section: 'bx_posts' };
    const selected = applyFilterChoice(initial, 't:comments', [chip], {}).query;
    assert.deepEqual(selected, { ...initial, comments: '1' });
    assert.deepEqual(guestSearchQuery(searchResultsHref(selected).split('?')[1]), selected);
    assert.deepEqual(withoutChip(selected, chip), initial);
    assert.deepEqual(withSearchValue(selected, 'section', null), { keyword: 'garden' });
    assert.deepEqual(normalizeSearchQuery({ comments: 0 }), { comments: '0' });
});

test('changing the scope starts over: no page, tab or another module\'s fields', () => {
    const q = { keyword: 'x', section: 'bx_posts', tab: 'bx_posts', cursor: 'c', filters: '{"cat":["1"]}' };
    assert.deepEqual(withSearchValue(q, 'section', null), { keyword: 'x' });
    assert.deepEqual(withSearchValue(q, 'sort', 'new'), { keyword: 'x', section: 'bx_posts', tab: 'bx_posts', filters: '{"cat":["1"]}', sort: 'new' });
});

test('field filters', () => {
    let q = withSearchFilter({ section: 'bx_posts' }, 'cat', ['2', '3']);
    assert.deepEqual(searchFilters(q), { cat: ['2', '3'] });
    q = withSearchFilter(q, 'cat', []);
    assert.deepEqual(q, { section: 'bx_posts' });
    assert.deepEqual(searchFilters({ filters: 'not json' }), {});
});

const chips: FilterChip[] = [
    { name: 'section', type: 'scope', caption: 'In: Posts', value: 'bx_posts' },
    { name: 'title_only', type: 'toggle', caption: 'Title only', value: null },
    { name: 'author', type: 'profile', caption: 'Created by', value: null },
    { name: 'date', type: 'date_range', caption: 'Date', value: null, fields: [{ value: 'created', title: 'Added' }] },
    { name: 'cat', type: 'options', caption: 'Category', value: null, options: [{ value: '3', title: 'Garden' }] },
];
const [scopeChip, toggleChip, profileChip, dateChip, optionsChip] = chips as [FilterChip, FilterChip, FilterChip, FilterChip, FilterChip];
const strings = { me: 'Me', find_person: 'Find someone…', created_by_value: 'Created by: {0}', in: 'In: {0}', past_week: 'Past 7 days', past_month: 'Past 30 days', past_year: 'Past year' };

test('the scope chip always shows; a filter only once it is set', () => {
    assert.deepEqual(chips.filter((c) => isChipSet(c, {})).map((c) => c.name), ['section']);
    const set: FilterChip[] = [{ ...toggleChip, value: '1' }, { ...profileChip, value: '5' }, { ...dateChip, value: { from: '2026-01-01', to: '' } }, optionsChip];
    assert.deepEqual(set.filter((c) => isChipSet(c, { filters: JSON.stringify({ cat: '3' }) })).map((c) => c.name), ['title_only', 'author', 'date', 'cat']);
});

test('"+ Filter" lists every filter not set, its rows naming the filter, then the modules in global search', () => {
    const items = filterMenuItems(chips, {}, strings, { global: true, groups: [{ name: 'bx_persons', title: 'People' }, { name: 'bx_posts', title: 'Posts' }], signedIn: true });
    assert.deepEqual(items.filter((i) => !i.type).map((i) => i.title), [
        'Title only', 'Created by: Me', 'Created by: Find someone…', 'Past 7 days', 'Past 30 days', 'Past year', 'Category: Garden', 'In: People', 'In: Posts',
    ]);
    assert.equal(items.filter((i) => i.type === 'separator').length, 4);
    // a guest has no "Me"; a set filter leaves the menu
    const guest = filterMenuItems([{ ...toggleChip, value: '1' }, profileChip], {}, strings, { global: false, groups: [], signedIn: false });
    assert.deepEqual(guest.filter((i) => !i.type).map((i) => i.id), ['p:find']);
});

test('a choice in "+ Filter" sets its filter and resets the tab; "Find someone" opens the picker', () => {
    const today = new Date(2026, 10, 24);
    assert.deepEqual(applyFilterChoice({ keyword: 'a', tab: 'bx_posts' }, 't:title_only', chips, {}).query, { keyword: 'a', title_only: '1' });
    assert.deepEqual(applyFilterChoice({ keyword: 'a' }, 'p:me', chips, { viewerId: 7 }).query, { keyword: 'a', author: '7' });
    assert.deepEqual(applyFilterChoice({ keyword: 'a' }, 'p:me', chips, {}).query, { keyword: 'a' }, 'a guest has no "Me"');
    assert.deepEqual(applyFilterChoice({ keyword: 'a' }, 'p:find', chips, {}), { query: { keyword: 'a' }, find: true });
    assert.deepEqual(applyFilterChoice({ keyword: 'a' }, 'd:w', chips, { today, timezone: 'Europe/Berlin', strings }).query, { keyword: 'a', date_from: '2026-11-17', date_to: '2026-11-24', timezone: 'Europe/Berlin' });
    assert.deepEqual(searchFilters(applyFilterChoice({ keyword: 'a' }, 'o:cat:3', chips, {}).query), { cat: ['3'] });
    assert.deepEqual(applyFilterChoice({ keyword: 'a' }, 's:bx_persons', chips, {}).query, { keyword: 'a', section: 'bx_persons' });
});

test('a chip\'s remove button clears only its own filter', () => {
    const query = { keyword: 'a', section: 'bx_posts', author: '5', date_from: '2026-01-01', date_to: '2026-02-01', title_only: '1', tab: 'bx_posts' };
    assert.deepEqual(withoutChip(query, profileChip), { keyword: 'a', section: 'bx_posts', date_from: '2026-01-01', date_to: '2026-02-01', title_only: '1' });
    assert.deepEqual(withoutChip(query, dateChip), { keyword: 'a', section: 'bx_posts', author: '5', title_only: '1' });
    assert.deepEqual(withoutChip(query, toggleChip), { keyword: 'a', section: 'bx_posts', author: '5', date_from: '2026-01-01', date_to: '2026-02-01' });
    assert.deepEqual(withoutChip(query, scopeChip), { keyword: 'a', author: '5', date_from: '2026-01-01', date_to: '2026-02-01', title_only: '1' });
});

test('Enter in modal navigates to /search-keyword even when search_window failed or has not loaded', () => {
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: {}, keyword: '  una  ', hasScope: false, hasError: true }),
        { type: 'results', href: '/search-keyword?keyword=una' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: { section: 'bx_posts' }, keyword: 'news', hasScope: true, resultsUrl: '/search-keyword' }),
        { type: 'results', href: '/search-keyword?keyword=news&section=bx_posts' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: {}, keyword: '   ', hasScope: false }),
        { type: 'none' },
    );
});

test('Enter opens active hit first, runs AI once on new words, and falls back to results in explore/page on error', () => {
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: { keyword: 'una' }, keyword: 'una', activeUrl: '/view-post/1', hasScope: true }),
        { type: 'open', href: '/view-post/1' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: {}, keyword: 'events this week', aiEnabled: true, lastAiKeyword: '', hasScope: true }),
        { type: 'ai', words: 'events this week' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'modal', query: { keyword: 'events' }, keyword: 'events', aiEnabled: true, lastAiKeyword: 'events', hasScope: true }),
        { type: 'results', href: '/search-keyword?keyword=events' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'explore', query: { keyword: 'una' }, keyword: 'una', hasScope: true, hasError: false }),
        { type: 'none' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'explore', query: {}, keyword: 'una', hasScope: false, hasError: true }),
        { type: 'results', href: '/search-keyword?keyword=una' },
    );
    assert.deepEqual(
        resolveSearchSubmitAction({ mode: 'page', query: { keyword: 'old' }, keyword: 'new', hasScope: false, hasError: true }),
        { type: 'results', href: '/search-keyword?keyword=new' },
    );
});

test('pageHasSearchWindow detects search_window blocks across array and object cell formats', () => {
    assert.equal(pageHasSearchWindow(null), false);
    assert.equal(pageHasSearchWindow({ elements: { cell_1: { b1: { content: [{ type: 'browse', data: {} }] } } } }), false);
    assert.equal(
        pageHasSearchWindow({ elements: { cell_1: { b1: { content: [{ type: 'static', data: { element: 'search_window' } }] } } } }),
        true,
    );
    assert.equal(
        pageHasSearchWindow({ elements: { cell_1: { b1: { content: { 0: { type: 'static', data: { element: 'search_window' } } } } } } }),
        true,
    );
});

test('shouldActivateExploreSearch never hides blocks when page lacks search_window or search_window failed', () => {
    assert.equal(shouldActivateExploreSearch({ hasSearchWindow: false, hasQuery: true, hasScope: true, hasError: false }), false);
    assert.equal(shouldActivateExploreSearch({ hasSearchWindow: true, hasQuery: false, hasScope: true, hasError: false }), false);
    assert.equal(shouldActivateExploreSearch({ hasSearchWindow: true, hasQuery: true, hasScope: false, hasError: true }), false);
    assert.equal(shouldActivateExploreSearch({ hasSearchWindow: true, hasQuery: true, hasScope: true, hasError: false }), true);
});

test('withExploreSearchFallback injects a search_window block only on /explore?search=1 when UNA omitted one', () => {
    const basePage = { uri: 'explore', url: 'explore?search=1', elements: { cell_1: { b1: { id: 1, content: [{ type: 'browse' }] } } } };
    assert.deepEqual(exploreSearchFallbackQuery(basePage), { query: {}, focus: true });
    const patched = withExploreSearchFallback(basePage);
    assert.equal(pageHasSearchWindow(patched), true);
    assert.ok(patched.elements.cell_1.b1, 'existing explore blocks are preserved');

    // UNA already has a search_window block: left untouched
    assert.equal(withExploreSearchFallback(patched), patched);

    // /explore without search=1 or keyword: left untouched
    const plainExplore = { uri: 'explore', url: 'explore', elements: { cell_1: {} } };
    assert.equal(exploreSearchFallbackQuery(plainExplore), null);
    assert.equal(withExploreSearchFallback(plainExplore), plainExplore);

    // /explore?search=1 with empty elements still gets a fallback block so <main> is not blank
    const emptyExplore = { uri: 'explore', url: 'explore?search=1', elements: {} };
    assert.equal(pageHasSearchWindow(withExploreSearchFallback(emptyExplore)), true);

    // malformed percent-encoding does not throw
    assert.deepEqual(
        exploreSearchFallbackQuery({ uri: 'explore', url: 'explore?keyword=%E0%A4%A', elements: {} }),
        { query: { keyword: '%E0%A4%A' }, focus: false },
    );
});

test('tag links retain the exact match for paging and sorting until the reader changes the words', () => {
    const params = { type: 'keyword', keyword: 'books', section: 'bx_posts', cursor: 'next' };
    assert.equal(normalizeSearchQuery(params).type, undefined);
    const tag = normalizeSearchQuery(params, true);
    assert.equal(searchResultsHref(tag), '/search-keyword?type=keyword&keyword=books&section=bx_posts');
    assert.equal(tag.cursor, 'next');
    assert.equal(withSearchValue(tag, 'sort', 'new').type, 'keyword');
    assert.equal(withSearchValue(tag, 'keyword', 'books').type, 'keyword');
    assert.deepEqual(withSearchValue(tag, 'keyword', 'paper'), { keyword: 'paper', section: 'bx_posts' });
    assert.deepEqual(withSearchValue(tag, 'keyword', ''), { section: 'bx_posts' });
    assert.deepEqual(normalizeSearchQuery({ type: 'keyword' }, true), {});
    assert.deepEqual(normalizeSearchQuery({ type: 'other', keyword: 'books' }, true), { keyword: 'books' });
});

test('guest search links round-trip encoded words and keep the section after a tag edit', () => {
    const initial = guestSearchQuery('keyword=Study+circle&section=bx_posts&type=keyword&other=1');
    assert.deepEqual(initial, { keyword: 'Study circle', section: 'bx_posts', type: 'keyword' });
    for (const keyword of ['C++', 'a&b=c', '%20', 'café noir', 'two words']) {
        const edited = withSearchValue(initial, 'keyword', keyword);
        assert.deepEqual(guestSearchQuery(searchResultsHref(edited).split('?')[1]), { keyword, section: 'bx_posts' });
    }
    assert.deepEqual(guestSearchQuery(), {});
});
