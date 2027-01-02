/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */
(function ($) {
    'use strict';

    const selector = '.bx-db-menu-tab > .bx-db-tabs-toggle';
    const mounted = new WeakSet();

    function mount(button) {
        const row = button.parentElement;
        const tabs = row.querySelector(':scope > ul.bx-menu-hor:only-of-type:not(.bx-menu-more-auto)');
        const popup = document.getElementById(button.getAttribute('aria-controls'));
        const panel = popup?.querySelector('.bx-db-menu-popup');
        if (!tabs || !panel || mounted.has(button) || tabs.querySelector('.bx-menu-item-more-auto'))
            return;

        mounted.add(button);
        const more = button.getAttribute('aria-label');
        const label = button.querySelector('span');

        function currentLink() {
            return tabs.querySelector(':scope > li.bx-menu-tab-active > a');
        }

        function setLabel(selected) {
            const title = selected?.querySelector('.bx-menu-item-title, :scope > span:not(.bx-menu-item-icon, .bx-menu-addon)');
            const text = title?.textContent.trim() || selected?.getAttribute('aria-label') || '';
            label.textContent = text;
            button.setAttribute('aria-label', text || more);
            popup.setAttribute('aria-label', text || more);
            button.classList.remove('bx-btn-icon');
            button.classList.toggle('bx-btn-icon', !text || button.offsetWidth > row.clientWidth);
        }

        function resize() {
            if (tabs.parentElement !== row || !row.clientWidth)
                return;

            const selected = currentLink();
            const fold = tabs.offsetWidth > row.clientWidth;
            const moveFocus = fold ? tabs.contains(document.activeElement) : document.activeElement === button;
            row.classList.toggle('bx-db-tabs-folded', fold);
            button.hidden = !fold;
            if (fold)
                setLabel(selected);
            if (moveFocus)
                (fold ? button : selected || tabs.querySelector('a'))?.focus();
        }

        // Tabs inserted after page load are outside the initial clicked-button stack.
        let escape = false;
        popup.addEventListener('keydown', event => {
            if (event.key === 'Escape')
                escape = true;
        });

        function restore() {
            tabs.classList.replace('bx-menu-ver', 'bx-menu-hor');
            tabs.classList.replace('flex-col', 'flex-row');
            tabs.classList.replace('gap-1', 'space-x-1');
            button.before(tabs);
            resize();
            if (escape)
                requestAnimationFrame(() => {
                    const target = button.hidden ? currentLink() || tabs.querySelector('a') : button;
                    target?.focus();
                });
        }

        // Move the original links so HTMX, event handlers and IDs still refer to a single menu.
        function show() {
            if (tabs.parentElement === row) {
                escape = false;
                tabs.classList.replace('bx-menu-hor', 'bx-menu-ver');
                tabs.classList.replace('flex-row', 'flex-col');
                tabs.classList.replace('space-x-1', 'gap-1');
                panel.append(tabs);
            }
            bx_menu_popup_inline('#' + popup.id, button, {moveToDocRoot: false, onHide: restore});
        }

        // Folding can change the row height. Write outside the resize notification cycle.
        let frame;
        function schedule() {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(resize);
        }

        button.addEventListener('click', show);
        const observer = new ResizeObserver(schedule);
        observer.observe(row);
        observer.observe(tabs);
        new MutationObserver(schedule).observe(tabs, {
            attributes: true, attributeFilter: ['class', 'aria-label'], characterData: true, childList: true, subtree: true
        });
        resize();
    }

    function init(root) {
        $(root).find(selector).addBack(selector).each(function () {
            mount(this);
        });
    }

    if (window.ResizeObserver) {
        window.glOnProcessHtml = window.glOnProcessHtml || [];
        window.glOnProcessHtml.push(init);
        $(function () { init(document); });
    }
})(jQuery);
