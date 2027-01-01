(function ($) {
    'use strict';

    let sequence = 0;
    const groups = new WeakMap();

    // Share a group only between the actual lists supplied by this editor.
    function groupFor(lists) {
        if (!lists)
            return;
        if (!groups.has(lists))
            groups.set(lists, 'bx-reorder-group-' + (++sequence));
        return groups.get(lists);
    }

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
        const actions = $('<div>', {class: 'flex flex-col gap-2'}).appendTo(popup);
        function add(label, delta) {
            $('<button>', {type: 'button', class: 'bx-btn bx-btn-small', text: _t(label)})
                .on('click', function () {
                    popup.dolPopupHide();
                    move(delta);
                }).appendTo(actions);
        }
        if (canMoveEarlier)
            add('_sys_move_earlier', -1);
        if (canMoveLater)
            add('_sys_move_later', 1);
        bx_menu_popup_inline('#' + id, handle, {
            pointer: {flip: true},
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
            const connected = options.connected || [];
            const adjacent = delta => connected[connected.indexOf(container) + delta];

            function move(handle, delta) {
                const row = $(handle).closest(options.item);
                const rows = items();
                const index = rows.index(row);
                if (index < 0 || list.data('dolReorder') !== options)
                    return;

                const target = index + delta;
                if (target < 0 || target >= rows.length) {
                    const next = adjacent(delta);
                    if (!next?.isConnected)
                        return;
                    if (delta < 0)
                        row.appendTo(next);
                    else
                        row.prependTo(next);
                } else if (delta < 0)
                    row.insertBefore(rows.eq(target));
                else
                    row.insertAfter(rows.eq(target));
                handle.focus();
                options.save(row);
            }

            list.off('.dolReorder');
            // Studio tiles have dedicated accessible move buttons and a live region.
            if (options.dragOnly)
                items().find(options.handle).css('touch-action', 'none');
            else {
                items().find(options.handle).show().attr({
                    role: 'button', tabindex: 0, 'aria-expanded': 'false',
                    'aria-label': _t('_sys_reorder'), 'aria-keyshortcuts': 'ArrowUp ArrowDown'
                }).css({touchAction: 'none', cursor: 'move'});
                list.on('keydown.dolReorder click.dolReorder', options.handle, function (event) {
                    const key = event.key;
                    if (event.type === 'keydown' && !['Enter', ' ', 'ArrowUp', 'ArrowDown'].includes(key))
                        return;
                    event.preventDefault();
                    event.stopPropagation();
                    if (key === 'ArrowUp' || key === 'ArrowDown')
                        return move(this, key === 'ArrowUp' ? -1 : 1);

                    const rows = items();
                    const index = rows.index($(this).closest(options.item));
                    const earlier = index > 0 || adjacent(-1);
                    const later = index < rows.length - 1 || adjacent(1);
                    if (index >= 0 && (earlier || later) && this.getAttribute('aria-expanded') !== 'true')
                        menu(this, delta => move(this, delta), earlier, later);
                });
            }

            // Reloading a grid or restoring more files can initialize the same container again.
            list.data('dolReorder', options);
            function init() {
                if (!container.isConnected || list.data('dolReorder') !== options)
                    return;
                list.on('dolReorderCleanup.dolReorder', function () {});
                const save = event => options.save($(event.item));
                Sortable.create(container, {
                    group: groupFor(options.connected),
                    draggable: '> ' + options.item,
                    handle: options.handle,
                    chosenClass: options.dragging,
                    onStart: options.onStart,
                    onEnd: options.onEnd,
                    onUpdate: save,
                    onAdd: save
                });
            }
            if (window.Sortable?.get)
                init();
            else
                bx_get_scripts([sUrlRoot + 'plugins_public/sortablejs/Sortable.min.js'], init);
        });
    };
})(jQuery);
