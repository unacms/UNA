/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

// The form may be loaded in a popup or replaced by a dynamic block.
(function ($) {
    let sequence = 0;
    const selector = 'input[data-bx-hashtags]';
    $(document).off('input.bxSearchHashtags', selector).on('input.bxSearchHashtags', selector, function () {
        const input = this;
        let state = $(input).data('bxTagList');
        if (!state) {
            const list = document.createElement('datalist');
            do { list.id = 'bx-tags-' + (++sequence); } while (document.getElementById(list.id));
            input.after(list);
            input.setAttribute('list', list.id);
            state = { list };
            $(input).data('bxTagList', state);
        }

        clearTimeout(state.timer);
        state.request?.abort();
        state.list.replaceChildren();
        const term = input.value.trim();
        if (term.replace(/^#/, '').length < 2) {
            return;
        }

        state.timer = setTimeout(function () {
            state.request = $.getJSON(input.dataset.bxHashtags, { term }).done(function (tags) {
                if (input.value.trim() === term && Array.isArray(tags)) {
                    state.list.replaceChildren(...tags.map(tag => new Option('#' + tag, '#' + tag)));
                }
            });
        }, 250);
    });
})(jQuery);
