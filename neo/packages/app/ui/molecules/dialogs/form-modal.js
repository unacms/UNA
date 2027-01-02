import { Modal } from 'app/design/controls'
import { getPageData, getLayoutName, BlockDataByType, decodeTextNode } from 'app/lib/util';
import { resolveContentPageModalTitle } from 'app/lib/form-modal-title';
import { BlockByDataInt as BlockByData } from 'app/components/block';
import { View } from 'app/design/view';
import { Text } from 'app/design/typography';
import {
    getFormModalErrorMessage,
    hasRenderableModalBlocks,
    hasTimelineFeedForm,
    resolveFormModalPage,
} from 'app/lib/form-modal-helpers';
import { Keyboard } from 'react-native'
import { components } from 'app/components/registry';
import { Platform } from 'react-native'
import { useEffect, useCallback, useRef } from 'react'
import { Loading } from 'app/customization/loading'
import { getModalPostTitle } from 'app/customization/functions'
import { appSetting } from 'app/lib/util';
import { useModalHost, useCloseModal, useOpenModalByUrl } from 'app/context/jotai/modal';
import emitter, { EVENTS } from 'app/context/emitter';
import { useRecordPageView } from 'app/lib/hooks/use-record-page-view';
import { confirmDiscardUnsavedFormChanges } from 'app/lib/form/form-helpers';
import { useTranslation } from 'react-i18next'
import { useRouter } from 'app/lib/hooks/router';
import { safeSitePath } from 'app/lib/util/url-check';

const isWeb = Platform.OS === 'web';

// feed.modal_hash: feed post modal keeps the feed URL and stores the post in #fi=,
// so a reload renders the feed and reopens the modal (off: address bar shows the post URL)
const FEED_MODAL_HASH = '#fi=';

export const isFeedModalHash = () => isWeb && !!appSetting('feed', 'modal_hash');

// feed.item_direct_modal: a post has one URL; a direct load draws the ?bg= page under the popup (see Layouts).
const ITEM_BG_PARAM = 'bg';
export const getItemDirectModal = () => (isWeb && appSetting('feed', 'item_direct_modal')) || false;

export const isItemUrl = (url, options) => ('/' + String(url || '').replace(/^\/+/, '')).startsWith('/' + options.uri + '/');

// Post URL for the address bar, plus ?bg=<page under the popup> unless that page is the feed.
const getItemHistoryUrl = (url, options) => {
    // Already on a post URL (direct load, or this history entry was pushed before): keep its page, not the post.
    // ?bg= comes from the address bar: only a path on this site is carried on.
    const bg = isItemUrl(window.location.pathname, options)
        ? (safeSitePath(new URLSearchParams(window.location.search).get(ITEM_BG_PARAM)) || '').replace(/^\/+/, '')
        : (window.location.pathname + window.location.search).replace(/^\/+/, '');
    const [path, hash] = ('/' + url.replace(/^\/+/, '')).split('#');
    const hashPart = hash ? '#' + hash : '';
    // The feed is the default page under the popup: no ?bg=; show_bg off: never.
    if (!options.show_bg || !bg || '/' + bg === options.feed_url || '/' + bg.split('?')[0] === options.feed_url)
        return path + hashPart;
    return path + (path.includes('?') ? '&' : '?') + ITEM_BG_PARAM + '=' + encodeURIComponent(bg) + hashPart;
};

// Direct load: the post URL without ?bg=, and the page to draw under the popup (the feed by default).
export const parseItemDirectUrl = (options) => {
    const params = new URLSearchParams(window.location.search);
    // The page to close to comes from the address bar: a path on this site, else the feed (`/\evil.com` is another
    // site). Never a post page: it would open its own popup under this one, and so on.
    const sitePath = safeSitePath(params.get(ITEM_BG_PARAM));
    const bg = sitePath && !isItemUrl(sitePath, options) ? sitePath : null;
    params.delete(ITEM_BG_PARAM);
    const query = params.toString();
    return {
        itemUrl: window.location.pathname.replace(/^\/+/, '') + (query ? '?' + query : ''),
        bgUrl: bg || options.feed_url || '/',
    };
};

export const getFeedModalHistoryUrl = (url) =>
    window.location.pathname + window.location.search + FEED_MODAL_HASH + encodeURIComponent(url);

