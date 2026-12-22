import { View, Row } from 'app/design/view'
import Image from 'app/ui/atoms/image'
import {
    appSetting,
    LAYOUT_BREAKPOINTS,
    isNativeTabsEnabled,
    FeedbackHaptics,
    isWeb,
} from 'app/lib/util'
import { useThemeValue } from 'app/design/theme'
import { useLayoutSettingsStore } from 'app/context/layout-settings'
import { getImageProps } from 'app/lib/image-helpers'
import Profile from 'app/ui/molecules/profile/profile'
import { NeoButton } from 'app/design/controls/neo-button/neo-button'
import { fetcher } from 'app/lib/fetcher'
import { useProfileImageUpload } from 'app/lib/image/use-profile-image-upload'
import { getCoverAspectClass } from 'app/lib/image/upload-settings'
import { useCurrentUser } from 'app/context/user'
import Loading from 'app/ui/atoms/loading'
import { Platform } from 'react-native'
import { getWindowSafeAreaInsets, useRouter } from 'app/lib/hooks/router'
import { navigateBackInTab } from 'app/lib/navigation/tab-history'
import { useCoverBackTabKey, useShowCoverBackButton } from 'app/components/elements/use-cover-back'
import { useIsPushedScreen } from 'app/context/tab-chrome'
import { useTranslation } from 'react-i18next'
import { playCue } from 'app/lib/sound'
import { hasInformerStripNow } from 'app/components/elements/informer'

// The page header's floating buttons: centred in its h-16 row (10px above a 44px button), inset by
// its ps-4 / pe-4 and spaced by its gap-3 (`layout.header.content_left` / `content_right`).
const COVER_CONTROL_TOP = 10

// The status bar's inset, unless the informer strip is above and takes it (components/layout.js).
function getNativeTabsTopInset() {
    return isNativeTabsEnabled() && !hasInformerStripNow() ? (getWindowSafeAreaInsets().top || 0) : 0
}

export function nativeTabsTopPadStyle() {
    const top = getNativeTabsTopInset()
    return top > 0 ? { paddingTop: top } : undefined
}

function BackButton() {
    const { t } = useTranslation()
    const router = useRouter()
    const { currentUser } = useCurrentUser()
    const currentTab = useCoverBackTabKey()
    const showBack = useShowCoverBackButton()
    const isPushedScreen = useIsPushedScreen()

    const handleBackPress = () => {
        FeedbackHaptics('Medium')
        if (Platform.OS === 'web') {
            playCue('navigate', { direction: 'back' })
            if (typeof window !== 'undefined' && window.history.length > 2) {
                window.history.back()
            } else if (router?.replace) {
                router.replace('/')
            }
            return
        }
        // A pushed page pops the tab's stack; a tab root shows its root page.
        if (isPushedScreen) {
            router.back()
            return
        }
        navigateBackInTab(router, currentTab, currentUser)
    }

    if (!showBack) {
        return null
    }

    return (
        <View className="self-center">
            <NeoButton
                image="ArrowLeft"
                style="glass"
                controlSize="regular"
                borderShape="circle"
                accessibilityLabel={t('Back')}
                sound={false}
                onPress={handleBackPress}
            />
        </View>
    )
}

export function CoverBackButton() {
    return <BackButton />
}

export function getCoverBackButton() {
    return <CoverBackButton />
}

/**
 * The template's own art on a profile without a cover picture, as the site shows it (UNA's `cover_default`, light
 * and dark). Web draws both and lets the colour scheme pick, so the server's HTML is right; native the one for its theme.
 */
function CoverDefaultArt({ art, priority }) {
    const dark = art.dark || art.light
    const themeSrc = useThemeValue(art.light, dark)
    const theme = useLayoutSettingsStore(state => state.layoutSettings?.theme)

    if (!isWeb)
        return <View className="absolute inset-0"><Image alt="" view="cover" src={themeSrc} contentFit="cover" nobg /></View>

    return (
        <View className="absolute inset-0" aria-hidden>
            {/* Keep both images lazy. Only the matching system variant should start before layout. */}
            {priority === 'high' && dark !== art.light && theme === 'auto' ? (
                <>
                    <link rel="preload" as="image" fetchPriority="high" media="(prefers-color-scheme: light)"
                        href={getImageProps({ src: art.light }).normalizedSrc} />
                    <link rel="preload" as="image" fetchPriority="high" media="(prefers-color-scheme: dark)"
                        href={getImageProps({ src: dark }).normalizedSrc} />
                </>
            ) : null}
            <Image alt="" view="cover" src={art.light} unoptimized
                className={dark === art.light ? "u-cover" : "u-cover dark:hidden"}
                priority={dark === art.light && priority === 'high' ? 'high' : undefined}
            />
            {dark !== art.light ? <Image alt="" view="cover" src={dark} unoptimized className="u-cover hidden dark:block" /> : null}
        </View>
    )
}

