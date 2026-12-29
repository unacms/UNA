const { test, expect } = require('@playwright/test');

test.use({ timezoneId: 'Australia/Sydney' });

test('typed display dates preserve the named fields and the calendar', async ({ page }) => {
    // The CI install does not include Events. Exercise the shared form initializer directly.
    await page.goto('login');
    if (!await page.evaluate(() => !!window.moment))
        await page.addScriptTag({ url: '/plugins_public/moment-with-locales.min.js' });
    await page.addScriptTag({ url: '/plugins_public/flatpickr/dist/flatpickr.min.js' });
    await page.addStyleTag({ url: '/plugins_public/flatpickr/dist/flatpickr.min.css' });
    await page.evaluate(() => {
        const form = document.createElement('form');
        form.id = 'date-test';
        form.style.cssText = 'position:relative;margin:140px auto 0;width:300px';
        document.body.prepend(form);
        for (const name of ['birthday', 'local', 'wall', 'locked']) {
            const field = document.createElement('input');
            field.name = name;
            field.setAttribute('type', name === 'birthday' ? 'datepicker' : 'date_time');
            field.dataset.frmtDate = 'DD/MM/YYYY';
            field.dataset.frmtDatetime = 'DD/MM/YYYY HH:mm';
            if (name === 'wall')
                field.dataset.utc = '1';
            field.readOnly = name === 'locked';
            form.append(field);
        }
        window.jQuery(form).processWebForms();
    });

    const stored = name => page.locator('#date-test [name="' + name + '"]');
    const visible = name => page.locator('#date-test [name="' + name + '"] + input');
    async function enter(name, value, key = 'Tab') {
        await visible(name).fill(value);
        await visible(name).press(key);
    }

    await expect(visible('locked')).not.toBeEditable();
    await enter('birthday', '29/02/2024');
    await expect(stored('birthday')).toHaveValue('2024-02-29');
    await enter('birthday', '29/02/2025');
    await expect(visible('birthday')).toHaveValue('29/02/2025');
    await expect(stored('birthday')).toHaveValue('');
    expect(await visible('birthday').evaluate(field => field.validity.valid)).toBe(false);
    await enter('birthday', '2024-02-20', 'Enter');
    await expect(visible('birthday')).toHaveValue('20/02/2024');
    await expect(stored('birthday')).toHaveValue('2024-02-20');
    await visible('birthday').click();
    await page.locator('.flatpickr-calendar.open .flatpickr-day.selected + .flatpickr-day').click();
    await expect(stored('birthday')).toHaveValue('2024-02-21');
    await enter('birthday', '');
    await expect(stored('birthday')).toHaveValue('');

    await enter('local', '12/07/2026 21:15');
    await expect(stored('local')).toHaveValue('2026-07-12T11:15:00+00:00');
    await enter('wall', '12/07/2026 21:15');
    await expect(stored('wall')).toHaveValue('2026-07-12T21:15:00+00:00');
    await enter('local', '04/10/2026 02:30');
    await expect(stored('local')).toHaveValue('');
    expect(await visible('local').evaluate(field => field.validity.valid)).toBe(false);
});
