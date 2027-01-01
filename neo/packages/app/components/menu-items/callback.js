import { useRef, useState } from 'react';
import { Modal } from 'app/design/controls';
import { ScrollView } from 'app/design/view';
import { fetcher } from 'app/lib/fetcher';
import Submenu from './submenu';
import { isCartQuantityResponse } from 'app/lib/payment/cart-quantity';
import CartQuantityDialog from './cart-quantity-dialog';
import SubmenuShare from './submenu-share';
import Redirect from 'app/ui/atoms/redirect';
import { useBottomSheetData } from 'app/context/bottomsheet';
import { Platform } from 'react-native';
import RbList from 'app/ui/molecules/form-controls/radio-list';
import ChkList from 'app/ui/molecules/form-controls/checkbox-list';
import { appSetting, storageClear } from 'app/lib/util';
import Badge from 'app/ui/molecules/profile/badge';
import Msg from 'app/ui/molecules/dialogs/msg';
import Stripe from 'app/ui/molecules/integrations/stripe';
import emitter, { EVENTS } from 'app/context/emitter';
import MenuItemActionBase, {
    getMenuItemFlags,
    resolveMenuItemIcon,
    MenuItemSubmenuSwitch,
} from 'app/lib/menu-item-helpers';

const ICON_ALIASES = {
    'item-comment': 'MessageCircle',
    'item-share': 'Share2',
};

const SUBMENU_MAP = {
    'bx_timeline_menu_item_share': SubmenuShare,
};

// Show a new membership level or badges without a manual refresh: drop cached lists, refetch the current page
// and ask the lists on it (search results, browse blocks) to reload.
const refreshPage = () => {
    storageClear();
    emitter.emit(EVENTS.connections, { action: 'changed', reload: true });
    emitter.emit(EVENTS.page, { action: 'reload' });
};

// 'alert' modes reload the page, which brings the real title; if it never comes (a refused action),
// the pending title goes after this long, so the button can't stay disabled.
const PENDING_TITLE_RELEASE_MS = 10000;

const handleClick = async (event, oProps, setBottomSheetData, redirectdRef, buttonProps, setButtonProps, setShowMsg, setShowModal, setPendingTitle) => {

    const setMembership = async (val) => {
        oProps.data.value = val;
        const request_url = '/api.php?r=system/set_membership/TemplServiceProfiles&params[]=' + oProps.data.profile_id + '&params[]=' + val;
        await fetcher(request_url);
        setBottomSheetData(false);
        refreshPage();
    };

    const setBadges = async (val) => {
        oProps.data.value = val;
        // In the body, not the URL: UNA reads `params` from a POST only when the URL has none.
        const body = new FormData();
        [oProps.data.content_id, val, oProps.data.module].forEach((param) => body.append('params[]', String(param)));
        await fetcher(['/api.php?r=system/set_badges/TemplServices', null, body]);
        setBottomSheetData(false);
        refreshPage();
    };

    if (oProps.content_type == 'memberships') {
        if (Platform.OS == 'web') {
            const popperDiv = document.querySelector('div[data-radix-popper-content-wrapper]');
            if (popperDiv) {
                popperDiv.classList.add('radix-hide');
            }
        }
        setBottomSheetData({ title: 'Choose membership', showClose: true, snapPoints: ['70%', '70%'], content: <RbList values={oProps.data.values} setValue={setMembership} selectedValue={oProps.data.value} /> });
        return;
    }

    if (oProps.content_type == 'badges') {
        if (Platform.OS == 'web') {
            const popperDiv = document.querySelector('div[data-radix-popper-content-wrapper]');
            if (popperDiv) {
                popperDiv.classList.add('radix-hide');
            }
        }

        const badges = oProps.data.values.map((badge) => ({
            ...badge,
            icon: null,
            label: <Badge data={{ ...badge, text: badge.label }} />,
        }));
        setBottomSheetData({ title: 'Choose badges', showClose: true, snapPoints: ['70%', '70%'], content: <ChkList values={badges} setValue={setBadges} allowEmpty selectedValue={oProps.data.value} /> });
        return;
    }

    // The native bottom sheet shows a snapshot of the menu: the real title never reaches it after the
    // page reloads, and the pending one would stay. Close it, as connections do. 'redirect' and 'object'
    // keep it open: they still need this item mounted.
    if (Platform.OS !== 'web' && oProps.mode == 'dropdown-menu' && ['alert', 'alert,hide'].includes(oProps.data?.on_callback))
        setBottomSheetData(false);

    // `menu_items.callback_pending_titles`: the request may be slow, so show the expected state at once.
    const sPendingTitle = oProps.data?.title_pending || appSetting('menu_items', 'callback_pending_titles')?.[oProps.name];
    if (sPendingTitle)
        setPendingTitle(sPendingTitle);

    let request_url = '/api.php?r=' + buttonProps.request_url;
    let sResponse;
    try {
        sResponse = await fetcher(request_url);
        if (oProps.data?.cart_quantity && !isCartQuantityResponse(oProps.data.on_callback, sResponse?.data))
            throw new Error('Missing cart response');
    }
    catch (error) {
        setPendingTitle(false);
        throw error;
    }
    if (sPendingTitle) {
        if (['alert', 'alert,hide'].includes(oProps.data?.on_callback))
            setPendingTitle(sPendingTitle, PENDING_TITLE_RELEASE_MS);
        else
            setPendingTitle(false);
    }
    if (oProps.data.on_callback == 'hide') {
        setButtonProps({ ...buttonProps, visible: false });
        // Wiki delete-block: refresh the page shell so the block disappears.
        if (String(buttonProps.request_url || '').includes('wiki_action')) {
            emitter.emit(EVENTS.wiki, { action: 'reload' });
        }
    }

    if (oProps.data.on_callback == 'change')
        setButtonProps({ ...buttonProps, title: sResponse.data?.title, request_url: sResponse.data?.request_url });

    if (oProps.data.cart_quantity && sResponse.data?.[0]?.type === 'msg')
        return sResponse.data[0].data;

    if (oProps.data.on_callback == 'redirect') {
        if (sResponse.data?.[0]?.type == 'msg') {
            setShowMsg(sResponse.data?.[0]?.data);
        }
        else {
            redirectdRef.current.redirect(sResponse.data?.url ? sResponse.data?.url : sResponse.data);
        }
    }

    if (oProps.data.on_callback == 'alert') {
        if (oProps.data.on_callback_clear_cache)
            storageClear();
        emitter.emit(EVENTS.connections, { action: 'changed', reload: true });
    }
    if (oProps.data.on_callback == 'alert,hide') {
        setButtonProps({ ...buttonProps, visible: false });
        if (oProps.data.on_callback_clear_cache)
            storageClear();
        emitter.emit(EVENTS.connections, { action: 'changed', reload: true });
    }
    if (oProps.data.on_callback == 'object') {
        const paymentData = {
            ...oProps.data,
            ...(sResponse?.data && typeof sResponse.data === 'object' && !Array.isArray(sResponse.data) ? sResponse.data : {}),
        };
        if (paymentData.object_name == 'stripe_v3') {
            setShowModal(paymentData);
        }
    }
};

