import { test } from 'node:test';
import assert from 'node:assert/strict';
import { HEADER_CENTER_DEFAULT, shouldMountNavbar, FOOTER_WIDTH_DEFAULT, HEADER_LAYOUT_DEFAULT, keptHeaderMenu, resolveFooterWidth, resolveHeaderLayout, resolveHeaderMenu, resolvePageLayout, resolvePageWidth } from './header-layout.ts';

test('UNA decides when the app has no setting of its own', () => {
    assert.deepEqual(resolveHeaderLayout({ layout: 'standard', width: 'page', align: 'start' }, { width: null, align: null }), { width: 'page', align: 'start' });
});

test("the app's setting wins over UNA's, each on its own", () => {
    assert.deepEqual(resolveHeaderLayout({ width: 'page', align: 'start' }, { align: 'end' }), { width: 'page', align: 'end' });
    assert.deepEqual(resolveHeaderLayout({ width: 'page', align: 'start' }, { width: 'full' }), { width: 'full', align: 'start' });
});

test('a page without a header keeps the previous one, else the default', () => {
    assert.deepEqual(resolveHeaderLayout(undefined, null, { width: 'page', align: 'end' }), { width: 'page', align: 'end' });
    assert.deepEqual(resolveHeaderLayout(undefined, null, null), HEADER_LAYOUT_DEFAULT);
    assert.deepEqual(resolveHeaderLayout('', undefined), HEADER_LAYOUT_DEFAULT);
});

test('unknown values are skipped', () => {
    assert.deepEqual(resolveHeaderLayout({ width: 'wide', align: 'middle' }, { width: 'huge' }), HEADER_LAYOUT_DEFAULT);
    assert.deepEqual(resolveHeaderLayout({ width: 'page', align: 'center' }, { align: 'left' }), { width: 'page', align: 'center' });
});

test('the page width is UNA\'s unless the app sets one', () => {
    assert.equal(resolvePageWidth(1280, null), '1280px');
    assert.equal(resolvePageWidth('full', null), 'none');
    assert.equal(resolvePageWidth(1280, 'full'), 'none');
    assert.equal(resolvePageWidth(1280, '88rem'), '88rem');
    assert.equal(resolvePageWidth('full', 1024), '1024px');
});

test('a page without a width keeps the previous one, and odd values are skipped', () => {
    assert.equal(resolvePageWidth(undefined, null, '1280px'), '1280px');
    assert.equal(resolvePageWidth(undefined, null), null);
    assert.equal(resolvePageWidth('wide', 'calc(1px)'), null);
    assert.equal(resolvePageWidth(-5, '1280px; color: red'), null);
    assert.equal(resolvePageWidth('88rem', null), null, 'UNA sends pixels or full, not lengths');
});

test("the page's layout is UNA's unless the app sets one, and a page without one keeps the previous", () => {
    assert.equal(resolvePageLayout({ layout: 'application', width: 'full', align: 'start' }), 'application');
    assert.equal(resolvePageLayout({ layout: 'standard' }), 'standard');
    assert.equal(resolvePageLayout({ layout: 'application' }, 'standard'), 'standard');
    assert.equal(resolvePageLayout({ layout: 'standard' }, 'application'), 'application');
    assert.equal(resolvePageLayout(undefined, null, 'application'), 'application');
    assert.equal(resolvePageLayout(undefined), 'standard');
    assert.equal(resolvePageLayout({ layout: 'dashboard' }, 'wide'), 'standard');
});

test("the footer's width is UNA's unless the app sets one", () => {
    assert.equal(resolveFooterWidth({ width: 'page' }, null), 'page');
    assert.equal(resolveFooterWidth({ width: 'full' }), 'full');
    assert.equal(resolveFooterWidth({ width: 'page' }, 'full'), 'full');
    assert.equal(resolveFooterWidth({ width: 'full' }, 'page'), 'page');
});

