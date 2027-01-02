/**
 * Match a class copied from DevTools even when its section is collapsed.
 * Filter the rendered form in place so unsaved mix values still submit.
 */
$(function () {
    function showClasses(caption, names) {
        const code = document.createElement('code');
        code.className = 'bx-std-style-classes bx-def-font-small';
        if (names.length === 1) {
            code.textContent = names[0];
            caption.append(code);
            return null;
        }

        const list = document.createElement('details');
        list.className = 'bx-std-style-list';
        const summary = document.createElement('summary');
        summary.className = 'bx-def-font-small';
        summary.textContent = names[0] + ' +' + (names.length - 1);
        code.textContent = names.slice(1).join(' ');
        list.append(summary, code);
        caption.append(list);
        return list;
    }

    $('.bx-std-style-search').each(function () {
        const search = this;
        const form = search.nextElementSibling;
        if (!form?.matches('form[name="adm-settings-form"]'))
            return;

        const sections = Array.from(form.querySelectorAll('.bx-form-collapsable'));
        const fields = Array.from(form.querySelectorAll('.bx-form-element-wrapper'), row => {
            const caption = row.querySelector('.bx-form-caption');
            // The Save footer and other non-setting controls must stay usable.
            if (!caption || row.querySelector('[type="submit"]'))
                return null;

            const names = row.dataset.styleClasses;
            const text = [caption.textContent, names].join(' ').toLowerCase();
            const list = names ? showClasses(caption, names.split(' ')) : null;
            return {row, section: row.closest('.bx-form-collapsable'), text, list};
        }).filter(Boolean);
        const lists = fields.map(field => field.list).filter(Boolean);
        let expanded, opened;
        search.hidden = false;
        search.querySelector('input').addEventListener('input', function () {
            const query = this.value.trim().toLowerCase();
            if (query && !expanded) {
                opened = new Set(lists.filter(list => list.open));
                expanded = new Set(sections.filter(section => !section.classList.contains('bx-form-collapsed')));
            }

            const matches = new Set();
            for (const field of fields) {
                const show = !query || field.text.includes(query);
                field.row.classList.toggle('bx-std-style-filtered', !show);
                if (show) {
                    matches.add(field.section);
                    if (field.list && opened)
                        field.list.open = opened.has(field.list) || Boolean(query && field.list.textContent.toLowerCase().includes(query));
                }
            }

            for (const section of sections) {
                const show = !query || matches.has(section);
                section.closest('.bx-form-section-wrapper').classList.toggle('bx-std-style-filtered', !show);
                if (show && expanded)
                    $(section).triggerHandler('bx_set_expanded', [query ? true : expanded.has(section)]);
            }
            if (!query) {
                expanded = null;
                opened = null;
            }
            search.querySelector('[role="status"]').hidden = !query || matches.size > 0;
        });
    });
});