export default function MenuItemCallback(oProps) {
    const redirectdRef = useRef();
    const { setBottomSheetData } = useBottomSheetData();
    const [buttonProps, setButtonProps] = useState({ isVisible: true, title: oProps.title, request_url: oProps.data?.request_url });
    const [quantityOpen, setQuantityOpen] = useState(false);
    const [showMsg, setShowMsg] = useState(false);
    const [showModal, setShowModal] = useState(false);
    const { showVertical } = getMenuItemFlags(oProps);
    // The pending title is kept with the title it replaced: once the real title arrives (the page
    // reloaded after the action), it no longer shows.
    const [pending, setPending] = useState(null);
    const pendingTimerRef = useRef(null);
    const setPendingTitle = (text, releaseAfterMs) => {
        clearTimeout(pendingTimerRef.current);
        setPending(text ? { text, forTitle: oProps.title } : null);
        if (text && releaseAfterMs)
            pendingTimerRef.current = setTimeout(() => setPending(null), releaseAfterMs);
    };
    const pendingTitle = pending && pending.forTitle === oProps.title ? pending.text : false;

    if (!buttonProps.isVisible)
        return <></>;

    const msgBox = <Msg onVisible={showMsg} title={showMsg} handleOk={() => { setShowMsg(false); }} />;
    const closePayment = () => {
        setShowModal(false);
        setQuantityOpen(false);
    };
    const stripe = showModal ? (
        <ScrollView className="h-[400px]">
            <Stripe payment_type={showModal.payment_type} seller_id={showModal.seller_id} items={showModal.items} onClose={closePayment} />
        </ScrollView>
    ) : null;
    const stripeModal = stripe && !quantityOpen ? (
        <Modal onVisible onClose={closePayment} transparent={false}>{stripe}</Modal>
    ) : null;
    if (oProps.content_type === 'submenu') {
        return (
            <MenuItemSubmenuSwitch
                item={oProps}
                map={SUBMENU_MAP}
                Fallback={Submenu}
                extra={<>{msgBox}{stripeModal}</>}
                wrapperClassName={'menu-item flex-auto ' + (showVertical ? ' w-full' : ' flex-row items-center justify-center')}
            />
        );
    }

    const sButtonIcon = resolveMenuItemIcon(oProps, { aliases: ICON_ALIASES, preferAliases: true });

    const onPress = (event) => {
        if (pendingTitle) return undefined;
        if (oProps.data?.cart_quantity && (oProps.data.on_callback === 'redirect' || (oProps.data.on_callback === 'object' && oProps.data.object_name === 'stripe_v3'))) {
            setQuantityOpen(true);
            return;
        }
        return handleClick(event, oProps, setBottomSheetData, redirectdRef, buttonProps, setButtonProps, setShowMsg, setShowModal, setPendingTitle);
    };

    return (
        <MenuItemActionBase
            item={oProps}
            title={pendingTitle || buttonProps.title}
            icon={sButtonIcon}
            onPress={onPress}
            actionButtonProps={pendingTitle ? { disabled: true } : undefined}
            extra={
                <>
                    <Redirect ref={redirectdRef} />
                    {quantityOpen && oProps.data?.cart_quantity && (
                        <CartQuantityDialog
                            quantity={oProps.data.cart_quantity}
                            request={oProps.data.request_url}
                            onCancel={closePayment}
                            onConfirm={async (url) => {
                                const message = await handleClick(null, oProps, setBottomSheetData, redirectdRef,
                                    { ...buttonProps, request_url: url }, setButtonProps, setShowMsg, setShowModal, setPendingTitle);
                                if (message) return message;
                                if (oProps.data.on_callback === 'redirect') setQuantityOpen(false);
                            }}
                        >
                            {/* Keep the same native modal mounted when checkout replaces the picker. */}
                            {stripe}
                        </CartQuantityDialog>
                    )}
                    {msgBox}
                    {stripeModal}
                </>
            }
            innerClassName="flex-auto"
        />
    );
}
