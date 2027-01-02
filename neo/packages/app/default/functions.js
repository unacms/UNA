import { Platform } from 'react-native'
import { fetcher } from 'app/lib/fetcher'
import { updateRouteDataForConnection, appSetting } from 'app/lib/util'
import { normalizeTiers, responsiveClasses } from 'app/lib/responsive-classes'
import { withoutHiddenOn } from 'app/lib/hidden-on'
import { FLUSH_LIST_MODULES } from 'app/components/units/flush-list'
import { isUnifiedCardListEndpoint, resolveLayoutForList } from 'app/lib/list-layout'
import { getUnitActionNames, getUnitViewAction, isProfileUnitModule, isUnitLinkAction, pickUnitActions } from 'app/lib/unit-actions'
import { components } from 'app/components/registry';
import { settingsLayout } from 'app/settings/layout'
import i18n from 'i18next'

export function ProfileDisplayName(title) {
    return title;
}

export function CaptionForFileInput(props) {
    return 'Drag & Drop or browse files...';
}

export function ParseHtmlClasses(className, tag) {
    return className;
}

export function getFriendsCounter(currentUser) {
    return currentUser?.counters?.bx_persons_friend_requests
}

export function getModalPostTitle(authorData, t) {
    
    return !!authorData?.content?.[0]?.data?.author_data?.display_name ? `${authorData?.content?.[0]?.data?.author_data?.display_name}'s ${t('item_' + authorData?.module)}` : ' '
}

export function layoutForList(endpoint, unitMode = '') {
    return resolveLayoutForList(endpoint, unitMode);
}

/**
 * Card chrome for a browse list, from its block's App config in UNA, e.g.
 * {"designbox": {"bg": ["tablet", "desktop"]}}: the theme's block background,
 * radius (`rounded` tiers) and space around the card, on the tiers listed.
 * Studio's "Background hidden on" (`bgHiddenOn`) takes screen sizes off.
 * Web only: a native list scrolls under the overlaid page header and pads for
 * it inside, so a card on its content would reach up under the header.
 */
function listCardClasses(designbox, bgHiddenOn) {
    if (Platform.OS !== 'web') return '';
    const bg = withoutHiddenOn(normalizeTiers(designbox?.bg), bgHiddenOn, false);
    if (!bg) return '';
    // `false` is square everywhere; responsiveClasses would read it as unset.
    const rounded = responsiveClasses('rounded', designbox?.rounded === false ? [] : designbox?.rounded);
    if (bg === true) return [appSetting('theme', 'blocks', 'u-block-bg'), rounded, 'my-4'].join(' ');
    return [responsiveClasses('bg', bg), rounded, responsiveClasses('card-my', bg)].join(' ');
}

export function paddingForList(endpoint) {
    const card = listCardClasses(endpoint?.designbox, endpoint?.bg_hidden_on);

    // Timeline uses no padding (full width items)
    if (!endpoint || endpoint?.request_url?.includes('bx_timeline') || endpoint?.params?.request_url?.includes('bx_timeline'))
        return card;
    // Notification rows: on phones edge-to-edge card rows, each 1px below the
    // one above (the first below the header band). From sm they inset themselves 8px on the sides and sit 2px apart:
    // 6px more at the top and bottom puts the first and last rows 8px from the
    // list's edges too (below the subtabs, and inside the card where it shows).
    if (endpoint?.unit == "notifications")
        return ['sm:py-1.5', card].join(' ').trim();
    // Unified single-column card lists (e.g. Discussions): rows have no per-card p-2 gutter,
    // so the list takes the column's 16px inset from sm up (matching TabSceneColumns sm:px-4 sm:pt-4).
    if (isUnifiedCardListEndpoint(endpoint))
        return ['sm:m-4', card].join(' ').trim();
    // Profile and context lists run flush rows on mobile: edge-to-edge card rows, each 1px
    // below the one above, like the Notifications and Messages rows. The
    // sm+ grid spaces its cards (`padding_content`: container queries from
    // list-sm, 40rem, so never on a phone).
    if (FLUSH_LIST_MODULES.has(endpoint?.module))
        return [settingsLayout.layout.padding_content, card].join(' ').trim();

    // Default padding for grid-based content lists
    return [settingsLayout.layout.padding_content, card].join(' ').trim();
}


