import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cardImageSizes, resolveCardImageSizes, getContentCardByline, getContentCardImage, getContentCardPrice, getContentCardSummary, getContentCardTime } from './content-card.ts';

test('the picture is the image, else the cover, else none', () => {
    const image = { storage: 'bx_posts_photos', src: 'https://site/s/a.jpg' };
    const cover = { src: 'https://site/s/c.jpg' };
    assert.equal(getContentCardImage({ image, cover }), image);
    assert.equal(getContentCardImage({ image: false, cover }), cover, "a product's cover");
    assert.equal(getContentCardImage({ image: '', cover: { storage: 'x' } }), null, 'a cover without a picture');
    assert.equal(getContentCardImage({ image: { src: '' } }), null);
    assert.equal(getContentCardImage(null), null);
});

test("the price is UNA's text", () => {
    assert.equal(getContentCardPrice({ price_text: ' €12.50 ' }), '€12.50');
    assert.equal(getContentCardPrice({ price_text: 'Free' }), 'Free');
    assert.equal(getContentCardPrice({ price_single: 12 }), '', 'no text: no price, never a made-up "$"');
    assert.equal(getContentCardPrice(undefined), '');
});

test('the summary is one line', () => {
    assert.equal(getContentCardSummary({ summary_plain: 'Trip notes\n\n #neotrip  and more ' }), 'Trip notes #neotrip and more');
    assert.equal(getContentCardSummary({ summary_plain: null }), '');
});

test('the time is the first known one', () => {
    assert.equal(getContentCardTime({ added: 1794552299 }), 1794552299);
    assert.equal(getContentCardTime({ date: '1794149090', added: 1 }), 1794149090);
    assert.equal(getContentCardTime({ date: 'soon' }), 0);
    assert.equal(getContentCardTime({}), 0);
});

test('phone card thumbnails follow the profile width until the grid starts', () => {
    const grid = cardImageSizes();
    assert.equal(grid, '(max-width: 640px) 50vw, (max-width: 768px) 33vw, (max-width: 1024px) 25vw, (max-width: 1280px) 25vw, 320px');
    const mixed = cardImageSizes(56, 640);
    assert.ok(mixed.startsWith('(width < 640px) 56px, '));
    assert.ok(mixed.endsWith('(max-width: 1280px) calc(100vw / 4), 320px'));
    assert.equal(cardImageSizes(48, 720), mixed.replace('(width < 640px) 56px', '(width < 720px) 48px'));
    assert.equal(cardImageSizes(NaN, 640), grid);
    assert.equal(cardImageSizes(0, 640), grid);
    assert.equal(cardImageSizes(56, -1), grid);
});

test('lazy guest images use the rendered width with the configured grid as fallback', () => {
    const fallback = cardImageSizes(48, 720);
    assert.equal(resolveCardImageSizes(fallback, true), `auto, ${fallback}`);
    assert.equal(resolveCardImageSizes(fallback, true, false), `auto, ${fallback}`);
});

test('eager content images and profile preloads retain the viewport estimate', () => {
    const fallback = cardImageSizes(56, 640);
    for (const priority of [true, 'high', 'all', 'tablet', 'wide-tablet'] as const)
        assert.equal(resolveCardImageSizes(fallback, true, priority), fallback);
});

test('signed-in and native cards keep the default image sizing regardless of priority', () => {
    const fallback = cardImageSizes(56, 640);
    for (const priority of [undefined, false, true, 'high', 'all', 'tablet', 'wide-tablet'] as const)
        assert.equal(resolveCardImageSizes(fallback, false, priority), 'auto');
});

test('Next offers small phone thumbnails as well as grid candidates', async () => {
    const { getImageProps } = await import('next/image.js');
    const sizes = cardImageSizes(56, 640);
    const { props } = getImageProps({ src: '/card.jpg', alt: '', fill: true, sizes });
    assert.match(props.srcSet ?? '', / 64w,/);
    assert.match(props.srcSet ?? '', / 128w,/);
    assert.match(props.srcSet ?? '', / 640w,/);
});

test('guest cards respect the selected author and date, including their order and visibility', () => {
    const raw = { author_data: { display_name: 'Raw' }, added: 200 };
    const profile = { display_name: 'Public', id: 1, url: '/profile' };
    const author = { name: 'author', content_type: 'profile', data: profile };
    const date = { name: 'date', content_type: 'time', title: '100' };
    const card = (items: unknown[]) => getContentCardByline({ ...raw, meta: { items } }, true);
    assert.deepEqual(card([author, date]), { author: profile, ts: 100, dateFirst: false });
    assert.deepEqual(card([date, author]), { author: profile, ts: 100, dateFirst: true });
    assert.equal(card([date]).author, undefined);
    assert.equal(card([author]).ts, 0);
    assert.equal(card([{ ...author, data: null }]).author, undefined);
    assert.equal(card([{ ...date, title: '' }]).author, undefined);
    assert.equal(card([{ ...author, content_type: 'unknown' }]).author, undefined);
    assert.equal(card([{ ...author, data: null }]).ts, 0);
});

test('cards without byline items and existing member and native cards keep their data', () => {
    const raw = { author_data: { display_name: 'Original' }, added: 200 };
    const fallback = { author: raw.author_data, ts: 200, dateFirst: false };
    assert.deepEqual(getContentCardByline(raw, true), fallback);
    for (const items of [[], [{ name: 'comments' }], [null, { name: 'status' }]]) {
        assert.deepEqual(getContentCardByline({ ...raw, meta: { items } }, true), fallback);
    }
    const date = { name: 'date', content_type: 'time', title: '100' };
    assert.deepEqual(getContentCardByline({ ...raw, meta: { items: [date] } }, false), fallback);
});
