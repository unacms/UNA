/**
 * Recommendations — suggest add/ignore connection via TemplServiceRecommendations.
 *
 * Props:
 *   o, iid, cid, type  — recommendation target ids
 *   a, title           — current action key + label
 *   params             — overrides (+ on_done, only_icon, button_style, …)
 *   primary            — button variant=primary
 */

import { useState } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';

import { appSetting, storageClear } from 'app/lib/util';
import { connectionIconSet } from 'app/lib/connection-icons';
import { fetcher } from 'app/lib/fetcher';
import {
    mergeState,
    buildButtonProps,
    pickActionButton,
    resolveActionButtonFlags,
} from 'app/ui/molecules/objects/helpers';
import { useRouter, redirectTo } from 'app/lib/hooks/router';
import { NeoButton } from 'app/design/controls';

async function recommendationRequest(o, iid, cid, action, params, onLoad) {
    const body = { o, iid, cid, ...(params || {}) };
    const url =
        '/api.php?r=system/' +
        action +
        '/TemplServiceRecommendations&params[]=' +
        JSON.stringify(body);

    const response = await fetcher(url);
    storageClear();
    if (typeof onLoad === 'function') onLoad(response?.data);
    return response?.data;
}

export default function ElementRecommendations(props) {
    const { t } = useTranslation();
    const router = useRouter();

    const params = {
        ...appSetting('social_actions', 'recommendation'),
        ...props.params,
    };

    const { showAsButton } = resolveActionButtonFlags(params);
    const buttonProps = {
        ...buildButtonProps(props),
        onlyIcon: props.params?.only_icon,
    };

    const [elementData, setElementData] = useState(false);

    const request = (action, actionParams, onLoad) =>
        recommendationRequest(
            props.o,
            props.iid,
            props.cid,
            action,
            actionParams,
            onLoad
        );

    const doRecommendation = (actionName, event) => {
        event.preventDefault();

        request('perform', { a: actionName }, (data) => {
            if (data?.redirect) {
                redirectTo(router, data.redirect);
                return;
            }

            if (!data || Number(data.code) > 0) return;
            let next = data;

            if (!data.a) {
                if (!params?.on_done || params.on_done != 'hide') {
                    let sentTitle = t('Done');
                    switch (props.o) {
                        case 'sys_friends':
                            sentTitle = t('Request Sent');
                            break;
                        case 'sys_subscriptions':
                            sentTitle = t('Following');
                            break;
                    }
                    next = {
                        ...data,
                        a: 'sent',
                        title: sentTitle,
                        disabled: true,
                    };
                }
                // Original hide branch called setCardData path that never wrote — no-op kept
            }

            setElementData((prev) => mergeState(prev, next));
        });
    };

    let actionName = props?.a || '';
    if (elementData?.a != undefined) actionName = elementData.a;
    if (!actionName) return;

    let title = props?.title || '';
    if (elementData?.title != undefined) title = elementData.title;

    let disabled = false;
    if (elementData?.disabled != undefined) disabled = elementData.disabled;

    const ActionButton = pickActionButton(false, showAsButton);

    let connection = props.o;
    if (props.o === 'sys_friends') connection = 'sys_profiles_friends';
    if (props.o === 'sys_subscriptions') connection = 'sys_profiles_subscriptions';
    const icons = connectionIconSet(appSetting('social_actions', 'connection_ext'), connection);
    let icon;
    switch (actionName) {
        case 'ignore':
            if (buttonProps.onlyIcon) {
                title = '';
                icon = 'X';
            }
            break;
        case 'add':
            icon = icons.add;
            if (buttonProps.onlyIcon && icon) title = '';
            break;
        case 'sent':
            icon = icons.default;
            break;
    }

    if (props.params?.button_style) {
        // Size this label against the row, including sidebars on wide screens.
        // Text-only actions must stay visible even when the row is narrow.
        const iconLabel = buttonProps.onlyIcon ? (props.title || t('Remove')) : undefined;
        const responsive = props.params.profile_row && !!icon && !!title && !buttonProps.onlyIcon;
        return (
            <NeoButton
                label={title}
                image={icon}
                style={props.params.button_style}
                controlSize={props.params?.button_size}
                borderShape={props.params?.button_border_shape}
                width={props.params?.button_full_width ? 'fill' : 'auto'}
                accessibilityLabel={responsive ? title : iconLabel}
                classNames={responsive && Platform.OS === 'web' ? { text: 'hidden @xs/profile-row:block' } : undefined}
                onPress={(event) => doRecommendation(actionName, event)}
                disabled={disabled}
            />
        );
    }

    return (
        <ActionButton
            title={title}
            startDecorator={icon}
            onPress={(event) => doRecommendation(actionName, event)}
            disabled={disabled}
            {...buttonProps}
        />
    );
}
