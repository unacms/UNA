import assert from 'node:assert/strict';
import { test } from 'node:test';
import { viewerLink } from './viewer-link.ts';

const normalize = (src: string) => new URL(src, 'https://community.example').href;

test('view the selected display copy, including a signed path or image proxy', () => {
    const image = { type: 'image', src: '/storage/thumb.jpg?v=1%2B2', src_orig: '/private/original.jpg' };
    assert.equal(viewerLink(image, normalize), 'https://community.example/storage/thumb.jpg?v=1%2B2');
    assert.equal(viewerLink(image, () => 'https://images.example/api/image?u=1'), 'https://images.example/api/image?u=1');
    assert.equal(viewerLink({ type: 'image', src: 'https://cdn.example/b.jpg' }, normalize), 'https://cdn.example/b.jpg');
});

test('an unavailable image, an original alone and a video have no image action', () => {
    const original = { type: 'image', src_orig: '/private/original.jpg' };
    assert.equal(viewerLink(original, normalize), null);
    assert.equal(viewerLink(undefined, normalize), null);
    assert.equal(viewerLink({ type: 'video', src: '/storage/movie.mp4' }, normalize), null);
});

test('decline non-web destinations and malformed display copies', () => {
    for (const src of [null, 1, '', '//outside.example', '/\\outside.example', 'https:///outside', 'https://a:b@cdn.example', 'data:image/png,...', 'blob:test', 'file:///tmp/img', 'javascript:void(0)']) {
        assert.equal(viewerLink({ type: 'image', src }, normalize), null);
    }
    assert.equal(viewerLink({ type: 'image', src: 'https://a:b@cdn.example' }, () => 'https://proxy.example/image'), null);
    assert.equal(viewerLink({ type: 'image', src: '/storage/p.png' }, () => 'file:///tmp/x'), null);
});
