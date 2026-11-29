// Run with `node --test tests/units/template/scripts/artificer_htmx_navigation.test.mjs` from the repository root.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const UTILS_PATH = path.resolve(__dirname, '../../../../modules/boonex/artificer/js/utils.js');
const UTILS_SOURCE = fs.readFileSync(UTILS_PATH, 'utf8');

/** Minimal DOM/HTMX/jQuery harness that executes the real BxArtificerUtils constructor. */
function createArtificerHarness({ hasNavigationLinks = true } = {}) {
    const handlers = new Map();
    const processedNodes = [];

    const makeTag = (tagName, attrs = {}, textContent = '') => {
        const tag = {
            tagName: tagName.toUpperCase(),
            attrs: { ...attrs },
            textContent,
            removed: false,
            remove() {
                tag.removed = true;
                const idx = headTags.indexOf(tag);
                if (idx !== -1) headTags.splice(idx, 1);
            },
        };
        return tag;
    };

    const headTags = [
        makeTag('link', { rel: 'canonical', href: 'https://example.test/initial' }),
        makeTag('meta', { name: 'description', content: 'Initial description' }),
        makeTag('meta', { property: 'og:title', content: 'Initial OG' }),
        makeTag('link', { rel: 'stylesheet', href: '/keep-me.css' }),
    ];

    const isPageMetaTag = (tag) => {
        if (tag.tagName === 'LINK') {
            return (
                tag.attrs.rel === 'canonical' ||
                tag.attrs.type === 'application/json+oembed' ||
                tag.attrs.type === 'application/rss+xml'
            );
        }
        if (tag.tagName === 'META') {
            const name = tag.attrs.name || '';
            const prop = tag.attrs.property || '';
            return (
                prop.startsWith('og:') ||
                name.startsWith('twitter:') ||
                name === 'robots' ||
                name === 'keywords' ||
                name === 'description' ||
                name.startsWith('geo.') ||
                name === 'ICBM'
            );
        }
        return false;
    };

    let liveTarget = { id: 'bx-content-with-cover-wrapper', version: 'initial' };

    const document = {
        title: 'Initial Title',
        head: {
            querySelectorAll() {
                return headTags.filter(isPageMetaTag);
            },
            append(...nodes) {
                headTags.push(...nodes);
            },
        },
        querySelector(selector) {
            if (selector === 'a[hx-sync="body:replace"]') {
                return hasNavigationLinks ? { tagName: 'A' } : null;
            }
            if (selector === '#bx-content-with-cover-wrapper') {
                return liveTarget;
            }
            if (selector === '#bx-content-wrapper') {
                return { id: 'bx-content-wrapper', version: 'submenu-target' };
            }
            return null;
        },
    };

    const htmx = {
        config: {
            history: 'restore',
            noSwap: [],
        },
        on(eventName, fn) {
            if (!handlers.has(eventName)) handlers.set(eventName, []);
            handlers.get(eventName).push(fn);
        },
        emit(eventName, evt = {}) {
            let defaultPrevented = false;
            const eventObj = {
                ...evt,
                preventDefault() {
                    defaultPrevented = true;
                },
                get defaultPrevented() {
                    return defaultPrevented;
                },
            };
            for (const fn of handlers.get(eventName) || []) {
                fn(eventObj);
            }
            return eventObj;
        },
    };

    const $ = (arg) => {
        if (arg === document) {
            return { ready() {} };
        }
        return {
            length: 0,
            addClass() { return this; },
            removeClass() { return this; },
            find() { return this; },
            each() { return this; },
            bxProcessHtml() {
                processedNodes.push(arg);
                return this;
            },
        };
    };

    const context = {
        htmx,
        document,
        $,
        localStorage: {},
        window: {
            matchMedia: () => ({ matches: false, addEventListener() {} }),
        },
    };

    vm.createContext(context);
    vm.runInContext(UTILS_SOURCE, context, { filename: 'modules/boonex/artificer/js/utils.js' });
    vm.runInContext(
        'new BxArtificerUtils({ sActionUri: "artificer", sActionUrl: "/", sObject: "oBxArtificerUtils", sColorScheme: "auto" });',
        context,
    );

    const makeNavLink = (targetSelector = '#bx-content-with-cover-wrapper', sync = 'body:replace') => ({
        matches(selector) {
            return sync === 'body:replace' && selector === 'a[hx-sync="body:replace"]';
        },
        getAttribute(name) {
            if (name === 'hx-target') return targetSelector;
            if (name === 'hx-sync') return sync;
            return null;
        },
    });

    const makeSwappedNode = ({ id = 'bx-content-with-cover-wrapper', title, canonical, description, ogTitle } = {}) => {
        const classes = new Set();
        const metaTags = [];
        if (canonical) metaTags.push(makeTag('link', { rel: 'canonical', href: canonical }));
        if (description) metaTags.push(makeTag('meta', { name: 'description', content: description }));
        if (ogTitle) metaTags.push(makeTag('meta', { property: 'og:title', content: ogTitle }));

        let metaRemoved = false;
        const template = title
            ? {
                  content: {
                      querySelector(sel) {
                          return sel === 'title' ? { textContent: title } : null;
                      },
                      querySelectorAll() {
                          return [...metaTags];
                      },
                  },
                  remove() {
                      metaRemoved = true;
                  },
                  get removed() {
                      return metaRemoved;
                  },
              }
            : null;

        return {
            id,
            nodeType: 1,
            classList: {
                add(cls) { classes.add(cls); },
                has(cls) { return classes.has(cls); },
            },
            querySelector(sel) {
                return sel === 'template[data-bx-navigation-meta]' && !metaRemoved ? template : null;
            },
            get metaTemplate() {
                return template;
            },
        };
    };

    /** Simulate an HTMX navigation whose response/assets resolve via a controllable promise. */
    function startNavigation({ link = makeNavLink(), swappedNode, aborted = false } = {}) {
        const ctx = {
            sourceElement: link,
            target: { stale: true },
            request: { signal: { aborted } },
        };
        let resolveAssets;
        const assetsReady = new Promise((resolve) => {
            resolveAssets = resolve;
        });

        htmx.emit('htmx:before:request', { detail: { ctx } });

        const finish = async () => {
            await assetsReady;
            const afterEvt = htmx.emit('htmx:after:request', { detail: { ctx } });
            if (afterEvt.defaultPrevented) {
                return { swapped: false, afterEvt, ctx };
            }
            liveTarget = swappedNode;
            htmx.emit('htmx:before:settle', { target: swappedNode, detail: { newContent: [swappedNode] } });
            return { swapped: true, afterEvt, ctx };
        };

        return { ctx, resolveAssets, finish };
    }

    return {
        htmx,
        document,
        headTags,
        processedNodes,
        makeNavLink,
        makeSwappedNode,
        startNavigation,
        getLiveTarget: () => liveTarget,
        setLiveTarget: (node) => { liveTarget = node; },
    };
}

