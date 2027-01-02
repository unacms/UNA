const { test, expect } = require('@playwright/test');

test('Range fields fit a resized container and keep keyboard and text input in sync', async ({ page }) => {
    await page.goto('login');
    await page.waitForFunction(() => typeof window.jQuery?.fn.processWebForms === 'function');
    if (!await page.evaluate(() => typeof jQuery.fn.slider === 'function'))
        await page.addScriptTag({ url: new URL('plugins_public/jquery-ui/jquery-ui.min.js', page.url()).href });
    await page.addStyleTag({ url: new URL('template/css/jquery-ui/jquery-ui.min.css', page.url()).href });

    await page.evaluate(() => {
        const form = document.createElement('form');
        form.id = 'ranges';
        form.style.width = '920px';
        document.body.append(form);
        for (const type of ['slider', 'doublerange']) {
            const wrapper = document.createElement('div');
            wrapper.className = 'bx-form-input-wrapper bx-form-input-wrapper-' + type;
            const input = document.createElement('input');
            input.setAttribute('type', type);
            input.name = type;
            input.className = 'bx-def-font-inputs bx-form-input-' + type;
            input.min = '18';
            input.max = '100';
            input.value = type === 'slider' ? '35' : '25-75';
            wrapper.append(input);
            form.append(wrapper);
        }
        jQuery(form).processWebForms();
    });

    const form = page.locator('#ranges');
    for (const width of [320, 180, 680]) {
        await form.evaluate((form, width) => { form.style.width = width + 'px'; }, width);
        for (const type of ['slider', 'doublerange']) {
            const wrapper = form.locator('.bx-form-input-wrapper-' + type);
            const geometry = await wrapper.evaluate(el => {
                const input = el.querySelector('input');
                const box = el.getBoundingClientRect();
                const track = el.querySelector('.ui-slider').getBoundingClientRect();
                return {
                    fits: el.scrollWidth <= el.clientWidth && track.left >= box.left && track.right <= box.right,
                    readable: input.scrollWidth <= input.clientWidth + 1,
                    usable: track.width > el.querySelector('.ui-slider-handle').offsetWidth * 2,
                    separate: track.top >= input.getBoundingClientRect().bottom || track.left >= input.getBoundingClientRect().right,
                };
            });
            expect(geometry).toEqual({ fits: true, readable: true, usable: true, separate: true });
        }
    }
    const handles = form.locator('.ui-slider-handle');
    await expect(handles).toHaveCount(3);
    await handles.nth(0).press('ArrowRight');
    await expect(form.locator('[name=slider]')).toHaveValue('36');
    await handles.nth(1).press('ArrowRight');
    const input = form.locator('[name=doublerange]');
    await expect(input).toHaveValue('26-75');
    await input.fill('20-80');
    await input.blur();
    expect(await form.locator('.bx-form-input-wrapper-doublerange .ui-slider').evaluate(
        el => jQuery(el).slider('values')
    )).toEqual([20, 80]);
});
