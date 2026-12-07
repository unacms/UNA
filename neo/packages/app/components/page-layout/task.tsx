import { View } from 'app/design/view';
import { cn } from 'app/lib/util';
import { useEffect, useMemo, type ComponentProps } from 'react';
import { Platform } from 'react-native';
import PostLayout from 'app/components/page-layout/post';
import { useRouter } from 'app/lib/hooks/router';
import { useCurrentUser } from 'app/context/user';
import {
    OPEN_TASK_STORAGE_KEY,
    TASKS_HOME_PATH,
    buildTasksHomeUrl,
    isTaskViewPath,
} from 'app/components/elements/tasks/helpers';

type PageData = Record<string, any>;

type PageLayoutTaskProps = ComponentProps<typeof PostLayout> & {
    /** Fill the list's card and scroll inside it (tasks-home). */
    fill?: boolean;
};

/** What a task is judged by: chips under its title, in this order. The Info block keeps the rest. */
const TASK_PRIMARY_FIELDS = ['state', 'initial_members', 'priority', 'due_date', 'stickers'];

/**
 * Inside the tasks section the author line's "in <context>" opens that context's tasks, not its
 * profile: the reader stays in Tasks. Only the author block's `entry_context.url` changes.
 */
function withContextTasksLink(data: PageData): PageData {
    if (!data?.elements) return data;
    let changed = false;
    const mapBlock = (block: any) => {
        if (!Array.isArray(block?.content)) return block;
        let blockChanged = false;
        const content = block.content.map((item: any) => {
            const context = item?.data?.entry_context;
            const href = context?.id ? buildTasksHomeUrl(context.id) : null;
            if (!href || context.url === href) return item;
            blockChanged = true;
            return { ...item, data: { ...item.data, entry_context: { ...context, url: href } } };
        });
        if (!blockChanged) return block;
        changed = true;
        return { ...block, content };
    };
    const elements = Object.fromEntries(Object.entries(data.elements).map(([key, cell]) => [
        key,
        Array.isArray(cell)
            ? cell.map(mapBlock)
            : Object.fromEntries(Object.entries((cell as Record<string, unknown>) || {}).map(([k, block]) => [k, mapBlock(block)])),
    ]));
    return changed ? { ...data, elements } : data;
}

/**
 * A task opened by direct URL (refresh, shared link) lands in the same
 * `/tasks-home` shell as a task opened from the list: section nav, breadcrumb,
 * the task inside. The server still renders this page (SEO, no-JS, guests);
 * for a signed-in viewer on web we hand the task to tasks-home and replace
 * this history entry, so Back goes to the list like after a list-open.
 */
function useOpenInTasksHome(embedded: boolean, data: PageData): boolean {
    const router = useRouter();
    const { currentUser } = useCurrentUser();
    // Known in the first render: a member's page is drawn on the client only, once the viewer is known.
    const handOff = !embedded
        && Platform.OS === 'web'
        && !!currentUser
        && typeof window !== 'undefined'
        && isTaskViewPath(window.location.pathname);
    useEffect(() => {
        if (!handOff) return;
        try {
            window.sessionStorage.setItem(OPEN_TASK_STORAGE_KEY, JSON.stringify({
                url: window.location.pathname + window.location.search + window.location.hash,
                title: data?.title || data?.page_title || '',
            }));
        } catch {
            return; // no storage: keep the standalone page
        }
        router.replace(TASKS_HOME_PATH);
    }, [handOff, data, router]);
    return handOff;
}

/**
 * Task item pages reuse the post composite (UNA cells → center + sidebars)
 * so `/view-task/...` and a task opened from My Tasks / a context list share
 * one layout. List-open sits in the browse card and
 * the post scrolls inside that card.
 */
export default function PageLayoutTask({
    embedded = false,
    fill = false,
    layoutName = 'task',
    ...props
}: PageLayoutTaskProps) {
    const handOff = useOpenInTasksHome(embedded, props.data);
    const data = useMemo(() => (embedded ? withContextTasksLink(props.data) : props.data), [embedded, props.data]);
    // The task is about to open inside tasks-home, with its section nav: drawing it here first, without
    // that column, only to redraw it there moves the whole page.
    if (handOff) return null;
    // One scroll box in the list's card: the layout's own columns pad the content (`sm:p-4`).
    return (
        <View className={cn('w-full', embedded && fill && 'min-h-0 flex-1 web:overflow-y-auto')}>
            <PostLayout
                {...props}
                data={data}
                layoutName={layoutName}
                embedded={embedded}
                headerTitle="Task"
                infoPrimaryFields={TASK_PRIMARY_FIELDS}
                compact
            />
        </View>
    );
}
