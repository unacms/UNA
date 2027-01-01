const { test, expect } = require('@playwright/test');

test('Course order stays within a course and supports empty modules and Done during load', async ({ page }) => {
    await page.goto('login');
    await page.addScriptTag({url: '/modules/boonex/classes/js/main.js'});
    await page.addStyleTag({url: '/modules/boonex/classes/template/css/main.css'});
    await page.evaluate(() => {
        window.aDolLang = Object.assign(window.aDolLang || {}, {
            _sys_reorder: 'Reorder', _sys_move_earlier: 'Move earlier', _sys_move_later: 'Move later',
        });
        const $ = window.jQuery;
        window.saved = [];
        $.post = (url, data) => {
            window.saved.push([new URL(url).searchParams.get('r'), data]);
            return $.Deferred().resolve('').promise();
        };
        for (const course of [20, 40]) {
            const section = (id, ids) => `
                <div class="bx-form-section-wrapper">
                    <div id="module_${id}" class="bx-form-section bx-form-collapsable ${ids.length ? '' : 'bx-form-collapsed bx-form-section-hidden'}">
                        <div class="bx-form-section-title"><button type="button">Module ${id}</button></div>
                        <div class="bx-form-section-content">
                            <div class="bx-form-input-wrapper-custom">${ids.map(n => `
                                <div class="bx-classes-class" id="class_${n}">
                                    <div class="bx-classes-class-title">Class ${n}</div>
                                </div>`).join('')}</div>
                        </div>
                    </div>
                </div>`;
            const area = document.createElement('div');
            area.id = 'course-' + course;
            area.innerHTML = `
                <div class="bx-course-controls"><button type="button">Sort</button></div>
                <div class="bx-course-classes">
                    <div class="bx-form-advanced-wrapper">
                        ${section(course + 1, [course + 4, course + 5])}
                        ${section(course + 2, [])}
                        ${section(course + 3, [course + 6])}
                    </div>
                </div>`;
            document.body.prepend(area);
            $(area).addWebForms();
        }
        window.sortCourse = (id, enable, modules = false) => {
            const trigger = document.querySelector('#course-' + id + ' .bx-course-controls button');
            const sort = modules ? window.bx_classes_reorder_modules : window.bx_classes_reorder_classes;
            sort(id, enable, trigger);
        };
        // Cancel in the same task, before either lazy script can run.
        window.sortCourse(40, true);
        window.sortCourse(40, false);
        window.sortCourse(20, true);
    });

    await page.waitForFunction(() => window.Sortable?.get(document.querySelector('#module_22 .bx-form-input-wrapper-custom')));
    await expect(page.locator('#course-40 .bx-classes-order-handle')).toHaveCount(0);
    expect(await page.evaluate(() => !!window.Sortable.get(document.querySelector('#module_41 .bx-form-input-wrapper-custom')))).toBe(false);
    await expect(page.locator('#module_22 .bx-form-section-content')).toBeVisible();
    const handle = page.locator('#class_25 .bx-classes-order-handle');
    await handle.press('ArrowDown');
    await expect(page.locator('#module_22 #class_25')).toHaveCount(1);
    await expect(handle).toBeFocused();
    // Real templates leave whitespace behind after the final row moves away.
    await page.locator('#module_22 .bx-form-input-wrapper-custom').evaluate(el => el.append(' '));
    await handle.press('Enter');
    await page.getByRole('button', {name: 'Move later'}).click();
    await expect(page.locator('#module_23 #class_25')).toHaveCount(1);
    await expect(page.locator('#module_22 .bx-form-input-wrapper-custom')).toBeVisible();
    await page.evaluate(() => {
        window.sortCourse(20, false);
        window.sortCourse(20, true, true);
    });
    await page.locator('#course-20 .bx-classes-order-handle').first().press('ArrowDown');
    await page.evaluate(() => window.sortCourse(20, false, true));
    await expect(page.locator('.bx-classes-order-handle')).toHaveCount(0);
    expect(await page.evaluate(() => window.saved)).toEqual([
        ['classes/reorder_classes/20', {classes_order_21: '24', classes_order_22: '25', classes_order_23: '26'}],
        ['classes/reorder_classes/20', {classes_order_21: '24', classes_order_22: '', classes_order_23: '25,26'}],
        ['classes/reorder_modules/20', {modules_order: ['22', '21', '23']}],
    ]);
});
