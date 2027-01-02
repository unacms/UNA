$(document).on('click', '#bx-cnl-import', function (event) {
    const button = event.currentTarget;
    const status = document.getElementById('bx-cnl-import-status');
    let total = 0;

    function finish(text) {
        status.textContent = text;
        button.disabled = false;
    }

    function next(source, after) {
        status.textContent = button.dataset.progress + ' ' + total;
        $.post('module.php', {
            name: button.dataset.module,
            [button.dataset.action]: 'import_hashtags',
            csrf_token: sStudioCsrfToken,
            source,
            after
        }, function (result) {
            if (result?.code !== 0)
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
