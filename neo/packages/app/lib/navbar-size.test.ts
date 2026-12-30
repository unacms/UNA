import { test } from 'node:test';
import assert from 'node:assert/strict';
import { NAVBAR_LOOK_DEFAULT, NAVBAR_SIZES, navbarSize, navbarBarClass, navbarHitArea, navbarLookPadding, navbarRadius, navbarRadiusValue, navbarSkeleton, navbarSkeletonFromOutline, navbarSkeletonLabelWidth, resolveNavbarLook, type NavbarLook } from './navbar-size.ts';
import { NAVBAR_TAB_PADDING } from './navbar-fit.ts';

test('compact tabs and More follow the control heights without changing the Studio shape', () => {
    const compactHeights = { mini: 24, small: 32, regular: 36, large: 44 };
    for (const size of ['mini', 'small', 'regular', 'large'] as const) {
        const look = { size, shape: 'capsule' as const, compactHeights };
        const spec = navbarSize(look);
        assert.equal(spec.height, compactHeights[size]);
        assert.equal(spec.more, spec.height);
        assert.equal(spec.row, 'h-control-' + size + ' min-w-control-' + size);
        assert.equal(navbarRadius(look), 'rounded-full');
        assert.equal(navbarSize({ size, shape: 'rounded' }), NAVBAR_SIZES[size]);
    }
});

test("the tabs take their UNA menu's size and shape", () => {
    assert.deepEqual(resolveNavbarLook({ button_size: 'small', button_shape: 'capsule' }), { size: 'small', shape: 'capsule' });
    assert.deepEqual(resolveNavbarLook({ button_size: 'large', button_shape: 'rounded' }), { size: 'large', shape: 'rounded' });
});

test('automatic, unknown or missing values are the regular rounded tabs', () => {
    assert.deepEqual(resolveNavbarLook({ button_size: '', button_shape: '' }), NAVBAR_LOOK_DEFAULT);
    assert.deepEqual(resolveNavbarLook({ button_size: 'huge', button_shape: 'oval' }), NAVBAR_LOOK_DEFAULT);
    assert.deepEqual(resolveNavbarLook(undefined), NAVBAR_LOOK_DEFAULT);
    assert.deepEqual(resolveNavbarLook({ button_size: 'toString' }), NAVBAR_LOOK_DEFAULT);
});

test('regular tabs are the tabs as they were', () => {
    const regular = NAVBAR_SIZES.regular;
    assert.equal(regular.row, 'h-11 min-w-11');
    assert.equal(regular.more, 44);
    assert.deepEqual(regular.padding, NAVBAR_TAB_PADDING);
    assert.deepEqual(regular.unfitted, { reserve: 'me-13', takeBack: '-ms-13', both: '-ms-13 me-13' });
    assert.equal(navbarRadius(NAVBAR_LOOK_DEFAULT), 'rounded-xl');
    assert.equal(navbarBarClass(NAVBAR_LOOK_DEFAULT), '');
});

test('each size is a square for an icon, and keeps More plus the gap before the fit', () => {
    for (const [name, spec] of Object.entries(NAVBAR_SIZES)) {
        assert.equal(spec.more, spec.height, name);
        assert.match(spec.row, new RegExp(`^h-${spec.height / 4} min-w-${spec.height / 4}$`), name);
        // the room kept after a tab: the 8px gap and More, in Tailwind's 4px steps
        assert.equal(spec.unfitted.reserve, `me-${(spec.more + 8) / 4}`, name);
        // an icon alone fills the square: padding on each side is half of what the icon leaves
        const side = (spec.height - spec.iconPx) / 2 / 4;
        assert.equal(spec.padding.icon, `px-${side}`, name);
    }
});

test('a capsule has fully round ends, and so does its highlight', () => {
    const look = { size: 'small', shape: 'capsule' } as const;
    assert.equal(navbarRadius(look), 'rounded-full');
    assert.equal(navbarRadiusValue(look), '9999px');
    assert.equal(navbarBarClass(look), 'neo-navbar-capsule');
    assert.equal(navbarLookPadding(look, true, true), 'ps-2.5 pe-3');
    assert.equal(navbarLookPadding(look, false, true), 'px-3');
});

test('the visitors\' Site menu loads as a few text links in small capsules, other menus as icon tabs', () => {
    assert.deepEqual(navbarSkeleton(true, 12), { look: { size: 'small', shape: 'capsule' }, count: 2, icons: false, more: false });
    assert.deepEqual(navbarSkeleton(false, 12), { look: NAVBAR_LOOK_DEFAULT, count: 12, icons: true, more: true });
});

test('placeholders follow the outline UNA sends with the page: as many tabs, their icons and label lengths, the menu\'s look', () => {
    assert.deepEqual(
        navbarSkeletonFromOutline({ size: 'small', shape: 'capsule', items: [{ icon: 0, label: 5 }, { icon: 0, label: 7 }, { icon: 1, label: 4 }], more: 0 }),
        { look: { size: 'small', shape: 'capsule' }, count: 3, icons: true, more: false, items: [{ icon: false, label: 5 }, { icon: false, label: 7 }, { icon: true, label: 4 }] }
    );
    // automatic look, More, an icon alone
    assert.deepEqual(
        navbarSkeletonFromOutline({ size: '', shape: '', items: [{ icon: 1, label: 0 }], more: 1 }),
        { look: NAVBAR_LOOK_DEFAULT, count: 1, icons: true, more: true, items: [{ icon: true, label: 0 }] }
    );
    // an empty menu has no placeholders
    assert.equal(navbarSkeletonFromOutline({ size: 'small', shape: 'capsule', items: [], more: 0 })?.count, 0);
    // not an outline: an older UNA
    for (const value of [undefined, null, '', [], { items: 'x' }]) assert.equal(navbarSkeletonFromOutline(value), null);
    // at most 16, then More
    const many = navbarSkeletonFromOutline({ items: Array.from({ length: 30 }, () => ({ icon: 1, label: 6 })) });
    assert.equal(many?.count, 16);
    assert.equal(many?.more, true);
});

test('a placeholder label is about as wide as its text', () => {
    assert.equal(navbarSkeletonLabelWidth({ size: 'small', shape: 'capsule' }, 5), 38);
    assert.equal(navbarSkeletonLabelWidth({ size: 'mini', shape: 'capsule' }, 5), 33);
    assert.equal(navbarSkeletonLabelWidth(NAVBAR_LOOK_DEFAULT, 1), 16, 'never thinner than a short word');
});

test('a tab\'s interactive area is 44px tall, or the tab itself when it is taller', () => {
    const area = (look: NavbarLook) => {
        const added = navbarHitArea(look).match(/^hit-area-(\d+)$/);
        return navbarSize(look).height + 2 * Number(added?.[1] ?? 0);
    };
    const compactHeights = { mini: 24, small: 32, regular: 36, large: 44 };
    for (const size of ['mini', 'small', 'regular'] as const) {
        assert.equal(area({ size, shape: 'capsule' }), 44, size);
        assert.equal(area({ size, shape: 'capsule', compactHeights }), 44, `compact ${size}`);
    }
    assert.equal(navbarHitArea({ size: 'regular', shape: 'rounded' }), '');
    assert.equal(navbarHitArea({ size: 'large', shape: 'rounded' }), '');
});
