import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view'
import Image from 'app/ui/atoms/image'
import Link from 'app/ui/atoms/link'
import { getRandomColor, appSetting, cn, decodeText } from 'app/lib/util';
import { memo } from 'react';
import { useCurrentUserStore } from 'app/context/user';
import { components } from 'app/components/registry';
import { useTranslation } from 'react-i18next';
/**
 * displayType: 
 *    1. unit, 
 *    2. unit_wo_image (unit without image = username + meta info), 
 *    4. unit_wo_info (unit without info = image only)
 *    
 * displaySize: xs, sm, base, lg, xl, 2xl,3xl
 * 
 * showLinks: true, false
 * show Unit with or without a link to profile.
 * 
 * showInfo: true, false
 * show Unit with or without a meta info.
 * 
 */

export function DisplayNameLink({ 
    title, 
    url, 
    href, 
    fontSize, 
    actions, 
    inheritColor, 
    inheritTextSize, 
    textClassName,
    link_variant,
    link_className,
    link_emulate,
    link_haptics,
    link_href,
}) {
    const ProfileLink = components['molecule']['profile_link']
    const result = ProfileLink({ title, url, href, fontSize, actions, options: { inheritColor, inheritTextSize, textClassName } })
    const link_content = Array.isArray(result) ? result[0] : result;
    const add_content = Array.isArray(result) ? result[1] : null;

    const linkCtr = link_href? <Link variant={link_variant} className={link_className} emulate={link_emulate} haptics={link_haptics} href={link_href}>{link_content}</Link> : link_content;
    const addCtr = add_content ? add_content : null;

    return addCtr ? (
        <Row className="shrink min-w-0 flex-wrap items-center gap-1">
            <View className="shrink min-w-0">{linkCtr}</View>
            <View className="shrink-0">{addCtr}</View>
        </Row>
    ) : linkCtr;
}

function DisplayNameText({ title, fontSize }) {
    return (
        <Text numberOfLines={1} className={`${fontSize} flex-1 whitespace-nowrap text-ellipsis overflow-hidden tracking-tight text-card-foreground web:hover:text-foreground`}>
            {title}
        </Text>
    )
}

//--- with custom or default info section
function DisplayInfo(oProps) {
    return <></>
}

const ONLINE_DOT_SIZES = {
    '3xs': 'w-2 h-2',
    '2xs': 'w-2.5 h-2.5',
    xs: 'w-2.5 h-2.5',
    sm: 'w-3 h-3',
    md: 'w-3 h-3',
    base: 'w-3 h-3',
    lg: 'w-3.5 h-3.5',
    xl: 'w-3.5 h-3.5',
    '2xl': 'w-4 h-4',
    '3xl': 'w-4 h-4',
    '4xl': 'w-4 h-4',
};