test('delayed first navigation is ignored when a newer navigation starts and finishes first', async () => {
    const h = createArtificerHarness();

    const nodeA = h.makeSwappedNode({
        title: 'Page A',
        canonical: 'https://example.test/page-a',
        description: 'Description A',
        ogTitle: 'OG A',
    });
    const nodeB = h.makeSwappedNode({
        title: 'Page B',
        canonical: 'https://example.test/page-b',
        description: 'Description B',
        ogTitle: 'OG B',
    });

    const navA = h.startNavigation({ swappedNode: nodeA });
    const navB = h.startNavigation({ swappedNode: nodeB });

    const doneA = navA.finish();
    const doneB = navB.finish();

    // Navigation B's assets finish first; Navigation A resolves later.
    navB.resolveAssets();
    const resB = await doneB;
    navA.resolveAssets();
    const resA = await doneA;

    assert.equal(resB.swapped, true);
    assert.equal(resB.afterEvt.defaultPrevented, false);
    assert.equal(resA.swapped, false);
    assert.equal(resA.afterEvt.defaultPrevented, true);

    assert.equal(h.getLiveTarget(), nodeB);
    assert.equal(h.document.title, 'Page B');
    assert.equal(nodeB.classList.has('bx-navigation-enter'), true);
    assert.equal(nodeB.metaTemplate.removed, true);
    assert.equal(nodeA.classList.has('bx-navigation-enter'), false);
    assert.equal(nodeA.metaTemplate.removed, false);

    // Head retains stylesheet + only Page B's metadata tags.
    assert.deepEqual(
        h.headTags.map((t) => ({ tag: t.tagName, ...t.attrs })),
        [
            { tag: 'LINK', rel: 'stylesheet', href: '/keep-me.css' },
            { tag: 'LINK', rel: 'canonical', href: 'https://example.test/page-b' },
            { tag: 'META', name: 'description', content: 'Description B' },
            { tag: 'META', property: 'og:title', content: 'OG B' },
        ],
    );
    assert.deepEqual(h.processedNodes, [nodeB]);
});

