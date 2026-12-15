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
