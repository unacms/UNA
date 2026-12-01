export function mount(composer) {
    const select = composer.querySelector('.bx-tl-composer-header select.sys-privacy-group');
    const field = select?.closest('.bx-form-element-wrapper');
    const template = composer.querySelector('.bx-tl-audience-template');
    if (!field || select.disabled || !template || field.classList.contains('bx-tl-audience-enhanced'))
        return;

    const content = template.content.cloneNode(true);
    const trigger = content.querySelector('.bx-tl-audience-trigger');
    const summary = trigger.querySelector('.bx-tl-audience-summary');
    const dialog = content.querySelector('dialog');
    const options = dialog.querySelector('.bx-tl-audience-options');
    const selectedChips = () => Array.from(field.querySelectorAll('.sys-privacy-group-custom .val'));

    function chipName(chip) {
        return Array.from(chip.childNodes)
            .filter(node => node.nodeType === Node.TEXT_NODE)
            .map(node => node.textContent).join('').trim();
    }

    function render() {
        const chips = selectedChips();
        const label = select.selectedOptions[0]?.label || '';
        trigger.setAttribute('aria-label', [label, ...chips.map(chipName)].join(', '));
        summary.replaceChildren();
        if (!chips.length) {
            summary.textContent = label;
            return;
        }

        for (const chip of chips) {
            const copy = document.createElement('span');
            copy.className = 'bx-tl-audience-chip bx-btn bx-btn-mini';
            const image = chip.querySelector('.bx-base-pofile-unit-thumb, img, svg, .sys-icon:not(.x)');
            if (image) {
                const icon = document.createElement('span');
                icon.className = 'bx-tl-audience-chip-icon';
                icon.setAttribute('aria-hidden', 'true');
                if (image.matches('p')) {
                    const initials = document.createElement('span');
                    initials.className = image.className;
                    initials.textContent = image.textContent;
                    initials.style.backgroundColor = image.style.backgroundColor;
                    icon.append(initials);
                } else {
                    icon.append(image.cloneNode(true));
                }
                copy.append(icon);
            }
            copy.append(chipName(chip));
            summary.append(copy);
        }
    }

    function choose(option) {
        dialog.close();
        if (option.selected) {
            field.querySelector('.sys-privacy-group-custom')?.click();
            return;
        }
        select.value = option.value;
        select.dispatchEvent(new Event('change', {bubbles: true}));
    }

    trigger.addEventListener('click', () => {
        options.replaceChildren();
        for (const option of select.options) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bx-btn bx-btn-small';
            button.disabled = option.disabled || option.parentElement.disabled === true;
            button.setAttribute('aria-pressed', String(option.selected));
            button.textContent = option.label;
            if (option.selected) {
                const names = selectedChips().map(chipName).filter(Boolean);
                if (names.length) {
                    const detail = document.createElement('small');
                    detail.textContent = names.join(', ');
                    button.append(detail);
                }
            }
            button.addEventListener('click', () => choose(option));
            options.append(button);
        }
        dialog.showModal();
        options.querySelector('[aria-pressed="true"]:not(:disabled)')?.focus();
    });
    dialog.querySelector('button').addEventListener('click', () => dialog.close());

    field.append(content);
    field.classList.add('bx-tl-audience-enhanced');
    select.addEventListener('change', render);
    new MutationObserver(render).observe(select.parentElement, {childList: true});
    render();
}