const getFeedModalUrlFromHash = () => {
    const hash = window.location.hash;
    if (!hash.startsWith(FEED_MODAL_HASH))
        return '';
    try {
        return decodeURIComponent(hash.slice(FEED_MODAL_HASH.length));
    } catch {
        return '';
    }
};

/** Web: what happens to the address bar around the modal's open state. */
function useModalOpenTracking({ isOpen, previousUrlRef, pushedUrlRef, navigatingRef }) {
    // A page that fails to load closes the modal without `handleClose`: take the page's address
    // back out of the address bar, or the feed would stay under a post's URL.
    useEffect(() => {
        if (!isWeb || isOpen || !pushedUrlRef.current)
            return;
        const current = window.location.pathname + window.location.search + window.location.hash;
        if (!navigatingRef.current && previousUrlRef.current && current === pushedUrlRef.current)
            window.history.replaceState(null, '', previousUrlRef.current);
        pushedUrlRef.current = null;
    }, [isOpen]);

    useEffect(() => {
        if (!isWeb || !isOpen)
            return;
        navigatingRef.current = false;
        const subscription = emitter.addListener(EVENTS.link, (data) => {
            const href = typeof data?.href === 'string' ? data.href : '';
            if (href && !/^(#|mailto:|tel:)/i.test(href))
                navigatingRef.current = true;
        });
        return () => subscription.remove();
    }, [isOpen]);
}

/**
 * Web: the modal's page in the address bar while it is open (pushed once per open, replaced when
 * the url changes while open), and the browser's Back closes it (after the unsaved-changes check).
 */
function useModalUrlHistory({ pageData, url, historyUrl, setPageData, previousUrlRef, pushedUrlRef }) {
    useEffect(() => {
        if (!pageData) {
            previousUrlRef.current = null;
            return;
        }
        if (!isWeb || !url)
            return;

        const itemDirectModal = getItemDirectModal();
        const itemHistoryUrl = itemDirectModal && isItemUrl(url, itemDirectModal) ? getItemHistoryUrl(url, itemDirectModal) : '';
        const normalizedUrl = historyUrl || itemHistoryUrl || '/' + url.replace(/^\/+/, '');
        // Once per open: the url may change while open (the feed adds #cmt), the page under the popup doesn't.
        const isUpdate = !!previousUrlRef.current;
        if (!isUpdate)
            previousUrlRef.current = window.location.pathname + window.location.search;

        // Reopened after reload: the history entry is already there; url updated while open: replace our entry.
        if (window.location.pathname + window.location.search + window.location.hash !== normalizedUrl) {
            if (isUpdate)
                window.history.replaceState({ modal: true }, '', normalizedUrl);
            else
                window.history.pushState({ modal: true }, '', normalizedUrl);
        }
        pushedUrlRef.current = normalizedUrl;

        const handlePopState = async () => {
            const proceed = await confirmDiscardUnsavedFormChanges();
            if (!proceed) {
                window.history.pushState({ modal: true }, '', normalizedUrl);
                return;
            }
            setPageData(false);
        };

        window.addEventListener('popstate', handlePopState);

        return () => {
            window.removeEventListener('popstate', handlePopState);
        };
    }, [!!pageData, url, historyUrl]);
}

/** A post (`content_page`) in the modal: its page layout, or a note when it is gone or closed. */
function ContentPageModal({ pageData, url, handleClose, t }) {
    // The post was deleted or hidden after the feed loaded: its page comes with no blocks.
    const pageStatus = Number(pageData?.page_status);
    if (pageStatus === 404 || pageStatus === 403) {
        return (
            <Modal onClose={handleClose} onVisible={true} padding="" outerClickClose={isWeb} usePadding={true}>
                <View className="items-center justify-center py-12 px-4">
                    <Text className="text-base text-muted-foreground text-center">
                        {pageStatus === 404 ? t('This post is no longer available') : t("You can't view this post")}
                    </Text>
                </View>
            </Modal>
        );
    }

    const authorData = BlockDataByType(pageData, 'entity_author');
    const Component = components['layout']['post'];
    const layout = getLayoutName(pageData, 'item');
    const { layoutBlocks } = layout;

    const layoutBlocks1 = pageData == 'loading' ? layoutBlocks : (layoutBlocks || appSetting('layouts', pageData?.uri)?.blocks);

    const modalTitle = resolveContentPageModalTitle(
        getModalPostTitle(authorData, t),
        pageData,
        decodeTextNode
    );

    return (
        <Modal
            onClose={handleClose}
            onVisible={!!pageData}
            title={modalTitle}
            // Named while the title is still empty (loading), and by the page's title.
            accessibilityLabel={pageData?.title || (modalTitle.trim() || undefined)}
            padding=""
            outerClickClose={isWeb}
            usePadding={true}
            // The page layout measures the room it gets and gives it to its list.
            fillHeight
        >
            <Component url={url} isModal={true} layoutName={'post'} data={pageData} blocks={layoutBlocks1} />
        </Modal>
    );
}

/** What a form modal shows above its body: loading, the feed's composer (no header), its title. */
function getFormModalState(pageData, t) {
    const isLoading = pageData === 'loading';
    const hasBlocks = !isLoading && hasRenderableModalBlocks(pageData);
    const isTimelineComposer = !isLoading && hasTimelineFeedForm(pageData);
    const isShowHeader = !isTimelineComposer;
    let modalTitle = null;
    if (isShowHeader)
        modalTitle = pageData.title || (!isLoading && !hasBlocks ? t('We ran into a problem') : null);
    return { isLoading, hasBlocks, isTimelineComposer, isShowHeader, modalTitle };
}

/** A form modal's body: a spinner while loading, an error when the page has no blocks, else its blocks. */
function renderFormModalBody({ pageData, setPageData, t }) {
    if (pageData === 'loading') {
        return (
            <View className="flex-1 items-center justify-center">
                <Loading />
            </View>
        );
    }
    if (!hasRenderableModalBlocks(pageData)) {
        return (
            <View className="p-4 items-center justify-center">
                <Text className="text-center text-base text-muted-foreground">
                    {getFormModalErrorMessage(pageData) || t('Something didn’t go as planned. Please try again or reload the page.')}
                </Text>
            </View>
        );
    }
    return Object.keys(pageData?.elements || {}).map(key =>
        Object.keys(pageData.elements[key] || {}).map(key2 => (
            <BlockByData
                key={`${key}-${key2}`}
                onFormEmpty={() => { setPageData(false) }}
                block={pageData.elements[key][key2]}
                exProps={{
                    onClose: () => { setPageData(false); },
                    resetOnSubmit: true,
                    formOnly: true,
                    classes: 'p-3 sm:p-4'
                }}
            />
        ))
    );
}

export default function FormModal({ pageData, setPageData, modalView, url, historyUrl, closeUrl }) {
    const { t } = useTranslation()
    const router = useRouter();
    const previousUrlRef = useRef(null);
    // The address the modal put in the address bar, until it is taken back.
    const pushedUrlRef = useRef(null);
    // A link pressed inside the modal closes it while the router navigates.
    const navigatingRef = useRef(false);

    const handleModalClose = useCallback(() => {
        Keyboard.dismiss()
    }, [])

    const handleClose = useCallback(() => {
        if (isWeb && closeUrl && !navigatingRef.current) {
            // A post opened by a direct link: there is no page under the popup to go back to.
            pushedUrlRef.current = null;
            setPageData(false);
            router.replace(closeUrl);
            return;
        }
        // Restoring the URL under a navigation in progress makes Next keep the
        // restored page and drop the navigation, so only restore it otherwise.
        if (isWeb && previousUrlRef.current && !navigatingRef.current) {
            window.history.replaceState(null, '', previousUrlRef.current);
        }
        pushedUrlRef.current = null;
        setPageData(false);
    }, [setPageData, closeUrl, router]);

    const isOpen = !!pageData;
    // A post opened in the modal counts a view, as its page does.
    useRecordPageView(pageData && pageData !== 'loading' ? pageData.views : null);
    useModalOpenTracking({ isOpen, previousUrlRef, pushedUrlRef, navigatingRef });

    const handleRequestClose = useCallback(() => {
        handleModalClose();
        handleClose();
    }, [handleModalClose, handleClose]);

    useModalUrlHistory({ pageData, url, historyUrl, setPageData, previousUrlRef, pushedUrlRef });

    if (!pageData)
        return null;

    if (modalView == 'content_page')
        return <ContentPageModal pageData={pageData} url={url} handleClose={handleClose} t={t} />;

    const { isLoading, isTimelineComposer, isShowHeader, modalTitle } = getFormModalState(pageData, t);
    // Form fields must sit directly inside the aware-scroll modal (no nested ScrollView),
    // otherwise the keyboard shifts layout incorrectly and won't scroll to the input.
    const Container = View;

    const modalWidth = 'max-w-3xl';
    /*Object.keys(pageData?.elements || {}).forEach(key => {
        Object.keys(pageData.elements[key] || {}).forEach(key2 => {
            const value = pageData.elements[key][key2]?.content[0];

            if (value?.type === 'form' && value?.name === 'feed') {
                modalWidth = 'max-w-3xl';
            }
        });
    });*/

    return (
        <Modal
            maxWidth={modalWidth}
            scrollable={isTimelineComposer ? false : true}
            title={modalTitle}
            // The feed's composer draws its own header and its page's title ("Profile Feed") says nothing about it.
            accessibilityLabel={isTimelineComposer ? t('Create post') : (modalTitle || pageData.title || undefined)}
            onVisible={!!pageData}
            {...(isShowHeader && { onClose: () => { setPageData(false); handleModalClose() } })}
            //padding={isShowHeader ? " p-0 " : " p-0 "}
            transparent={true}
            onRequestClose={handleRequestClose}
            onClose={handleClose}

        >
            <View className='flex-auto'>{/*p-3*/}
                <Container key={isLoading ? 'loading' : `${pageData.module || ''}-${pageData.ts || ''}`} className={`flex-1 ${isShowHeader ? '' : 'overflow-visible'}`}>{/*px-3 sm:px-0*/}
                    {renderFormModalBody({ pageData, setPageData, t })}
                </Container>
            </View>
        </Modal>
    )
}


export const FormModalHost = () => {
    const modal = useModalHost();
    const closeModal = useCloseModal();
    const openModalByUrl = useOpenModalByUrl();

    useEffect(() => {
        if (!isFeedModalHash())
            return;
        const url = getFeedModalUrlFromHash();
        if (url)
            openModalByUrl(url, getFeedModalHistoryUrl(url));
    }, [openModalByUrl]);

    useEffect(() => {
        const subscription = emitter.addListener(EVENTS.link, async () => {
            const proceed = await confirmDiscardUnsavedFormChanges();
            if (!proceed) return;
            closeModal();
        });
        return () => subscription.remove();
    }, [closeModal]);

    let modalContent = null;
    if (modal.visible && modal.mode === 'content') {
        modalContent = (
            <Modal
                onVisible={true}
                onClose={closeModal}
                title={modal.title}
                scrollable={true}
                transparent={true}
                outerClickClose={isWeb}
            >
                <View>{modal.content}</View>
            </Modal>
        );
    } else {
        modalContent = (
            <FormModal
                modalView="content_page"
                pageData={modal.visible ? modal.pageData : false}
                setPageData={(v) => { if (!v) closeModal(); }}
                url={modal.url}
                historyUrl={modal.historyUrl}
                closeUrl={modal.closeUrl}
            />
        );
    }

    return modalContent;
}

export const handleFormModal = async (oItem, event, setPageData, params, options = {}) => {
    const rawLink = typeof oItem?.link === 'string' ? oItem.link.replace(/^\/*/, '') : '';
    const requestUrl = rawLink + (params ? `&params[]=&params[]=${JSON.stringify({ params })}` : '');
    try {
        const sResponse = await getFormModal(oItem, params);
        const data = sResponse?.data && typeof sResponse.data === 'object' ? sResponse.data : {};
        const hasError = Boolean(data?.error || Number(data?.code) >= 400 || Number(data?.page_status) >= 400);
        if (!hasRenderableModalBlocks(data) && !hasError && typeof options?.onEmptyNavigate === 'function' && oItem?.link) {
            setPageData(false);
            options.onEmptyNavigate(oItem.link);
            return;
        }
        setPageData({
            ...data,
            title: data?.title || oItem?.title,
            ts: Date.now(),
            url: sResponse?.resolvedUrl || requestUrl,
        });
    } catch {
        setPageData({
            error: true,
            title: oItem?.title,
            ts: Date.now(),
            url: requestUrl,
        });
    }
}

export const getFormModal = async (oItem, params) => {
    const rawLink = typeof oItem?.link === 'string' ? oItem.link.replace(/^\/*/, '') : '';
    const url = rawLink + (params ? `&params[]=&params[]=${JSON.stringify({ params })}` : '');
    const { response, resolvedUrl } = await resolveFormModalPage(url, (targetUrl) => getPageData(targetUrl, true));
    if (response && typeof response === 'object') {
        return { ...response, resolvedUrl };
    }
    return { data: {}, resolvedUrl };
}