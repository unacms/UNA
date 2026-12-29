/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */
(function ($) {
    'use strict';

    function setExpanded(button, content, options, expanded) {
        content.hidden = !expanded;
        button.setAttribute('aria-expanded', String(expanded));
        const label = expanded ? options.collapse : options.expand;
        button.setAttribute('aria-label', label);
        button.title = label;
        const icon = button.querySelector('i');
        icon.classList.toggle('chevron-up', expanded);
        icon.classList.toggle('chevron-down', !expanded);
    }

    function save(options, id, expanded) {
        if (options.profile) {
            return $.post(sUrlRoot + 'page.php', {
                o: options.page, a: 'block_collapse', block: id, profile: options.profile,
                csrf_token: options.token, collapsed: expanded ? 0 : 1
            }, null, 'json').then(result => {
                if (result?.code !== 0)
                    throw new Error(options.error);
            });
        }

        const key = sUrlRoot + 'guest:block:' + id;
        if (expanded)
            localStorage.removeItem(key);
        else
            localStorage.setItem(key, '1');
    }

    function bindButton(button, content, options, id) {
        button.setAttribute('aria-controls', content.id);
        setExpanded(button, content, options, !options.blocks[id]);
        button.addEventListener('click', async function () {
            if (button.getAttribute('aria-busy') === 'true')
                return;

            const expanded = content.hidden;
            button.setAttribute('aria-busy', 'true');
            setExpanded(button, content, options, expanded);
            try {
                await save(options, id, expanded);
                options.blocks[id] = !expanded;
            } catch {
                // A reader can still reopen the block if the save failed or storage is blocked.
                bx_alert(options.error);
            } finally {
                button.removeAttribute('aria-busy');
            }
        });
    }

    function mount(template, options, id) {
        const block = document.getElementById('bx-page-block-' + id);
        if (!block?.classList.contains('bx-block-collapsible') || block.querySelector('.bx-block-collapse') || !block.firstElementChild)
            return;

        const box = block.querySelector(':scope > .bx-db-container');
        const header = box?.querySelector(':scope > .bx-db-header');
        let content = box?.querySelector(':scope > .bx-db-content');
        if (!content) {
            // Unboxed blocks have no title or content wrapper.
            content = template.content.querySelector('.bx-block-collapse-region').cloneNode(false);
            content.append(...block.childNodes);
            block.append(content);
        }

        const bar = template.content.firstElementChild.cloneNode(true);
        const button = bar.querySelector('button');
        content.id ||= block.id + '-content';
        const title = header?.querySelector('.bx-dbt-ttl');
        if (title) {
            title.id ||= block.id + '-title';
            button.setAttribute('aria-describedby', title.id);
        }
        content.before(bar);
        bindButton(button, content, options, id);

        // A hidden title must never take the expand control with it.
        if (header && box.contains(content)) {
            const placeButton = function () {
                const target = header.getClientRects().length ? header : bar;
                if (button.parentNode !== target)
                    target.appendChild(button);
                bar.hidden = target === header;
            };
            placeButton();
            new ResizeObserver(placeButton).observe(header);
        }
    }

    $(function () {
        document.querySelectorAll('template[data-bx-block-collapse]').forEach(template => {
            const options = JSON.parse(template.dataset.bxBlockCollapse);
            const ids = Object.keys(options.blocks);
            ids.forEach(id => {
                options.blocks[id] = Number(options.blocks[id]) === 1;
                if (!options.profile) {
                    try {
                        options.blocks[id] = localStorage.getItem(sUrlRoot + 'guest:block:' + id) === '1';
                    } catch {
                        // Browser storage is optional.
                    }
                }
            });
            const update = () => ids.forEach(id => mount(template, options, id));
            update();
            window.glOnProcessHtml = window.glOnProcessHtml || [];
            window.glOnProcessHtml.push(update);
        });
    });
})(jQuery);
