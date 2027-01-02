/**
 * Remember dismissal for this browser session. No consent decision is recorded.
 */
(function () {
    function init() {
        const notice = document.getElementById('sys-cookie-notice');
        if (!notice)
            return;

        const template = notice.querySelector('template[data-bx-dismiss-cookie-notice]');
        if (!template)
            return;

        const button = template.content.querySelector('button');
        button.addEventListener('click', function () {
            try {
                document.cookie = 'bx_cookie_notice=hidden; Path=' + template.dataset.bxDismissCookieNotice +
                    '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            } catch (error) {
                // Storage may be blocked. The current page can still dismiss the notice.
            }
            notice.remove();
        });
        template.replaceWith(button);
    }

    if (document.readyState === 'loading')
        document.addEventListener('DOMContentLoaded', init, {once: true});
    else
        init();
    document.addEventListener('htmx:after:settle', init);
})();
