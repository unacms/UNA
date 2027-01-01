(function ($) {
    'use strict';

    let sequence = 0;

    // Sortable keeps a registry of containers. Release it on jQuery removal,
    // including when a grid replaces the table or a form popup is discarded.
    $.event.special.dolReorderCleanup = {
        teardown: function () {
            window.Sortable?.get(this)?.destroy();
        }
    };

    function menu(handle, move, canMoveEarlier, canMoveLater) {
        const id = 'bx-reorder-' + (++sequence);
        const popup = $('<div>', {
            id, role: 'group', 'aria-label': _t('_sys_reorder'),
            class: 'bx-def-color-bg-block bx-def-border-block bx-def-round-corners bx-def-padding-sec bx-def-shadow'
        }).hide().appendTo(document.body);
        function add(label, delta) {
            $('<button>', {type: 'button', class: 'bx-btn bx-btn-small', text: _t(label)})
                .on('click', function () {
                    popup.dolPopupHide();
                    move(delta);
                }).appendTo(popup);
        }
        if (canMoveEarlier)
            add('_sys_move_earlier', -1);
        if (canMoveLater)
            add('_sys_move_later', 1);
        bx_menu_popup_inline('#' + id, handle, {
            onHide: function () {
                popup.remove();
            }
        });
    }

    $.fn.dolReorder = function (options) {
        return this.each(function () {
            const container = this;
            const list = $(container);
            const items = () => list.children(options.item);
            function move(handle, delta) {
                const row = $(handle).closest(options.item);
                const index = items().index(row);
                const target = index + delta;
                if (index < 0 || target < 0 || target >= items().length)
                    return;

                const neighbor = items().eq(target);
                if (delta < 0)
                    row.insertBefore(neighbor);
                else
                    row.insertAfter(neighbor);
                handle.focus();
                options.save(row);
            }

            items().find(options.handle).show().attr({
                role: 'button', tabindex: 0, 'aria-expanded': 'false',
                'aria-label': _t('_sys_reorder'), 'aria-keyshortcuts': 'ArrowUp ArrowDown'
            }).css({touchAction: 'none', cursor: 'move'});
            list.off('.dolReorder').on('keydown.dolReorder click.dolReorder', options.handle, function (event) {
                const key = event.key;
                if (event.type === 'keydown' && !['Enter', ' ', 'ArrowUp', 'ArrowDown'].includes(key))
                    return;
                event.preventDefault();
                event.stopPropagation();
                if (key === 'ArrowUp' || key === 'ArrowDown')
                    return move(this, key === 'ArrowUp' ? -1 : 1);

                const rows = items();
                const index = rows.index($(this).closest(options.item));
                if (index >= 0 && rows.length > 1 && this.getAttribute('aria-expanded') !== 'true')
                    menu(this, delta => move(this, delta), index > 0, index < rows.length - 1);
            });

            // Reloading a grid or restoring more files can initialize the same container again.
            list.data('dolReorder', options);
            function init() {
                if (!container.isConnected || list.data('dolReorder') !== options)
                    return;
                list.on('dolReorderCleanup.dolReorder', function () {});
                Sortable.create(container, {
                    draggable: '> ' + options.item,
                    handle: options.handle,
                    chosenClass: options.dragging,
                    onUpdate: function (event) {
                        options.save($(event.item));
                    }
                });
            }
            if (window.Sortable?.get)
                init();
            else
                bx_get_scripts([sUrlRoot + 'plugins_public/sortablejs/Sortable.min.js'], init);
        });
    };
})(jQuery);
