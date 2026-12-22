/**
 * Views: the count of an object's views, as UNA's site draws it beside the actions and in the stats rows.
 *
 * Props (UNA's `views` element, BxBaseView::getElementAPI):
 *   type, system, object_id, ts — the object; `ts` orders a reload against a socket update
 *   counter                     — { count }
 *   allowed_view_viewers        — whether this viewer may open who viewed
 *   params                      — the menu's display flags
 *
 * Views have no action of their own: an action menu that shows labels only (Counters: Labels) draws nothing here,
 * and its stats row draws the count. The count follows `viewed` on the object's socket (`<system>_views_<id>`), sent
 * at most every few seconds, and the totals of the views this app recorded (`lib/view-recorder-app`). Who viewed
 * is loaded only when it is opened (`system/get_performed_by/TemplViewServices`).
 */
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { appSetting } from 'app/lib/util';
import { subscribe } from 'app/ui/atoms/socket';
import { useObjectState } from 'app/lib/object-state';
import { countLabel } from 'app/lib/counters-mode';
import {
    objectKey,
    resolveDisplayFlags,
    buildButtonProps,
    resolveCounterAsButton,
    openPerformedBy,
    PerformedByModal,
} from 'app/ui/molecules/objects/helpers';
import { View } from 'app/design/view';
import CountText from 'app/ui/atoms/count-text';
import { ButtonMenuCounterDefault, ButtonMenuCounterText, ButtonMenuGroupItem, ButtonsGroupMenu } from 'app/design/controls';

type ViewsProps = {
    type: string;
    system: string;
    object_id: number | string;
    ts?: number;
    counter?: { count?: number | string } | null;
    allowed_view_viewers?: boolean;
    params?: Record<string, unknown>;
    displayType?: string;
    primary?: boolean;
    mode?: string;
};

type ViewsState = { counter?: { count?: number | string } | null; ts?: number };

const viewsStateFromProps = (props: ViewsProps): ViewsState => ({ counter: props.counter, ts: props.ts });

/** The channel UNA sends a views total on (BxDolView::getSocketName and the object's id). */
export function viewsChannel(system: string, objectId: number | string) {
    return system + '_views_' + objectId;
}

export default function ElementViews(props: ViewsProps) {
    const { t } = useTranslation();
    const params = { ...(appSetting('social_actions', 'view') || {}), ...props.params } as Record<string, unknown>;

    const key = objectKey(props.type, props.system, props.object_id);
    const [objectData, setObjectData] = useObjectState<ViewsState>(key, props, viewsStateFromProps);
    const [popupVisible, setPopupVisible] = useState(false);
    const [performedBy, setPerformedBy] = useState<unknown[]>();

    const { showCounter, showCombined } = resolveDisplayFlags(params, props.displayType);
    const showActionCount = params.show_action_count === true;

    useEffect(() => {
        if (!props.system || !props.object_id) return;
        return subscribe(viewsChannel(props.system, props.object_id), 'viewed', (raw: unknown) => {
            let data: { count?: number; ts?: number } | null = null;
            try {
                data = typeof raw === 'string' ? JSON.parse(raw) : (raw as typeof data);
            } catch {
                return;
            }
            if (!data || data.count == undefined) return;
            const next = { counter: { count: Number(data.count) || 0 }, ts: Number(data.ts) || undefined };
            setObjectData((prev) => (prev?.ts && next.ts && next.ts < prev.ts ? prev : { ...prev, ...next }));
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps -- one subscription per object
    }, [props.system, props.object_id]);

    const count = Number(objectData?.counter?.count) || 0;

    // An action menu of labels: views have no action to draw; the stats row shows the count.
    if (!showCounter && !showActionCount) return null;
    if (count <= 0) return null;

    const allowed = props.allowed_view_viewers === true;
    const openViewers = (event?: { preventDefault?: () => void }) =>
        openPerformedBy({
            event,
            object_params: { service: 'TemplViewServices', system: props.system, objectId: props.object_id },
            allowed,
            hapticsType: params.haptics_type,
            setPerformedBy,
            setPopupVisible,
            extraParams: undefined,
        });

    const buttonProps = buildButtonProps(props);
    const counterAs = showCombined ? 'group' : resolveCounterAsButton(params) || showActionCount ? 'button' : 'text';
    // The number alone where it stands for the action (Counts) or in a group; "12 views" in a stats row.
    const numberOnly = showActionCount || showCombined;
    const title = numberOnly ? countLabel(count) || '' : t('views', { count });
    const counterProps = {
        startDecorator: 'Eye',
        // A count that changes while it is on screen (sockets, a counted batch) shows the change.
        title: title ? <CountText text={title} value={count} owner={key} /> : '',
        accessibilityLabel: numberOnly ? t('Views') + ': ' + count : title,
        onPress: allowed ? openViewers : undefined,
        disabled: !allowed,
        ...buttonProps,
    };

    return (
        <View className="flex-none">
            {counterAs === 'group' ? (
                // A segment of a button group (a menu of button groups, the cover's actions) sits in its group.
                <ButtonsGroupMenu {...buttonProps}>
                    <ButtonMenuGroupItem {...counterProps} />
                </ButtonsGroupMenu>
            ) : counterAs === 'button' ? (
                <ButtonMenuCounterDefault {...counterProps} />
            ) : (
                <ButtonMenuCounterText {...counterProps} />
            )}
            {allowed && (
                <PerformedByModal
                    title={t('Views')}
                    visible={popupVisible}
                    onClose={() => setPopupVisible(false)}
                    users={performedBy}
                    listOptions={undefined}
                    modalKey={undefined}
                >
                    {undefined}
                </PerformedByModal>
            )}
        </View>
    );
}
