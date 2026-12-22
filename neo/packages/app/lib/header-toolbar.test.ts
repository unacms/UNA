import { test } from 'node:test';
import assert from 'node:assert/strict';
import { guestWebToolbarStyles } from './menu-button-params.ts';
import {
    composeVisitorToolbar,
    hasMobileTabBar,
    resolveGuestToolbarSlot,
    resolveHeaderToolbar,
    shouldShowMenuSearch,
    toolbarItemSize,
    toolbarMenuLook,
    toolbarSearchTrigger,
    withToolbarLook,
} from './header-toolbar.ts';

const TOOLBARS = { member: 'sys_toolbar_member', visitor: 'sys_toolbar_visitor' };

const CONFIG = [
    { component: 'search', className: '' },
    { component: 'link', una: 'login', className: 'items-center hidden sm:block', href: '/login', title: 'Log In', props: { neoButton: true, borderShape: 'capsule', title: 'Log In' } },
    { component: 'link', una: 'create-account', className: 'items-center hidden sm:block', href: '/create-account', title: 'Sign Up', props: { neoButton: true, primary: true, borderShape: 'capsule', title: 'Sign Up' } },
    { component: 'menu_navigation', className: 'items-center lg:hidden', props: { image: 'Menu' } },
];

test('the toolbar UNA sends for the page, else the previous page\'s, else the members\' Toolbar', () => {
    assert.equal(resolveHeaderToolbar({ toolbar: 'sys_toolbar_visitor' }, TOOLBARS, null), 'sys_toolbar_visitor');
    assert.equal(resolveHeaderToolbar({}, TOOLBARS, 'sys_toolbar_visitor'), 'sys_toolbar_visitor');
    assert.equal(resolveHeaderToolbar(undefined, TOOLBARS), 'sys_toolbar_member');
    // a menu the app doesn't know is not taken
    assert.equal(resolveHeaderToolbar({ toolbar: 'other' }, TOOLBARS), 'sys_toolbar_member');
    assert.equal(resolveHeaderToolbar({ toolbar: 'sys_toolbar_visitor' }, { member: 'sys_toolbar_member', visitor: null }), 'sys_toolbar_member');
});

test('without the menu the configuration stays as it is', () => {
    assert.equal(composeVisitorToolbar(CONFIG, null), CONFIG);
    assert.equal(composeVisitorToolbar(CONFIG, {}), CONFIG);
});

test('the menu\'s items in its order, where the first of UNA\'s items was; the others keep their places', () => {
    const items = composeVisitorToolbar(CONFIG, {
        items: [
            { name: 'create-account', title: 'Sign up', link: 'create-account', icon: '', primary: 1 },
            { name: 'search', title: '', link: '', icon: 'Search', primary: 0 },
            { name: 'pricing', title: 'Pricing', link: 'page.php?i=pricing', icon: '', primary: 0 },
        ],
    });
    assert.deepEqual(items.map((item) => item.una ?? item.component), ['create-account', 'search', 'pricing', 'menu_navigation']);
    // Sign in is gone: the menu doesn't have it
    assert.ok(!items.some((item) => item.una === 'login'));
});

test('a labelled item takes UNA\'s title and link, a primary one is the main button', () => {
    const [signUp, pricing] = composeVisitorToolbar(CONFIG, {
        items: [
            { name: 'create-account', title: 'Sign up', link: 'create-account', icon: '', primary: 1 },
            { name: 'pricing', title: 'Pricing', link: 'page.php?i=pricing', icon: '', primary: 0 },
        ],
    });
    assert.equal(signUp?.href, '/create-account');
    assert.equal(signUp?.className, 'items-center hidden sm:block');
    assert.equal(signUp?.props?.title, 'Sign up');
    assert.equal(signUp?.props?.primary, true);
    assert.equal(signUp?.props?.borderShape, 'capsule', 'the configured shape while UNA has none');

    assert.equal(pricing?.href, '/page.php?i=pricing');
    assert.equal(pricing?.props?.title, 'Pricing');
    assert.equal(pricing?.props?.primary, undefined);
    assert.equal(pricing?.className, 'items-center hidden sm:block', 'a new labelled item shows from sm, as Sign in');
});

test('an item with an icon is an icon button named by its title', () => {
    const [login] = composeVisitorToolbar(CONFIG, { items: [{ name: 'login', title: 'Sign in', link: 'login', icon: 'LogIn', primary: 0 }] });
    assert.equal(login?.props?.image, 'LogIn');
    assert.equal(login?.props?.title, undefined);
    assert.equal(login?.props?.accessibilityLabel, 'Sign in');
});

