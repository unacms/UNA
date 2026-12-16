import test from 'node:test';
import assert from 'node:assert/strict';
import { canRenderInitialFooter, footerLanguage, footerControl, footerLabel, footerSections, preferenceIcon } from './footer-menu.ts';

test('Navigation can omit every footer control, including Theme', () => {
    const links = [{ name: 'about' }, { name: 'copyright' }];
    assert.deepEqual(footerSections(links, ['en', 'fr'], true, true), { links, tools: [] });
    assert.deepEqual(footerSections([], ['en', 'fr'], true, true), { links: [], tools: [] });
});

test('retain server order and filter only unavailable actions', () => {
    const tools = ['accessibility', 'sounds', 'color_scheme', 'switch_language', 'edit_mode'].map(name => ({ name }));
    const badge = { name: 'powered_by', icon: '<svg/>' };
    const menu = [...tools, { name: 'switch_template' }, badge];
    assert.deepEqual(footerSections(menu, ['auto', 'en', 'fr'], true, true), { links: [], tools: [...tools, badge] });
    assert.deepEqual(footerSections(menu, ['auto', 'en'], false, true).tools, [tools[0], tools[2], tools[4], badge]);
});

test('preserve configured icons and keep the title if there is no glyph', () => {
    assert.equal(preferenceIcon('Eclipse', 'Eclipse', 'Moon'), 'Moon');
    assert.equal(preferenceIcon('Sun', 'Eclipse', 'Moon'), 'Sun');
    assert.equal(footerLabel({ title: 'Example', icon_only: 1 }), 'Example');
    assert.equal(footerLabel({ title: 'Example', image: '/logo.png', icon_only: 1 }), undefined);
    assert.equal(footerLabel({ title: 'Example', icon: 'Sun', icon_only: '0' }), 'Example');
    assert.equal(footerLabel({ title: 'Example', icon: 'Sun', icon_only: true }), undefined);
});

test('only icon-only preference controls need a tooltip', () => {
    const item = { title: 'Theme', icon: 'Moon' };
    assert.equal(footerControl(item, 'Theme').tooltip, undefined);
    assert.equal(footerControl({ ...item, icon_only: 1 }, 'Theme').tooltip, 'Theme');
    assert.equal(footerControl({}, 'Theme').accessibilityLabel, 'Theme');
});


test('only viewport-independent guest footer items can appear before hydration', () => {
    assert.equal(canRenderInitialFooter(undefined), false);
    assert.equal(canRenderInitialFooter([]), true);
    assert.equal(canRenderInitialFooter([{ hidden_on: false }, { hidden_on: [] }]), true);
    assert.equal(canRenderInitialFooter([{ hidden_on: ['desktop'] }]), false);
    assert.equal(canRenderInitialFooter([{ subitems: [{ hidden_on: ['phone'] }] }]), false);
    assert.equal(canRenderInitialFooter([{ items: { terms: { hidden_on: ['tablet'] } } }]), false);
});

test('the initial language trigger follows the request until preferences hydrate', () => {
    const langs = ['auto', 'en', 'ru'];
    const initial = { currentLang: 'ru', activeLang: 'ru' };
    assert.deepEqual(footerLanguage(langs, 'auto', 'en', false, 'ru'), initial);
    assert.deepEqual(footerLanguage(langs, 'auto', 'ru', false, 'ru'), initial);
    assert.deepEqual(footerLanguage(langs, 'en', 'en', false, 'ru'), initial);
    assert.deepEqual(footerLanguage(langs, 'auto', 'en', true, 'ru'), { currentLang: 'auto', activeLang: 'en' });
    assert.deepEqual(footerLanguage(langs, 'ru', 'ru', true, 'en'), initial);
});