test('delayed first navigation finishing before second navigation settles is still prevented', async () => {
    const h = createArtificerHarness();

    const nodeA = h.makeSwappedNode({ title: 'Page A', canonical: 'https://example.test/a' });
    const nodeB = h.makeSwappedNode({ title: 'Page B', canonical: 'https://example.test/b' });

    const navA = h.startNavigation({ swappedNode: nodeA });
    const navB = h.startNavigation({ swappedNode: nodeB });

    const doneA = navA.finish();
    const doneB = navB.finish();

    // Even if A arrives before B, B already became the active navigation.
    navA.resolveAssets();
    const resA = await doneA;
    assert.equal(resA.swapped, false);
    assert.equal(resA.afterEvt.defaultPrevented, true);
    assert.equal(h.document.title, 'Initial Title');

    // Re-querying ctx.target picks up the live DOM element before B swaps.
    const refreshedTarget = { id: 'bx-content-with-cover-wrapper', refreshed: true };
    h.setLiveTarget(refreshedTarget);

    navB.resolveAssets();
    const resB = await doneB;
    assert.equal(resB.swapped, true);
    assert.equal(resB.ctx.target, refreshedTarget);
    assert.equal(h.document.title, 'Page B');
});

test('aborted latest navigation is prevented from swapping', async () => {
    const h = createArtificerHarness();
    const node = h.makeSwappedNode({ title: 'Aborted Page' });

    const nav = h.startNavigation({ swappedNode: node, aborted: true });
    nav.resolveAssets();
    const res = await nav.finish();

    assert.equal(res.swapped, false);
    assert.equal(res.afterEvt.defaultPrevented, true);
    assert.equal(h.document.title, 'Initial Title');
});

test('non-navigation HTMX requests do not interfere with active navigation tracking', async () => {
    const h = createArtificerHarness();
    const navNode = h.makeSwappedNode({ title: 'Navigated Page' });
    const widgetLink = h.makeNavLink('#widget-box', null);

    const nav = h.startNavigation({ swappedNode: navNode });

    const widgetCtx = { sourceElement: widgetLink, target: { id: 'widget-box' }, request: { signal: { aborted: false } } };
    h.htmx.emit('htmx:before:request', { detail: { ctx: widgetCtx } });
    const widgetAfter = h.htmx.emit('htmx:after:request', { detail: { ctx: widgetCtx } });
    assert.equal(widgetAfter.defaultPrevented, false);

    nav.resolveAssets();
    const res = await nav.finish();
    assert.equal(res.swapped, true);
    assert.equal(h.document.title, 'Navigated Page');
});

test('Back/Forward history restore reloads the full page when HTMX navigation links exist', () => {
    const withNav = createArtificerHarness({ hasNavigationLinks: true });
    assert.equal(withNav.htmx.config.history, 'restore');
    withNav.htmx.emit('htmx:before:history:restore');
    assert.equal(withNav.htmx.config.history, 'reload');

    const withoutNav = createArtificerHarness({ hasNavigationLinks: false });
    assert.equal(withoutNav.htmx.config.history, 'restore');
    withoutNav.htmx.emit('htmx:before:history:restore');
    assert.equal(withoutNav.htmx.config.history, 'restore');
});

test('leading text node on outerHTML settle still updates metadata from detail.newContent', () => {
    const h = createArtificerHarness();
    const preloadNode = h.makeSwappedNode({ id: 'bx-content-preload', title: 'Ignored Preload' });
    const swappedNode = h.makeSwappedNode({ title: 'Swapped After Text Node', description: 'Updated desc' });

    h.htmx.emit('htmx:before:settle', {
        target: { nodeType: 3 },
        detail: { newContent: [preloadNode, swappedNode] },
    });

    assert.equal(h.document.title, 'Swapped After Text Node');
    assert.equal(swappedNode.classList.has('bx-navigation-enter'), true);
    assert.equal(preloadNode.classList.has('bx-navigation-enter'), false);
    assert.deepEqual(h.processedNodes, [swappedNode]);
});
