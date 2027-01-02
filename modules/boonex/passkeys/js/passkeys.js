(function () {
    function init() {
        const panel = document.querySelector('[data-passkeys]');
        if (!panel || panel.dataset.ready) return;
        panel.dataset.ready = '1';
        const button = panel.querySelector('button');
        const password = panel.querySelector('input');
        const status = panel.querySelector('output');
        const {base, token, passkeys, error, unavailable} = panel.dataset;
        const enroll = passkeys === 'add';
        const parser = enroll ? 'parseCreationOptionsFromJSON' : 'parseRequestOptionsFromJSON';
        if (passkeys !== 'remove' && (!window.isSecureContext || !window.PublicKeyCredential?.[parser] ||
            !window.PublicKeyCredential.prototype.toJSON || !navigator.credentials)) {
            status.textContent = unavailable;
            return;
        }

        async function send(action, fields) {
            const response = await fetch(base + action, {
                method: 'POST',
                mode: 'same-origin',
                redirect: 'error',
                body: new URLSearchParams({token, ...fields}),
            });
            if (!response.ok) throw new Error(error);
            return response.json();
        }

        button.disabled = false;
        panel.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (button.disabled) return;
            if (password && !password.reportValidity()) return;
            button.disabled = true;
            status.textContent = '';
            try {
                const request = send('options', password ? {password: password.value} : {});
                if (password) password.value = '';
                let result = await request;
                if (passkeys !== 'remove') {
                    const publicKey = PublicKeyCredential[parser](result.options);
                    const credential = await navigator.credentials[enroll ? 'create' : 'get']({publicKey});
                    result = await send('verify', {credential: JSON.stringify(credential.toJSON())});
                }
                if (result.redirect) {
                    window.location.assign(result.redirect);
                    return;
                }
                status.textContent = result.message;
                if (password) password.disabled = true;
            } catch {
                status.textContent = error;
                button.disabled = false;
            }
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
