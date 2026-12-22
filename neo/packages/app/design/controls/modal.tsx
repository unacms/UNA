import { createContext, useContext, useEffect, useCallback, useId, useRef, useState, type ComponentType, type ReactNode, type Ref } from 'react';
import { Modal as ModalDef, Platform } from 'react-native'
import { SafeAreaProvider, initialWindowMetrics } from 'react-native-safe-area-context';
import { View, ScrollView, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import { appSetting } from 'app/lib/util'
import { RemoveScroll } from 'react-remove-scroll';
import { useStableSafeAreaInsets } from 'app/lib/hooks/router'
import { useIsDesktop, useActualWindowHeight } from 'app/context/measure';
import { NeoButton } from 'app/design/controls/neo-button/neo-button';
import emitter, { EVENTS } from 'app/context/emitter';
import { confirmDiscardUnsavedFormChanges, pushDiscardConfirmAnchor } from 'app/lib/form/form-helpers';
import { ModalKbAwareScroll } from 'app/ui/atoms/kb-avoiding-view';
import { pushFormEnsureVisibleHandler, scrollContainerByDelta } from 'app/lib/form/form-ensure-visible';
import { useTranslation } from 'react-i18next';

function NativeModalSafePad({ autoHeight, sClassPosition, children }: { autoHeight: boolean; sClassPosition: string; children?: ReactNode }) {
    const insets = useStableSafeAreaInsets();
    return (
        <View
            style={{ paddingTop: insets.top, paddingBottom: insets.bottom }}
            className={`flex-row ${autoHeight ? ' items-center  ' : sClassPosition} justify-center   left-0 right-0 z-50 w-full overflow-x-hidden overflow-y-auto h-full h-modal`}
        >
            {children}
        </View>
    );
}

const isWeb = Platform.OS === 'web';
const isIosWeb = isWeb && typeof navigator !== 'undefined' && /iP(hone|od|ad)/.test(navigator.userAgent);
const isIPadWeb =
    isWeb &&
    typeof navigator !== 'undefined' &&
    (
        /iPad/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
    );
const modalSettings = appSetting('theme', 'modal');
// Space between a web dialog and the viewport's edges, in px: `p-4` inside the box that clips the dialog (so its
// shadow paints in that room instead of being cut off at the top and bottom). Change them together.
const DIALOG_INSET = 16;
// Topmost modal wins Escape. Menus that preventDefault on the same keydown run first.
const webModalEscapeStack: symbol[] = [];
// Web Enter (`onEnterKey`): left alone in a field, and on a focused control of the dialog (Cancel etc.).
const MODAL_EDITABLE_SELECTOR = 'input, textarea, select, [contenteditable="true"], [contenteditable=""]';
const MODAL_CONTROL_SELECTOR = 'button, a[href], [role="button"], [role="link"]';

function ModalHeader({ title, titleId, headerBorder, onClose, onBack, closeRef, onHeight }: { title?: ReactNode; titleId?: string; headerBorder: boolean; onClose?: () => void; onBack?: () => void; closeRef?: Ref<any>; onHeight?: (height: number) => void }) {
    const { t } = useTranslation();
    const align = !title && onClose ? 'end' : 'center';
    if (!title) return null;
    const type = typeof title;
    // A string title reads as a block's title (its size and 16px padding); Back and Close are the
    // small (36px) bordered circle buttons a block's header uses, 16px from the edges.
    return (
        <Row className={`items-center justify-${align} ${headerBorder ? modalSettings.header : modalSettings.header_plain}`} onLayout={onHeight ? (e: any) => onHeight(Math.round(e.nativeEvent.layout.height)) : undefined}>
            {(title && type === 'string') && (
                <View className='flex-1 px-11 justify-center items-center'>
                    <Text className={`${modalSettings.title} text-center`}
                        nativeID={titleId}
                        numberOfLines={1}
                        ellipsizeMode='tail'
                    >{title}</Text>
                </View>
            )}
            {(title && type !== 'string') && (title)}
            {(onBack && type === 'string') && (
                <View className='absolute left-4 top-0 bottom-0 justify-center items-center'>
                    <NeoButton style="bordered" controlSize="small" borderShape="circle" image="ChevronLeft" accessibilityLabel={t('Back')} onPress={onBack} />
                </View>
            )}
            {(onClose && type === 'string') && <ModalClose ref={closeRef} onClose={onClose} />}
        </Row>
    );
}

/** The modal's Close: the small (36px) bordered circle, 16px from the header's end, centred on its row. */
function ModalClose({ onClose, ref }: { onClose: () => void; ref?: Ref<any> }) {
    const { t } = useTranslation();
    return (
        <View ref={ref} className='absolute right-4 top-0 bottom-0 justify-center items-center'>
            <NeoButton style="bordered" role="close" controlSize="small" borderShape="circle" image="X" accessibilityLabel={t('Close')} onPress={onClose} />
        </View>
    );
}

/**
 * A modal's header bar with content of its own in place of a title (the search window's field): the same bar as a
 * titled modal's (16px padding, the line under it) and its Close in the same place.
 */
export function ModalHeaderBar({ children, onClose, headerBorder = true }: { children?: ReactNode; onClose?: () => void; headerBorder?: boolean }) {
    return (
        <Row className={`items-center ${headerBorder ? modalSettings.header : modalSettings.header_plain}`}>
            <Row className={`flex-1 min-w-0 items-center ${onClose ? 'pe-11' : ''}`}>{children}</Row>
            {onClose && <ModalClose onClose={onClose} />}
        </Row>
    );
}

/**
 * The room a modal gives its body: on a dialog that takes the height of its content (desktop), the most its body
 * can hold (the window less the dialog's inset, its header and the body's padding), so content that grows (the feed
 * composer's editor) grows the dialog up to there and then scrolls inside. `null` where the modal fills the screen
 * (phones) or its height is fixed: content fills what it has.
 */
const ModalRoomContext = createContext<number | null>(null);
export const useModalRoom = () => useContext(ModalRoomContext);

/** The vertical padding of a Tailwind padding class (`p-4`, `px-3 py-2`, `p-0`), in px. */
function paddingY(cls: string): number {
    const y = /(?:^|\s)py-(\d+(?:\.5)?)(?:\s|$)/.exec(cls) ?? /(?:^|\s)p-(\d+(?:\.5)?)(?:\s|$)/.exec(cls);
    return y ? Number(y[1]) * 4 * 2 : 0;
}

export type ModalProps = {
    /** Show the modal (legacy name). */
    onVisible?: boolean;
    onClose?: () => void;
    /** Android back / Escape; defaults to onClose. */
    onRequestClose?: () => void;
    /** Close on backdrop click (web). */
    outerClickClose?: boolean;
    /** String title renders the header with a close button; an element renders as-is. */
    title?: ReactNode;
    /**
     * The dialog's name for assistive tech when it has no string title (search, the composer): a string title
     * names it already.
     */
    accessibilityLabel?: string;
    /** With a string title: a back button before it (a step back inside the modal). */
    onBack?: () => void;
    headerBorder?: boolean;
    /** RN Modal animation; defaults to fade on desktop, slide elsewhere. */
    animation?: 'none' | 'slide' | 'fade';
    position?: 'top' | 'bottom' | 'center';
    /** Tailwind max-width class, for the dialog (a full-screen modal takes the whole width). */
    maxWidth?: string;
    /** Tailwind padding class for the body. */
    padding?: string;
    autoHeight?: boolean;
    /**
     * Web dialog: as tall as the viewport allows, whatever its content. For a body that sizes
     * itself from the room it gets (a list that scrolls inside); without it a dialog is as tall
     * as its content.
     */
    fillHeight?: boolean;
    scrollable?: boolean;
    /** Skip the "discard unsaved form changes?" confirm on close. */
    skipUnsavedGuard?: boolean;
    /** Web: Enter while this is the top modal (not in a field, not on a focused control) runs it, e.g. a confirm's OK. */
    onEnterKey?: () => void;
    children?: ReactNode;
};

export function Modal({
    animation,
    position = 'center',
    onClose,
    onRequestClose,
    outerClickClose = true,
    onVisible,
    title,
    accessibilityLabel,
    onBack,
    headerBorder = true,
    maxWidth = 'max-w-3xl',
    children,
    padding = 'p-4',
    autoHeight = false,
    fillHeight = false,
    scrollable = false,
    skipUnsavedGuard = false,
    onEnterKey,
}: ModalProps) {
    const onEnterKeyRef = useRef(onEnterKey);
    useEffect(() => {
        onEnterKeyRef.current = onEnterKey;
    }, [onEnterKey]);
    const isIos = Platform.OS === 'ios';
    const isDesktop = useIsDesktop();
    const { height: heightActual1, isKeyboardOpen } = useActualWindowHeight();

    const heightActual = isKeyboardOpen ? heightActual1 + 96 : heightActual1;
    const insets = useStableSafeAreaInsets();
    const fogRef = useRef<any>(null);
    const closeRef = useRef<any>(null);
    const scrollRef = useRef<any>(null);
    const scrollYRef = useRef(0);
    const panelRef = useRef<any>(null);
    // Web: whether the last pointerdown landed on the fog, outside the panel.
    const pressStartedOutsideRef = useRef(false);

    const handleScroll = useCallback((event: any) => {
        const y = event?.nativeEvent?.contentOffset?.y;
        if (typeof y === 'number') scrollYRef.current = y;
    }, []);

    useEffect(() => {
        if (!scrollable || !onVisible) return undefined;

        return pushFormEnsureVisibleHandler(({ windowY }: { windowY: number }) => {
            const scrollView = scrollRef.current;
            if (!scrollView) return;

            // Keep field near the top of the modal viewport (below header).
            const modalTop =
                typeof scrollView.getBoundingClientRect === 'function'
                    ? scrollView.getBoundingClientRect().top
                    : 0;
            const target = modalTop + 24 + (title ? 8 : 0);
            const delta = windowY - target;
            scrollContainerByDelta(scrollView, delta, scrollYRef.current);
            if (typeof scrollView.scrollTop === 'number') {
                scrollYRef.current = scrollView.scrollTop;
            } else {
                scrollYRef.current = Math.max(0, scrollYRef.current + delta);
            }
        });
    }, [scrollable, onVisible, title]);

    useEffect(() => {
        if (!isIosWeb || !window.visualViewport) return;
        const update = () => {
            if (!fogRef.current) return;
            // Only subscribed when visualViewport exists (checked above).
            const vv = window.visualViewport!;
            const offsetTop = vv?.offsetTop ?? 0;
            if (isIPadWeb) {
                fogRef.current.style.marginTop = `${offsetTop}px`;
                fogRef.current.style.height = `${vv.height}px`;
            } else {
                fogRef.current.style.marginTop = `${offsetTop}px`;
                fogRef.current.style.height = '';
            }
        };
        window.visualViewport!.addEventListener('resize', update);
        window.visualViewport!.addEventListener('scroll', update);
        return () => {
            window.visualViewport!.removeEventListener('resize', update);
            window.visualViewport!.removeEventListener('scroll', update);
            if (fogRef.current) {
                fogRef.current.style.marginTop = '';
                fogRef.current.style.height = '';
            }
        };
    }, []);

    const tryClose = useCallback(async () => {
        if (typeof onClose !== 'function') return;
        if (!skipUnsavedGuard) {
            const proceed = await confirmDiscardUnsavedFormChanges();
            if (!proceed) return;
        }
        onClose();
    }, [onClose, skipUnsavedGuard]);

    const tryRequestClose = useCallback(async () => {
        const handler = onRequestClose ?? onClose;
        if (typeof handler !== 'function') return;
        if (!skipUnsavedGuard) {
            const proceed = await confirmDiscardUnsavedFormChanges();
            if (!proceed) return;
        }
        handler();
    }, [onRequestClose, onClose, skipUnsavedGuard]);

    useEffect(() => {
        // A hidden modal (kept mounted, as Sheet does) must not react to links pressed on the page.
        const isShown = onVisible == null ? true : !!onVisible;
        if (!isShown) return undefined;
        const subscription = emitter.addListener(EVENTS.link, (data: { action?: string }) => {
            if (data.action == 'pressed') {
                tryClose();
            }
        })

        return () => {
            subscription.remove()
        }
    }, [tryClose, onVisible])

    // Cleanup guard to prevent removeChild errors
    /*useEffect(() => {
        return () => {
            // Cleanup function to prevent removeChild errors
            if (isWeb && typeof window !== 'undefined' && document.body) {
                const portals = document.querySelectorAll('[data-react-native-modal]');
                portals.forEach(portal => {
                    if (portal.parentNode) {
                        try {
                            portal.parentNode.removeChild(portal);
                        } catch (e) {
                            // Ignore removeChild errors - they're harmless
                        }
                    }
                });
            }
        };
    }, []);*/


    // A dialog over the page (desktop, or a small centred one) has its width, corners and outline; a
    // modal that fills the screen has none of them.
    const isDialog = isWeb ? (isDesktop && !isIPadWeb) || autoHeight : autoHeight;
    // On web a dialog never touches the viewport: the fog keeps DIALOG_INSET around it (`p-4`).
    const dialogInset = isWeb && isDialog ? DIALOG_INSET * 2 : 0;

    const offset = (title ? 56 : isIos ? insets?.bottom + insets?.top : 0);
    const styles = { maxHeight: heightActual - offset - dialogInset }
    // a web dialog sized by its content: what its body can hold before the dialog meets the window's inset
    const [headerHeight, setHeaderHeight] = useState(0);
    // The panel never grows past the room inside the fog (`max-h-full`), so its body shrinks to
    // fit whatever the header really takes; `offset` above is only the header's minimum.
    let dialogHeight: number | 'auto' = heightActual;
    if (isDialog) dialogHeight = fillHeight ? heightActual - dialogInset : 'auto';
    // web, a dialog as tall as its content: the most its body holds (a `top` dialog sits 48px lower: `sm:pt-16`)
    const bodyRoom = isWeb && dialogHeight === 'auto' && heightActual > 0
        ? Math.max(0, heightActual - dialogInset - (position === 'top' && !autoHeight ? 48 : 0) - headerHeight - paddingY(padding))
        : null;
    const dialogClass = isDialog ? maxWidth + ' max-h-full ' + modalSettings.dialog : '';
    const animationType = animation || (isDesktop ? 'fade' : 'slide');
    const isOuterClose = (typeof onClose === 'function' && outerClickClose !== false);
    const positionClasses = {
        'top': 'items-start py-8 px-4',
        'bottom': 'items-end py-8 px-4',
        'center': 'sm:items-center items-start ',
    };
    const sClassPosition = positionClasses[position] || positionClasses.center;
    // Web: a `top` dialog keeps its top edge where it is (only its bottom moves as its content grows or shrinks), the others centre.
    const webAlign = position === 'top' && !autoHeight ? 'justify-start sm:pt-16' : 'sm:justify-center';
    const Cnt: ComponentType<any> = scrollable ? (isWeb ? ScrollView : ModalKbAwareScroll) : View
    const modalBottomOffset = 24 + (insets?.bottom ?? 0)


    // A drag that starts inside the panel and ends on the fog (selecting text past
    // the edge) still fires a click on the fog. Close only when the press began
    // on the fog too.
    useEffect(() => {
        const isShown = onVisible == null ? true : !!onVisible;
        if (!isWeb || !isShown) return undefined;

        const onPointerDown = (event: PointerEvent) => {
            const target = event.target as Node | null;
            const fog = fogRef.current;
            const panel = panelRef.current;
            pressStartedOutsideRef.current = !!(target && fog?.contains(target) && !panel?.contains(target));
        };

        document.addEventListener('pointerdown', onPointerDown, true);
        return () => document.removeEventListener('pointerdown', onPointerDown, true);
    }, [onVisible]);

    const handleWebOuterPress = useCallback((event: any) => {
        // Enter/Space on the focused backdrop has no pointerdown to check. RNW passes
        // the raw keyup event for keys and a synthetic click event for pointers.
        const fromKeyboard = String((event?.nativeEvent ?? event)?.type || '').startsWith('key');
        if (isOuterClose && (fromKeyboard || pressStartedOutsideRef.current)) {
            tryClose();
        }
        event.stopPropagation();
    }, [isOuterClose, tryClose]);

    const handleContentPress = useCallback((event: any) => {
        event.stopPropagation();
    }, []);

    const handleRequestClose = useCallback(() => {
        tryRequestClose();
    }, [tryRequestClose]);

    useEffect(() => {
        const isShown = onVisible == null ? true : !!onVisible;
        if (!isWeb || !isShown) return undefined;

        const id = Symbol('modal');
        webModalEscapeStack.push(id);
        const isTop = () => webModalEscapeStack[webModalEscapeStack.length - 1] === id;

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key !== 'Escape' || event.defaultPrevented || !isTop()) return;
            // Let a menu/popover opened inside the modal consume Escape first.
            queueMicrotask(() => {
                if (event.defaultPrevented || !isTop()) return;
                tryRequestClose();
            });
        };

        const onMessage = (event: MessageEvent) => {
            const source = event.source;
            if (!source || source === window || !isTop()) return;
            const fromEditorFrame = Array.from(document.querySelectorAll('iframe')).some(
                (iframe) => iframe.contentWindow === source
            );
            if (!fromEditorFrame) return;

            let data = event.data;
            if (typeof data === 'string') {
                try {
                    data = JSON.parse(data);
                } catch {
                    return;
                }
            }
            if (data?.type !== 'neo-modal-escape') return;
            tryRequestClose();
        };

        // Enter runs on keyup, armed by a keydown seen while open: the Enter that opened the dialog must
        // not confirm it, and the parent Form's window keyup must not fire. A held key does not repeat it.
        let enterArmed = false;
        const isInsideEditable = (target: any) =>
            !!fogRef.current?.contains(target) && !!target?.closest?.(MODAL_EDITABLE_SELECTOR);

        const onEnterKeyDown = (event: KeyboardEvent) => {
            if (event.key !== 'Enter' || !onEnterKeyRef.current || !isTop()) return;
            const target = event.target as any;
            if (isInsideEditable(target)) return;
            // A focused control in the dialog (Cancel etc.) keeps its own Enter.
            const control = fogRef.current?.contains(target) && target?.closest?.(MODAL_CONTROL_SELECTOR);
            if (control && !control.hasAttribute('data-modal-surface')) return;
            event.preventDefault();
            event.stopPropagation();
            if (!event.repeat) enterArmed = true;
        };

        const onEnterKeyUp = (event: KeyboardEvent) => {
            if (event.key !== 'Enter' || !onEnterKeyRef.current || !isTop()) return;
            if (isInsideEditable(event.target)) return;
            event.stopPropagation();
            if (!enterArmed) return;
            enterArmed = false;
            onEnterKeyRef.current();
        };

        window.addEventListener('keydown', onKeyDown);
        window.addEventListener('keydown', onEnterKeyDown, true);
        window.addEventListener('keyup', onEnterKeyUp, true);
        window.addEventListener('message', onMessage);
        return () => {
            const index = webModalEscapeStack.lastIndexOf(id);
            if (index !== -1) webModalEscapeStack.splice(index, 1);
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('keydown', onEnterKeyDown, true);
            window.removeEventListener('keyup', onEnterKeyUp, true);
            window.removeEventListener('message', onMessage);
        };
    }, [onVisible, tryRequestClose]);

    useEffect(() => {
        const isShown = onVisible == null ? true : !!onVisible;
        if (!isWeb || !isShown || skipUnsavedGuard) return undefined;
        return pushDiscardConfirmAnchor(() => closeRef.current);
    }, [onVisible, skipUnsavedGuard]);

    useEffect(() => {
        if (!isWeb || !scrollable || !onVisible) return;

        const normalizeWheelDelta = (deltaY: number, deltaMode = 0) => {
            if (deltaMode === 1) return deltaY * 16;
            if (deltaMode === 2) return deltaY * (window.innerHeight || 0);
            return deltaY;
        };

        const scrollModalBy = (deltaY: number, deltaMode = 0) => {
            const scrollEl = scrollRef.current;
            if (!scrollEl || scrollEl.scrollHeight <= scrollEl.clientHeight) return;
            scrollEl.scrollTop += normalizeWheelDelta(deltaY, deltaMode);
        };

        const isEditorIframeMessage = (event: MessageEvent) => {
            const source = event.source;
            if (!source || source === window) return false;
            return Array.from(document.querySelectorAll('iframe')).some(
                (iframe) => iframe.contentWindow === source
            );
        };

        const onWheel = (event: WheelEvent) => {
            const scrollEl = scrollRef.current;
            if (!scrollEl || scrollEl.scrollHeight <= scrollEl.clientHeight) return;

            const fog = fogRef.current;
            if (!fog || !fog.contains(event.target)) return;

            const target = event.target;

            // TenTap iframe forwards wheel via postMessage — skip to avoid double scroll.
            if (target instanceof HTMLIFrameElement && scrollEl.contains(target)) {
                return;
            }

            if (target instanceof Node && scrollEl.contains(target)) return;

            let el: Element | null = target instanceof Element ? target : null;
            while (el && el !== fog) {
                if (el !== scrollEl) {
                    const { overflowY } = window.getComputedStyle(el);
                    if (
                        (overflowY === 'auto' || overflowY === 'scroll') &&
                        el.scrollHeight > el.clientHeight
                    ) {
                        return;
                    }
                }
                el = el.parentElement;
            }

            event.preventDefault();
            scrollModalBy(event.deltaY, event.deltaMode);
        };

        const onMessage = (event: MessageEvent) => {
            if (!isEditorIframeMessage(event)) return;

            let data = event.data;
            if (typeof data === 'string') {
                try {
                    data = JSON.parse(data);
                } catch {
                    return;
                }
            }
            if (data?.type !== 'neo-modal-wheel') return;

            scrollModalBy(data.deltaY, data.deltaMode);
        };

        document.addEventListener('wheel', onWheel, { passive: false, capture: true });
        window.addEventListener('message', onMessage);
        return () => {
            document.removeEventListener('wheel', onWheel, { capture: true });
            window.removeEventListener('message', onMessage);
        };
    }, [scrollable, onVisible]);

    const titleId = useId();
    const hasStringTitle = typeof title === 'string' && title.trim() !== '';
    const dialogNameProps = hasStringTitle
        ? { 'aria-labelledby': titleId }
        : accessibilityLabel ? { 'aria-label': accessibilityLabel } : {};

    const content = <><ModalHeader
        title={title}
        titleId={titleId}
        headerBorder={headerBorder}
        onClose={tryClose}
        onBack={onBack}
        closeRef={closeRef}
        onHeight={setHeaderHeight}
    />
        <Cnt
            ref={scrollable ? scrollRef : undefined}
            onScroll={scrollable ? handleScroll : undefined}
            scrollEventThrottle={scrollable ? 16 : undefined}
            style={!isDesktop && isWeb ? {} : styles}
            className={`${padding} flex-auto `}
        >
            {/* A click inside stays inside (the fog closes on its own clicks). A plain element: a Pressable would
                make the whole content one button for assistive tech, with the fields inside it. */}
            <View
                onClick={handleContentPress}
                className="flex-auto web:cursor-default"
            >
                <ModalRoomContext.Provider value={bodyRoom}>{children}</ModalRoomContext.Provider>
            </View>
        </Cnt></>

    if (isWeb) {
        return (
            // React Native Web's Modal is the `role="dialog"` element and takes the name: the title, else the label.
            <ModalDef
                visible={onVisible}
                animationType={animationType}
                transparent={true}
                onRequestClose={handleRequestClose}
                {...dialogNameProps}
            >
                {/* The fog closes the dialog on a click (Escape closes it from the keyboard). A plain element, not a
                    button: as a Pressable it was one button around the whole dialog. */}
                <View
                    ref={fogRef}
                    style={undefined}
                    className={`pointerEvents cursor-default flex justify-start w-full h-full sm:items-center items-start overflow-hidden ${modalSettings.fog} `}/* justify-start for post form small web */
                    onClick={handleWebOuterPress}
                >
                    <RemoveScroll className={`flex-1  flex flex-col w-full ${isDialog ? 'p-4' : ''} ${webAlign} ${autoHeight && 'justify-center'} overflow-hidden`} >
                        <View ref={panelRef} style={{paddingBottom: isKeyboardOpen ? 96 : 0, height: dialogHeight }} className={`w-full left-0 right-0 z-50 mx-auto ${modalSettings.container} ${dialogClass}`}>
                       
                            {content}

                        </View>
                    </RemoveScroll>
                </View>
            </ModalDef>
        )
    }
    else {
        return (
            // A small centered dialog (`autoHeight`) is transparent, or Android paints its grey window behind the fog.
            <ModalDef visible={onVisible} animationType={animationType} transparent={isWeb || autoHeight} onRequestClose={handleRequestClose}>
                <SafeAreaProvider initialMetrics={initialWindowMetrics}>
                    <View
                        // Full screen, the panel's colour runs under the status bar and the home indicator too.
                        className={`pointerEvents cursor-default flex justify-end w-full h-full ${isDialog ? modalSettings.fog : modalSettings.fullscreen_bg}`}
                    >
                        <NativeModalSafePad autoHeight={autoHeight} sClassPosition={sClassPosition}>
                            <View className={`w-full  ${isDialog ? maxWidth : ''}  ${modalSettings.container}  ${isDialog ? modalSettings.dialog_native : ''}`}>
                                <View className={`${autoHeight ? '' : 'h-full'} ${modalSettings.content}`}>
                                    <ModalHeader
                                        title={title}
                                        headerBorder={headerBorder}
                                        onClose={tryClose}
                                        onBack={onBack}
                                    />
                                    <Cnt
                                        ref={scrollable ? scrollRef : undefined}
                                        onScroll={scrollable ? handleScroll : undefined}
                                        scrollEventThrottle={scrollable ? 16 : undefined}
                                        style={styles}
                                        className={`${padding} flex-auto `}
                                        {...(scrollable ? { bottomOffset: modalBottomOffset } : {})}
                                    >
                                        {children}
                                    </Cnt>
                                </View>
                            </View>
                        </NativeModalSafePad>
                    </View>
                </SafeAreaProvider>
            </ModalDef>
        );
    }
}
