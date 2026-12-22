// Run with `node --test apps/next/lib/search-indexing.test.ts` from the NEO root (Node 24 strips the types).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { browseCanonical, guestCanonicalPath, indexingHeaders, isSiteNoindex, pageRobots } from './search-indexing.ts';

test('NEO_NOINDEX turns the site switch on', () => {
    for (const value of ['1', 'true', 'TRUE', ' yes ', 'on']) assert.equal(isSiteNoindex({ NEO_NOINDEX: value }), true, value);
    for (const value of [undefined, '', '0', 'false', 'no', 'off', 'maybe']) assert.equal(isSiteNoindex({ NEO_NOINDEX: value }), false, String(value));
});

test('a page without a rule prints no tag', () => {
    assert.equal(pageRobots(undefined), null);
    assert.equal(pageRobots(''), null);
    assert.equal(pageRobots('index, follow'), null);
    assert.equal(pageRobots('all'), null);
    assert.equal(pageRobots(42), null);
});

test("UNA's page rule is kept as written", () => {
    assert.equal(pageRobots('noindex'), 'noindex');
    assert.equal(pageRobots('NOINDEX,NOFOLLOW'), 'noindex, nofollow');
    assert.equal(pageRobots('none'), 'none');
    assert.equal(pageRobots('index, nosnippet'), 'nosnippet');
    assert.equal(pageRobots('noimageindex, max-snippet : 0'), 'noimageindex, max-snippet:0');
});

test('the site switch adds noindex to the page rule', () => {
    assert.equal(pageRobots(undefined, true), 'noindex');
    assert.equal(pageRobots('nosnippet', true), 'noindex, nosnippet');
    assert.equal(pageRobots('noindex, nofollow', true), 'noindex, nofollow');
    assert.equal(pageRobots('none', true), 'none');
});

test('only the exact public hostname can use the exception, and page rules still win', () => {
    const env = { NEO_NOINDEX: '1', NEO_INDEX_HOST: 'public.example' };
    const pattern = indexingHeaders(env)[0]?.missing?.[0]?.value;
    assert.ok(pattern);
    for (const host of ['public.example', 'PUBLIC.example:443', 'www.public.example', 'publicXexample', 'preview.example', 'public.example.invalid', '']) {
        const expected = !['public.example', 'PUBLIC.example:443'].includes(host);
        assert.equal(isSiteNoindex(env, host), expected);
        assert.equal(new RegExp('^' + pattern + '$', 'i').test(host.split(':')[0]!), !expected);
    }
    assert.equal(pageRobots('noindex', isSiteNoindex(env, 'public.example')), 'noindex');
    assert.equal(isSiteNoindex(env, null), true);
    assert.equal(isSiteNoindex({ NEO_INDEX_HOST: '*.example' }, 'public.example'), true);
    assert.deepEqual(indexingHeaders({}), []);
    assert.equal(indexingHeaders({ NEO_NOINDEX: '1' })[0]?.missing, undefined);
});

test('only guest source paths can replace the web canonical', () => {
    const path = '/view-post/caf%C3%A9';
    assert.equal(guestCanonicalPath(path, null), path);
    assert.equal(guestCanonicalPath(path, { id: 1 }), undefined);
    for (const value of [undefined, false, {}, '', '/', 'relative', 'https://example.org/post', '//example.org',
        '/\\example.org', '/%2fexample.org', '/%5cexample.org', '/a/..//evil', '/%2e%2e/path', '/bad%',
        '/post?token=x', '/post#reply', '/post%0A', '/post%3Fkey=value']) {
        assert.equal(guestCanonicalPath(value, null), undefined);
    }
});

test('legacy local source links keep only the page and entry ID', () => {
    const page = '/page/view-post?id=35';
    assert.equal(guestCanonicalPath('/page.php?i=view-post&id=35', null), page);
    assert.equal(guestCanonicalPath(page, null), page);
    assert.equal(guestCanonicalPath('/view-post?id=35', null), '/view-post?id=35');
    for (const path of ['/page.php?i=//external&id=35', '/page.php?i=view-post&id=35&token=1',
        '/view-post?id=0', '/view-post?id=2&id=3', '/view-post?id=35#reply']) {
        assert.equal(guestCanonicalPath(path, null), undefined);
    }
});

test('browse metadata preserves distinct results and folds only first-page defaults', () => {
    const url = '/browse?type=&start=0&per_page=12';
    assert.equal(browseCanonical(url, '', null), '/browse');
    assert.equal(browseCanonical(url, 'category=2', null), '/browse?category=2');
    assert.equal(browseCanonical('/browse?start=24&per_page=12&type=', 'start=24&per_page=12', null), '/browse?start=24&per_page=12');
    assert.equal(browseCanonical('/browse?order=name&start=0', '', null), '/browse?order=name');
    assert.equal(browseCanonical(url, '', { id: 2 }), url);
    for (const query of [null, undefined, 'start=1&start=2', 'next=external', 'category=-1', 'per_page=0']) {
        assert.equal(browseCanonical(url, query, null), url);
    }
    for (const other of ['/search?_q=example&start=0', '/browse?search=1&start=0', '/browse?type=active']) {
        assert.equal(browseCanonical(other, '', null), other);
    }
});
