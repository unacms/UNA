import { countLabel } from 'app/lib/counters-mode'
import { useState, useMemo, useCallback, useRef, useEffect } from 'react';
import { subscribe } from 'app/ui/atoms/socket';
import { appSetting, findIconFromRemote } from 'app/lib/util';
import { useActionsData } from 'app/context/actions';
import { useObjectState } from 'app/lib/object-state';
import { View } from 'app/design/view';
import { NeoButton } from 'app/design/controls';
import Redirect from 'app/ui/atoms/redirect';
import {
    objectKey,
    resolveDisplayFlags,
    buildButtonProps,
    pickActionButton,
    resolveActionButtonFlags,
    ActionMenuLayout,
} from 'app/ui/molecules/objects/helpers';

const handleDo = (redirectRef, link, callback, event) => {
    event.preventDefault();

    if (callback) {
        callback();
        return;
    }

    if (!link) return;
    redirectRef.current.redirect(link);
};

const commentsStateFromProps = (props) => ({
    action: props.action,
    counter: props.counter,
    ts: props.ts,
});

export default function ElementComments(props) {
    const redirectRef = useRef();
    const settings = useMemo(
        () => ({ ...appSetting('social_actions', 'comment'), ...props.params }),
        [props.params]
    );
    const isTextMode = props.mode === 'text';

    const key = objectKey(props.type, props.system, props.object_id);
    const { showAction, showCounter, showBoth, showCombined } =
        resolveDisplayFlags(settings, props.displayType);

    const buttonProps = isTextMode
        ? {
              ...buildButtonProps(props),
              variant: props?.primary ? 'primary' : 'custom',
              size: 'base',
          }
        : buildButtonProps(props);

    const { showAsButton, showLabel } = resolveActionButtonFlags(settings);
    const ActionButton = pickActionButton(showCombined, showAsButton);

    const { actionsData } = useActionsData();
    const [actionsDataState, setActionsDataState] = useState({});

    const isContextVar = useCallback(
        (name) => {
            if (showBoth)
                return actionsDataState[key]?.[name] !== undefined;
            return false;
        },
        [actionsDataState, showBoth, key]
    );

    const getContextVar = useCallback(
        (name) => {
            return showBoth ? actionsDataState[key]?.[name] : undefined;
        },
        [actionsDataState, showBoth, key]
    );

    // The count changes when the post is reloaded after a socket edit, and with `live_counter` at once
    // from the comments channel: UNA sends the new total in `count` when anyone adds or deletes a
    // comment. Shared with every copy of this object (lists mounted from a cache too).
    const [{ action, counter }, setCommentsState] = useObjectState(key, props, commentsStateFromProps);
    const liveCounter = !!settings.live_counter;
    useEffect(() => {
        if (!liveCounter || !props.system || props.object_id == null) return undefined;
        const channel = 'cmts_' + props.system + '_' + props.object_id;
        const onCount = (raw) => {
            let count;
            try {
                count = Number((typeof raw === 'string' ? JSON.parse(raw) : raw)?.count);
            } catch {
                return;
            }
            if (!Number.isFinite(count)) return;
            setCommentsState((prev) => ({ ...prev, counter: { ...prev.counter, count } }));
        };
        const offAdded = subscribe(channel, 'comment_added', onCount);
        const offDeleted = subscribe(channel, 'comment_deleted', onCount);
        return () => {
            offAdded();
            offDeleted();
        };
    }, [liveCounter, props.system, props.object_id, setCommentsState]);

    const handlePress = useCallback(
        (event) =>
            handleDo(redirectRef, action?.link, props.callback, event),
        [action?.link, props.callback]
    );

    let title = action?.title || '';
    if (isContextVar('title')) title = getContextVar('title');

    let count = 0;
    if (counter?.count != undefined) {
        count = counter.count;
        if (isContextVar('counter')) {
            const globalCounter = getContextVar('counter');
            if (globalCounter?.count) count = globalCounter.count;
        }
    }

    const isDisabled = action?.is_disabled === true;
    // The detailed post already shows its comments: the counter is not a link there.
    const noLink = settings?.comments_no_link === true;
    const onPress = !isDisabled && !noLink ? handlePress : undefined;
    const remoteIcon = props.icon || action?.icon;
    const iconName = isTextMode ? '' : (remoteIcon ? findIconFromRemote(remoteIcon) : '') || 'MessageCircle';

    const asCount = !!settings?.show_action_count

    const neoButtonStyle = props.params?.button_style
        ? props?.primary
            ? props.params?.button_primary_style || props.params.button_style
            : props.params.button_style
        : null;

    const actionButton = useMemo(() => {
        // A counter shows only the number; its name says what is counted ("Comment: 2").
        const counterName = (value) => (title ? `${title}: ${value}` : undefined);
        // The menu's Counters `count`: the count is the label, the icon alone at 0.
        const actionLabel = asCount
            ? countLabel(count)
            : showCounter
            ? count > 0
                ? count
                : showLabel
                  ? title
                  : false
            : showLabel
              ? title
              : false;

        if (showCounter && !showAction && !(count > 0)) return null;

        if (neoButtonStyle) {
            const neoLabel =
                actionLabel === false || actionLabel == null
                    ? ''
                    : String(actionLabel);
            return (
                <NeoButton
                    key="action"
                    label={neoLabel}
                    image={iconName}
                    style={neoButtonStyle}
                    controlSize={props.params?.button_size}
                    borderShape={props.params?.button_border_shape}
                    width={props.params?.button_full_width ? 'fill' : 'auto'}
                    onPress={onPress}
                    disabled={isDisabled}
                    accessibilityLabel={asCount
                        ? (count > 0 ? counterName(count) : title)
                        : actionLabel === count && count > 0 ? counterName(count) : (neoLabel || undefined)}
                />
            );
        }

        if (showCounter && !showAction) {
            return (
                <ActionButton
                    key="action"
                    startDecorator={iconName}
                    title={count}
                    accessibilityLabel={counterName(count)}
                    onPress={onPress}
                    disabled={isDisabled}
                    {...buttonProps}
                />
            );
        }

        if (!showCounter && showAction) {
            return (
                <ActionButton
                    key="action"
                    startDecorator={iconName}
                    title={asCount ? countLabel(count) : showLabel ? title : false}
                    accessibilityLabel={asCount ? (count > 0 ? counterName(count) : title) : undefined}
                    onPress={onPress}
                    disabled={isDisabled}
                    {...buttonProps}
                />
            );
        }

        return (
            <ActionButton
                key="action"
                startDecorator={iconName}
                title={showLabel ? (count > 0 ? count : title) : false}
                accessibilityLabel={count > 0 ? counterName(count) : undefined}
                onPress={onPress}
                disabled={isDisabled}
                {...buttonProps}
            />
        );
    }, [
        asCount,
        showAction,
        showLabel,
        isDisabled,
        showCounter,
        onPress,
        count,
        neoButtonStyle,
        buttonProps,
        props.params?.button_border_shape,
        props.params?.button_full_width,
        props.params?.button_size,
        iconName,
        title,
    ]);

    if (actionButton == null) return null;

    // No link: no hover, cursor or press, so the counter doesn't look clickable.
    const shownButton = noLink ? (
        <View key="action" style={{ pointerEvents: 'none' }}>
            {actionButton}
        </View>
    ) : actionButton;

    // NeoButton path skips ButtonsGroupMenu
    if (neoButtonStyle) {
        return (
            <View>
                <Redirect ref={redirectRef} />
                {shownButton}
            </View>
        );
    }

    if (showCombined) {
        return (
            <>
                <Redirect ref={redirectRef} />
                <ActionMenuLayout
                    combined={true}
                    buttonProps={buttonProps}
                    combinedGroup={[shownButton]}
                />
            </>
        );
    }

    const isCounterOnly = showCounter && !showAction;
    const wrapperClass =
        (isCounterOnly ? 'flex-none' : 'flex-auto') +
        (isCounterOnly && props.params?.counter_button_class
            ? ' ' + props.params.counter_button_class
            : '') +
        (props.params?.no_gap_between_buttons === true
            ? props.params?.button_full_width
                ? ' 0 '
                : ' pr-1 pb-2 '
            : '') +
        (showBoth ? ' mr-1' : '');

    return (
        <View className={(isCounterOnly ? 'flex-none' : 'flex-auto') + ' flex-row items-center'}>
            <Redirect ref={redirectRef} />
            <View key={key + '-action'} className={wrapperClass}>
                {shownButton}
            </View>
        </View>
    );
}
