import { useLayoutSettings } from 'app/context/layout-settings';
import { blockElementType } from 'app/lib/block-element'
import { View } from 'app/design/view'
import { Text } from 'app/design/typography'
import Html from 'app/ui/atoms/html'
import { stripTags, appSetting, isUrl, cn } from 'app/lib/util';
import { useState } from 'react';
import { Platform } from 'react-native';
import { Block as PageBlock, BlockContent, BlockName, BlockActions, BlockHeader, BlockTitle, BlockDescription, BlockHeaderIcon, BlockTitleIcon, BlockNameStacked, BlockTitleStacked, BlockFooter } from 'app/ui/molecules/page/page-block'
import AuthBlockPart from 'app/ui/molecules/auth/auth-block-part'
import BlockNotice from 'app/ui/molecules/page/block-notice'
import { blockAuthPart } from 'app/lib/util/page-data'
import { useTranslation } from 'react-i18next'
import { Modal, NeoButton, NeoButtonLink } from 'app/design/controls'
import { Icon } from 'app/ui/atoms/icon'
import { components } from 'app/components/registry'
import { usePathname, useLocalSearchParams } from 'app/lib/hooks/router'
import { resolveBlockMenuPressed } from 'app/lib/block-menu'
import { normalizeTiers, responsiveClasses } from 'app/lib/responsive-classes'
import { withoutHiddenOn } from 'app/lib/hidden-on'
import { blockActionSize, blockSize, blockSizeKey } from 'app/lib/block-size'
import { usePageChrome } from 'app/ui/molecules/page/page-chrome'
import { useInplacePage } from 'app/context/inplace-edit'

/**
 * Default corners from the page's `inset` (PageChromeProvider): rounded where its padding keeps
 * the block off the screen edge, square where the block meets it. Unknown (`null`) leaves the
 * theme's `u-block-rounded-default`.
 */
function roundedFromInset(inset) {
    if (inset == null) return undefined
    return inset === false ? [] : inset
}

/**
 * A block's icon as UNA sends it: an icon name, inline SVG, or an Emoji, which comes wrapped as
 * `<i class="sys-icon sys-icon-emoji">…</i>` and is drawn as text (Icon has no glyph for it).
 */
function BlockIconGlyph({ icon, size }) {
    if (typeof icon === 'string' && icon.includes('sys-icon-emoji')) {
        const emoji = stripTags(icon).trim()
        return emoji ? <Text style={{ fontSize: size, lineHeight: Math.round(size * 1.2) }}>{emoji}</Text> : null
    }
    return <Icon icon={icon} size={size} />
}

function BlockHeaderMenu({ menu, pathname, searchParams, controlSize }) {
    const MenuItemBlockmenu = components['menu-item']['blockmenu']
    const items = menu?.items

    if (!items?.length || !MenuItemBlockmenu) return null

    const pressedFlags = resolveBlockMenuPressed(items, pathname, searchParams)

    return (
        <View className="flex-row items-center gap-2">
            {items.map((item, index) => {
                const href = item.link || item.url || ''
                const onPress = typeof item.onPress === 'function' ? item.onPress : undefined
                const pressed = pressedFlags[index]

                return (
                    <MenuItemBlockmenu
                        key={item.id || item.name}
                        controlSize={controlSize}
                        title={item.title}
                        icon={item.icon}
                        href={onPress ? undefined : href}
                        pressed={pressed}
                        disabled={item.disabled}
                        onPress={onPress}
                    />
                )
            })}
        </View>
    )
}

// `clip` is opt-in: tile/card shadows paint outside the content box, so blocks
// never hide overflow by default. Inner scrollers own their own overflow.
//
// `listShell`: draw the block's shell (title, background, padding) around a list the caller renders,
// a search's results (ListBody).
//
// `overlayHeader`: for content that scrolls edge to edge under its own chrome (the AI
// agent chat). The block drops its padding and clips to its own corners, and the
// header is not laid out above the content: `children` is called as
// `children({ header, surface })` with the usual header — icon, title, description,
// actions — unpadded (null where the design box hides the title), for the content to
// float over
// itself, and the colour it sits on — 'card' where the block has its background,
// 'background' (the page) where it has none — for fades over the content to start
// from. Its gutters are then the content's to keep, inside the scroller.
/**
 * A list's own block draws no shell (the list is the content), unless the list asks for it
 * (`listShell`: a search's results, see listBlockShell).
 */