test('a page without a footer keeps the previous one, and an older UNA the footer across the window', () => {
    assert.equal(resolveFooterWidth(undefined, null, 'page'), 'page');
    assert.equal(resolveFooterWidth({}, null, 'page'), 'page');
    assert.equal(resolveFooterWidth(undefined, null, null), FOOTER_WIDTH_DEFAULT);
    assert.equal(resolveFooterWidth('', undefined), 'full');
    assert.equal(FOOTER_WIDTH_DEFAULT, 'full');
});

test('unknown footer widths are skipped', () => {
    assert.equal(resolveFooterWidth({ width: 'wide' }, 'huge'), FOOTER_WIDTH_DEFAULT);
    assert.equal(resolveFooterWidth({ width: 1280 }, null, 'page'), 'page');
    assert.equal(resolveFooterWidth({ width: 'page' }, 'window'), 'page');
});

const MENUS = { site: 'sys_site', visitor: 'sys_site_visitor' };

test("the header's menu is UNA's choice for the viewer", () => {
    assert.deepEqual(resolveHeaderMenu({ menu: 'sys_site_visitor' }, MENUS), { navbar: 'sys_site_visitor', compact: 'sys_site_visitor' });
    assert.deepEqual(resolveHeaderMenu({ menu: 'sys_site' }, MENUS), { navbar: 'sys_site', compact: 'sys_site' });
});

test('with no menu in the header, small screens keep Main menu', () => {
    assert.deepEqual(resolveHeaderMenu({ menu: '' }, MENUS), { navbar: null, compact: 'sys_site' });
});

test('a UNA that sends no menu, or one the app does not know, has Main menu', () => {
    assert.deepEqual(resolveHeaderMenu({ width: 'page', align: 'start' }, MENUS), { navbar: 'sys_site', compact: 'sys_site' });
    assert.deepEqual(resolveHeaderMenu(undefined, MENUS), { navbar: 'sys_site', compact: 'sys_site' });
    assert.deepEqual(resolveHeaderMenu({ menu: 'sys_footer' }, MENUS), { navbar: 'sys_site', compact: 'sys_site' });
    assert.deepEqual(resolveHeaderMenu({ menu: 'sys_site_visitor' }, { site: 'sys_site', visitor: null }), { navbar: 'sys_site', compact: 'sys_site' });
});

test("a page without a header keeps the previous page's menu", () => {
    assert.deepEqual(resolveHeaderMenu(undefined, MENUS, 'sys_site_visitor'), { navbar: 'sys_site_visitor', compact: 'sys_site_visitor' });
    assert.deepEqual(resolveHeaderMenu(undefined, MENUS, ''), { navbar: null, compact: 'sys_site' });
    assert.deepEqual(resolveHeaderMenu({ menu: 'sys_site' }, MENUS, 'sys_site_visitor'), { navbar: 'sys_site', compact: 'sys_site' });
});

test("a kept choice is this viewer's only", () => {
    assert.equal(keptHeaderMenu({ viewer: 'user-7', menu: 'sys_site_visitor' }, 'user-7'), 'sys_site_visitor');
    assert.equal(keptHeaderMenu({ viewer: 'user-7', menu: '' }, 'user-7'), '');
    assert.equal(keptHeaderMenu({ viewer: 'guest', menu: 'sys_site_visitor' }, 'user-7'), null, 'signing in does not keep the visitors\' menu');
    assert.equal(keptHeaderMenu({ viewer: 'user-7', menu: 'sys_site' }, null), null);
    assert.equal(keptHeaderMenu(null, 'user-7'), null);
    assert.equal(keptHeaderMenu({ viewer: 'user-7' }, 'user-7'), null);
});

test('only skip the hidden visitor navbar below the standard desktop tier', () => {
    assert.equal(shouldMountNavbar(true, 'desktop', HEADER_CENTER_DEFAULT), true);
    for (const tier of ['phone', 'tablet']) {
        assert.equal(shouldMountNavbar(true, tier, HEADER_CENTER_DEFAULT), false);
        assert.equal(shouldMountNavbar(false, tier, HEADER_CENTER_DEFAULT), true);
        assert.equal(shouldMountNavbar(true, tier, 'flex min-w-0'), true);
        assert.equal(shouldMountNavbar(true, tier, undefined), true);
    }
});
