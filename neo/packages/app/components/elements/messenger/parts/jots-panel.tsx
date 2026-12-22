import { memo, useMemo, useState, type RefObject } from 'react';
import { Platform } from 'react-native';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';
import UniList from 'app/ui/atoms/unilist';
import ItemJot from 'app/components/elements/messenger/parts/item-jot';
import { Icon } from 'app/ui/atoms/icon';
import { ListInset } from 'app/components/elements/chat/parts/headers';
import { useTranslation } from 'react-i18next';
import type { Jot, UnreadInfo } from 'app/components/elements/messenger/parts/messenger.types';

const isWeb = Platform.OS === 'web';
const invertedNative = !isWeb;

/**
 * Where the 'new messages' line goes: before the first unread message, or before
 * the first loaded one when the unread start is on an earlier page. Returns the
 * row index (-1 for none) and the jot id the line is drawn above.
 */
function getUnreadStart(data: Jot[], unread?: UnreadInfo): { index: number; jotId: number } {
    if (!unread?.count || !unread?.firstId || !Array.isArray(data) || !data.length) return { index: -1, jotId: 0 };

    const index = data.findIndex((jot) => Number(jot?.id) >= unread.firstId);
    const jot = data[index];
    if (index < 0 || !jot) return { index: -1, jotId: 0 };

    return { index, jotId: Number(jot.id) };
}

/** Virtuoso's index of the first row before any older page is loaded; lowered by each page put above. */
const FIRST_ITEM_INDEX = 1_000_000;

/**
 * Web: older pages are put in front of the rows, and Virtuoso keeps the rows on screen
 * only if `firstItemIndex` goes down by as many rows. Counted from where the row that
 * was first now stands; a removed first row moves nothing.
 */
function usePrependedCount(data: Jot[]): number {
    const firstId = data[0]?.id;
    const [anchor, setAnchor] = useState({ id: firstId, count: 0 });
    if (firstId === anchor.id) return anchor.count;

    const at = anchor.id == null ? -1 : data.findIndex((jot) => jot?.id === anchor.id);
    const count = anchor.count + Math.max(0, at);
    setAnchor({ id: firstId, count });
    return count;
}

type JotsPanelProps = {
    data: Jot[];
    unread?: UnreadInfo;
    listHeight?: number;
    refListJots: RefObject<any>;
    startReached: () => void;
    handleReply: (item: Jot) => void;
    onOpenThread?: (item: Jot) => void;
    /** The list is a thread: its messages show no "N replies". */
    inThread?: boolean;
    /** Saved / removed from saved by the viewer (the Saved section drops removed ones). */
    onSavedChange?: (item: Jot, saved: boolean) => void;
    isSmallScreen: boolean;
    headerInset?: number;
    footerInset?: number;
    keyboardBottomOffset?: number;
};

/** Message list of the open conversation. Desktop chrome overlays the parent; mobile web window-scrolls. */
const JotsPanel = memo(function JotsPanel({ data, unread, listHeight, refListJots, startReached, handleReply, onOpenThread, inThread = false, onSavedChange, isSmallScreen, headerInset = 0, footerInset = 0, keyboardBottomOffset }: JotsPanelProps) {
    // Taken once when the talk opens: the line keeps its place while new messages arrive.
    const [unreadStart] = useState(() => getUnreadStart(data, unread));
    // Open on the line, one message above it for context, instead of the end.
    const initialPosition = useMemo(() => {
        if (unreadStart.index < 0) return {};
        const index = Math.max(0, unreadStart.index - 1);
        return isWeb ? { initialTopMostItemIndex: { index, align: 'start' } } : { initialScrollIndex: index };
    }, [unreadStart]);
    const prepended = usePrependedCount(data);

    const listOverlayProps = useMemo(() => {
        if (isWeb) {
            return {
                components: {
                    Header: () => <ListInset height={headerInset} />,
                    Footer: () => <ListInset height={footerInset} />,
                },
            };
        }
        // UniList's chat mode keeps the rows top-to-bottom (alignItemsAtEnd, not a
        // real invert), so the composer inset belongs at the bottom here too.
        return {
            ListHeaderComponent: <ListInset height={headerInset} />,
            ListFooterComponent: <ListInset height={footerInset} />,
        };
    }, [headerInset, footerInset]);

    const windowScroll = isWeb && isSmallScreen;
    const fillParent = !isSmallScreen;
    // Native small screens: the chat fills the tab screen; header and composer
    // overlay it and the insets keep the newest / oldest rows clear of them.
    const fillScreen = !isWeb && isSmallScreen;
    const listH = Math.max(0, listHeight || 0);

    return (
        <View
            className={fillParent ? 'absolute inset-0' : fillScreen ? 'w-full flex-1' : 'w-full'}
            style={!fillParent && !fillScreen && !windowScroll && listH > 0 ? { height: listH } : undefined}
        >
            <UniList
                refer={refListJots}
                {...(invertedNative ? { inverted: true } : { firstItemIndex: FIRST_ITEM_INDEX - prepended })}
                overscan={900}
                onStartReached={startReached}
                scrollToLastItem={true}
                data={data}
                useWindowScroll={windowScroll}
                height={windowScroll ? undefined : (listH || undefined)}
                mode="simple"
                useCustomScrollHandler={isSmallScreen && !isWeb}
                keyboardBottomOffset={keyboardBottomOffset}
                renderItem={({ item, index }: { item: Jot; index: number }) => (
                    <ItemJot
                        handleReply={handleReply}
                        onOpenThread={onOpenThread}
                        inThread={inThread}
                        onSavedChange={onSavedChange}
                        item={item}
                        index={index}
                        unreadCount={Number(item?.id) === unreadStart.jotId ? unread?.count : 0}
                    />
                )}
                {...listOverlayProps}
                {...initialPosition}
            />
        </View>
    );
});

export default JotsPanel;

/** Desktop right panel when no conversation is selected. */
export function ChatEmptyState() {
    const { t } = useTranslation();
    return (
        // UNA's words (`_bx_messenger_empty_history_*`); the list beside it has the New message action.
        <View className="flex-1 items-center justify-center px-6">
            <View className="gap-2 items-center max-w-sm" role="status">
                <View className="w-12 h-12 mb-1 rounded-full items-center justify-center bg-button" aria-hidden>
                    <Icon icon="MessageCircle" size={24} className="text-secondary-foreground" />
                </View>
                <Text className="text-center text-base font-semibold text-foreground">
                    {t('No messages here yet')}
                </Text>
                <Text className="text-center text-sm text-secondary-foreground">
                    {t('Choose a conversation, or start a new one.')}
                </Text>
            </View>
        </View>
    );
}