test('the menu\'s button size and shape win over the configuration', () => {
    assert.deepEqual(toolbarMenuLook({ button_size: 'small', button_shape: 'rounded' }), { controlSize: 'small', labelled: 'roundedRectangle', icon: 'roundedRectangle' });
    assert.deepEqual(toolbarMenuLook({ button_size: '', button_shape: 'capsule' }), { labelled: 'capsule', icon: 'circle' });
    assert.deepEqual(toolbarMenuLook({ button_size: 'huge', button_shape: '' }), {});

    const [search, login] = composeVisitorToolbar(CONFIG, {
        button_size: 'small',
        button_shape: 'rounded',
        items: [{ name: 'search', icon: 'Search' }, { name: 'login', title: 'Sign in', link: 'login', icon: '' }],
    });
    assert.deepEqual(search?.trigger, { borderShape: 'roundedRectangle' });
    assert.equal(search?.desktopSize, 'small');
    assert.equal(login?.props?.controlSize, undefined, 'the size is the desktop\'s only');
    assert.equal(login?.desktopSize, 'small');
    assert.equal(login?.props?.borderShape, 'roundedRectangle');
});

test('the members\' Toolbar keeps its look: Log in and Sign up labelled, Sign up the main one, whatever their icons', () => {
    const [login, signUp] = composeVisitorToolbar(CONFIG, {
        items: [
            { name: 'login', title: 'Sign in', link: 'login', icon: 'user-round', primary: 0 },
            { name: 'create-account', title: 'Sign up', link: 'create-account', icon: 'user-round-plus', primary: 0 },
        ],
    }, { visitorToolbar: false });
    assert.equal(login?.props?.title, 'Sign in');
    assert.equal(login?.props?.image, undefined);
    assert.equal(login?.props?.primary, undefined);
    assert.equal(signUp?.props?.title, 'Sign up');
    assert.equal(signUp?.props?.primary, true);
});

test('a configured item keeps its own settings (web, native, target)', () => {
    const config = [{ ...CONFIG[1]!, native: false, target: '_blank' }];
    const [login] = composeVisitorToolbar(config, { items: [{ name: 'login', title: 'Sign in', link: 'login', icon: '' }] });
    assert.equal(login?.native, false);
    assert.equal(login?.target, '_blank');
    assert.equal(login?.href, '/login');
});

test('an icon uploaded in Studio (a picture, no icon name) is an icon button with its picture', () => {
    const [login] = composeVisitorToolbar(CONFIG, { items: [{ name: 'login', title: 'Sign in', link: 'login', icon: '', image: 'https://example.com/i.svg' }] });
    assert.equal(login?.props?.imageSrc, 'https://example.com/i.svg');
    assert.equal(login?.props?.image, undefined);
    assert.equal(login?.props?.title, undefined);
    assert.equal(login?.props?.accessibilityLabel, 'Sign in');
});

test('while the menu loads, UNA\'s items take the size and shape the page says it has, so their placeholders match', () => {
    const items = withToolbarLook(CONFIG, { button_size: 'small', button_shape: 'capsule' });
    assert.deepEqual(items[0]?.trigger, { borderShape: 'circle' });
    assert.equal(items[0]?.desktopSize, 'small');
    assert.equal(items[1]?.desktopSize, 'small');
    assert.equal(items[1]?.props?.borderShape, 'capsule');
    assert.equal(items[3], CONFIG[3], 'an item that is not UNA\'s stays');
    assert.equal(toolbarItemSize(items[0]!, true), 'small');
    assert.equal(toolbarItemSize(items[1]!, true), 'small');
    // no look (an older UNA, Automatic): as configured, the header's regular size
    assert.equal(withToolbarLook(CONFIG, null), CONFIG);
    assert.equal(withToolbarLook(CONFIG, { button_size: '', button_shape: '' }), CONFIG);
    assert.equal(toolbarItemSize(CONFIG[0]!, true), undefined);
});

test('below the desktop the header\'s buttons keep the touch size (44px): the menu\'s size applies from lg', () => {
    const [search, login] = composeVisitorToolbar(CONFIG, { items: [{ name: 'search', icon: 'search' }, { name: 'login', title: 'Sign in' }], button_size: 'small', button_shape: 'capsule' });
    assert.equal(toolbarItemSize(search!, false), undefined);
    assert.equal(toolbarItemSize(login!, false), undefined);
    assert.deepEqual(toolbarSearchTrigger(search!, false), { borderShape: 'circle' });
    assert.deepEqual(toolbarSearchTrigger(search!, true), { borderShape: 'circle', controlSize: 'small' });
});

test('without a menu size, a button keeps its own size on every tier, so its placeholder matches it', () => {
    const apps = { component: 'launcher', props: { controlSize: 'small' } };
    assert.equal(toolbarItemSize(apps, false), 'small');
    assert.equal(toolbarItemSize(apps, true), 'small');
    const search = { component: 'search', trigger: { controlSize: 'mini' } };
    assert.equal(toolbarItemSize(search, false), 'mini');
    // the menu's size wins on the desktop only
    assert.equal(toolbarItemSize({ ...search, desktopSize: 'small' }, true), 'small');
    assert.equal(toolbarItemSize({ ...search, desktopSize: 'small' }, false), 'mini');
});

