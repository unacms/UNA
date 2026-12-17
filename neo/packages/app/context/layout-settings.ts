'use client';
import { create } from 'zustand';
import { useCallback, useEffect } from 'react';
import { LAYOUT_SETTINGS_KEY as STORAGE_KEY } from 'app/lib/util/storage-keys';
import { persistedGet, persistedSet } from 'app/lib/util/storage';
import { appSetting } from 'app/lib/util'
import { Appearance, Platform } from 'react-native'
import * as RNLocalize from "react-native-localize";
import { fetcher } from 'app/lib/fetcher'
import { changeI18nLanguage } from 'app/lib/i18n-resources'
import emitter, { EVENTS } from 'app/context/emitter';
import { clearAllPageCache } from 'app/lib/cache/clear-page-cache';
import type { SoundLevel } from 'app/lib/sound/config';

/** Accessibility preferences, per device like the theme: `auto` follows the system (lib/hooks/use-a11y). */
export type ContrastPref = 'auto' | 'more' | 'standard';
export type MotionPref = 'auto' | 'reduce' | 'full';
export type DensityPref = 'default' | 'compact';
const LANG_MODE_COOKIE = 'neo_lang';
const LANG_CODE_COOKIE = 'neo_lang_code';
// Settings use the historical misspelling; keep this key aligned with settings/layout.js.
const AVAILABLE_LANGS_SETTING_KEY = 'avaliable_langs';

/** User layout preferences, persisted locally (defaults from `layout.defaults` setting). */
export type LayoutSettings = {
    /** `light` / `dark` / `auto`. */
    theme?: 'light' | 'dark' | 'auto' | string;
    /** Language code or `auto` (device language). */
    lang?: string;
    /** The home feed's cards: `default` or `small` (see `feedUnit`). */
    feed_unit?: string;
    /** The user's level of interface sounds; unset follows UNA's settings. `false` (older builds) is `off`. */
    sounds?: SoundLevel | boolean;
    /** Increase contrast: `more`, `standard` or `auto` (unset; the system's setting). */
    contrast?: ContrastPref;
    /** Reduce motion: `reduce` (on), `full` (off, over the system's setting) or `auto` (unset; the system's setting). */
    motion?: MotionPref;
    /** Compact UI density: `compact` (tighter spacing/rows) or `default`. */
    density?: DensityPref;
    [key: string]: unknown;
};

const DEFAULT_LAYOUT_SETTINGS: LayoutSettings = appSetting('layout', 'defaults')

const normalizeLangCode = (value: unknown) => String(value || '')
    .toLowerCase()
    .split(/[-_]/)[0];

const getDefaultLangCode = (): string => {
    const langs = appSetting('layout', AVAILABLE_LANGS_SETTING_KEY);
    const supportedLangs = Array.isArray(langs)
        ? langs.filter((lang: string) => lang && lang !== 'auto')
        : [];
    const fallback = supportedLangs[0] || 'en';

    try {
        const localeCodes: string[] = Platform.OS === 'web'
            ? (typeof navigator !== 'undefined'
                ? [
                    typeof Intl !== 'undefined' ? Intl.DateTimeFormat().resolvedOptions().locale : '',
                    ...(navigator.languages || []),
                    navigator.language,
                ].filter(Boolean)
                : [])
            : RNLocalize.getLocales().map((locale) => locale.languageTag || locale.languageCode);

        const matchedLang = localeCodes
            .map(normalizeLangCode)
            .find((langCode) => supportedLangs.includes(langCode));

        return matchedLang || fallback;
    } catch (e) {
        console.warn('Failed to get locales:', e);
        return fallback;
    }
};

/**
 * Device language for `auto`, read once: every `useLayoutSettings` consumer
 * resolves it on each render, and the locale lookup (Intl / RNLocalize) is not
 * free. Not cached during SSR, where there is no device.
 */
let deviceLangCode: string | null = null;
const getDeviceLangCode = (): string => {
    if (Platform.OS === 'web' && typeof window === 'undefined') return getDefaultLangCode();
    if (deviceLangCode === null) deviceLangCode = getDefaultLangCode();
    return deviceLangCode;
};

/**
 * The stored feed unit as one of `layout.avaliable_feed_units`. Builds from July to November 2026 stored the
 * labels ("Full feed", "Compact feed") instead of the ids; anything else is `default`.
 */