function isBareList(config, block, listShell) {
    if (listShell) return false
    const contentType = blockElementType({ content_type: config?.content_type, type: block?.content?.[0]?.type })
    return contentType == 'browse' || contentType == 'browse_list'
}

/**
 * A page block, on the screen sizes Studio shows it on: its "Hidden on" (`hidden_on`: phone, tablet,
 * desktop, mobile-app) hides it with classes on the web and drops it in the apps on mobile-app.
 */
export function BlockWrapper(props) {
    const visible = withoutHiddenOn(true, props.block?.hidden_on, Platform.OS !== 'web')
    if (visible === false) return null
    if (visible === true) return <BlockWrapperContent {...props} />
    return (
        <View className={`w-full ${responsiveClasses('title', visible)}`}>
            <BlockWrapperContent {...props} />
        </View>
    )
}

function BlockWrapperContent({ config, block, wrapperClassses, showTitle, showBg, fullWidth, contentOnly, list, showPadding, extraProps, fill, clip = false, overlayHeader = false, standaloneActions, listShell = false, visibleOnEnter = false, children }) {
    const { t } = useTranslation()
    const [showHelp, setShowHelp] = useState(false)
    const pathname = usePathname()
    const searchParams = useLocalSearchParams()
    const { inset, fullRow, designbox: pageDesignbox, titleBlockId } = usePageChrome()
    const { densityPref } = useLayoutSettings()
    // The operator's edit mode marks the block and its title for its overlay (inplace-overlay.web.tsx), as UNA's site.
    const inplacePage = useInplacePage()
    const inplaceBlockId = inplacePage && block?.id ? String(block.id) : ''

    const blockMenu = block?.menu?.items?.length ? block.menu : null

    const renderChildren = (header = null, surface = 'background') => (typeof children === 'function' ? children({ header, surface }) : children)

    if (block?.designbox_id == null)
        return renderChildren();

    const designboxId = Number(block.designbox_id);
    const aNoTitle = [0, 10, 13, 3];
    const aNoBg = [0, 10, 14, 4];
    const aNoPad = [0, 4, 1, 5, 3];
    let bIsShowTitle = true;
    if (aNoTitle.indexOf(designboxId) != -1) {
        bIsShowTitle = false;
    }

    let bIsShowBg = true;
    if (aNoBg.indexOf(designboxId) != -1) {
        bIsShowBg = false;
    }

    let bIsShowPadding = true;
    if (aNoPad.indexOf(designboxId) != -1) {
        bIsShowPadding = false;
    }

    // The block's App config (Studio: "Config (for App in JSON format)") can set
    // the design box per breakpoint, e.g. {"designbox": {"bg": ["tablet", "desktop"]}}.
    // Each key (bg, padding, title, rounded) lists the tiers where that part shows;
    // a missing key takes the page config's `designbox`, then designbox_id. Props from
    // code still win below.
    const blockDesignbox = config?.designbox || {};
    const designbox = { ...pageDesignbox, ...blockDesignbox };
    if (designbox.bg != null) bIsShowBg = normalizeTiers(designbox.bg);
    if (designbox.padding != null) bIsShowPadding = normalizeTiers(designbox.padding);
    if (designbox.title != null) bIsShowTitle = normalizeTiers(designbox.title);
    const roundedSetting = blockDesignbox.rounded ?? config?.rounded ?? pageDesignbox?.rounded;
    // `false` is square everywhere; responsiveClasses would read it as unset.
    const rounded = roundedSetting === false ? [] : roundedSetting ?? roundedFromInset(inset);

    // Studio's "Title / Background / Padding hidden on" (the block's `*_hidden_on`) take those screen sizes
    // out, on the site and here.
    const isApp = Platform.OS !== 'web';
    bIsShowBg = withoutHiddenOn(bIsShowBg, block.bg_hidden_on, isApp);
    bIsShowPadding = withoutHiddenOn(bIsShowPadding, block.padding_hidden_on, isApp);

    if (typeof showBg !== 'undefined') {
        bIsShowBg = showBg;
    }
    if (typeof showTitle !== 'undefined') {
        bIsShowTitle = showTitle;
    }

    if (typeof showPadding !== 'undefined') {
        bIsShowPadding = showPadding;
    }
    if (overlayHeader) bIsShowPadding = false;

    const cssClasses = extraProps?.cssClasses || "";
    // Streamlined logic: avoid unnecessary fragment, ensure BlockContent is not wrapping elements twice

    if (isBareList(config, block, listShell))
        contentOnly = true;

    if (contentOnly) {
        return (<View className={wrapperClassses}>
            {renderChildren()}
        </View>)
    }
    const pureHelp = stripTags(block.help);
    if (pureHelp) {
        bIsShowTitle = true;
    }

    if (blockMenu && standaloneActions === undefined) {
        bIsShowTitle = true;
    }
    // The page's title right above says the same: not twice on desktop. A header with more than the title stays,
    // and so does the title the operator is editing.
    const repeatsPageTitle = titleBlockId != null && String(block.id) === titleBlockId && !inplacePage
        && !pureHelp && !blockMenu && !config?.header_more_url && !block.description && !block.icon && !block.header_icon;
    if (repeatsPageTitle) {
        bIsShowTitle = withoutHiddenOn(bIsShowTitle, ['desktop'], isApp);
    }
    // Last: Studio's "Title hidden on" wins over the help and menu that bring the title back.
    bIsShowTitle = withoutHiddenOn(bIsShowTitle, block.title_hidden_on, isApp);

    const isHelpLink = isUrl(pureHelp)
    const isHelp = !!block.help
    const hasHeaderActions = !!(config?.header_more_url || blockMenu)
    const fillClass = fill ? 'flex h-full min-h-0 flex-1 flex-col' : ''
    // Title on some tiers only: hidden where it's off.
    const titleTiersClass = Array.isArray(bIsShowTitle) ? responsiveClasses('title', bIsShowTitle) : ''

    // The header icon (UNA's block "Header icon") is a 44px tile before the title and the description;
    // the title icon (the block's "Title icon") is small and bare, on the title's line.
    const blockTheme = appSetting('theme', 'blocks')
    const compact = densityPref === 'compact' ? blockTheme.compact : undefined
    const actionSize = blockActionSize(block.title_size)
    const titleProps = { titleSize: block.title_size, compactTheme: compact }
    const glyphSize = compact?.glyphSize?.[blockSize(block.title_size) || 'regular']
    const title = stripTags(block.title)
    const titleIcon = block.icon ? (
        <BlockTitleIcon {...titleProps}>
            <BlockIconGlyph icon={block.icon} size={glyphSize ?? blockTheme['u-block-title-icon-size']} />
        </BlockTitleIcon>
    ) : null
    const stacked = !!block.description
    const Name = stacked ? BlockNameStacked : BlockName
    const Title = stacked ? BlockTitleStacked : BlockTitle
    const headerName = (
        <>
            {!!block.header_icon && (
                <BlockHeaderIcon {...titleProps}>
                    <BlockIconGlyph icon={block.header_icon} size={glyphSize ?? blockTheme[blockSizeKey('u-block-header-icon-size', block.title_size)] ?? blockTheme['u-block-header-icon-size']} />
                </BlockHeaderIcon>
            )}
            {/* Beside a header icon a title without a description is centred on the tile. */}
            <Name compactTheme={compact} className={block.header_icon && !stacked ? 'justify-center' : undefined}>
                <View className={cn('flex-row items-center', compact?.titleGap ?? 'gap-2')}>
                    {titleIcon}
                    {inplaceBlockId ? (
                        <View className="min-w-0 shrink" data-inplace-text={JSON.stringify({ t: 'block', i: inplaceBlockId })}>
                            <Title {...titleProps}>{title}</Title>
                        </View>
                    ) : (
                        <Title {...titleProps}>{title}</Title>
                    )}
                </View>
                {stacked && <BlockDescription compactTheme={compact}>{block.description}</BlockDescription>}
            </Name>
        </>
    )
    // A virtualized list owns its scroll surface. Reuse the block heading in its
    // list header, keeping the action slot independent of the caption visibility.
    if (standaloneActions !== undefined) {
        if (!bIsShowTitle && !standaloneActions) return null
        return (
            <BlockHeader className={cn('flex-wrap justify-end gap-2 py-3 px-4 sm:px-0', !standaloneActions && titleTiersClass)}>
                {bIsShowTitle && (
                    <View className={cn('flex-row flex-auto items-center min-w-0', titleTiersClass)}>
                        {headerName}
                    </View>
                )}
                {standaloneActions}
            </BlockHeader>
        )
    }
    const headerActions = (
        <>
            {hasHeaderActions && (<BlockActions>
                {blockMenu ? (
                    <BlockHeaderMenu controlSize={actionSize} menu={blockMenu} pathname={pathname} searchParams={searchParams} />
                ) : null}
                {config?.header_more_url ? (
                    <NeoButtonLink
                        href={config?.header_more_url}
                        label={t(config?.header_more_text || 'See all')}
                        style="link"
                        borderShape="capsule"
                        controlSize={actionSize}
                        classNames={{ root: appSetting('theme', 'blocks')['u-block-more-link'] }}
                    />
                ) : null}
            </BlockActions>)}
            {(isHelp && isHelpLink) && <NeoButtonLink href={pureHelp} target="_blank" style="borderless" image="LifeBuoy" label={t('Help')} />}
            {(isHelp && !isHelpLink) && <NeoButton style="borderless" image="LifeBuoy" label={t('Help')} onPress={() => setShowHelp(true)} />}
        </>
    )

    // Plain text, like any block header: the content's fade is its chrome. (A pill is
    // for interactive elements.) The content positions and pads it.
    const overlayHeaderNode = overlayHeader && bIsShowTitle ? (
        <BlockHeader className={titleTiersClass || undefined} pointerEvents="box-none">
            {headerName}
            {headerActions}
        </BlockHeader>
    ) : null

    const authPart = blockAuthPart(block)
    const footerHtml = typeof authPart?.footer === 'string' ? authPart.footer.trim() : ''

    return (
        <View className={`${wrapperClassses || 'w-full'} ${fillClass}`} data-inplace-block={inplaceBlockId || undefined}>
            {(isHelp && !isHelpLink) && <Modal title={t('Help')} onVisible={!!showHelp} onClose={() => { setShowHelp(false) }} transparent={false}>
                <Html data={pureHelp} />
            </Modal>}
            <View className={`@container/block w-full ${fillClass}`}>
                <PageBlock
                    key={block.id}
                    isBg={bIsShowBg}
                    isPad={bIsShowPadding}
                    padSize={block.padding_size}
                    visibleOnEnter={visibleOnEnter}
                    rounded={rounded}
                    className={[
                        "w-full mx-auto",
                        fill ? "flex h-full min-h-0 flex-1 flex-col" : "",
                        // Content runs to the block's edges: keep it inside the rounded corners.
                        overlayHeader ? "overflow-hidden" : "",
                        (!fullWidth && !fullRow && !cssClasses.includes("max-w-") ? appSetting('layout', 'max_width_block') : ""),
                        cssClasses,
                    ].filter(Boolean).join(" ")}

                >
                    {bIsShowTitle && !overlayHeader && (
                        <BlockHeader
                            isPad={bIsShowPadding}
                            padSize={block.padding_size}
                            className={[
                                fill ? 'shrink-0' : '',
                                fill && !bIsShowPadding ? 'px-4 pt-4' : '',
                                titleTiersClass,
                            ].filter(Boolean).join(' ') || undefined}
                        >
                            {headerName}
                            {headerActions}
                        </BlockHeader>
                    )}
                    <BlockContent
                        isPad={bIsShowPadding}
                        padSize={block.padding_size}
                        className={
                            fill
                                ? `flex min-h-0 flex-1 flex-col ${clip ? 'overflow-hidden' : ''}`
                                : undefined
                        }
                    >
                        {/* Background on some tiers only counts as a card: it is where it shows most. */}
                        {renderChildren(overlayHeaderNode, bIsShowBg ? 'card' : 'background')}
                        {/* A sign-in or join block: the other sign-in methods and the link to the other form, under the form. */}
                        {authPart?.auth ? <AuthBlockPart auth={authPart.auth} /> : null}
                    </BlockContent>
                    {/* The block's footer: UNA's notice under the content (the terms a form's visitor agrees to). */}
                    {footerHtml ? (
                        <BlockFooter isPad={bIsShowPadding} padSize={block.padding_size} className="border-t border-button items-center justify-center">
                            <BlockNotice html={footerHtml} />
                        </BlockFooter>
                    ) : null}
                </PageBlock>
            </View>
        </View>
    );
}
