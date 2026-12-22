import { View } from 'app/design/view';
import { Text } from 'app/design/typography';
import { useEffect, useState } from 'react';
import { CommentsBrowse, CommentsForm } from 'app/components/elements/comments-browse'
import { BlockWrapper } from 'app/components/block-wrapper'
import emitter, { EVENTS } from 'app/context/emitter'

/**
 * The block title with the count UNA put in it ("Comments (0)") changed to `count`. A title
 * without that count, such as a translation that puts it elsewhere, stays as it is.
 */
export function titleWithCount(title, countFrom, count) {
    if (typeof title !== 'string' || countFrom === count) return title;
    const sFrom = '(' + countFrom + ')';
    return title.includes(sFrom) ? title.replace(sFrom, '(' + count + ')') : title;
}

// The comments of a page as a block. The block (or the row a page layout puts it in) pads its
// content, so the list and the composer are `flush`: without it they were inset twice.
export default function ({browse, form, form_msg, url, blockWrapperProps, initialGuestEntry}) {
    const aItems = [];
    const [addData, setAddData] = useState({});

    // The count in the block title follows the comments posted and deleted here, as on UNA's site.
    const module = browse?.data?.module || '';
    const objectId = browse?.data?.object_id;
    const countFrom = Number(browse?.data?.total_count ?? 0);
    // The change since UNA's count, kept for one thread and one count: another entry, or a page that
    // comes with a new count, starts from UNA's again.
    const countKey = module + ':' + objectId + ':' + countFrom;
    const [delta, setDelta] = useState({ key: countKey, value: 0 });
    useEffect(() => {
        if (!module || objectId == null) return undefined;
        const step = (by) => setDelta((prev) => ({ key: countKey, value: (prev.key === countKey ? prev.value : 0) + by }));
        const subscription = emitter.addListener(EVENTS.commentThread(module, objectId), (data) => {
            if (data?.action == 'new_content') step(1);
            if (data?.action == 'remove_content') step(-1);
        });
        return () => subscription.remove();
    }, [module, objectId, countKey]);
    const count = Math.max(0, countFrom + (delta.key === countKey ? delta.value : 0));

    const block = blockWrapperProps?.block;
    const title = titleWithCount(block?.title, countFrom, count);
    const wrapperProps = block && title !== block.title ? { ...blockWrapperProps, block: { ...block, title } } : blockWrapperProps;

    const handleForm = async (data) => {
        setAddData(data)
    }

    const canPost = Boolean(form);
    const hasComments = (browse?.data?.total_count ?? 0) > 0;

    const formContent = <View className=''>
        <CommentsForm 
            handleForm={handleForm} 
            objectId={browse?.data?.object_id} 
            module={browse?.data?.module || ''} 
            form={form} 
            requestUrl={url} 
            flush
        />
    </View>

    const wrappedForm = formContent;

    return (
        <BlockWrapper {...wrapperProps}>
            <View>
                <CommentsBrowse 
                    commentsTitle="Reviews" 
                    classesBrowse='items-center my-4' 
                    addItems={aItems} 
                    browse={browse} 
                    addData={addData} 
                    module={browse?.data?.module || ''} 
                    requestUrl={url} 
                    initialGuestEntry={initialGuestEntry}
                    canPost={canPost}
                    formMsg={form_msg}
                    flush
                />
            </View>
            {canPost ? wrappedForm : (hasComments && form_msg ? (
                <View className="py-3 items-center">
                    <Text className="text-sm text-muted-foreground text-center">{form_msg}</Text>
                </View>
            ) : null)}
        </BlockWrapper>
    )
}
