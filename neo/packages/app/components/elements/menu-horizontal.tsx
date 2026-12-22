import { Platform } from 'react-native';
import { View, Row, ScrollView } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Icon } from 'app/ui/atoms/icon';
import Image from 'app/ui/atoms/image';
import Link from 'app/ui/atoms/link';
import { cueAttributes } from 'app/lib/sound';
import { decodeTextNode, findIconFromRemote, isEmoji } from 'app/lib/util';
import { buildMenuCurrentUrl, isMenuItemActive } from 'app/lib/conductor-route-match';
import { usePathname, useLocalSearchParams } from 'app/lib/hooks/router';

const ACTIVE_COUNT_BACKGROUND = Platform.OS === 'web' ? 'bg-accent' : 'bg-accent-foreground/15';

export type MenuHorizontalItem = {
    id?: string | number;
    name?: string;
    title?: string;
    icon?: string;
    link?: string;
    url?: string;
    target?: string;
    addon?: string | number | { text?: string | number };
    num?: string | number;
    selected?: boolean;
    active?: boolean;
};

function isImageSource(value: unknown): value is string {
    return typeof value === 'string' && /^(https?:|file:|content:|data:)/i.test(value);
}

function itemHref(item: MenuHorizontalItem): string {
    const path = String(item?.url || item?.link || '').trim();
    if (!path || path === 'javascript:void(0)') return '';
    if (/^https?:/.test(path) || path.startsWith('/')) return path;
    return `/${path}`;
}

function resolveAddonText(item: MenuHorizontalItem): string {
    const raw = item?.addon;
    if (raw != null && typeof raw === 'object') {
        const text = raw.text != null ? String(raw.text).trim() : '';
        if (text && text !== '0') return text;
    } else if (raw != null) {
        const text = String(raw).trim();
        if (text && text !== '0') return text;
    }
    if (item?.num != null) {
        const text = String(item.num).trim();
        if (text && text !== '0') return text;
    }
    return '';
}

function PillIcon({ icon, isActive }: Readonly<{ icon?: string; isActive: boolean }>) {
    if (!icon) return null;
    if (isImageSource(icon)) {
        return <Image src={icon} alt="" className="size-4 rounded-full shrink-0" view="cover" sizes="16px" />;
    }
    if (isEmoji(icon)) {
        return <Text className="text-sm leading-4">{icon}</Text>;
    }
    return (
        <Icon
            icon={findIconFromRemote(icon) || icon}
            size={16}
            className={isActive ? 'text-accent-foreground shrink-0' : 'text-secondary-foreground web:group-hover:text-foreground shrink-0'}
        />
    );
}

/**
 * Horizontal scrollable pill bar for menus configured with `"view": "horizontal"` (e.g. Discussions categories on
 * phones and tablets, directly above the discussions list).
 */
export default function MenuHorizontal({
    items,
    currentUrl = '',
    itemMarks,
}: Readonly<{
    items: MenuHorizontalItem[];
    currentUrl?: string;
    /** The edit mode's marks of an item (inplace-marks), for its overlay. */
    itemMarks?: (item: MenuHorizontalItem) => Record<string, string | undefined>;
}>) {
    const pathname = usePathname();
    const searchParams = useLocalSearchParams();
    const effectiveCurrentUrl = buildMenuCurrentUrl(currentUrl, pathname, searchParams);

    return (
        <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            // 4px breathing room (p-1 -m-1) so 2px focus-visible outline + 2px offset never clips on any edge.
            className="scrollbar-hide p-1 -m-1"
            contentContainerClassName="items-center"
        >
            <Row className="items-center gap-2">
                {items.map((item, index) => {
                    const title = decodeTextNode(item?.title || item?.name || '');
                    const href = itemHref(item);
                    const isActive = Boolean(item?.selected || item?.active) || isMenuItemActive(href, effectiveCurrentUrl);
                    const addonText = resolveAddonText(item);

                    // On web the title and count are already distinct text nodes in the link.
                    const linkName = Platform.OS === 'web' && title && addonText
                        ? undefined
                        : [title, addonText].filter(Boolean).join(' ') || undefined;

                    const pill = (
                        <Row
                            className={`h-9 items-center gap-1.5 rounded-full border px-3 shrink-0 web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${
                                isActive
                                    ? 'neo-menu-current bg-accent-200/60 dark:bg-accent-900/60 text-accent-foreground border-primary/35'
                                    : 'bg-muted/60 border-border/60 web:group-hover:bg-muted group-active:bg-neutral-950/[0.14] dark:group-active:bg-neutral-50/[0.18]'
                            }`}
                        >
                            <PillIcon icon={item?.icon} isActive={isActive} />
                            {title ? (
                                <Text
                                    numberOfLines={1}
                                    className={`text-sm font-medium whitespace-nowrap web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${
                                        isActive
                                            ? 'text-accent-foreground'
                                            : 'text-secondary-foreground web:group-hover:text-foreground group-active:text-foreground'
                                    }`}
                                >
                                    {title}
                                </Text>
                            ) : null}
                            {addonText ? (
                                <View
                                    className={`rounded-full px-2 py-0.5 ms-0.5 web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${
                                        isActive
                                            ? ACTIVE_COUNT_BACKGROUND
                                            : 'bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22]'
                                    }`}
                                >
                                    <Text
                                        className={`text-xs font-medium leading-none tabular-nums web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${
                                            isActive
                                                ? 'text-accent-foreground'
                                                : 'text-foreground'
                                        }`}
                                    >
                                        {addonText}
                                    </Text>
                                </View>
                            ) : null}
                        </Row>
                    );

                    return (
                        <View key={String(item?.id ?? item?.name ?? index)} className="shrink-0" {...itemMarks?.(item)}>
                            {href ? (
                                <Link
                                    href={href}
                                    mode="plain"
                                    alt={linkName}
                                    className="group block rounded-full web:focus-visible:outline-2 web:focus-visible:outline-offset-2 web:focus-visible:outline-primary"
                                    target={item.target === 'blank' ? '_blank' : item.target}
                                    asExternal={item.target === '_blank' || item.target === 'blank'}
                                    {...cueAttributes('select')}
                                >
                                    {pill}
                                </Link>
                            ) : (
                                pill
                            )}
                        </View>
                    );
                })}
            </Row>
        </ScrollView>
    );
}
