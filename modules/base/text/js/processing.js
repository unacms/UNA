/**
 * Watch only the entry whose conversion notice is visible. Never reload over an edit.
 */
$(function () {
    document.querySelectorAll('#bx-informer [data-bx-processing]').forEach(function (notice) {
        const indicator = $(notice).closest('.bx-informer-msg').find('.bx-informer-indicator');
        const icon = indicator.children().detach();
        if (bx_loading_use_svg())
            indicator.html(bx_loading_svg('colored'));
        else
            bx_loading_orb_start(indicator.html(bx_loading_orb()));

        const page = window.location.href;
        let edited = false;
        let failures = 0;
        let delay = 5000;
        const markEdited = () => { edited = true; };
        document.addEventListener('input', markEdited, true);
        document.addEventListener('change', markEdited, true);

        function finish() {
            indicator.empty().append(icon);
            document.removeEventListener('input', markEdited, true);
            document.removeEventListener('change', markEdited, true);
        }

        function check() {
            if (!notice.isConnected || page !== window.location.href)
                return finish();
            if (document.hidden) {
                document.addEventListener('visibilitychange', check, {once: true});
                return;
            }

            $.ajax({url: notice.dataset.bxProcessing, dataType: 'json', jsonp: false, timeout: 15000})
                .done(update)
                .fail(function () {
                    if (++failures < 3)
                        schedule();
                    else
                        finish();
                });
        }

        function update(result) {
            failures = 0;
            if (result?.waiting === true)
                return schedule();
            finish();
            if (!notice.isConnected || page !== window.location.href || result?.waiting !== false)
                return;

            if (!edited && !document.hidden && !document.activeElement?.matches('input, textarea, select, iframe, [contenteditable]'))
                return window.location.reload();

            notice.hidden = true;
            notice.nextElementSibling.hidden = false;
        }

        function schedule() {
            setTimeout(check, delay);
            delay = Math.min(delay * 2, 60000);
        }
        schedule();
    });
});
