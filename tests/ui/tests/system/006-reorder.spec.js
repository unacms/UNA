const { test, expect } = require('@playwright/test');

test('Grid, uploader and Media controls keep their PHP request formats', async ({ page }) => {
    await page.goto('login');
    const requests = [];
    page.on('request', request => {
        if (request.url().includes('/sortablejs/'))
            requests.push(request.url());
    });
    for (const file of ['inc/js/classes/BxDolGrid.js', 'inc/js/classes/BxDolUploader.js', 'modules/boonex/media/js/BxMediaUploader.js'])
        await page.addScriptTag({url: '/' + file});

    await page.evaluate(() => {
        window.aDolLang = Object.assign(window.aDolLang || {}, {
            _sys_reorder: 'Reorder', _sys_move_earlier: 'Move earlier', _sys_move_later: 'Move later',
        });
        const area = document.createElement('div');
        area.id = 'order-test';
        area.innerHTML = '<table id="bx-grid-table-test_grid"><tbody></tbody></table><div id="files"></div><div id="media"></div>';
        document.body.replaceChildren(area);
        const rows = area.querySelector('tbody');
        for (const id of [7, 12, 31]) {
            const row = rows.insertRow();
            row.id = 'test_grid_row_' + id;
            row.insertCell().innerHTML = '<div class="bx-grid-drag-handle">#' + id + '</div>';
        }

        window.saved = [];
        const grid = Object.create(window.BxDolGrid.prototype);
        grid._sIdTable = 'bx-grid-table-test_grid';
        grid._sObject = 'test_grid';
        grid.blink = () => {};
        grid.action = (action, data, query) => window.saved.push([action, query]);
        window.rebindGrid = () => {
            grid._sIdTable = 'bx-grid-table-test_grid';
            grid.sortable();
        };
        grid.sortable();
        grid.sortable();
        // AG Grid uses a hidden div for selection instead of a table.
        grid._sIdTable = 'order-test';
        grid.sortable();

        const get = window.jQuery.getJSON;
        window.jQuery.getJSON = function (url, ...args) {
            if (!url.startsWith('/mock-order?'))
                return get.call(this, url, ...args);
            if (url.includes('a=restore_ghosts'))
                return args[0]({});
            const query = new URL(url, window.location.href).searchParams;
            window.saved.push([query.get('a'), query.get('c'), query.getAll('ghosts[]')]);
        };
        for (const [id, prototype] of [['files', window.BxDolUploaderBase.prototype], ['media', window.BxMediaUploader.prototype]]) {
            const target = document.getElementById(id);
            for (const key of [7, 12, 31]) {
                const item = document.createElement('div');
                item.id = 'bx-uploader-file-' + id + '-' + key;
                item.className = 'bx-uploader-ghost';
                item.innerHTML = '<span class="bx-base-general-uploader-ghost"></span>' + key;
                target.appendChild(item);
            }
            const upload = Object.assign(Object.create(prototype), {
                _sResultContainerId: id, _iContentId: 19, _sStorageObject: id,
                _sTemplateReorder: '<div class="bx-uploader-ghost-reorder">Move</div>',
                isMultiple: () => true, _getUrlWithStandardParams: () => '/mock-order?type=' + id,
            });
            if (id === 'files')
                upload._showRestoredGhosts({}, true);
            else
                upload.restoreGhosts(true);
        }
    });

    await page.waitForFunction(() => window.Sortable?.get(document.querySelector('#order-test tbody')));
    const handle = page.locator('#test_grid_row_7 .bx-grid-drag-handle');
    await page.evaluate(() => window.rebindGrid());
    await handle.press('ArrowUp');
    await handle.press('ArrowDown');
    await expect(handle).toBeFocused();
    await page.locator('#files .bx-uploader-ghost-reorder').last().press('ArrowUp');
    await page.locator('#media .bx-uploader-ghost-reorder').first().click();
    await page.getByRole('button', {name: 'Move later'}).click();
    expect(await page.evaluate(() => window.saved)).toEqual([
        ['reorder', 'test_grid_row[]=12&test_grid_row[]=7&test_grid_row[]=31'],
        ['reorder_ghosts', '19', ['7', '31', '12']],
        ['reorder_ghosts', '19', ['12', '7', '31']],
    ]);
    // The second handle has both actions. Open it against the viewport edge.
    await handle.evaluate(el => Object.assign(el.style, {
        position: 'fixed', bottom: '0', left: '50%',
    }));
    await handle.click();
    const earlier = page.getByRole('button', {name: 'Move earlier'});
    const later = page.getByRole('button', {name: 'Move later'});
    await expect(earlier).toBeVisible();
    await expect(later).toBeVisible();
    await expect.poll(async () => {
        const first = await earlier.boundingBox();
        const last = await later.boundingBox();
        return first && last && first.y + first.height < last.y && last.y + last.height <= (await handle.boundingBox()).y;
    }).toBeTruthy();
    await page.keyboard.press('Escape');
    expect(requests).toHaveLength(1);
    expect(await page.evaluate(() => {
        const body = document.querySelector('#order-test tbody');
        window.jQuery('#order-test').empty();
        return !!window.Sortable.get(body);
    })).toBe(false);
});
