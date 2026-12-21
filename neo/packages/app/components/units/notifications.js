import { memo, useState } from 'react';
import { Platform } from 'react-native';
import { View, Row } from 'app/design/view'
import Time from 'app/ui/atoms/time';
import Profile from 'app/ui/molecules/profile/profile';
import Html from 'app/ui/atoms/html';
import { Skeleton } from 'app/ui/atoms/skeleton';
import LinkOrModal from 'app/ui/molecules/dialogs/link-or-modal'
import Link from 'app/ui/atoms/link'
import { joinUnaUrl } from 'app/config'
import { isReviewNotification, trackReviewEvent } from 'app/lib/store-review'
import { appSetting, stripTags, decodeText } from 'app/lib/util'
import { Text } from 'app/design/typography';
import { getItemDirectModal, isItemUrl } from 'app/ui/molecules/dialogs/form-modal';

// UNA wraps the people in `content_parsed` in <b class="bx-ntfs-content-profile">.
// Splitting on it leaves text at even indexes and names at odd ones; entry titles
// (bx-ntfs-content-entry) stay with the plain text.
const PROFILE_NAME = /<b\b[^>]*\bbx-ntfs-content-profile\b[^>]*>([\s\S]*?)<\/b>/i;

function PlainContent({ html }) {
    const parts = html.trim().split(PROFILE_NAME);
    return (
        <Text className="text-base leading-6 font-normal text-secondary-foreground web:group-hover:text-foreground" numberOfLines={3}>
            {parts.map((part, i) => {
                const text = decodeText(stripTags(part));
                // Names use the feed author / Messages title type.
                if (i % 2)
                    return <Text key={i} className="font-semibold tracking-tight text-foreground">{text}</Text>;
                // stripTags trims, so put back the space that separates this text from the names around it.
                if (!text)
                    return i > 0 && i < parts.length - 1 && /\s/.test(part) ? ' ' : text;
                return (i > 0 && /^\s/.test(part) ? ' ' : '') + text + (i < parts.length - 1 && /\s$/.test(part) ? ' ' : '');
            })}
        </Text>
    );
}

/**
 * Same row as the Messages conversation list (chat/parts/convos-list-item.js):
 * 8px outside + 8px inside the highlight, a 56px avatar (`xl`, like Messages
 * and Connections), time top-right.
 * The text runs on for up to 3 lines instead of title + snippet.
 */
function Unit({ data }) {
    const isSkeleton = data?.skeleton;
    let url = data?.content?.subentry_url_api ? data?.content?.subentry_url_api?.replace('{bx_url_root}', '') :
        (data?.content?.entry_url_api ? data?.content?.entry_url_api?.replace('{bx_url_root}', '') :
            data?.content?.entry_url?.replace('{bx_url_root}', ''));
    // `notifications.backend_paths`: pages only UNA shows open there, in a new window.
    const backendPaths = appSetting('notifications', 'backend_paths');
    const backendPath = Array.isArray(backendPaths) ? backendPaths.find((path) => url?.split(/[?#]/)[0] === path) : undefined;
    // The whole link (its query and hash: the selected report), on the UNA host.
    if (backendPath) url = joinUnaUrl(url);
    const content_parsed = (data?.content_parsed?.site || data?.content_parsed || '').replace('&#8230;', '...');
    const isShowPlainText = appSetting('notifications', 'show_plain_text');
    // Native has no :active for the inner Row, so track the press to show the
    // hover highlight while the finger is down (web keeps hover / :active).
    const [pressed, setPressed] = useState(false);
    const pressProps = Platform.OS === 'web' ? null : { onPressIn: () => setPressed(true), onPressOut: () => setPressed(false) };
    const content = (
            /* Phones: an edge-to-edge row on the card surface, 1px apart (feed
                cards are 2px); from sm an 8px-inset rounded highlight. */
            <View className="group w-full max-w-4xl mx-auto mt-px bg-card sm:mt-0 sm:bg-transparent sm:px-2 sm:py-0.5 web:cursor-pointer">
                <Row className={`${pressed ? 'bg-muted/60 ' : ''}relative w-full overflow-hidden gap-3 sm:rounded-xl px-4 sm:px-2 py-2 web:group-hover:bg-muted/60 active:bg-muted/60 web:duration-200`}>
                    <View className="rounded-full flex-none bg-secondary mb-auto">
                        <Skeleton visible={isSkeleton} className="h-14 w-14 rounded-full">
                            <Profile {...data.author_data} displayType="unit_wo_info" displaySize="xl" />
                        </Skeleton>
                    </View>
                    <Row className="flex-1 min-w-0 my-auto items-start gap-2">
                        <View className="flex-1 min-w-0">
                            <Skeleton visible={isSkeleton} className="h-4 w-full">
                                {isShowPlainText ? <PlainContent html={content_parsed} /> :
                                    <Html data={content_parsed} customClassName="u-vanilla-html line-clamp-3" />
                                }
                            </Skeleton>
                        </View>
                        <Skeleton visible={isSkeleton} className="h-4 w-8">
                            <Time className="text-sm leading-6 text-muted-foreground whitespace-nowrap" ts={data.date} />
                        </Skeleton>
                    </Row>
                </Row>
            </View>
    );

    if (backendPath) {
        return (
            <Link href={url} target="_blank" asExternal>
                {content}
            </Link>
        );
    }

    // `feed.item_direct_modal`: only a post opens in the popup; other notifications of the same type
    // (a report leading to the group's moderation) open as pages.
    const itemDirectModal = getItemDirectModal();
    const showInModal = data.type
        ? appSetting('browse', 'show_in_modal', data.type) && (!itemDirectModal || (!!url && isItemUrl(url, itemDirectModal)))
        : false;

    return (
        <LinkOrModal href={url} showInModal={showInModal} {...pressProps}
            onPress={isReviewNotification(data) ? () => trackReviewEvent('notification') : undefined}>
            {content}
        </LinkOrModal>
    );
}

export default memo(Unit);
