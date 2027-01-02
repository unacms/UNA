// Reuse the current Studio block. Request the same block on the destination
// page for other slides so the page checks access and renders the correct media menu.
function bx_media_gallery_actions(lightbox, e) {
    const actions = $(e).closest('.bx-layout-wrapper').find('[data-media-actions]').filter(function() {
        return this.dataset.mediaActions === e.dataset.mediaId && $(this).is(':visible');
    }).first();
    const block = actions.closest('.bx-page-block-container');
    const blockId = block.attr('id')?.match(/^bx-page-block-(\d+)$/)?.[1];
    if (!blockId)
        return;

    const original = actions.closest('.bx-db-container', block[0])[0] || actions[0];
    const marker = document.createComment('media actions');
    let request, panel, timer;
    const clear = () => {
        clearTimeout(timer);
        request?.abort();
        if (marker.parentNode)
            marker.replaceWith(original);
        $(panel).empty();
    };

    lightbox.on('keydown', event => {
        // A dialog can be visible before it receives focus.
        if ($(event.originalEvent.target).closest('.bx-popup-applied').length || $('.bx-popup-applied:visible').length)
            event.preventDefault();
    });
    lightbox.on('uiRegister', () => {
        lightbox.pswp.ui.registerElement({
            name: 'media-actions',
            appendTo: 'root',
            isButton: false,
            onInit: element => {
                panel = element;
                panel.dataset.bxPopupFlip = 'true';
                panel.classList.add('bx-popup-width', 'bx-popup-color-bg', 'bx-def-border-radius-block');
                element.addEventListener('click', event => event.stopPropagation());
            }
        });
    });
    lightbox.on('change', () => {
        clear();
        const slide = lightbox.pswp.currSlide.data;
        if (!panel || !slide.src)
            return;

        const id = String(slide['media-id']);
        if (id === actions[0].dataset.mediaActions) {
            original.replaceWith(marker);
            panel.append(original);
            return;
        }

        const url = new URL(slide.url, location.href);
        if (url.origin !== location.origin)
            return;

        url.searchParams.set('dynamic', 'tab');
        url.searchParams.set('pageBlock', blockId);
        const render = html => {
            if (!panel.isConnected || slide !== lightbox.pswp?.currSlide.data)
                return;

            const template = document.createElement('template');
            template.innerHTML = html;
            if (template.content.querySelector('base, title:not(svg title)') ||
                template.content.querySelector('[data-media-actions]')?.dataset.mediaActions !== id)
                return;

            const target = document.createElement('div');
            panel.append(target);
            bx_html_async(target, html, () => {
                if (target.isConnected)
                    $(target).bxProcessHtml();
            });
        };
        timer = setTimeout(() => {
            request = $.get(url.href, render, 'html');
        }, 150);
    });
    lightbox.on('close', clear);
}
