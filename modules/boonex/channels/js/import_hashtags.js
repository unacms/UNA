$(document).on('click', '#bx-cnl-import', function () {
    const button = this;
    const status = document.getElementById('bx-cnl-import-status');
    let total = 0;

    function finish(text) {
        status.textContent = text;
        button.disabled = false;
    }

    function next(source, after) {
        status.textContent = button.dataset.progress + ' ' + total;
        $.post(window.location.href, {
            [button.dataset.action]: 'import_hashtags',
            csrf_token: sStudioCsrfToken,
            source,
            after
        }, function (result) {
            if (!result || result.code !== 0)
                return finish(result?.message || button.dataset.error);

            total += result.added;
            if (result.done)
                return finish(button.dataset.complete + ' ' + total);

            next(result.source, result.after);
        }, 'json').fail(function () {
            finish(button.dataset.error);
        });
    }

    button.disabled = true;
    next('', 0);
});
