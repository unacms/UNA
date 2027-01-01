const { test, expect } = require('@playwright/test');

test('Studio preserves launcher IDs, explicit moves and empty page cells', async ({ page }) => {
    await page.goto('login');
    for (const file of ['launcher', 'builder_page'])
        await page.addScriptTag({url: '/studio/js/' + file + '.js'});

    await page.evaluate(() => {
        document.body.innerHTML = `
            <div class="bx-std-widgets">
                <div class="bx-std-widget" id="bx-std-widget-9">
                    <span class="bx-std-widget-icon-jitter"></span><button>Move</button>
                </div>
                <div class="bx-std-widget" id="bx-std-widget-27">
                    <span class="bx-std-widget-icon-jitter"></span><button>Move</button>
                </div>
            </div>
            <div id="adm-bpc-1" class="adm-bp-cell-cnt">
                <div id="adm-bpb-43" class="adm-bp-block"><div class="adm-bpb-drag-handle">Block</div></div>
            </div>
            <div id="adm-bpc-0" class="adm-bp-cell-cnt"></div>`;
        window.bx_sound = () => {};
        window.sStudioCsrfToken = 'fixture';
        window.saved = [];
        window.requests = [];
        window.jQuery.post = (url, data) => {
            const params = new URL(url, document.baseURI).searchParams;
            window.saved.push([data.action || data.bp_action, data.page || data.bp_page, data.csrf_token, [...params]]);
            const request = window.jQuery.Deferred();
            window.requests.push(request);
            return request.promise();
        };
        const launcher = new window.BxDolStudioLauncher({bInit: false, sActionUrl: 'launcher.php'});
        launcher.sScrollCurrent = 'studio';
        window.launcher = launcher;
        launcher.enableJitter();
    });
    await page.waitForFunction(() => window.Sortable?.get(document.querySelector('.bx-std-widgets')));
    await expect(page.locator('.bx-std-widget-icon-jitter[tabindex]')).toHaveCount(0);
    expect(await page.evaluate(() => {
        window.launcher.move(document.querySelector('#bx-std-widget-9 button'), 1);
        window.launcher.move(document.querySelector('#bx-std-widget-9 button'), -1);
        window.launcher.disableJitter();
        return !!window.Sortable.get(document.querySelector('.bx-std-widgets'));
    })).toBe(false);

    await page.evaluate(() => {
        const builder = Object.create(window.BxDolStudioBuilderPage.prototype);
        builder.aSortingConf = {parent: '.adm-bp-cell-cnt', parent_prefix: 'adm-bpc-', item: '.adm-bp-block'};
        builder.sActionUrl = 'builder_page.php?type=system';
        builder.sPage = 'sys_about';
        builder.initSorting();
        builder.initSorting();
    });
    const handle = page.locator('.adm-bpb-drag-handle');
    await handle.press('ArrowDown');
    await expect(page.locator('#adm-bpc-0 #adm-bpb-43')).toHaveCount(1);
    await handle.press('ArrowUp');
    await expect(handle).toBeFocused();
    // Each screen serializes its own writes. Even a failed save releases the next snapshot.
    expect(await page.evaluate(() => window.saved.map(row => row[0]))).toEqual(['launcher-reorder', 'reorder']);
    await page.evaluate(() => {
        window.requests[0].resolve({code: 0});
        window.requests[1].reject();
    });
    expect(await page.evaluate(() => window.saved)).toEqual([
        ['launcher-reorder', 'studio', 'fixture', [['items[]', '27'], ['items[]', '9']]],
        ['reorder', 'sys_about', 'fixture', [['type', 'system'], ['bp_items_1[]', ''], ['bp_items_0[]', '43']]],
        ['launcher-reorder', 'studio', 'fixture', [['items[]', '9'], ['items[]', '27']]],
        ['reorder', 'sys_about', 'fixture', [['type', 'system'], ['bp_items_1[]', '43'], ['bp_items_0[]', '']]],
    ]);
});