test('hasMobileTabBar respects native show_tabs_non_logged for guests', () => {
    assert.equal(hasMobileTabBar({ isWeb: true, signedIn: false, webGuestTabBar: false, nativeGuestTabBar: true }), false);
    assert.equal(hasMobileTabBar({ isWeb: true, signedIn: false, webGuestTabBar: true, nativeGuestTabBar: false }), true);
    assert.equal(hasMobileTabBar({ isWeb: false, signedIn: false, webGuestTabBar: false, nativeGuestTabBar: false }), false);
    assert.equal(hasMobileTabBar({ isWeb: false, signedIn: false, webGuestTabBar: false, nativeGuestTabBar: true }), true);
    assert.equal(hasMobileTabBar({ isWeb: false, signedIn: true, webGuestTabBar: false, nativeGuestTabBar: false }), true);
});

test('resolveGuestToolbarSlot falls back to shown when toolbar menu is unavailable', () => {
    assert.equal(resolveGuestToolbarSlot({ loading: true, isWeb: true, menuItems: undefined, name: 'search' }), 'loading');
    assert.equal(resolveGuestToolbarSlot({ loading: true, isWeb: false, menuItems: undefined, name: 'search' }), 'hidden');
    assert.equal(resolveGuestToolbarSlot({ loading: false, isWeb: true, menuItems: undefined, name: 'search' }), 'shown');
    assert.equal(resolveGuestToolbarSlot({ loading: false, isWeb: true, menuItems: [{ name: 'login' }], name: 'search' }), 'hidden');
    assert.equal(resolveGuestToolbarSlot({ loading: false, isWeb: true, menuItems: [{ name: 'search' }], name: 'search' }), 'shown');
});

test('shouldShowMenuSearch adds Search to mobile guest menu when hidden from header on phone but enabled in toolbar', () => {
    assert.equal(shouldShowMenuSearch({
        signedIn: false,
        searchEnabled: true,
        hasExploreTab: false,
        headerShowsSearch: false,
        rawToolbarItems: [{ name: 'search', hidden_on: ['phone'] }, { name: 'login' }],
        guestToolbarLoading: false,
    }), true);
    assert.equal(shouldShowMenuSearch({
        signedIn: false,
        searchEnabled: true,
        hasExploreTab: false,
        headerShowsSearch: true,
        rawToolbarItems: [{ name: 'search' }],
        guestToolbarLoading: false,
    }), false, 'no duplicate when header already shows Search');
    assert.equal(shouldShowMenuSearch({
        signedIn: false,
        searchEnabled: true,
        hasExploreTab: false,
        headerShowsSearch: false,
        rawToolbarItems: [{ name: 'login' }],
        guestToolbarLoading: false,
    }), false, 'respects Studio disabling Search for guests');
    assert.equal(shouldShowMenuSearch({
        signedIn: false,
        searchEnabled: false,
        hasExploreTab: false,
        headerShowsSearch: false,
        rawToolbarItems: [{ name: 'search' }],
        guestToolbarLoading: false,
    }), false, 'respects layout.search=false');
    assert.equal(shouldShowMenuSearch({
        signedIn: true,
        searchEnabled: true,
        hasExploreTab: false,
        headerShowsSearch: false,
        rawToolbarItems: [{ name: 'search' }],
        guestToolbarLoading: false,
    }), false, 'guests only');
});

test('guest web toolbar uses the menu styles for Search, secondary and primary links', () => {
    assert.equal(guestWebToolbarStyles(undefined), undefined);
    assert.equal(guestWebToolbarStyles('unknown'), undefined);
    const items = [{ name: 'search' }, { name: 'login' }, { name: 'create-account' }];
    for (const [button_style, secondary, primary] of [
        ['', 'bordered', 'borderedProminent'],
        ['glass', 'glass', 'glassProminent'],
        ['regular', 'bordered', 'borderedProminent'],
        ['plain', 'plain', 'borderedProminent'],
    ]) {
        const menu = { items, button_style };
        const webStyles = guestWebToolbarStyles(menu.button_style);
        const [search, login, signup] = composeVisitorToolbar(CONFIG, menu, { visitorToolbar: false, webStyles });
        assert.equal(search?.trigger?.style, secondary);
        assert.equal(login?.props?.style, secondary);
        assert.equal(signup?.props?.style, primary);
    }
    const menu = { items: [{ name: 'join', primary: 1 }], button_style: 'glass' };
    const webStyles = guestWebToolbarStyles(menu.button_style);
    assert.equal(composeVisitorToolbar(CONFIG, menu, { webStyles })[0]?.props?.style, 'glassProminent');
    assert.equal(composeVisitorToolbar(CONFIG, menu)[0]?.props?.style, undefined);
});

test('Automatic on guest web respects project overrides and covers the mobile menu trigger', () => {
    const webStyles = guestWebToolbarStyles('');
    const menu = { items: [{ name: 'search' }, { name: 'login' }] };
    const config = [
        { component: 'search', trigger: { style: 'plain' } },
        { component: 'link', una: 'login', props: { style: 'glass' } },
        { component: 'menu_navigation', props: { auth: true } },
    ];
    const [search, login, navigation] = composeVisitorToolbar(config, menu, { webStyles });
    assert.equal(search?.trigger?.style, 'plain');
    assert.equal(login?.props?.style, 'glass');
    assert.deepEqual(navigation?.props, { style: 'bordered', auth: true });
    assert.deepEqual(composeVisitorToolbar(config, menu)[2]?.props, { auth: true });
});
