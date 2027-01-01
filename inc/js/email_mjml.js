/**
 * Import an email locally. Only the HTML goes through UNA's ordinary save path.
 * The input deliberately has no name, so the source file stays on the device.
 */
window.bxImportMjml = (function () {
    const scripts = new Map();

    function load(url) {
        if (!scripts.has(url)) {
            scripts.set(url, new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.onload = resolve;
                script.onerror = () => {
                    scripts.delete(url);
                    reject();
                };
                script.src = url;
                document.head.appendChild(script);
            }));
        }
        return scripts.get(url);
    }

    function setCode(field, value) {
        const mirror = $(field).nextAll('.CodeMirror').get(0);
        if (mirror)
            mirror.CodeMirror.setValue(value);
        field.value = value;
    }

    async function apply(input, file, options) {
        const campaign = options.builder && !options.marker;
        const source = await file.text();
        // The browser compiler silently ignores includes. Never save a partial email.
        if (/<mj-include\b/i.test(source))
            return options.error;

        await Promise.all([load(options.compiler), load(options.purifier)]);
        const result = await window.mjml(source, {validationLevel: 'strict', ignoreIncludes: true});
        const doc = window.DOMPurify.sanitize(result.html, {
            WHOLE_DOCUMENT: true, RETURN_DOM: true, USE_PROFILES: {html: true},
            ALLOW_DATA_ATTR: false, FORBID_TAGS: ['form', 'input', 'button', 'textarea', 'base']
        });
        const body = doc.querySelector('body');
        if (campaign) {
            if (!body.querySelector('a[href="{unsubscribe_url}"]'))
                return options.error;
            body.firstElementChild.setAttribute('data-bx-email-format', 'mjml');
        } else if (body.innerHTML.split('{content}').length !== 2 || !body.textContent.includes('{content}') ||
            !body.textContent.includes('{unsubscribe}'))
            return options.error;

        if (!options.builder) {
            const parts = ('<!doctype html>\n' + doc.outerHTML).split('{content}');
            if (parts.length !== 2)
                return options.error;
            setCode(input.form.elements.et_hf_header, parts[0]);
            setCode(input.form.elements.et_hf_footer, parts[1]);
            return options.success;
        }

        // GrapesJS owns the editable fragment. Keep responsive rules in its CSS store.
        const editor = document.getElementById(options.builder).bxEmailEditor;
        const html = campaign ? body.innerHTML : body.innerHTML.replace('{content}', () => options.marker);
        const css = Array.from(doc.querySelectorAll('head style'), style => style.textContent).join('\n');
        if (campaign && new Blob([html, css]).size > 65535)
            return options.limit;

        const previous = editor.getProjectData();
        try {
            editor.setStyle(css);
            editor.setComponents(html);
            await editor.store();
            const saved = document.getElementById(options.builder + '-html').value;
            if (campaign && new Blob([saved]).size > 65535) {
                editor.loadProjectData(previous);
                await editor.store();
                return options.limit;
            }
            if (!saved.includes(campaign ? '{unsubscribe_url}' : options.marker))
                throw new Error();
        } catch (error) {
            editor.loadProjectData(previous);
            await editor.store();
            throw error;
        }
        return options.success;
    }

    return async function (input) {
        const file = input.files[0];
        if (!file)
            return;
        const container = input.closest('.bx-email-mjml');
        const status = container.querySelector('[role=status]');
        status.textContent = '';
        const form = input.form;
        const preventSave = event => {
            event.preventDefault();
            event.stopImmediatePropagation();
        };
        form.addEventListener('submit', preventSave, true);
        input.disabled = true;
        try {
            status.textContent = await apply(input, file, container.dataset);
        } catch (error) {
            status.textContent = container.dataset.error;
        } finally {
            form.removeEventListener('submit', preventSave, true);
            input.value = '';
            input.disabled = false;
        }
    };
})();
