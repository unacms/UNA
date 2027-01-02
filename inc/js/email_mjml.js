// Share the same email export across campaigns and Studio's visual editor.
window.bxExportEmail = function (editor, component, template = false) {
    const html = editor.getHtml({ component });
    if (!component.find('.bx-email-mjml-content').length)
        return '<style>' + editor.getCss({ component }) + '</style>' + html;

    // Inline layout for clients that discard style blocks. Studio splits on
    // the exact content marker, so keep the original placeholder unstyled.
    const output = editor.runCommand('gjs-get-inlined-html');
    return template && html.includes('<pre id="etc_content">')
        ? output.replace(/<pre id="etc_content" style="[^"]*">/g, '<pre id="etc_content">')
        : output;
};

/**
 * Import an email locally. Only the HTML goes through UNA's ordinary save path.
 * The input deliberately has no name, so the source file stays on the device.
 */
window.bxImportMjml = (function () {
    async function compile(source, options) {
        const [mrml, purifier] = await Promise.all([import(options.compiler), import(options.purifier)]);
        const url = new URL(options.compiler, document.baseURI);
        const wasm = new URL('mrml_wasm_bg.wasm', url);
        wasm.search = url.search;
        await mrml.default({module_or_path: wasm});
        const engine = new mrml.Engine();
        try {
            engine.setParserOptions({includeLoader: {type: 'noop'}});
            const result = engine.toHtml(source);
            // Unknown components can pass through the parser as literal elements.
            if (result.type !== 'success' || result.warnings.length || /<mj-[a-z]/i.test(result.content))
                return null;
            return purifier.default.sanitize(result.content, {
                WHOLE_DOCUMENT: true, RETURN_DOM: true, USE_PROFILES: {html: true},
                ALLOW_DATA_ATTR: false, FORBID_TAGS: ['form', 'input', 'button', 'textarea', 'base']
            });
        } finally {
            engine.free();
        }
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
        const doc = await compile(source, options);
        if (!doc)
            return options.error;
        const body = doc.querySelector('body');
        if (campaign) {
            if (!body.querySelector('a[href="{unsubscribe_url}"]'))
                return options.error;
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
        // HTML Purifier retains classes on saves by non-admin authors.
        body.firstElementChild.classList.add('bx-email-mjml-content');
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
