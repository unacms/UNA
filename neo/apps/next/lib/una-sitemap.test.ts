// Run with `node --test apps/next/lib/una-sitemap.test.ts` from the NEO root (Node 24 strips the types).
import assert from 'node:assert/strict';
import test from 'node:test';
import { unaAppPath } from '../../../packages/app/lib/navigation/una-app-path.ts';
import { neoSitemap, sitemapBase } from './una-sitemap.ts';

const NEO = 'https://neo.example';

function urlset(...entries: string[]): string {
    return '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        + entries.join('') + '</urlset>';
}
const url = (loc: string, lastmod = '') => `<url><loc>${loc}</loc>${lastmod ? `<lastmod>${lastmod}</lastmod>` : ''}</url>`;

test('links move to the NEO origin, dates stay', () => {
    const xml = urlset(
        url('https://una.example/'),
        url('https://una.example/persons-home'),
        url('https://una.example/view-post/12', '2026-11-30'),
    );
    assert.equal(neoSitemap(xml, 'https://una.example', NEO, unaAppPath), urlset(
        url('https://neo.example/'),
        url('https://neo.example/persons-home'),
        url('https://neo.example/view-post/12', '2026-11-30'),
    ));
});

test('a UNA in a folder: its path is left out', () => {
    const xml = urlset(url('https://una.example/una/'), url('https://una.example/una/about'));
    assert.equal(neoSitemap(xml, 'https://una.example/una', NEO, unaAppPath), urlset(
        url('https://neo.example/'),
        url('https://neo.example/about'),
    ));
});

test('escaped query strings are read and written back escaped', () => {
    const xml = urlset(url('https://una.example/search?a=1&amp;b=%C3%A9'));
    assert.equal(neoSitemap(xml, 'https://una.example', NEO + '/', unaAppPath),
        urlset(url('https://neo.example/search?a=1&amp;b=%C3%A9')));
});

test('scripts and links off UNA are left out', () => {
    const xml = urlset(
        url('https://una.example/page.php?i=about'),
        url('https://una.example/about'),
        url('https://elsewhere.example/x'),
    );
    assert.equal(sitemapBase(xml, 'https://una.example'), 'https://una.example');
    assert.equal(neoSitemap(xml, 'https://una.example', NEO, unaAppPath), urlset(url('https://neo.example/about')));
});

test('UNA named by another host than NEO calls it: the links\' one origin is UNA', () => {
    const xml = urlset(url('http://yasko.local:8088/'), url('http://yasko.local:8088/about'));
    assert.equal(sitemapBase(xml, 'http://localhost:8088'), 'http://yasko.local:8088/');
    assert.equal(neoSitemap(xml, 'http://localhost:8088', 'http://localhost:3000', unaAppPath), urlset(
        url('http://localhost:3000/'),
        url('http://localhost:3000/about'),
    ));
});

test('a sitemap index keeps its form', () => {
    const xml = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        + '<sitemap><loc>https://una.example/sitemap-posts.xml</loc></sitemap></sitemapindex>';
    assert.equal(neoSitemap(xml, 'https://una.example', NEO, unaAppPath),
        '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        + '<sitemap><loc>https://neo.example/sitemap-posts.xml</loc></sitemap></sitemapindex>');
});

test('anything but a sitemap is null', () => {
    assert.equal(neoSitemap('<!DOCTYPE html><html><body>Home</body></html>', 'https://una.example', NEO, unaAppPath), null);
    assert.equal(neoSitemap('', 'https://una.example', NEO, unaAppPath), null);
});

test('an empty sitemap stays empty', () => {
    assert.equal(neoSitemap(urlset(), 'https://una.example', NEO, unaAppPath), urlset());
});
