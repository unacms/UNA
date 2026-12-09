import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    hexToRgba,
    isReactionImageUrl,
    isReactionSvg,
    normalizeReactionDisplay,
    resolveDefaultOutlineIcon,
    resolveReactionColor,
    resolveReactionIcon,
} from './reaction-display.ts';

const mapRemoteIcon = (raw: string) =>
    raw
        .replace(/^fa-/, '')
        .replace(/(^|-)([a-z0-9])/g, (_m, _d, ch: string) => ch.toUpperCase());

const emojiFromCode = (code: string) => (code === 'e_1f525' ? '🔥' : undefined);

const iconset = {
    web: {
        default: { svg: 'Smile', emoji: '🙂' },
        like: { svg: 'ThumbsUp', emoji: '👍' },
        love: { svg: 'Heart', emoji: '🥰' },
    },
    native: {
        default: { svg: 'Smile', emoji: '🙂' },
        like: { svg: '', emoji: '👍' },
        love: { svg: '', emoji: '🥰' },
    },
};

test('UNA icon display uses UNA custom Lucide icons on both web and native', () => {
    const customLike = { name: 'like', use: 'icon', icon: 'sparkles', emoji: '👍' };
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: customLike,
            display: 'icon',
            platform: 'web',
            iconTypeFallback: 'emoji',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        'Sparkles'
    );
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: customLike,
            display: 'icon',
            platform: 'native',
            iconTypeFallback: 'emoji',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        'Sparkles'
    );
});

test('UNA emoji display overrides NEO web svg fallback and draws UNA emoji', () => {
    const like = { name: 'like', use: 'emoji', icon: 'thumbs-up', emoji: '👍' };
    const love = { name: 'love', use: 'emoji', icon: 'heart', emoji: '💓' };
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: like,
            display: 'emoji',
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        '👍'
    );
    assert.equal(
        resolveReactionIcon({
            name: 'love',
            item: love,
            display: 'emoji',
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        '💓'
    );
});

test('UNA custom display honors per-reaction icon, emoji, inline svg, and image url', () => {
    const svg = '<svg viewBox="0 0 24 24"><path d="M0 0h24v24H0z"/></svg>';
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: { name: 'like', use: 'image', icon: 'thumbs-up', emoji: '👍', image: svg },
            display: 'custom',
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        svg
    );
    assert.equal(
        resolveReactionIcon({
            name: 'love',
            item: { name: 'love', use: 'image', icon: 'heart', emoji: '💓', image: 'https://example.com/heart.png' },
            display: 'custom',
            platform: 'native',
            iconTypeFallback: 'emoji',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        'https://example.com/heart.png'
    );
    assert.equal(
        resolveReactionIcon({
            name: 'joy',
            item: { name: 'joy', use: 'emoji', icon: 'laugh', emoji: '😆' },
            display: 'custom',
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        '😆'
    );
});

test('Many-mode free-picked emoji stays emoji even in icon display mode', () => {
    assert.equal(
        resolveReactionIcon({
            name: 'e_1f525',
            display: 'icon',
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        '🔥'
    );
});

test('Unvoted default button follows UNA custom icon or custom svg, and stays outline icon in emoji mode', () => {
    assert.equal(
        resolveDefaultOutlineIcon({
            defaultName: 'like',
            defaultItem: { name: 'like', use: 'icon', icon: 'flame', emoji: '👍' },
            platform: 'web',
            iconset,
            mapRemoteIcon,
        }),
        'Flame'
    );
    assert.equal(
        resolveDefaultOutlineIcon({
            defaultName: 'like',
            defaultItem: { name: 'like', use: 'emoji', icon: 'thumbs-up', emoji: '👍' },
            platform: 'web',
            iconset,
            mapRemoteIcon,
        }),
        'ThumbsUp'
    );
    const svg = '<svg viewBox="0 0 24 24"></svg>';
    assert.equal(
        resolveDefaultOutlineIcon({
            defaultName: 'like',
            defaultItem: { name: 'like', use: 'image', icon: 'thumbs-up', emoji: '👍', image: svg },
            platform: 'web',
            iconset,
            mapRemoteIcon,
        }),
        svg
    );
});

test('Older backend without options.display falls back to NEO local icon_type settings', () => {
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: { name: 'like', emoji: '👍' },
            display: undefined,
            platform: 'web',
            iconTypeFallback: 'svg',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        'ThumbsUp'
    );
    assert.equal(
        resolveReactionIcon({
            name: 'like',
            item: { name: 'like', emoji: '👍' },
            display: undefined,
            platform: 'native',
            iconTypeFallback: 'emoji',
            iconset,
            mapRemoteIcon,
            emojiFromCode,
        }),
        '👍'
    );
});

test('display and media predicates validate inputs strictly', () => {
    assert.equal(normalizeReactionDisplay('icon'), 'icon');
    assert.equal(normalizeReactionDisplay('emoji'), 'emoji');
    assert.equal(normalizeReactionDisplay('custom'), 'custom');
    assert.equal(normalizeReactionDisplay('invalid'), undefined);
    assert.equal(isReactionSvg('<svg viewBox="0 0 24 24"></svg>'), true);
    assert.equal(isReactionSvg('<div></div>'), false);
    assert.equal(isReactionImageUrl('https://una.io/icon.png'), true);
    assert.equal(isReactionImageUrl('javascript:alert(1)'), false);
});

test('reaction colors follow light/dark tuned hexes and convert cleanly to rgba', () => {
    const love = { name: 'love', color: '#e11d48', color_dark: '#fb7185' };
    assert.equal(resolveReactionColor(love, false), '#e11d48');
    assert.equal(resolveReactionColor(love, true), '#fb7185');
    assert.equal(resolveReactionColor({ name: 'plain', color: '' }, false), undefined);
    assert.equal(resolveReactionColor(undefined, true), undefined);
    assert.equal(hexToRgba('#e11d48', 0.12), 'rgba(225, 29, 72, 0.12)');
    assert.equal(hexToRgba('#fb7185', 0.18), 'rgba(251, 113, 133, 0.18)');
    assert.equal(hexToRgba('#f0a', 0.2), 'rgba(255, 0, 170, 0.2)');
    assert.equal(hexToRgba('not-a-hex', 0.2), undefined);
});