function UnitWoInfo({ oProps: oPropsIn, sSize, sDisplaySize, sSizeFontLetter, iSizeWidth, bShowLinks, emulate, hoverCardWrapper }) {
    // The viewer's own item loaded before a new photo (just posted): it takes `currentUser.avatar`.
    const ownAvatar = useCurrentUserStore((state) => {
        const user = state.currentUser || undefined;
        return !oPropsIn.url_avatar && oPropsIn.id > 0 && user?.id == oPropsIn.id ? user.avatar : null;
    })
    const oProps = ownAvatar ? { ...oPropsIn, url_avatar: ownAvatar } : oPropsIn
    let name = oProps.display_name ? decodeText(oProps.display_name).substr(0, 1) : ''
    const isLinked = !!(oProps.url && bShowLinks && !hoverCardWrapper)
    const showOnlineDot = Boolean(oProps.showOnline && Number(oProps.online))
    const onlineDotSize = ONLINE_DOT_SIZES[sDisplaySize] || 'w-3 h-3'
    const onlineDotClass = oProps.onlineDotClassName || 'bottom-0 end-0'
    const mobileLetter = !oProps.url_avatar && oProps.initialMobileSize
        ? appSetting('theme', 'profile_sizes', oProps.initialMobileSize)?.letter_font
        : undefined
    const letterClass = oProps.color ? 'text-white uppercase' : 'text-card uppercase'
    const avatarCircle =
        <View className={cn(`${sSize} relative overflow-hidden bg-muted rounded-full`, oProps.avatarClassName, !isLinked && !showOnlineDot && oProps.className)}>
            {/* UNA's colour for the profile (`color`), white letter, as the site draws it; older UNAs send none. */}
            {!oProps.url_avatar && <View
                className={'h-full items-center justify-center' + (oProps.color ? '' : ' bg-' + (oProps.id? getRandomColor(oProps.id)+'-500': 'primary/50'))}
                style={oProps.color ? { backgroundColor: oProps.color } : undefined}
            >
                {mobileLetter && <Text className={`${mobileLetter} ${letterClass} avatar-letter-mobile hidden`}>{name}</Text>}
                <Text className={cn(sSizeFontLetter, letterClass, mobileLetter && 'avatar-letter-desktop')}>{name}</Text>
            </View>}
            {!!oProps.url_avatar && <Image
                sizes={oProps.avatarSizes ?? iSizeWidth + "px"}
                className={sSize}
                view="cover"
                width={iSizeWidth}
                src={oProps.url_avatar}
                alt={oProps.display_name}
                priority={!!oProps.priority}
            />
            }
            <View
                pointerEvents="none"
                className="absolute inset-0 rounded-full shadow-avatar dark:shadow-avatar-deep"
            />
        </View>
        ;
    const avatarContent = showOnlineDot ? (
        <View className={cn('relative shrink-0', !isLinked && oProps.className)}>
            {avatarCircle}
            <View
                pointerEvents="none"
                className={cn(
                    'absolute rounded-full bg-green border-2 border-card',
                    onlineDotSize,
                    onlineDotClass,
                )}
                accessibilityLabel="online"
            />
        </View>
    ) : avatarCircle;

    // Build the linked avatar
    const linkedAvatar = isLinked
        ? <Link emulate={emulate} href={oProps.url} className={oProps.className}>{avatarContent}</Link>
        : avatarContent;

    // Wrap with hover card if provided
    if (hoverCardWrapper) {
        return hoverCardWrapper(linkedAvatar);
    }
    return linkedAvatar;
}

function UnitWoImage({ oProps, bShowLinks, emulate, info, sSizeFont, actions, info2, hoverCardWrapper }) {
    // Wrapper function that either wraps with hover card or returns as-is
    const wrapWithHoverCard = (content) => {
        if (hoverCardWrapper) {
            return hoverCardWrapper(content);
        }
        return content;
    };

    const nameLink = bShowLinks ? (
        oProps.url != 'javascript:' && oProps.url != '/javascript:' ? (
            
                <DisplayNameLink
                    title={oProps.display_name}
                    url={oProps.url}
                    fontSize={sSizeFont}
                    href={oProps.href}
                    link_variant="default" 
                    link_className="flex flex-row items-center shrink min-w-0 min-h-6 overflow-hidden" 
                    link_emulate={emulate} 
                    link_haptics="Select" 
                    link_href={oProps.url}
                />
            ) : <DisplayNameLink
            title={oProps.display_name}
            url={oProps.url}
            fontSize={sSizeFont}
            href={oProps.href}
        />
    ) : (
        <DisplayNameText title={oProps.display_name} fontSize={sSizeFont} />
    );

    return (
        <Row className="my-auto flex-1 min-w-0 items-center">
            <View className="flex-1 min-w-0">
                <Row className="flex-1 min-w-0 items-center gap-1 min-h-6">
                    {wrapWithHoverCard(nameLink)}
                    {info2}
                </Row>
                {info}
            </View>
            {actions}
        </Row>
    );
}

function UnitText({ oProps, sSizeFont }) {
    return (
        <DisplayNameText title={oProps.display_name} fontSize={sSizeFont} />

    )
}

function UnitTextLink({ oProps, sSizeFont, emulate }) {
    return (
        <Link emulate={emulate} haptics="Select" href={oProps.url}>
            <DisplayNameText title={oProps.display_name} fontSize={sSizeFont} /></Link>

    )
}


