(function ($) {
    'use strict';

    $.fn.dolSuggestions = function (url, name, showImage, single, onSelect) {
        return this.each(function () {
            const field = this;
            const $field = $(field);
            const $input = $field.children('input[type=text]');
            const input = $input[0];
            if (!input || $input.data('dolSuggestions'))
                return;

            const messages = field.dataset;
            const list = $('<ul>', {
                id: field.id + '-options', role: 'listbox', hidden: true, popover: 'manual',
                class: 'bx-form-suggestions bx-def-color-bg-block bx-def-border-block bx-def-round-corners bx-def-shadow bx-def-z-index-modal'
            }).appendTo(field)[0];
            const status = $('<span>', {class: 'sr-only', role: 'status', 'aria-live': 'polite'}).appendTo(field);
            const label = input.getAttribute('aria-label') || input.labels?.[0]?.textContent.trim() || messages.placeholder;
            if (label) {
                list.setAttribute('aria-label', label);
                if (!input.labels?.length && !input.hasAttribute('aria-labelledby'))
                    input.setAttribute('aria-label', label);
            }
            $input.data('dolSuggestions', true).attr({
                role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false',
                'aria-controls': list.id, autocomplete: 'off'
            });

            let timer, request, observer, active = -1, consumedEscape = false;

            function position(event) {
                if (event?.target === list)
                    return;
                if (!input.isConnected || !input.getClientRects().length)
                    return close();

                const rect = field.getBoundingClientRect();
                const viewport = window.visualViewport;
                const top = viewport?.offsetTop || 0;
                const left = viewport?.offsetLeft || 0;
                const height = viewport?.height || document.documentElement.clientHeight;
                const available = viewport?.width || document.documentElement.clientWidth;
                const width = Math.min(rect.width, available);
                const above = rect.top - top;
                const below = top + height - rect.bottom;
                if (above >= height || below >= height)
                    return close();

                const x = Math.max(left, Math.min(rect.left, left + available - width));
                list.style.width = width + 'px';
                const flip = above > below && below < list.scrollHeight;
                list.style.maxHeight = Math.max(0, flip ? above : below) + 'px';
                list.style.left = x + 'px';
                list.style.top = (flip ? rect.top - list.offsetHeight : rect.bottom) + 'px';
            }

            function close() {
                clearTimeout(timer);
                timer = null;
                if (request) {
                    request.abort();
                    request = null;
                }
                active = -1;
                status.empty();
                $input.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
                if (list.hidden)
                    return;
                observer?.disconnect();
                window.removeEventListener('scroll', position, true);
                window.removeEventListener('resize', position);
                window.visualViewport?.removeEventListener('resize', position);
                window.visualViewport?.removeEventListener('scroll', position);
                if (list.isConnected)
                    list.hidePopover?.();
                list.hidden = true;
                list.replaceChildren();
            }

            function show(items) {
                if (document.activeElement !== input || input.disabled || input.readOnly)
                    return;
                items = Array.isArray(items) ? items.filter(item => typeof item === 'string' || item?.value != null) : [];
                if (!items.length) {
                    status.text(messages.empty);
                    return;
                }
                items.forEach(function (entry, index) {
                    const item = typeof entry === 'string' ? {value: entry, label: entry} : entry;
                    $('<li>', {
                        role: 'option', id: list.id + '-' + index, 'aria-selected': 'false',
                        class: 'bx-def-padding-sec bx-def-round-corners bx-def-color-bg-hl-hover'
                    }).text(item.label ?? item.value).data('item', item).appendTo(list);
                });
                list.hidden = false;
                list.scrollTop = 0;
                list.showPopover?.();
                $input.attr('aria-expanded', 'true');
                status.text((messages.results || '{0}').replace('{0}', items.length));
                // A popover escapes the scrolling popup. Dismiss it when its input leaves that popup.
                observer = new IntersectionObserver(entries => {
                    if (!entries[entries.length - 1].isIntersecting)
                        close();
                });
                observer.observe(input);
                window.addEventListener('scroll', position, true);
                window.addEventListener('resize', position);
                window.visualViewport?.addEventListener('resize', position);
                window.visualViewport?.addEventListener('scroll', position);
                position();
            }

            function search() {
                close();
                const term = input.value;
                if (!term || input.disabled || input.readOnly)
                    return;
                timer = setTimeout(function () {
                    timer = null;
                    if (document.activeElement !== input)
                        return;
                    request = $.getJSON(url, {term}).done(show).fail(function (_, reason) {
                        if (reason !== 'abort')
                            status.text(messages.error);
                    }).always(function () {
                        request = null;
                    });
                }, 300);
            }

            function select(option) {
                const item = $(option).data('item');
                $input.val(item.label ?? item.value).trigger('superselect', [item]);
                if (typeof onSelect === 'function')
                    onSelect({item});
            }

            function activate(index) {
                $(list.children[active]).removeClass('bx-def-color-bg-hl').attr('aria-selected', 'false');
                active = index;
                const option = list.children[active];
                $(option).addClass('bx-def-color-bg-hl').attr('aria-selected', 'true');
                $input.attr('aria-activedescendant', option.id);
                option.scrollIntoView({block: 'nearest'});
            }

            $(list).on('mousedown', function (event) {
                event.preventDefault();
            }).on('click', 'li', function () {
                select(this);
            });

            $input.on('focus', function () {
                if (messages.placeholder)
                    input.placeholder = messages.placeholder;
            }).on('input compositionend', function (event) {
                if (event.originalEvent?.isComposing)
                    close();
                else
                    search();
            }).on('blur', function () {
                consumedEscape = false;
                close();
            }).on('keyup', function (event) {
                // The enclosing UNA popup also handles Escape, on keyup.
                if (event.key === 'Escape' && consumedEscape) {
                    event.stopPropagation();
                    consumedEscape = false;
                }
            }).on('keydown', function (event) {
                if (event.originalEvent?.isComposing || event.which === 229)
                    return;
                const count = list.children.length;
                switch (event.key) {
                    case 'ArrowDown':
                    case 'ArrowUp':
                        if (!input.value)
                            return;
                        event.preventDefault();
                        if (!count)
                            return search();
                        activate(event.key === 'ArrowDown' ? (active + 1) % count : (active <= 0 ? count : active) - 1);
                        break;
                    case 'Escape':
                        if (!list.hidden || request || timer || consumedEscape) {
                            consumedEscape = true;
                            event.preventDefault();
                            event.stopPropagation();
                            close();
                        }
                        break;
                    case 'Tab':
                    case 'Enter':
                        if (event.key === 'Enter')
                            event.preventDefault();
                        if (active >= 0)
                            select(list.children[active]);
                        break;
                }
            });

            function update() {
                $input.toggle(!single || !$field.children('b.val').length);
            }

            function enableRemoval(token) {
                // Profile units can include their own links. Only removal is actionable in a token.
                $(token).children().not('input').attr('inert', '');
                $(token).attr({
                    role: 'button', tabindex: 0,
                    'aria-label': [messages.remove, token.textContent.trim()].join(' ').trim()
                });
            }

            $field.addClass('bx-form-input-autotoken bx-form-suggestions-field').children('b.val').each(function () {
                enableRemoval(this);
            });
            $field.on('click keydown', 'b.val', function (event) {
                if (input.disabled || input.readOnly)
                    return;
                if (event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ')
                    return;
                event.preventDefault();
                $(this).remove();
                if (single)
                    input.value = '';
                update();
                input.focus();
            });
            $input.on('superselect', function (_, item) {
                if (!item || input.disabled || input.readOnly)
                    return;
                close();
                const token = $('<b>', {class: 'val bx-def-color-bg-hl bx-def-round-corners'});
                if (showImage && typeof item.unit === 'string' && item.unit)
                    token.append($.parseHTML(item.unit));
                else if (showImage && item.thumb)
                    $('<img>', {class: 'bx-def-thumb bx-def-icon-size bx-def-margin-sec-right', alt: '', src: item.thumb}).appendTo(token);
                token.append(document.createTextNode(item.label ?? item.value));
                $('<i>', {class: 'sys-icon x ltr:ml-1 rtl:mr-1', 'aria-hidden': 'true'}).appendTo(token);
                $('<input>', {type: 'hidden', name: name + (single ? '' : '[]'), value: item.value}).appendTo(token);
                enableRemoval(token[0]);
                token.insertBefore(input);
                if (!single)
                    input.value = '';
                update();
                if (single)
                    token.trigger('focus');
            });
            update();
        });
    };
})(jQuery);
