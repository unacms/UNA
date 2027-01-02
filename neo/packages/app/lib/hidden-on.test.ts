import test from 'node:test';
import assert from 'node:assert/strict';
import { visibleWikiCells, isHiddenOn, withoutHiddenOn, tabPageRequest, measuredPagePath, needsScreenReload } from './hidden-on.ts';

test('nothing hidden keeps what shows', () => {
    assert.equal(withoutHiddenOn(true, false, false), true);
    assert.equal(withoutHiddenOn(true, [], true), true);
    assert.deepEqual(withoutHiddenOn(['tablet', 'desktop'], undefined, false), ['tablet', 'desktop']);
});

test('screen sizes come out', () => {
    assert.deepEqual(withoutHiddenOn(true, ['phone'], false), ['tablet', 'desktop']);
    assert.deepEqual(withoutHiddenOn(true, ['phone', 'tablet'], false), ['desktop']);
    assert.equal(withoutHiddenOn(true, ['phone', 'tablet', 'desktop'], false), false);
    assert.deepEqual(withoutHiddenOn(['mobile', 'desktop'], ['desktop'], false), ['mobile']);
});

test('off stays off', () => {
    assert.equal(withoutHiddenOn(false, ['phone'], false), false);
});

test('the mobile app counts in the apps only', () => {
    assert.equal(withoutHiddenOn(true, ['mobile-app'], true), false);
    assert.equal(withoutHiddenOn(true, ['mobile-app'], false), true);
    assert.deepEqual(withoutHiddenOn(true, ['phone', 'mobile-app'], false), ['tablet', 'desktop']);
});

test('a menu item is hidden on its screen sizes', () => {
    assert.equal(isHiddenOn(['phone', 'tablet'], 'phone', false), true);
    assert.equal(isHiddenOn(['phone', 'tablet'], 'desktop', false), false);
    assert.equal(isHiddenOn(false, 'phone', true), false);
    assert.equal(isHiddenOn(undefined, 'desktop', false), false);
});

test('a menu item hidden on the mobile app is hidden in the apps only', () => {
    assert.equal(isHiddenOn(['mobile-app'], 'phone', true), true);
    assert.equal(isHiddenOn(['mobile-app'], 'tablet', true), true);
    assert.equal(isHiddenOn(['mobile-app'], 'phone', false), false);
    assert.equal(isHiddenOn(['desktop', 'mobile-app'], 'desktop', false), true);
});

test('tab requests separate measured widths and leave native requests unchanged', () => {
    const link = 'page/discussions&params[]=&params[]={"page":2}';
    const path = '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=' + link;
    assert.equal(tabPageRequest(link, false), path);
    assert.equal(tabPageRequest(link, false, null, 'mobile-app'), path);
    for (const screen of ['phone', 'tablet', 'desktop']) {
        assert.equal(tabPageRequest(link, false, null, screen), path + '&neo_screen=' + screen);
        assert.equal(tabPageRequest(link, true, undefined, screen), null);
    }
});

test('only reload a loaded tab when an omitted block becomes visible', () => {
    assert.equal(tabPageRequest('page/discussions', true, ['phone'], 'tablet'), null);
    assert.equal(tabPageRequest('page/discussions', true, ['phone'], 'desktop'), null);
    assert.ok(tabPageRequest('page/discussions', true, ['phone'], 'phone')?.endsWith('&neo_screen=phone'));
    assert.equal(tabPageRequest('page/discussions', true, 'phone', 'phone'), null);
    assert.equal(tabPageRequest('page/discussions', true, ['phone']), null);
});

test('embedded pages preserve the profile form and its parameters when reporting a web tier', () => {
    const url = '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=create-persons-profile&params[]=&params[]={"context_id":42}';
    for (const screen of ['phone', 'tablet', 'desktop']) {
        const request = new URL(measuredPagePath(url, screen), 'https://example.org');
        assert.equal(request.searchParams.get('neo_screen'), screen);
        assert.deepEqual(request.searchParams.getAll('params[]'), ['create-persons-profile', '', '{"context_id":42}']);
    }
    for (const screen of [undefined, 'mobile-app', 'defer']) {
        assert.equal(measuredPagePath(url, screen), url);
        assert.equal(needsScreenReload([screen], screen), false);
    }
});

test('a profile picker only needs blocks missing from the last response', () => {
    const missing = ['tablet', 'desktop'];
    assert.equal(needsScreenReload(missing, 'phone'), false);
    assert.equal(needsScreenReload(missing, 'tablet'), true);
    assert.equal(needsScreenReload(undefined, 'desktop'), false);
    assert.equal(needsScreenReload('desktop', 'desktop'), false);
});

test('a task or popup refetches once when crossing into a missing screen', () => {
    const desktopOnly = ['desktop'];
    assert.equal(needsScreenReload(desktopOnly, 'tablet', 'phone'), false);
    assert.equal(needsScreenReload(desktopOnly, 'desktop', 'phone'), true);
    // Never loop if an older server returns the same hint on a measured response.
    assert.equal(needsScreenReload(desktopOnly, 'desktop', 'desktop'), false);
    assert.equal(needsScreenReload(desktopOnly, undefined, 'desktop'), false);
    assert.equal(needsScreenReload(undefined, 'phone', 'desktop'), false);
});

test('Wiki hides cached navigation and content by screen without mutating the cached page', () => {
    const menu = { hidden_on: ['phone'] };
    const article = { hidden_on: ['mobile-app'] };
    const cells = { cell_left: [menu], cell_center: [article] };
    const phone = visibleWikiCells(cells, 'phone', false);
    assert.deepEqual(phone.cell_left, []);
    assert.equal(phone.cell_center, cells.cell_center);
    assert.equal(visibleWikiCells(cells, 'desktop', false), cells);
    assert.deepEqual(visibleWikiCells(cells, 'tablet', true), { cell_left: [menu], cell_center: [] });
    assert.deepEqual(cells.cell_left, [menu]);
});

test('the unmeasured Wiki document keeps phone-only articles for responsive CSS', () => {
    const cells = { cell_center: [{ hidden_on: ['desktop', 'tablet'] }] };
    assert.equal(visibleWikiCells(cells, undefined, false), cells);
    assert.equal(visibleWikiCells(cells, 'phone', false), cells);
    assert.deepEqual(visibleWikiCells(cells, 'desktop', false).cell_center, []);
});
