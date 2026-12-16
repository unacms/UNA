type FooterItem = { name?: string; icon?: string; image?: string; title?: string; icon_only?: boolean | number | string };

const controlNames = new Set(['switch_language', 'color_scheme', 'sounds', 'edit_mode', 'accessibility']);

/** Keep the order from Navigation within each group. A missing remote item stays absent. */
export function footerSections<T extends FooterItem>(items: T[], languages: string[], soundsAvailable: boolean, remote: boolean) {
    const links: T[] = [];
    const tools: T[] = [];
    for (const item of items) {
        const name = item.name ?? '';
        if (remote && name === 'switch_template') continue; // The PHP template picker has no app action.
        if (controlNames.has(name)) {
            if (name === 'switch_language' && languages.filter(lang => !remote || lang !== 'auto').length < 2) continue;
            if (name === 'sounds' && !soundsAvailable) continue;
            tools.push(item);
        } else if (item.icon?.startsWith('<svg') && !item.title) {
            tools.push(item);
        } else {
            links.push(item);
        }
    }
    return { links, tools };
}

/** Keep the selected-state glyph for an unmodified Theme or Sounds item. */
export function preferenceIcon(icon: string | undefined, stock: string, selected: string) {
    return icon && icon !== stock ? icon : selected;
}

export function footerLabel(item: FooterItem) {
    return (item.icon || item.image) && Number(item.icon_only) === 1 ? undefined : item.title || undefined;
}

export function footerControl(item: FooterItem, accessibilityLabel: string) {
    const label = footerLabel(item);
    return { label, accessibilityLabel, tooltip: label ? undefined : accessibilityLabel, tooltipSide: 'top' as const };
}


/** Only a guest menu with the same items on every web tier can be drawn before the viewport is known. */
export function canRenderInitialFooter(items: unknown): boolean {
    if (!items || typeof items !== 'object') return false;
    return Object.values(items).every(item => {
        if (!item || typeof item !== 'object') return false;
        if (Array.isArray(item.hidden_on) ? item.hidden_on.length : item.hidden_on) return false;
        return (!item.subitems || canRenderInitialFooter(item.subitems)) &&
            (!item.items || canRenderInitialFooter(item.items));
    });
}

const resolveFooterLang = (langs: string[], lang?: string | null, langCode?: string | null) => {
    if (lang && langs.includes(lang)) return lang;
    if (langCode && langs.includes(langCode)) return langCode;
    return langs[0] || '';
};

// Use the request's translation context until the client can apply saved or device preferences.
export function footerLanguage(langs: string[], lang: string | null | undefined, langCode: string, hydrated: boolean, requestLang: string) {
    const code = hydrated ? langCode : requestLang;
    const currentLang = resolveFooterLang(langs, hydrated ? lang : undefined, code);
    return { currentLang, activeLang: currentLang === 'auto' ? code : currentLang };
}
