/**
 * Connections — add/remove connection (friends, etc.) via TemplServiceConnections.
 *
 * Props:
 *   o, iid, cid     — connection target ids
 *   a, title        — current action key + label
 *   params          — overrides (+ on_do, on_done, button_style, hide_icon, …)
 *   mode            — 'dropdown-menu' | default
 *   primary         — button variant=primary
 */

import { useState } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';

import { appSetting, storageClear } from 'app/lib/util';
import { fetcher } from 'app/lib/fetcher';
import {
    mergeState,
    buildButtonProps,
    pickActionButton,
    resolveActionButtonFlags,
} from 'app/ui/molecules/objects/helpers';
import { useRouter, redirectTo } from 'app/lib/hooks/router';
import { useBottomSheetData } from 'app/context/bottomsheet';
import { components } from 'app/components/registry';
import { BlockByDataInt as BlockByData } from 'app/components/block';
import { View } from 'app/design/view';
import { connectionIconSet } from 'app/lib/connection-icons';
import { Modal, NeoButton } from 'app/design/controls';
import { patchFromReply } from 'app/lib/connection-patch';
import { applyConnectionPatch } from 'app/lib/connection-cache';

async function connectionRequest(o, iid, cid, action, params) {
    const body = { o, iid, cid, ...(params || {}) };
    const url =
        '/api.php?r=system/' +
        action +
        '/TemplServiceConnections&params[]=' +
        JSON.stringify(body);

    const response = await fetcher(url);
    // After the user clicks join/leave: update this button (and leave-redirect).
    // Page JSON is reloaded when the server connection socket arrives.
    const hasRedirect = !!response?.data?.redirect;
    // A refused action (UNA's `code` and `message`, e.g. the last admin leaving) changed nothing.
    const isRefused = !!response?.data?.code && !!response?.data?.message;
    const isReload = response?.data?.a != 'questionnaire' && !hasRedirect && !isRefused;
    if (isReload) storageClear();

    return response?.data;
}

export default function ElementConnections(props) {
    const { t } = useTranslation();
    const router = useRouter();
    const DropdownMenuItem = components['menu-item']['dropdown'];
    const { setBottomSheetData } = useBottomSheetData();

    const settings = appSetting('social_actions', 'connection');
    const params = { ...settings, ...props.params };

    const icons = connectionIconSet(settings, props?.o, { add: 'UserCheck', remove: 'UserX' });

    const { showAsButton } = resolveActionButtonFlags(params);
    const buttonProps = {
        ...buildButtonProps(props),
        hide_icon: props.params?.hide_icon,
        padding: props.params?.padding,
    };

    const [elementData, setElementData] = useState(false);
    const [modalContent, setModalContent] = useState(false);

    const applyResponse = (data) => {
        if (data?.a == 'questionnaire') {
            setModalContent({ content: data.data, designbox_id: 0 });
        } else if (!data?.redirect) {
            // Redirect leaves the page — don't flip title/action before navigation.
            setElementData((prev) => mergeState(prev, data));
            // The profile's cards in the loaded lists take the new counts and this button's state.
            applyConnectionPatch(patchFromReply(props.o, props.cid, data, 'connections'), { own: true });
        }

        if (typeof params?.on_done === 'function') params.on_done(data);
    };

    const request = async (action, actionParams) => {
        const data = await connectionRequest(
            props.o,
            props.iid,
            props.cid,
            action,
            actionParams
        );
        if (data?.redirect) {
            redirectTo(router, data.redirect);
            return;
        }
        applyResponse(data);
    };

    const doConnection = (actionName, event) => {
        if (event) event.preventDefault();
        if (typeof params?.on_do === 'function') params.on_do(actionName);
        request('perform', { a: actionName });
    };

    const closeModal = () => setModalContent(false);

    const onFormSubmittedAndValid = () => {
        setTimeout(() => {
            closeModal();
            doConnection('add');
        }, 100);
    };

    let actionName = props?.a || '';
    if (elementData?.a != undefined) actionName = elementData.a;

    let title = props?.title || '';
    if (elementData?.title != undefined) title = elementData.title;

    const ActionButton = pickActionButton(false, showAsButton);
    if (icons && !!icons[actionName] && buttonProps.hide_icon !== true) {
        buttonProps.startDecorator = icons[actionName];
    }

    const renderActionButton = (extraProps = {}) => {
        const actionIcon =
            buttonProps.hide_icon === true ? '' : icons?.[actionName];

        if (props.params?.button_style) {
            const neoButtonStyle = props.primary
                ? props.params?.button_primary_style || props.params.button_style
                : props.params.button_style;

            return (
                <NeoButton
                    label={title}
                    image={actionIcon}
                    style={neoButtonStyle}
                    controlSize={props.params?.button_size}
                    borderShape={props.params?.button_border_shape}
                    width={props.params?.button_full_width ? 'fill' : 'auto'}
                    {...extraProps}
                />
            );
        }

        return (
            <ActionButton title={title} {...buttonProps} {...extraProps} />
        );
    };

    if (props.mode == 'dropdown-menu') {
        return (
            <DropdownMenuItem
                item={{
                    title,
                    icon: icons[actionName],
                }}
                icon={icons[actionName]}
                handleSelect={(event) => {
                    // Overflow MenuItemEx is a React-node title — skips MenuBottomSheet's
                    // outer handleSelect that would dismiss the sheet.
                    if (Platform.OS !== 'web') {
                        setBottomSheetData(false);
                    }
                    doConnection(actionName, event);
                }}
            />
        );
    }

    return (
        <>
            {renderActionButton({
                onPress: (event) => doConnection(actionName, event),
            })}
            {modalContent ? (
                <Modal
                    title={t('Questionnaire')}
                    onVisible={modalContent}
                    onClose={closeModal}
                >
                    <View className="px-4">
                        <BlockByData
                            onFormEmpty={onFormSubmittedAndValid}
                            block={modalContent}
                        />
                    </View>
                </Modal>
            ) : null}
        </>
    );
}
