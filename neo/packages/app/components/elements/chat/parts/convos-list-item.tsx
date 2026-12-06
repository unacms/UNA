import { useState } from 'react';
import { Platform } from 'react-native';
import { Text } from 'app/design/typography';
import { View, Row, Pressable } from 'app/design/view';
import Profile from 'app/ui/molecules/profile/profile';
import Time from 'app/ui/atoms/time';
import { Icon } from 'app/ui/atoms/icon';
import { cn } from 'app/lib/util';

const isWeb = Platform.OS === 'web';

type ConvosListItemProps = {
    /** Props for `Profile` (avatar unit). */
    profile: Record<string, any>;
    title: string;
    /** Unix timestamp, seconds. */
    time?: number;
    /** Plain text. */
    preview?: string;
    unread?: number;
    /** Muted conversation: unread count renders as a neutral pill instead of red. */
    muted?: boolean;
    /** "+N" badge on the avatar. */
    extraCount?: number;
    selected?: boolean;
    /** Star badge on the avatar (favorite conversation). */
    starred?: boolean;
    /** Green dot on the avatar: the other person is online. */
    online?: boolean;
    onPress: () => void;
};

/**
 * One row of a conversation list: avatar, title, time, one-line preview, unread
 * badge. Shared by the messenger and the agents page so both lists look the same.
 *
 * Phones: an edge-to-edge row on the card surface (`bg-card`), 1px apart
 * (feed cards are 2px), 16px inside. From sm: 8px outside + 8px inside, so avatars
 * line up with the 16px list header and tabs while the highlight keeps an 8px
 * inset.
 */
export default function ConvosListItem({
    profile,
    title,
    time,
    preview,
    unread = 0,
    muted = false,
    extraCount = 0,
    selected = false,
    starred = false,
    online = false,
    onPress,
}: ConvosListItemProps) {
    // Native has no :active for the row surface, so track the press to show the
    // hover highlight while the finger is down.
    const [pressed, setPressed] = useState(false);
    const pressProps = isWeb ? null : { onPressIn: () => setPressed(true), onPressOut: () => setPressed(false) };
    const rowTone = selected
        ? 'bg-accent-200/60 dark:bg-accent-900/60 neo-menu-current'
        : pressed
            ? 'bg-neutral-950/[0.11] dark:bg-neutral-50/[0.14]'
            : 'bg-card sm:bg-transparent web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] web:active:bg-neutral-950/[0.11] web:dark:active:bg-neutral-50/[0.14]';
    const titleTone = selected ? 'text-accent-foreground' : 'text-foreground';
    const metaTone = selected ? 'text-accent-foreground/80' : 'text-muted-foreground';
    const previewTone = selected
        ? 'text-accent-foreground/80'
        : 'text-secondary-foreground web:group-hover:text-foreground';

    return (
        <Pressable
            className={cn(
                'group relative mt-px sm:mt-0 sm:mx-2 sm:my-0.5 sm:rounded-xl web:cursor-pointer web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]',
                rowTone
            )}
            onPress={onPress}
            {...pressProps}
        >
            <Row className="relative w-full overflow-hidden gap-3 sm:rounded-xl px-4 sm:px-2 py-2">
                <View className="rounded-full flex-none bg-secondary mb-auto">
                    <Profile
                        {...profile}
                        displayType="unit_wo_info"
                        displaySize="xl"
                    />
                </View>
                <View className="flex-1 my-auto">
                    <Row className="items-center gap-2">
                        <Text
                            className={cn(
                                'block flex-1 min-w-0 text-base leading-6 font-medium tracking-tight line-clamp-1 truncate overflow-hidden max-w-full web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]',
                                titleTone
                            )}
                            numberOfLines={1}
                        >
                            {title}
                        </Text>
                        {time ? (
                            <Time
                                className={cn(
                                    'text-sm whitespace-nowrap web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]',
                                    metaTone
                                )}
                                ts={time}
                            />
                        ) : null}
                        {/* Unread count sits on the title line, after the time: red attention badge, or readable neutral pill when muted. */}
                        {unread > 0 && !selected ? (
                            <View
                                className={cn(
                                    'flex-none rounded-full min-w-5 h-5 items-center justify-center px-1.5',
                                    muted ? 'bg-muted' : 'bg-destructive'
                                )}
                            >
                                <Text
                                    className={cn(
                                        'text-xs leading-4 tabular-nums',
                                        muted ? 'text-muted-foreground font-medium' : 'text-white font-semibold'
                                    )}
                                >
                                    {unread}
                                </Text>
                            </View>
                        ) : null}
                    </Row>
                    <View>
                        <Text
                            className={cn(
                                'block text-sm line-clamp-1 truncate overflow-hidden max-w-full web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]',
                                previewTone
                            )}
                            numberOfLines={1}
                        >
                            {preview}
                        </Text>
                    </View>
                </View>

                {online ? (
                    <View className="absolute bottom-2 start-14 sm:start-12 w-3.5 h-3.5 rounded-full bg-green border-2 border-card" accessibilityLabel="online" />
                ) : null}

                {starred ? (
                    <View className="absolute bottom-1 start-3 sm:start-1 bg-card rounded-full p-0.5">
                        <Icon icon="Star" size={14} className="text-primary" />
                    </View>
                ) : null}

                {extraCount > 0 ? (
                    <View className="absolute bottom-1 start-10 sm:start-8 bg-muted border border-card h-5 text-center justify-center rounded-full px-1">
                        <Text className="text-center items-center text-muted-foreground text-xs font-semibold tabular-nums">
                            +{extraCount}
                        </Text>
                    </View>
                ) : null}
            </Row>
        </Pressable>
    );
}
