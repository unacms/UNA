/** Public entry points only. Never include the viewer's session, profile or page data. */
export function siteGuide(origin: string): string {
    const host = new URL(origin).hostname;
    return [
        '# ' + host,
        '',
        '> Public pages on ' + host + '. Some features require an account.',
        '',
        '## Navigation',
        '',
        '- [Home](' + origin + '/)',
        '- [Public sitemap](' + origin + '/sitemap.xml)',
        '- [Crawler rules](' + origin + '/robots.txt)',
        '',
    ].join('\n');
}

export function resourceManifest(origin: string) {
    const host = new URL(origin).hostname;
    return {
        entries: [{
            identifier: 'urn:air:' + host + ':site:sitemap',
            displayName: host + ' public sitemap',
            type: 'application/xml',
            url: origin + '/sitemap.xml',
            representativeQueries: [
                'Where can I find public pages on ' + host + '?',
                'What is the sitemap for ' + host + '?',
            ],
        }],
    };
}