const LEGACY_FEED_UNITS: Record<string, string> = { 'Compact feed': 'small', 'Full feed': 'default' };

export const resolveFeedUnit = (value: unknown): string => {
    const stored = typeof value === 'string' ? value : '';
    const id = LEGACY_FEED_UNITS[stored] ?? stored;
    const units = appSetting('layout', 'avaliable_feed_units');
    return Array.isArray(units) && units.includes(id) ? id : 'default';
};

const resolveLangCode = (value: string | undefined): string => value && value != 'auto' ? value : getDeviceLangCode();

const getCookieValue = (name: string): string => {
    if (Platform.OS !== 'web' || typeof document === 'undefined') return '';
    return document.cookie
        .split('; ')
        .find((row) => row.startsWith(name + '='))
        ?.split('=')
        .slice(1)
        .join('=') || '';
};

const decodeCookieValue = (value = '') => {
    try {
        return decodeURIComponent(value);
    } catch {
        return '';
    }
};

const setCookieValue = (name: string, value: string | undefined) => {
    if (Platform.OS !== 'web' || typeof document === 'undefined') return;
    document.cookie = `${name}=${encodeURIComponent(value || '')}; path=/; max-age=31536000; SameSite=Lax`;
};

const syncLanguageCookies = (mode: string | undefined, langCode: string) => {
    setCookieValue(LANG_MODE_COOKIE, mode || 'auto');
    setCookieValue(LANG_CODE_COOKIE, langCode);
};

const syncRemoteLang = async (langCode: string) => {
    await fetcher(
        '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=home&lang=' +
        encodeURIComponent(langCode)
    );
};

const syncAutoLangCookies = (langCode: string) => {
    if (Platform.OS !== 'web') return;
    const currentCookieLang = decodeCookieValue(getCookieValue(LANG_CODE_COOKIE));
    if (currentCookieLang === langCode) return;

    syncLanguageCookies('auto', langCode);
};

const LANG_RELOAD_KEY = 'neo-lang-reload';

/**
 * Web: the server rendered the page in the language of the cookies (or
 * Accept-Language). When the stored preference differs, switching the shared
 * i18n instance now makes the page blocks, which hydrate later inside
 * Suspense, render in another language than their server HTML (React #418).
 * Reload instead, once per language and session: the cookies are synced by
 * then, so the server renders the right language. With cookies blocked the
 * second time falls back to switching in place.
 */
const reloadForLang = (mode: string | undefined, langCode: string): boolean => {
    if (Platform.OS !== 'web' || typeof document === 'undefined') return false;
    const serverLang = document.documentElement.lang;
    if (!serverLang || serverLang === langCode) return false;
    try {
        if (window.sessionStorage.getItem(LANG_RELOAD_KEY) === langCode) return false;
        window.sessionStorage.setItem(LANG_RELOAD_KEY, langCode);
    } catch {
        return false;
    }
    syncLanguageCookies(mode, langCode);
    window.location.reload();
    return true;
};

type LayoutSettingsStore = {
    layoutSettings: LayoutSettings;
    hydrated: boolean;
    setLayoutSettings: (value: LayoutSettings) => Promise<void>;
    updateLayoutSettings: (partial: Partial<LayoutSettings>) => Promise<void>;
    /** Load persisted settings, apply the language, sync language cookies (web). */
    hydrate: () => Promise<void>;
};

export const useLayoutSettingsStore = create<LayoutSettingsStore>()((set, get) => ({
    layoutSettings: DEFAULT_LAYOUT_SETTINGS,
    hydrated: false,

    setLayoutSettings: async (value) => {
        await persistedSet(STORAGE_KEY, value);
        set({ layoutSettings: value });
    },

    updateLayoutSettings: async (partial) => {
        const current = get().layoutSettings || {};
        const updated = { ...current, ...partial };
        await persistedSet(STORAGE_KEY, updated);
        set({ layoutSettings: updated });
    },

    hydrate: async () => {
        try {
            const stored = await persistedGet(STORAGE_KEY);
            const parsed: LayoutSettings = stored && typeof stored === 'object' ? stored : DEFAULT_LAYOUT_SETTINGS;
            const resolvedLangCode = resolveLangCode(parsed?.lang);
            // Stay unhydrated: Providers would otherwise switch the language too.
            if (reloadForLang(parsed?.lang, resolvedLangCode)) return;
            await changeI18nLanguage(resolvedLangCode);
            set({ layoutSettings: parsed, hydrated: true });
            if (parsed?.lang === 'auto') {
                syncAutoLangCookies(resolvedLangCode);
            } else {
                syncLanguageCookies(parsed?.lang, resolvedLangCode);
            }
        } catch (e) {
            console.error('Hydratation error layoutSettings:', e);
            const fallbackLangCode = resolveLangCode(DEFAULT_LAYOUT_SETTINGS?.lang);
            await changeI18nLanguage(fallbackLangCode);
            syncLanguageCookies(DEFAULT_LAYOUT_SETTINGS?.lang, fallbackLangCode);
            set({ layoutSettings: DEFAULT_LAYOUT_SETTINGS, hydrated: true });
        }
    },
}));

