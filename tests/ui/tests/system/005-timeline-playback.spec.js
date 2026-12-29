const { test, expect } = require('@playwright/test');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../..');

async function openFeed(page) {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('https://feed.test/', route => route.fulfill({
        contentType: 'text/html',
        body: '<!doctype html><style>body{min-height:300vh}</style><div class="bx-tl-view" id="feed"><div class="bx-tl-item"><div class="bx-tl-il-embed-provider"></div></div></div>',
    }));
    await page.route('https://media.test/player.js', route => route.fulfill({
        path: path.join(root, 'plugins_public/embedly-player.min.js'),
        contentType: 'text/javascript',
    }));
    await page.route('https://media.test/clip*', route => route.fulfill({
        contentType: 'text/html',
        body: `<script src="/player.js"></script>
            <script>
              window.calls = [];
              const receiver = location.search === '?no-mute'
                ? new playerjs.Receiver(null, ['play', 'pause'])
                : new playerjs.Receiver();
              for (const method of ['mute', 'play', 'pause']) {
                  receiver.on(method, () => calls.push(method));
              }
              receiver.ready();
            </script>`,
    }));
    await page.goto('https://feed.test/');
    for (const script of ['plugins_public/jquery/jquery.min.js', 'plugins_public/embedly-player.min.js',
        'modules/boonex/timeline/js/main.js', 'modules/boonex/timeline/js/view.js']) {
        await page.addScriptTag({ path: path.join(root, script) });
    }

    await page.evaluate(() => {
        const view = Object.create(BxTimelineView.prototype);
        BxTimelineMain.call(view);
        view.oView = $('#feed');
        view._fVapOffsetStart = 0.8;
        view._fVapOffsetStop = 0.2;
        window.view = view;
    });
    return errors;
}

test('Timeline applies the selected playback mode to each late Player.js embed', async ({ page }) => {
    const errors = await openFeed(page);
    await page.evaluate(() => {
        const view = window.view;
        view._sVideosAutoplay = 'on_mute';
        view.initVideosAutoplay(view.oView);
        view.initVideosAutoplay(view.oView);
        for (const clip of ['one', 'two']) {
            const frame = document.createElement('iframe');
            frame.src = 'https://media.test/clip?' + clip;
            frame.style.cssText = 'position:absolute;left:0;top:' + (clip === 'one' ? 25 : 150) + 'vh';
            document.querySelector('.bx-tl-il-embed-provider').append(frame);
        }
    });

    const calls = clip => page.frame({ url: 'https://media.test/clip?' + clip })?.evaluate(() => window.calls);
    await expect.poll(() => calls('one')).toEqual(['mute', 'play']);
    await expect.poll(() => calls('two')).toEqual(['mute', 'pause']);
    await page.evaluate(() => window.scrollTo(0, window.innerHeight * 1.4));
    await expect.poll(() => calls('one')).toEqual(['mute', 'play', 'pause']);
    await expect.poll(() => calls('two')).toEqual(['mute', 'pause', 'play']);
    await page.evaluate(() => window.view.pauseVideos($('#feed')));
    await expect.poll(() => calls('two')).toEqual(['mute', 'pause', 'play', 'pause']);
    expect(errors).toEqual([]);
});

test('Timeline honors off and missing mute support on existing frames', async ({ page }) => {
    const errors = await openFeed(page);
    await page.evaluate(() => {
        for (const clip of ['sound', 'no-mute']) {
            const frame = document.createElement('iframe');
            frame.src = 'https://media.test/clip?' + clip;
            frame.style.cssText = 'position:absolute;left:0;top:25vh';
            document.querySelector('.bx-tl-il-embed-provider').append(frame);
        }
    });
    const calls = clip => page.frame({ url: 'https://media.test/clip?' + clip })?.evaluate(() => window.calls);
    await expect.poll(() => calls('sound')).toEqual([]);
    await expect.poll(() => calls('no-mute')).toEqual([]);
    await page.evaluate(() => {
        const view = window.view;
        view._sVideosAutoplay = 'off';
        view.initVideosAutoplay(view.oView);
        view.autoplayVideos(view.oView, 0.8, 0.2);
    });
    expect(await calls('sound')).toEqual([]);
    await page.evaluate(() => {
        const view = window.view;
        view._sVideosAutoplay = 'on_mute';
        view.initVideosAutoplay(view.oView);
    });
    await expect.poll(() => calls('sound')).toEqual(['mute', 'play']);
    expect(await calls('no-mute')).toEqual([]);
    expect(errors).toEqual([]);
});

test('Timeline supports playback with sound when requested', async ({ page }) => {
    const errors = await openFeed(page);
    await page.evaluate(() => {
        const view = window.view;
        view._sVideosAutoplay = 'on';
        view.initVideosAutoplay(view.oView);
        const frame = document.createElement('iframe');
        frame.src = 'https://media.test/clip?sound';
        frame.style.cssText = 'position:absolute;left:0;top:25vh';
        document.querySelector('.bx-tl-il-embed-provider').append(frame);
    });
    await expect.poll(() => page.frame({ url: 'https://media.test/clip?sound' })?.evaluate(() => window.calls)).toEqual(['play']);
    expect(errors).toEqual([]);
});

test('Timeline sizes local video frames and leaves unrelated frames alone', async ({ page }) => {
    const errors = await openFeed(page);
    await page.route('https://feed.test/video', route => route.fulfill({
        contentType: 'text/html',
        body: '<video style="height:91px"></video>',
    }));
    await page.evaluate(() => {
        const view = window.view;
        view._sVideosAutoplay = 'on_mute';
        const item = document.querySelector('.bx-tl-item');
        item.innerHTML = '<iframe class="bx-tl-video-iframe" src="/video"></iframe>' +
            '<iframe id="other" src="https://media.test/clip?other"></iframe>';
        const video = item.firstElementChild;
        video.onload = () => { video.dataset.loaded = 'yes'; };
        view.initVideosAutoplay(view.oView);
    });
    const video = page.locator('.bx-tl-video-iframe');
    await expect(video).toHaveAttribute('data-loaded', 'yes');
    await expect(video).toHaveCSS('height', '91px');
    await page.frameLocator('#other').locator('body').waitFor({ state: 'attached' });
    expect(await page.evaluate(() => window.view._videoPlayers.has(document.querySelector('#other')))).toBe(false);
    expect(errors).toEqual([]);
});
