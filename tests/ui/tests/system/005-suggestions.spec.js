const { test, expect } = require('@playwright/test');

test('Suggestion fields in a popup keep keyboard focus, values and selection callbacks', async ({ page }) => {
    await page.goto('login');
    await page.route('**/lookup-test?*', route => {
        const term = new URL(route.request().url()).searchParams.get('term');
        return route.fulfill({ json: term === 'empty' ? [] : [
            { label: term + ' <em>One</em>', value: 17 },
            { label: 'Two', value: 23 },
        ] });
    });
    await page.evaluate(() => {
        const popup = document.createElement('dialog');
        popup.innerHTML = '<form class="bx-form-value">' +
            '<div id="people" data-results="Results ({0})" data-empty="Empty"><input type="text" aria-label="People"></div>' +
            '<div id="seller"><input type="text" aria-label="Seller"></div></form>';
        document.body.appendChild(popup);
        popup.showModal();
        // UNA closes the enclosing popup on Escape keyup.
        popup.addEventListener('keyup', event => {
            if (event.key === 'Escape')
                popup.close();
        });
        const lookup = new URL('lookup-test', document.baseURI).href;
        const removed = document.createElement('div');
        removed.id = 'removed-before-load';
        removed.innerHTML = '<input type="text">';
        popup.appendChild(removed);
        window.removedField = removed;
        window.bx_autocomplete_fields(removed.id, lookup, 'removed', false, false);
        removed.remove();
        window.bx_autocomplete_fields('people', lookup, 'people', false, false);
        window.bx_autocomplete_fields('seller', lookup, 'seller', false, true, ui => {
            popup.dataset.seller = ui.item.value;
        });
    });

    const people = page.getByRole('combobox', { name: 'People' });
    const seller = page.getByRole('combobox', { name: 'Seller' });
    const options = page.locator('dialog [role=option]');
    const values = () => page.locator('dialog form').evaluate(form => [...new FormData(form)]);
    await people.fill('Test');
    await expect(options).toHaveCount(2);
    await expect(page.locator('#people [role=status]')).toHaveText('Results (2)');
    expect(await page.evaluate(() => window.removedField.querySelector('[role=listbox]') === null)).toBe(true);
    const field = await page.locator('#people').boundingBox();
    const list = page.locator('#people [role=listbox]');
    const box = await list.boundingBox();
    expect(Math.abs(box.x - field.x)).toBeLessThanOrEqual(2);
    const gap = Math.min(Math.abs(box.y - field.y - field.height), Math.abs(field.y - box.y - box.height));
    expect(gap).toBeLessThanOrEqual(2);
    await expect(list).toHaveCSS('padding-inline-start', '0px');
    await expect(list).toHaveCSS('overscroll-behavior', 'contain');
    await people.press('ArrowDown');
    await expect(people).toBeFocused();
    await expect(people).toHaveAttribute('aria-activedescendant', await options.first().getAttribute('id'));
    await people.press('Enter');
    await expect(people).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#people b.val')).toHaveText('Test <em>One</em>');
    expect(await values()).toEqual([['people[]', '17']]);

    await people.fill('empty');
    await expect(page.locator('#people [role=status]')).toHaveText('Empty');
    await seller.fill('Test');
    await expect(options).toHaveCount(2);
    await seller.press('Escape');
    await expect(options).toHaveCount(0);
    await expect(seller).toBeFocused();
    await seller.press('ArrowDown');
    await options.last().click();
    await expect(page.locator('dialog[open]')).toHaveAttribute('data-seller', '23');
    expect(await values()).toEqual([['people[]', '17'], ['seller', '23']]);
    await page.locator('#seller b.val').press('Space');
    await expect(seller).toBeFocused();
    expect(await values()).toEqual([['people[]', '17']]);
    await seller.press('Escape');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
});
