const { test, expect } = require('@playwright/test');

test.use({ timezoneId: 'America/New_York' });

test.beforeEach(async ({ page }) => {
    await page.goto('login');
    expect(await page.evaluate(() => typeof window.dayjs)).toBe('function');
    expect(await page.evaluate(() => typeof window.moment)).toBe('undefined');
});

test('date labels use the requested timezone, ISO week and literal text', async ({ page }) => {
    const labels = await page.evaluate(() => {
        const root = document.createElement('div');
        root.innerHTML = '<time datetime="2021-01-01T02:00:00Z" data-bx-format="YYYY-MM-DD HH:mm"></time>' +
            '<time datetime="2021-01-01T02:00:00Z" data-bx-utc="1" data-bx-format="GGGG-[W]WW [at] HH:mm"></time>';
        bx_time('en', false, root);
        return [root.firstChild.textContent, root.lastChild.textContent, bx_browser_timezone(),
            bx_date_format(bx_date('2024-03-10T07:00:00Z', false, 'en'), 'Y-MM-DD HH:mm Z')];
    });
    expect(labels).toEqual(['2020-12-31 21:00', '2020-W53 at 02:00', 'America/New_York', '2024-03-10 03:00 -04:00']);
});

test('three-part fields handle leap days, partial edits, disabling and form resets', async ({ page }) => {
    await page.addScriptTag({ url: '/inc/js/classes/BxDolDateSelect.js' });
    await page.evaluate(() => {
        const form = document.createElement('form');
        form.id = 'date-test';
        form.innerHTML = '<input type="dateselect" required name="birthday" value="2024-02-29" ' +
            'data-day="Day" data-month="Month" data-year="Year" min="2020" max="2025">';
        document.body.appendChild(form);
        $(form).processWebForms();
        $(form).processWebForms();
    });
    const form = page.locator('#date-test');
    const year = form.getByLabel('Year');
    const month = form.getByLabel('Month');
    await expect(form.locator('select')).toHaveCount(3);
    await expect(form.locator('input')).toBeHidden();
    await year.selectOption('2023');
    await expect(form.locator('input')).toHaveValue('2023-02-28');
    await month.selectOption('');
    await expect(year).toHaveValue('2023');
    await expect(form.locator('input')).toHaveValue('');
    expect(await form.evaluate(el => el.checkValidity())).toBe(false);
    await month.selectOption('3');
    expect(await form.evaluate(el => [...new FormData(el)])).toEqual([['birthday', '2023-03-28']]);
    await form.evaluate(el => el.reset());
    await expect(year).toHaveValue('2024');
    await expect(form.getByLabel('Day')).toHaveValue('29');
    await form.evaluate(el => { el.elements.birthday.disabled = true; });
    await expect(year).toBeDisabled();
});

test('date-only values remain local calendar days and timestamps round trip through UTC', async ({ page }) => {
    await page.addScriptTag({ url: '/plugins_public/flatpickr/dist/flatpickr.min.js' });
    const result = await page.evaluate(() => {
        const form = document.createElement('form');
        form.innerHTML = '<input type="datepicker" value="2024-12-31" max="2024-12-31">' +
            '<input type="date_time" value="2024-03-10T07:30:00Z" data-frmt-datetime="YYYY-MM-DD HH:mm">';
        document.body.appendChild(form);
        $(form).processWebForms();
        const [date, time] = Array.from(form.elements).filter(input => input._flatpickr);
        return [date.value, date._flatpickr.selectedDates[0].getDate(), time.value, time._flatpickr.altInput.value];
    });
    expect(result).toEqual(['2024-12-31', 31, '2024-03-10T07:30:00+00:00', '2024-03-10 03:30']);
});

test('reports keep the last complete range and charts parse time series', async ({ page }) => {
    for (const url of ['/plugins_public/flatpickr/dist/flatpickr.min.js', '/inc/js/classes/BxDolReportRange.js',
        '/plugins_public/chart.umd.min.js', '/plugins_public/chartjs-adapter-dayjs.min.js'])
        await page.addScriptTag({ url });

    const result = await page.evaluate(() => {
        const field = document.createElement('input');
        document.body.appendChild(field);
        field.value = '01/02/2024 - 29/02/2024';
        let changes = 0;
        const range = bx_report_range(field, () => ++changes);
        const picker = field._flatpickr;
        picker.setDate(['2024-03-09'], true, 'Y-m-d');
        picker.close();
        const restored = picker.selectedDates.map(date => flatpickr.formatDate(date, 'Y-m-d'));
        picker.setDate(['2024-03-09', '2024-03-11'], true, 'Y-m-d');
        const chart = new Chart(document.createElement('canvas'), {
            type: 'line',
            data: { datasets: [{ data: [{ x: range.start, y: 1 }, { x: range.end, y: 2 }] }] },
            options: { animation: false, responsive: false, scales: { x: { type: 'time' } } }
        });
        const hours = (chart.scales.x.max - chart.scales.x.min) / 3600000;
        chart.destroy();
        return { restored, range, changes, hours };
    });
    expect(result).toEqual({
        restored: ['2024-02-01', '2024-02-29'],
        range: { start: '2024-03-09', end: '2024-03-11' },
        changes: 1, hours: 47
    });
});

