import { View, Row, ScrollView } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Icon } from 'app/ui/atoms/icon';
import Image from 'app/ui/atoms/image';
import Link from 'app/ui/atoms/link';
import { cueAttributes } from 'app/lib/sound';
import { decodeTextNode, findIconFromRemote, isEmoji } from 'app/lib/util';
import { normalizeConductorLink } from 'app/lib/conductor-route-match';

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
        if (text) return text;
    } else if (raw != null && String(raw).trim() !== '') {
        return String(raw).trim();
    }
    if (item?.num != null && String(item.num).trim() !== '') {
        return String(item.num).trim();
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
            className={isActive ? 'text-primary-foreground shrink-0' : 'text-secondary-foreground shrink-0'}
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
}: Readonly<{
    items: MenuHorizontalItem[];
    currentUrl?: string;
}>) {
    const currentComparable = normalizeConductorLink(currentUrl);

    return (
        <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            className="w-full scrollbar-hide"
            contentContainerClassName="items-center"
        >
            <Row className="items-center gap-2 py-0.5">
                {items.map((item, index) => {
                    const title = decodeTextNode(item?.title || item?.name || '');
                    const href = itemHref(item);
                    const itemComparable = normalizeConductorLink(href);
                    const isActive = Boolean(itemComparable && currentComparable && itemComparable === currentComparable);
                    const addonText = resolveAddonText(item);

                    const pill = (
                        <Row
                            className={`items-center gap-1.5 rounded-full border px-3 py-1.5 shrink-0 ${
                                isActive
                                    ? 'bg-primary border-primary'
                                    : 'bg-muted/60 border-border/60 web:group-hover:bg-muted'
                            }`}
                        >
                            <PillIcon icon={item?.icon} isActive={isActive} />
                            {title ? (
                                <Text
                                    numberOfLines={1}
                                    className={`text-sm font-medium whitespace-nowrap ${
                                        isActive ? 'text-primary-foreground' : 'text-foreground'
                                    }`}
                                >
                                    {title}
                                </Text>
                            ) : null}
                            {addonText ? (
                                <View
                                    className={`rounded-full px-1.5 py-0.5 ${
                                        isActive ? 'bg-primary-foreground/20' : 'bg-background/70'
                                    }`}
                                >
                                    <Text
                                        className={`text-xs font-medium leading-none ${
                                            isActive ? 'text-primary-foreground' : 'text-muted-foreground'
                                        }`}
                                    >
                                        {addonText}
                                    </Text>
                                </View>
                            ) : null}
                        </Row>
                    );

                    return (
                        <View key={String(item?.id ?? item?.name ?? index)} className="shrink-0">
                            {href ? (
                                <Link
                                    href={href}
                                    mode="plain"
                                    alt={title || undefined}
                                    className="group block rounded-full"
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