export function CoverImage({
    mode,
    profileData,
    coverData,
    coverPosition,
    allowEdit,
    allowSwitch,
    title,
    profileDisplaySize,
    avatarSizes,
    initialMobileSize,
    is_person,
    suppressCoverBackButton = false,
    priority = false,
    animated = false,
    defaultArt = null,
    onUploaded,
}) {
    const { imageUrl, isUploading, pick, modal } = useProfileImageUpload({
        kind: mode,
        profileId: profileData?.info?.id || profileData?.id || 0,
        moduleName: profileData?.module || '',
        storage: coverData?.storage || '',
        initialUrl: mode == 'cover' ? coverData?.src : profileData?.url_avatar,
        isProfile: true,
        onUploaded,
    })

    const handleSwitch = async (id) => {
        await fetcher(
            '/api.php?r=system/switch_profile/TemplServiceAccount&params[]=' +
            id,
        )
        location.reload()
    }

    if (mode == 'cover') {
        const isCover = !!imageUrl
        const overlayTop = COVER_CONTROL_TOP + getNativeTabsTopInset()
        return (
            <>
                <View
                    className={`bg-accent/50 lg:rounded-xl mx-auto gap-2 flex-1 overflow-hidden w-full
                    ${isCover ? getCoverAspectClass(profileData?.module, true) : 'pb-32'}`}
                >
                    {isCover ? (
                        <Image
                            alt={title}
                            view="cover"
                            sizes={LAYOUT_BREAKPOINTS.xl}
                            className="u-cover"
                            src={imageUrl}
                            contentPosition={coverPosition}
                            priority={priority}
                        />
                    ) : defaultArt?.light ? (
                        <CoverDefaultArt art={defaultArt} priority={priority} />
                    ) : null}
                    {imageUrl?.includes('data:') || isUploading ? (
                        <View className="absolute inset-0 h-full w-full opacity-60 bg-card justify-center items-center">
                            <Loading />
                        </View>
                    ) : null}
                    <Row
                        className="justify-end gap-3 lg:gap-2 absolute right-4 lg:right-3"
                        style={{ top: overlayTop }}
                    >
                        {allowSwitch ? (
                            <NeoButton
                                image="RefreshCw"
                                style="glass"
                                controlSize="regular"
                                borderShape="circle"
                                onPress={() => handleSwitch(allowSwitch)}
                            />
                        ) : null}
                        {allowEdit ? (
                            <NeoButton
                                image="Camera"
                                style="glass"
                                controlSize="regular"
                                borderShape="circle"
                                disabled={isUploading}
                                onPress={pick}
                            />
                        ) : null}
                    </Row>
                    <View
                        className="absolute lg:hidden left-4 z-50"
                        style={{ top: overlayTop }}
                    >
                        {!suppressCoverBackButton ? getCoverBackButton() : null}
                    </View>
                </View>
                {modal}
            </>
        )
    }

    if (mode == 'picture') {
        const isCompact =
            profileDisplaySize !== '2xl' &&
            profileDisplaySize !== '3xl' &&
            profileDisplaySize !== '4xl'
        // Expanded cover avatar: 16px (w-4 h-4) on the circular rim; collapsed (`base` / 44px):
        // 12px (w-3 h-3) at bottom-0 end-0. When `allowEdit` renders the camera button in the
        // bottom-end corner, place the online dot on the mirrored bottom-start rim to avoid overlap.
        const expandedOnlineDotClassName = allowEdit
            ? 'bottom-1.5 start-1.5 lg:bottom-4 lg:start-4'
            : 'bottom-1.5 end-1.5 lg:bottom-4 lg:end-4'
        const onlineDotClassName = isCompact
            ? 'bottom-0 end-0'
            : expandedOnlineDotClassName
        return (
            <>
                <View className="relative inline-flex">
                    <Profile
                        {...profileData}
                        url_avatar={imageUrl}
                        displayType="unit_wo_info"
                        displaySize={profileDisplaySize}
                        avatarSizes={avatarSizes}
                        initialMobileSize={initialMobileSize}
                        showOnline
                        onlineDotClassName={onlineDotClassName}
                        priority={priority}
                        animated={!!animated}
                    />
                    {isUploading ? (
                        <View className="absolute inset-0 rounded-full bg-card/80 items-center justify-center">
                            <Loading />
                        </View>
                    ) : null}
                    {allowEdit ? (
                        <View className="absolute bottom-0.5 lg:bottom-1 right-0.5 lg:right-1 rounded-full bg-card p-1">
                            <View className="lg:hidden">
                                <NeoButton
                                    image="Camera"
                                    style="glass"
                                    controlSize="mini"
                                    borderShape="circle"
                                    disabled={isUploading}
                                    onPress={pick}
                                />
                            </View>
                            <View className="hidden lg:flex">
                                <NeoButton
                                    image="Camera"
                                    style="glass"
                                    controlSize="small"
                                    borderShape="circle"
                                    disabled={isUploading}
                                    onPress={pick}
                                />
                            </View>
                        </View>
                    ) : null}
                </View>
                {modal}
            </>
        )
    }

    return null
}