test('browser timezone fills UTC defaults without erasing configured choices', async ({ page }) => {
    expect(await page.evaluate(() => {
        const form = document.createElement('form');
        form.innerHTML = '<select name="timezone"><option>UTC</option><option>America/New_York</option></select>' +
            '<select name="timezone"><option>UTC</option></select>' +
            '<input name="timezone" value="Europe/Paris">' +
            '<input type="hidden" name="timezone" value="">';
        document.body.appendChild(form);
        bx_set_browser_timezone();
        return Array.from(form.elements, el => el.value);
    })).toEqual(['America/New_York', 'UTC', 'Europe/Paris', 'America/New_York']);
});

test('extensions can still request the Moment formatter for legacy tokens', async ({ page }) => {
    await page.addScriptTag({ url: '/plugins_public/moment/moment.min.js' });
    expect(await page.evaluate(() => bx_date_format(bx_date('2024-12-31T23:30:00Z', true, 'en'), 'YYYY-DDDD HH:mm z')))
        .toBe('2024-366 23:30 UTC');
});

test('localized digits stay in the display field while posted dates remain ISO', async ({ page }) => {
    await page.addScriptTag({ url: '/plugins_public/dayjs/locale/ar.js' });
    await page.addScriptTag({ url: '/plugins_public/flatpickr/dist/flatpickr.min.js' });
    const result = await page.evaluate(() => {
        window.glBxTimeLang = 'ar';
        const form = document.createElement('form');
        form.innerHTML = '<input name="day" type="datepicker" value="2024-02-29" data-frmt-date="D MMM YYYY">' +
            '<input name="stamp" type="date_time" data-utc="1" value="2024-02-29T21:00:00Z" data-frmt-datetime="HH:mm">';
        document.body.appendChild(form);
        $(form).processWebForms();
        return [form.elements.day.value, form.elements.stamp.value,
            form.elements.day._flatpickr.altInput.value, form.elements.stamp._flatpickr.altInput.value];
    });
    expect(result[0]).toBe('2024-02-29');
    expect(result[1]).toBe('2024-02-29T21:00:00+00:00');
    expect(result[2]).toContain('\u0662\u0669');
    expect(result[3]).toBe('\u0662\u0661:\u0660\u0660');
});

test('three-part fields use the regional locale loaded by the preloader', async ({ page }) => {
    await page.addScriptTag({ url: '/plugins_public/dayjs/locale/pt-br.js' });
    await page.addScriptTag({ url: '/inc/js/classes/BxDolDateSelect.js' });
    const month = await page.evaluate(() => {
        window.sLang = 'pt';
        window.glBxTimeLang = 'pt-BR';
        const form = document.createElement('form');
        form.innerHTML = '<input type="dateselect" value="2024-01-01" data-day="Dia" data-month="Mês" data-year="Ano">';
        document.body.appendChild(form);
        $(form).processWebForms();
        return form.querySelector('.month').selectedOptions[0].text;
    });
    expect(month).toBe('janeiro');
});

test('unset dates and out-of-range years keep their placeholders', async ({ page }) => {
    await page.addScriptTag({ url: '/inc/js/classes/BxDolDateSelect.js' });
    const fields = await page.evaluate(() => {
        const form = document.createElement('form');
        form.innerHTML = '<input type="dateselect" value="0000-00-00" data-year="Year">' +
            '<input type="dateselect" value="1899-11-30" min="1900" data-year="Year">';
        document.body.appendChild(form);
        $(form).processWebForms();
        return Array.from(form.querySelectorAll('.combodate'), group => [
            group.querySelector('.year').selectedIndex,
            group.querySelector('.year').selectedOptions[0]?.text,
            group.querySelector('.day').options[0].text
        ]);
    });
    expect(fields).toEqual([[0, 'Year', ''], [0, 'Year', '']]);
});
