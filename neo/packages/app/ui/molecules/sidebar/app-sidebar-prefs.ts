import { useTranslation } from 'react-i18next';
import { appSetting, findIconFromRemote, menuItemsByNameNew } from 'app/lib/util';
import { useCurrentUserNoCounters } from 'app/context/user';
import { preferenceIcon } from 'app/lib/footer-menu';
import { useLayoutSettings } from 'app/context/layout-settings';
import { useMenuData } from 'app/context/menu-data';
import { SOUND_LEVEL_ITEMS, useSoundsLevel } from 'app/lib/hooks/use-sounds-level';
import { CONTRAST_ITEMS, MOTION_ITEMS, DENSITY_ITEMS, useContrastChoice, useMotionChoice, useDensityChoice } from 'app/lib/hooks/use-a11y';
import type { DrawerPref } from './app-sidebar.types';

const THEMES = [
    { id: 'auto', titleKey: 'theme_footer_auto', icon: 'Eclipse' },
    { id: 'light', titleKey: 'theme_footer_light', icon: 'Sun' },
    { id: 'dark', titleKey: 'theme_footer_dark', icon: 'Moon' },
];

/**
 * The drawer's Preferences: language, theme, sounds and the Accessibility settings (increase contrast, reduce motion), the switchers the footer has on the web
 * (components/nav/menu-footer.tsx), each shown under the same rule as there. The language switcher offers the
 * languages UNA's footer menu names in its `switch_language` item, which comes while the site has two or more.
 */
export function useDrawerPrefs(): DrawerPref[] {
    const { t } = useTranslation();
    const { hydrated, lang, langCode, autoLangCode, setLang, themeName, setThemeName } = useLayoutSettings();
    const contrast = useContrastChoice();
    const motion = useMotionChoice();
    const density = useDensityChoice();
    const { available: soundsAvailable, level, setLevel } = useSoundsLevel();
    const { menuData } = useMenuData(hydrated ? appSetting('menu_items', 'objects', 'footer') : null);

    const currentUser = useCurrentUserNoCounters();
    const items = menuItemsByNameNew('', menuData, currentUser);
    const theme = items.find(item => item.name === 'color_scheme');
    const sounds = items.find(item => item.name === 'sounds');
    const site = items.find(item => item.name === 'switch_language')?.languages;
    const configured = appSetting('layout', 'avaliable_langs');
    const languages: string[] = Array.isArray(configured) && Array.isArray(site)
        ? configured.filter((language: string) => language === 'auto' || site.includes(language))
        : [];

    const prefs: DrawerPref[] = [];
    if (hydrated && languages.filter(language => language !== 'auto').length > 1) {
        const chosen = [lang, langCode].find((value) => !!value && languages.includes(value)) ?? languages[0] ?? '';
        prefs.push({
            key: 'language',
            title: t('Language'),
            icon: 'Languages',
            value: chosen,
            options: languages.map((language) => ({
                id: language,
                title: language === 'auto' && autoLangCode ? `${t('lang_auto')} (${autoLangCode.toUpperCase()})` : t('lang_' + language),
            })),
            onSelect: (id) => setLang(id),
        });
    }
    if (hydrated && theme) {
        const current = THEMES.find((theme) => theme.id === themeName) ?? THEMES[0]!;
        prefs.push({
            key: 'theme',
            title: t('theme'),
            icon: preferenceIcon(findIconFromRemote(theme.icon), 'Eclipse', current.icon),
            value: current.id,
            options: THEMES.map((theme) => ({ id: theme.id, title: t(theme.titleKey) })),
            onSelect: (id) => setThemeName(id),
        });
    }
    if (hydrated && sounds && soundsAvailable) {
        const current = SOUND_LEVEL_ITEMS.find((option) => option.id === level) ?? SOUND_LEVEL_ITEMS[0]!;
        prefs.push({
            key: 'sounds',
            title: t('Sounds'),
            icon: preferenceIcon(findIconFromRemote(sounds.icon), 'Volume2', current.icon),
            value: current.id,
            options: SOUND_LEVEL_ITEMS.map((option) => ({ id: option.id, title: t(option.titleKey) })),
            onSelect: (id) => {
                const next = SOUND_LEVEL_ITEMS.find((option) => option.id === id);
                if (next) setLevel(next.id);
            },
        });
    }
    if (hydrated && items.some(item => item.name === 'accessibility')) {
        prefs.push(
            {
                key: 'contrast',
                title: t('a11y_contrast'),
                icon: contrast.item.icon,
                value: contrast.item.id,
                options: CONTRAST_ITEMS.map((option) => ({ id: option.id, title: t(option.titleKey) })),
                onSelect: (id) => {
                    const next = CONTRAST_ITEMS.find((option) => option.id === id);
                    if (next) contrast.set(next.id);
                },
            },
            {
                key: 'motion',
                title: t('a11y_motion'),
                icon: motion.item.icon,
                value: motion.item.id,
                options: MOTION_ITEMS.map((option) => ({ id: option.id, title: t(option.titleKey) })),
                onSelect: (id) => {
                    const next = MOTION_ITEMS.find((option) => option.id === id);
                    if (next) motion.set(next.id);
                },
            },
            {
                key: 'density',
                title: t('a11y_density'),
                icon: density.item.icon,
                value: density.item.id,
                options: DENSITY_ITEMS.map((option) => ({ id: option.id, title: t(option.titleKey) })),
                onSelect: (id) => {
                    const next = DENSITY_ITEMS.find((option) => option.id === id);
                    if (next) density.set(next.id);
                },
            },
        );
    }
    return prefs;
}