function AtomProfile_(oProps) {
    const { t } = useTranslation();
    //--- display type
    const sDisplayType = oProps.displayType
        ? oProps.displayType
        : (oProps.display_type ? oProps.display_type : 'unit')

    //--- the profile image size
    const sDisplaySize = oProps.displaySize ? oProps.displaySize : 'base'

    // Get size from settings with fallback
    const sizeConfig = appSetting('theme', 'profile_sizes', sDisplaySize)

    // Map to internal variable names for backward compatibility
    let sSize = sizeConfig.container;
    const iSizeWidth = sizeConfig.width;
    const iSizeHeight = sizeConfig.height;
    const sSizeFont = sizeConfig.font;
    const sSizeFontLetter = sizeConfig.letter_font;
    const sizeTransition = oProps.animated
        ? (appSetting('theme', 'profile_sizes', 'size_transition') || '')
        : ''

    if (oProps.avatarSizes) sSize += ' responsive-avatar'
    sSize += ' rounded-full '
    if (sizeTransition) sSize += ` ${sizeTransition} `

    let emulate = oProps.emulate !== undefined ? oProps.emulate : (oProps.showLink ? false : true)

    //--- with clickable Username (or not)
    const bShowLinks = oProps.showLinks !== false;

    const sShowInfo = oProps.showInfo !== undefined && oProps.showInfo !== 'false'
        ? oProps.showInfo
        : <DisplayInfo {...oProps} />;

    const sShowInfo2 = oProps.showInfo2

    // Hover card wrapper function passed from parent
    const hoverCardWrapper = oProps.hoverCardWrapper;

    switch (sDisplayType) {
        case 'unit':
            return (
                <Row className="gap-3 items-center flex-1 min-w-0">
                    <View className="flex-none">
                        <UnitWoInfo oProps={oProps} sSize={sSize} sDisplaySize={sDisplaySize} sSizeFontLetter={sSizeFontLetter} emulate={emulate} iSizeWidth={iSizeWidth} bShowLinks={bShowLinks} hoverCardWrapper={hoverCardWrapper} />
                    </View>
                    <View className="flex-auto min-w-0">
                        <UnitWoImage oProps={oProps} sSizeFont={sSizeFont} bShowLinks={bShowLinks} emulate={emulate} info={sShowInfo} info2={sShowInfo2} actions={oProps.showActions} hoverCardWrapper={hoverCardWrapper} />
                    </View>
                </Row>
            )

        case 'unit_wo_info':
            return <UnitWoInfo oProps={oProps} sSize={sSize} sDisplaySize={sDisplaySize} sSizeFontLetter={sSizeFontLetter} emulate={emulate} iSizeWidth={iSizeWidth} bShowLinks={bShowLinks} hoverCardWrapper={hoverCardWrapper} />

        case 'unit_wo_image':
            return <UnitWoImage oProps={oProps} sSizeFont={sSizeFont} bShowLinks={bShowLinks} emulate={emulate} info={sShowInfo} info2={sShowInfo2} actions={oProps.showActions} hoverCardWrapper={hoverCardWrapper} />

        case 'unit_text':
            return <UnitText oProps={oProps} sSizeFont={sSizeFont} />

        case 'unit_text_link':
            return <UnitTextLink oProps={oProps} sSizeFont={sSizeFont} emulate={emulate} />


        case 'text':
            return (
                <View className="flex-col my-auto flex-auto">
                    {bShowLinks ? (
                        <DisplayNameLink
                            title={oProps.display_name}
                            url={oProps.url}
                            fontSize={sSizeFont}
                            href={oProps.href}
                            actions={oProps.showActions}
                        />
                    ) : (
                        <DisplayNameText title={oProps.display_name} fontSize={sSizeFont} />
                    )}
                </View>
            )

        default:
            return (
                <View className="relative flex-row">
                    <View className={sSize}>
                        <Text>{t('Undefined')}</Text>
                    </View>
                </View>
            )
    }

}

export default memo(AtomProfile_);