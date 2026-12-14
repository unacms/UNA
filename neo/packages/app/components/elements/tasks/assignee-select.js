/**
 * Inline assignee editor for the browse row.
 * Same modal as entity_info `initial_members`, persisted via set_property.
 */
import { useRef, useState } from 'react';
import { View, Pressable } from 'app/design/view';
import { Modal } from 'app/design/controls';
import { Icon } from 'app/ui/atoms/icon';
import ProfilesList from 'app/ui/molecules/profile/profile-list';
import { SelectUsers } from 'app/components/form-fields/initial-members';
import { fetcher } from 'app/lib/fetcher';
import { setTaskProperty } from './property-select';
import { emitTasksListPatch, emitTasksListRefresh } from './helpers';

function dedupeProfiles(list) {
    if (!Array.isArray(list)) return [];
    return list.filter((item, index, arr) => (
        item?.id != null && arr.findIndex((other) => String(other?.id) === String(item.id)) === index
    ));
}

function suggestionsRequestUrl(module, contextId) {
    if (contextId == null || contextId === '') return '';
    return `/api.php?r=${module}/get_initial_members&params[]=${contextId}&params[]=`;
}

function suggestionsRequestUrlFromField(ajaxGetSuggestions) {
    if (!ajaxGetSuggestions) return '';
    return `/api.php?r=${ajaxGetSuggestions}${ajaxGetSuggestions.includes('params[]') ? '' : '&params='}`;
}

function extractAssigneeField(payload) {
    const seen = new Set();
    let found = null;
    const walk = (node) => {
        if (!node || typeof node !== 'object' || found || seen.has(node)) return;
        seen.add(node);
        const field = node.inputs?.initial_members;
        if (field?.type === 'initial_members' || field?.name === 'initial_members') {
            found = {
                caption: field.caption || 'Assign to',
                suggestUrl: suggestionsRequestUrlFromField(field.ajax_get_suggestions),
                requestUrl: node.params?.request_url || '',
            };
            return;
        }
        const values = Array.isArray(node) ? node : Object.values(node);
        for (const value of values) walk(value);
    };
    walk(payload?.data || payload);
    return found;
}

async function loadAssigneeFieldFromTaskPage(url) {
    const path = String(url || '').replace(/^\//, '');
    if (!path) return null;
    try {
        const response = await fetcher(`/api.php?r=system/get_page_by_request/TemplServicePages&params[]=${encodeURIComponent(path)}`);
        return extractAssigneeField(response);
    } catch {
        return null;
    }
}

function StopRowOpen({ children }) {
    return (
        <View
            className="shrink-0"
            onStartShouldSetResponder={() => true}
            onClick={(event) => event?.stopPropagation?.()}
        >
            {children}
        </View>
    );
}

export function TaskAssigneeSelect({
    taskId,
    module = 'bx_tasks',
    members,
    contextId,
    taskUrl,
}) {
    const [open, setOpen] = useState(false);
    const [profiles, setProfiles] = useState(() => dedupeProfiles(members));
    const [suggestUrl, setSuggestUrl] = useState(() => suggestionsRequestUrl(module, contextId));
    const canEdit = taskId != null && taskId !== '';

    const ensureSuggestUrl = async () => {
        if (suggestUrl) return suggestUrl;
        const fromContext = suggestionsRequestUrl(module, contextId);
        if (fromContext) {
            setSuggestUrl(fromContext);
            return fromContext;
        }
        const field = await loadAssigneeFieldFromTaskPage(taskUrl);
        if (field?.suggestUrl) setSuggestUrl(field.suggestUrl);
        return field?.suggestUrl || '';
    };

    // Saves go one after another; a failed one shows the last saved list again, unless a newer one is on its way.
    const savedRef = useRef(profiles);
    const queueRef = useRef(Promise.resolve());
    const lastRef = useRef(0);
    const saveProfiles = (nextProfiles) => {
        const deduped = dedupeProfiles(nextProfiles);
        const saveId = ++lastRef.current;
        setProfiles(deduped);
        emitTasksListPatch({ id: taskId, field: 'members', value: deduped });
        queueRef.current = queueRef.current.then(async () => {
            const ok = await setTaskProperty({
                id: taskId,
                field: 'initial_members',
                value: encodeURIComponent(deduped.map((item) => item.id).join(',')),
                module,
            });
            if (ok)
                savedRef.current = deduped;
            if (saveId !== lastRef.current)
                return;
            if (!ok) {
                setProfiles(savedRef.current);
                emitTasksListPatch({ id: taskId, field: 'members', value: savedRef.current });
                return;
            }
            emitTasksListRefresh();
        });
    };

    const handleOpen = () => {
        if (!canEdit) return;
        const current = dedupeProfiles(members);
        setProfiles(current);
        savedRef.current = current;
        setOpen(true);
        ensureSuggestUrl();
    };

    const handleClose = () => setOpen(false);

    const trigger = members?.length ? (
        <ProfilesList data={members} maxCount={3} displaySize="xs" showLinks={false} />
    ) : (
        <View
            className="h-6 w-6 items-center justify-center rounded-full"
            accessibilityElementsHidden
            importantForAccessibility="no-hide-descendants"
        >
            <Icon icon="CircleUserRound" size={24} className="text-muted" />
        </View>
    );

    if (!canEdit) return trigger;

    return (
        <StopRowOpen>
            <Pressable
                onPress={handleOpen}
                accessibilityRole="button"
                accessibilityLabel="Assign to"
            >
                {trigger}
            </Pressable>
            {open ? (
                <Modal
                    title="Assign to"
                    onVisible={open}
                    onClose={handleClose}
                >
                    {/* One screen: the people assigned (x removes one), a search, its suggestions (a tap assigns); saved at once. */}
                    {suggestUrl ? (
                        <SelectUsers
                            instant
                            autoFocus
                            onSave={saveProfiles}
                            requestUrl={suggestUrl}
                            initedData={profiles}
                        />
                    ) : null}
                </Modal>
            ) : null}
        </StopRowOpen>
    );
}
