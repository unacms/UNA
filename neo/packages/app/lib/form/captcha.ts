// UNA selects a provider and a public key. The app owns all executable URLs.
export function captchaConfig(provider: unknown, sitekey: unknown) {
    if (typeof sitekey !== 'string' || !/^[A-Za-z0-9_-]+$/.test(sitekey)) return null;
    switch (provider) {
        case 'recaptcha':
        case 'recaptcha-invisible':
            return {
                sitekey, api: 'grecaptcha', script: 'https://www.google.com/recaptcha/api.js',
                invisible: provider === 'recaptcha-invisible',
            };
        case 'hcaptcha':
            return { sitekey, api: 'hcaptcha', script: 'https://js.hcaptcha.com/1/api.js', invisible: false };
        default:
            return null;
    }
}

// Only the validated key and constants enter the isolated native widget document.
export function captchaDocument(provider: unknown, sitekey: unknown) {
    const config = captchaConfig(provider, sitekey);
    if (!config) return null;
    return `<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">
<div id="challenge"></div>
<script>
function send(token) { window.ReactNativeWebView.postMessage(token); }
function unavailable() { send(''); }
function ready() {
    try {
        var api = window.${config.api};
        var id = api.render('challenge', {
            sitekey: '${config.sitekey}', size: '${config.invisible ? 'invisible' : 'compact'}',
            callback: send, 'expired-callback': unavailable, 'error-callback': unavailable
        });
        if (${config.invisible}) api.execute(id);
    } catch { unavailable(); }
}
</script>
<script src="${config.script}?onload=ready&amp;render=explicit" onerror="unavailable()"></script>`;
}