export function getSkeletonByEndPoint(currentRoute) {
    return null;
}

export function updateRouteDataForConnections(
    currentRoute,
    layoutData,
    routes,
    index,
    setRoutes
) {
    updateRouteDataForConnection(
        'system/browse_subscriptions',
        ['remove'],
        'sys_profiles_subscriptions',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
    updateRouteDataForConnection(
        'system/browse_friends',
        ['remove'],
        'sys_profiles_friends',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
    updateRouteDataForConnection(
        'system/browse_friend_requested',
        ['remove'],
        'sys_profiles_friends',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
    updateRouteDataForConnection(
        'system/browse_friend_requests',
        ['add'],
        'sys_profiles_friends',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
    updateRouteDataForConnection(
        'system/browse_recommendations_subscriptions',
        ['add', 'ignore'],
        'sys_subscriptions',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
    updateRouteDataForConnection(
        'system/browse_recommendations_friends',
        ['add', 'ignore'],
        'sys_friends',
        currentRoute,
        layoutData,
        routes,
        index,
        setRoutes
    )
}

export function checkActionsOnConnectionsChanged(oData) {
    return {update_user:true, reload_page:true};
}

/** Friends' own button: opens the conversation with that friend. */
function unitMessageItem(data, handleClick, t) {
    return {
        title: t("Message"),
        icon: "MessageCircleMore",
        onPress: async (event) => {
            event.preventDefault();
            const request_url = `/api.php?r=bx_messenger/get_convo_url/Services&params[]=${JSON.stringify({ recipient: data.author_data.id })}`;
            const sResponse = await fetcher(request_url);
            handleClick(event, sResponse.data);
        },
    };
}

/** A card's dismiss button (a suggestion's Ignore): a small round icon button. */
function unitDismissItem(item) {
    return {
        ...item,

        data: {
            ...item.data,
            title: '',
            params: {
                ...item.data.params,
                button_full_width: false,
                button_rounded: true,
                only_icon: true,
                button_style: 'glass',
                button_border_shape: 'circle',
                button_size: 'small',
            },
        },
    };
}

/**
 * A card's buttons. The list's own or UNA's (lib/unit-actions.ts); with none, the card opens its page.
 * `options.isOwn`: the card is the viewer's current profile, which has no action to offer: it opens the profile, and
 * a "You" slot keeps it as tall as the cards with two buttons.
 */
export function getUnitMenuItems(unitType, data, handleClick, t, moduleName, options = {}) {
    if (!data?.meta) {
        return { primaryMenuItem: null, secondaryMenuItem: null, deleteMenuItem: null };
    }

    const MenuItem = components['menu-item']['unit']
    const guestCard = Platform.OS === 'web' && !!data.guest_card;

    const ownButton = isProfileUnitModule(moduleName) && unitType === 'person_friends'
        ? unitMessageItem(data, handleClick, t)
        : null;
    const actions = pickUnitActions(data.meta.items, getUnitActionNames(unitType, moduleName), ownButton);

    const withNavigation = (item) => isUnitLinkAction(item)
        ? { ...item, onPress: (event) => handleClick(event, item.link) }
        : item;
    let primary = withNavigation(actions.primary);
    let secondary = withNavigation(actions.secondary);
    if (!primary && data.guest_card?.show_view !== false) {
        const view = getUnitViewAction(moduleName);
        primary = {
            title: i18n.t(view.title),
            icon: view.icon || undefined,
            onPress: (event) => handleClick(event, data.url),
        };
        if (options?.isOwn && !secondary) {
            secondary = { note: true, title: i18n.t('You') };
        }
    }

    return {
        primaryMenuItem: primary ? <MenuItem guestCard={guestCard} menuItem={primary} isPrimary={true}/> : null,
        secondaryMenuItem: secondary ? <MenuItem guestCard={guestCard} menuItem={secondary} isPrimary={false}/> : null,
        deleteMenuItem: actions.dismiss ? <MenuItem guestCard={guestCard} menuItem={unitDismissItem(actions.dismiss)} isPrimary={false}/> : null,
    };
}