export const useLayoutSettings = () => {
    const isWeb = Platform.OS == 'web'
    const layoutSettings = useLayoutSettingsStore((state) => state.layoutSettings);
    const hydrated = useLayoutSettingsStore((state) => state.hydrated);
    const setLayoutSettings = useCallback(
        async (value: any) => {
            await useLayoutSettingsStore.getState().setLayoutSettings(value);
        },
        []
    );

    const updateLayoutSettings = useCallback(
        async (partial: Partial<LayoutSettings>) => {
            await useLayoutSettingsStore.getState().updateLayoutSettings(partial);
        },
        []
    );

    const setThemeName = useCallback(
        async (value: any) => {
            if (!isWeb) {
                const nativeValue = value == 'auto' ? null : value;
                Appearance.setColorScheme(nativeValue);
            }
            await useLayoutSettingsStore.getState().updateLayoutSettings({ theme: value });
        }, [isWeb]
    );


    const setSoundLevel = useCallback(
        async (value: SoundLevel) => {
            await useLayoutSettingsStore.getState().updateLayoutSettings({ sounds: value });
        }, []
    );

    const setContrast = useCallback(
        async (value: ContrastPref) => {
            await useLayoutSettingsStore.getState().updateLayoutSettings({ contrast: value });
        }, []
    );

    const setMotion = useCallback(
        async (value: MotionPref) => {
            await useLayoutSettingsStore.getState().updateLayoutSettings({ motion: value });
        }, []
    );

    const setDensity = useCallback(
        async (value: DensityPref) => {
            await useLayoutSettingsStore.getState().updateLayoutSettings({ density: value });
        }, []
    );


    const setLang = useCallback(
        async (value: any) => {
            const v2 = resolveLangCode(value);
            await changeI18nLanguage(v2)
            await useLayoutSettingsStore.getState().updateLayoutSettings({ lang: value });
            syncLanguageCookies(value, v2);

            try {
                await syncRemoteLang(v2)
            } catch (e) {
                console.warn('Failed to update remote language:', e);
            }

            if (isWeb && typeof window !== 'undefined') {
                window.location.reload();
            } else {
                clearAllPageCache();
                emitter.emit(EVENTS.page, { action: 'reload' });
            }
        }, [isWeb]
    );

    useEffect(() => {
        if (!hydrated) {
            useLayoutSettingsStore.getState().hydrate();
        }
    }, [hydrated]);

    const { theme: themeName, lang } = layoutSettings ?? {};
    const feedUnit = resolveFeedUnit(layoutSettings?.feed_unit);
    const langCode = resolveLangCode(lang);
    // The language `auto` picks, whatever is chosen now (the footer's System option names it).
    const autoLangCode = getDeviceLangCode();
    const storedSounds = layoutSettings?.sounds;
    const ownSoundLevel: SoundLevel | undefined = storedSounds === false ? 'off' : typeof storedSounds === 'string' ? storedSounds : undefined;

    const contrastPref: ContrastPref = layoutSettings?.contrast === 'more' || layoutSettings?.contrast === 'standard' ? layoutSettings.contrast : 'auto';
    const motionPref: MotionPref = layoutSettings?.motion === 'reduce' || layoutSettings?.motion === 'full' ? layoutSettings.motion : 'auto';
    const densityPref: DensityPref = layoutSettings?.density === 'compact' ? 'compact' : 'default';

    return { layoutSettings, setLayoutSettings, updateLayoutSettings, hydrated, themeName, setThemeName, feedUnit, setLang, lang, langCode, autoLangCode, ownSoundLevel, setSoundLevel, contrastPref, setContrast, motionPref, setMotion, densityPref, setDensity };
};
