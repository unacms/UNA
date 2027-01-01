/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */
(function ($) {
    const selector = '.bx-persons-info > .bx-persons-info-view > a[data-edit-block]';
    $(document).off('click.bxPersonsInfo', selector).on('click.bxPersonsInfo', selector, function (event) {
        if (this.origin !== window.location.origin || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0)
            return;

        event.preventDefault();
        const link = this;
        const root = link.closest('.bx-persons-info');
        const container = root.querySelector('.bx-persons-info-form');
        if (root.hasAttribute('aria-busy'))
            return;

        root.setAttribute('aria-busy', 'true');
        const url = bx_append_url_params(link.href, {dynamic: 'tab', pageBlock: link.dataset.editBlock});
        const fallback = () => {
            root.removeAttribute('aria-busy');
            if (root.isConnected)
                window.location.assign(link.href);
        };

        // Use UNA's own block loader and keep the original POST target, validators and CSRF token.
        $.ajax({url, dataType: 'html'}).fail(fallback).done(function (html) {
            if (!root.isConnected)
                return;
            const fragment = document.createElement('template');
            fragment.innerHTML = html;
            const edit = fragment.content.querySelector('form[method="post"]');
            if (!edit || !edit.id || edit.name !== link.dataset.form || document.getElementById(edit.id))
                return fallback();

            // The Info block already supplies its own title and padding.
            const content = edit.closest('.bx-db-content');
            const box = content?.closest('.bx-db-container');
            if (box)
                box.replaceWith(...content.childNodes);
            edit.action = link.href;
            container.hidden = false;
            bx_html_async(container, fragment.innerHTML, function () {
                $(container).bxProcessHtml();
                const form = container.querySelector('form[method="post"]');
                if (!form)
                    return fallback();

                root.removeAttribute('aria-busy');
                root.querySelector('.bx-persons-info-view').hidden = true;
                setupPreview(root, container, form);
            });
        });
    });

    function setupPreview(root, container, form) {
        const preview = root.querySelector('.bx-persons-info-preview');
        const actions = root.querySelector('.bx-persons-info-actions');
        const show = actions.querySelector('[data-preview]');
        const resume = actions.querySelector('[data-resume]');
        const fields = [];
        for (const row of preview.querySelectorAll('[data-preview-field]')) {
            const control = form.elements.namedItem(row.dataset.previewField);
            row.hidden = true;
            if (control instanceof HTMLElement && !control.disabled && control.getClientRects().length
                && ['text', 'select-one', 'textarea'].includes(control.type))
                fields.push({row, control});
        }

        function toggle(viewing) {
            preview.hidden = !viewing;
            container.hidden = viewing;
            show.hidden = viewing;
            resume.hidden = !viewing;
            if (viewing)
                preview.focus();
            else
                $(form).find(':input:visible:enabled').first().trigger('focus');
        }

        show.addEventListener('click', function () {
            for (const {row, control} of fields) {
                const value = control.type === 'select-one' && control.value ? control.selectedOptions[0].textContent : control.value;
                row.hidden = !value || !control.getClientRects().length;
                row.querySelector('.bx-form-row-view-value').textContent = row.hidden ? '' : value;
            }
            toggle(true);
        });
        resume.addEventListener('click', () => toggle(false));
        actions.hidden = !fields.length;
        toggle(false);
    }
})(jQuery);
