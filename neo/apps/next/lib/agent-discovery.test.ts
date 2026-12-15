import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resourceManifest, siteGuide } from './agent-discovery.ts';

test('the guide and ARD entry describe the same public sitemap on each tenant', () => {
    for (const host of ['one.example', 'two.example']) {
        const origin = 'https://' + host;
        const guide = siteGuide(origin);
        assert.ok(guide.startsWith('# ' + host + '\n'));
        assert.ok(guide.includes('](' + origin + '/robots.txt)'));
        const [entry] = resourceManifest(origin).entries;
        assert.ok(entry);
        assert.equal(entry.identifier, 'urn:air:' + host + ':site:sitemap');
        assert.equal(entry.type, 'application/xml');
        assert.equal(entry.url, origin + '/sitemap.xml');
        assert.ok(guide.includes('](' + entry.url + ')'));
        assert.equal(entry.representativeQueries.length, 2);
    }
});
