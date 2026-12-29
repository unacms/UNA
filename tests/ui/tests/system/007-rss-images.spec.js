const {test, expect} = require('@playwright/test');

async function render(page, xml, limit = 2) {
    await page.goto('login');
    await page.route('https://example.invalid/**', route => route.abort());
    await page.addScriptTag({url: '/inc/js/jquery.dolRSSFeed.js'});
    await page.route('**/get_rss_feed.php?*', route => route.fulfill({contentType: 'application/xml', body: xml}));
    await page.evaluate(count => {
        const holder = document.createElement('div');
        holder.setAttribute('rssobject', 'sys_page_block');
        holder.setAttribute('rssid', '5');
        holder.setAttribute('rssnum', count);
        document.body.append(holder);
        window.jQuery(holder).dolRSSFeed();
    }, limit);
    return page.locator('.sys-rss-item-wrapper');
}

test('Atom media groups use a single thumbnail linked to the alternate page', async ({page}) => {
    const rows = await render(page, `<feed xmlns="http://www.w3.org/2005/Atom" xmlns:m="http://search.yahoo.com/mrss/">
        <title>Channel</title><link rel="alternate" href="https://example.invalid/channel"/>
        <entry><title>Video</title><link rel="self" href="https://example.invalid/xml"/>
          <link rel="alternate" href="https://example.invalid/watch"/>
          <m:group><m:content url="https://example.invalid/movie" type="video/mp4"/>
            <m:thumbnail url="https://example.invalid/cover.jpg"/>
            <m:thumbnail url="https://example.invalid/small.jpg"/></m:group>
        </entry><entry><title>Second</title></entry></feed>`, 1);
    await expect(rows).toHaveCount(1);
    await expect(rows.locator('img')).toHaveCount(1);
    await expect(rows.locator('a img')).toHaveAttribute('src', 'https://example.invalid/cover.jpg');
    await expect(rows.getByRole('link', {name: 'Video'})).toHaveAttribute('href', 'https://example.invalid/watch');
});

test('RSS preserves formatted summaries and ignores non-image or invalid attachments', async ({page}) => {
    const rows = await render(page, `<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel>
      <title>News</title><link>https://example.invalid/</link>
      <item><title>Photos</title><description><![CDATA[<p><strong>Story</strong></p>]]></description>
        <enclosure url="https://example.invalid/photo?a=1&amp;b=2" type="image/jpeg"/>
        <media:thumbnail url="https://example.invalid/thumb.jpg"/></item>
      <item><title>Text</title><enclosure type="audio/mpeg" url="https://example.invalid/audio.mp3"/>
        <media:thumbnail url="data:,ignore"/></item>
      <item><title>Hidden by limit</title></item></channel></rss>`);
    await expect(rows).toHaveCount(2);
    await expect(rows.first().locator('strong')).toHaveText('Story');
    await expect(rows.first().locator('img')).toHaveAttribute('src', 'https://example.invalid/photo?a=1&b=2');
    await expect(rows.last().locator('img')).toHaveCount(0);
});

test('An inline image is not repeated and untrusted markup stays inert', async ({page}) => {
    const rows = await render(page, `<rss version="2.0"><channel>
      <title>Test</title><item><title>Photo</title>
      <description><![CDATA[<img src="https://example.invalid/1.jpg" alt="Photo" onload="unused"><iframe></iframe>]]></description>
      <enclosure type="image/jpeg" url="https://example.invalid/1.jpg"/></item>
      </channel></rss>`);
    await expect(rows.locator('img')).toHaveCount(1);
    await expect(rows.locator('img')).toHaveAttribute('alt', 'Photo');
    await expect(rows.locator('iframe, [onload]')).toHaveCount(0);
});
