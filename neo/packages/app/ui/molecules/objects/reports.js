/**
 * Reports — report action (+ optional counter) with form modal and "who reported".
 *
 * Props (from backend / entity actions):
 *   system, object_id        — object id for TemplReportServices
 *   action                   — is_undo, is_reported, is_disabled, title
 *   counter                  — { count }
 *   params                   — overrides for social_actions.report (+ button_*)
 *   mode                     — 'text' | 'dropdown-menu' | default (button group)
 *   primary                  — button variant=primary
 *   onChangeTitle            — optional callback when title updates from API
 */

import { useState, useCallback } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';

import { appSetting } from 'app/lib/util';
import {
    objectKey,
    objectRequest,
} from 'app/ui/molecules/objects/helpers';
import { useObjectState } from 'app/lib/object-state';
import emitter, { EVENTS } from 'app/context/emitter';
import { playCue } from 'app/lib/sound';
import Form from 'app/components/form';
import { components } from 'app/components/registry';
import Profile from 'app/ui/molecules/profile/profile';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';
import {
    ButtonMenuGroupItem,
    ButtonsGroupMenu,
    Modal,
} from 'app/design/controls';

// ---------------------------------------------------------------------------
// Form / response helpers (report-specific)
// ---------------------------------------------------------------------------

function resolvePerformedBy(payload) {
    if (Array.isArray(payload?.performed_by)) return payload.performed_by;
    if (Array.isArray(payload?.items)) return payload.items;
    return [];
}

function getSelectDefaultValue(input) {
    const first = input?.values?.[0];
    if (!first) return '';
    return first.key ?? first.value ?? '';
}

function withDefaultSelectValues(formItem) {
    const typeInput = formItem?.data?.inputs?.type;
    if (!typeInput || typeInput.value) return formItem;

    const defaultType = getSelectDefaultValue(typeInput);
    if (!defaultType) return formItem;

    return {
        ...formItem,
        data: {
            ...formItem.data,
            inputs: {
                ...formItem.data.inputs,
                type: {
                    ...typeInput,
                    value: defaultType,
                },
            },
        },
    };
}

function getInputSetChildNames(field) {
    const fromChildren = Object.keys(field)
        .filter((key) => /^\d+$/.test(key))
        .sort((a, b) => Number(a) - Number(b))
        .map((key) => field[key]?.name)
        .filter(Boolean);

    if (fromChildren.length) return fromChildren;

    if (typeof field.values === 'string' && field.values) {
        return field.values
            .split(',')
            .map((name) => name.trim())
            .filter(Boolean);
    }

    return [];
}

function appendSubmitValue(params, name, value) {
    if (value !== undefined && value !== null && value !== '') {
        params[name] = value;
    }
}

function buildSubmitParams(reportForm, values, system, objectId) {
    const params = { s: system, o: objectId };
    const inputs = reportForm?.data?.inputs ?? {};

    Object.entries(inputs).forEach(([name, field]) => {
        if (!field || name === 'csrf_token') return;

        if (field.type === 'input_set') {
            getInputSetChildNames(field).forEach((childName) => {
                appendSubmitValue(params, childName, values?.[childName]);
            });
            return;
        }

        let value = values?.[name];
        if (field.type === 'select' && !value) {
            value = getSelectDefaultValue(field);
        }

        appendSubmitValue(params, name, value);
    });

    return params;
}

function resolveActionPayload(response) {
    const data = response?.data ?? response;
    if (!data) return null;

    if (Array.isArray(data)) {
        const actionItem = data.find(
            (item) => item?.is_reported !== undefined || item?.title
        );
        return actionItem?.data ?? actionItem ?? null;
    }

    if (data?.is_reported !== undefined || data?.title) return data;
    if (data?.action) return data.action;
    return data?.data ?? data;
}

/**
 * Why a submit failed: UNA's message, '' when it sent none (a reply that isn't UNA's JSON,
 * such as a PHP fatal), or null when the submit went through. A null response is a reply
 * that came after the viewer changed, which is dropped.
 */
function getSubmitError(response) {
    if (response === null) return null;
    if (typeof response?.error === 'string') return response.error;

    const data = response?.data;
    if (data === undefined || data === null) return '';
    if (Number(data.code)) return typeof data.message === 'string' ? data.message : '';
    return null;
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------

function reportStateFromProps(props) {
    const action = props?.action ?? {};
    return {
        action: {
            is_undo: action.is_undo === true,
            is_reported: action.is_reported === true,
            is_disabled: action.is_disabled === true,
            title: action.title ?? '',
        },
        counter: { count: Number(props?.counter?.count ?? 0) },
        ts: props?.ts,
    };
}

export default function ElementReports(props) {
    const { t } = useTranslation();
    const DropdownMenuItem = components['menu-item']['dropdown'];

    const system = props?.system;
    const objectId = props?.object_id;
    const isTextMode = props?.mode === 'text';
    const object_params = {
        service: 'TemplReportServices',
        system,
        objectId,
    };

    const settings = appSetting('social_actions', 'report') || {};
    const params = { ...settings, ...(props?.params || {}) };

    const [reportState, setReportState] = useObjectState(
        system && objectId ? objectKey(props.type, system, objectId) : null,
        props,
        reportStateFromProps
    );
    const actionState = reportState.action;
    const counterState = reportState.counter;
    const [reportForm, setReportForm] = useState(null);
    const [reportFormVisible, setReportFormVisible] = useState(false);
    const [performedByVisible, setPerformedByVisible] = useState(false);
    const [performedBy, setPerformedBy] = useState([]);
    const [loading, setLoading] = useState(false);
    const [submitError, setSubmitError] = useState(null);

    const iconName = isTextMode
        ? ''
        : settings?.[system]?.icon !== undefined
          ? settings[system].icon
          : 'AlertCircle';

    const showCounter = counterState.count > 0;

    // Reports button props differ from generic buildButtonProps (text mode / platform)
    const buttonProps = {
        variant: props?.primary
            ? 'primary'
            : isTextMode
              ? 'custom'
              : params?.button_variant,
        size: isTextMode
            ? Platform.OS === 'web'
                ? 'sm'
                : 'base'
            : params?.button_size,
        classTextName:
            Platform.OS === 'web' ? '' : ' font-medium text-muted-foreground ',
        rounded: params?.button_rounded,
        fullWidth: params?.button_full_width,
        showTitleFromSize: params?.button_show_title_from_size,
        ring: params?.button_ring,
    };

    const applyActionResponse = useCallback(
        (payload) => {
            if (!payload) return;

            setReportState((prev) => {
                // A late response keeps the newer counter (see mergeState).
                const older = payload?.ts !== undefined && prev.ts !== undefined && payload.ts < prev.ts;
                return {
                    action: {
                        ...prev.action,
                        is_reported: payload?.is_reported ?? prev.action.is_reported,
                        is_disabled: payload?.is_disabled ?? prev.action.is_disabled,
                        title: payload?.title ?? prev.action.title,
                    },
                    counter:
                        payload?.counter?.count !== undefined && !older
                            ? { count: Number(payload.counter.count || 0) }
                            : prev.counter,
                    ts: older ? prev.ts : (payload?.ts ?? prev.ts),
                };
            });

            if (typeof props?.onChangeTitle === 'function' && payload?.title) {
                props.onChangeTitle(payload.title);
            }
        },
        [props, setReportState]
    );

    const closeReportForm = useCallback(() => {
        setReportFormVisible(false);
        setReportForm(null);
        setSubmitError(null);
    }, []);

    const fetchReportForm = useCallback(async () => {
        if (!system || !objectId || loading || actionState.is_disabled) return;

        try {
            setLoading(true);
            const response = await objectRequest(object_params, 'do');
            const formItem = response?.data;

            if (formItem?.type === 'form' && formItem?.data) {
                setReportForm(withDefaultSelectValues(formItem));
                setReportFormVisible(true);
            }
        } finally {
            setLoading(false);
        }
    }, [system, objectId, loading, actionState.is_disabled]);

    const onReportFormSubmit = useCallback(
        async (_formData, values) => {
            if (!system || !objectId || !reportForm || loading) return;

            // The form stays open with what was entered when UNA refuses or fails.
            const fail = (message) => {
                setSubmitError(message || t('Something went wrong'));
                playCue('error');
            };

            try {
                setLoading(true);
                setSubmitError(null);
                const submitParams = buildSubmitParams(
                    reportForm,
                    values,
                    system,
                    objectId
                );
                const response = await objectRequest(object_params, 'do', submitParams);
                const error = getSubmitError(response);
                if (error !== null) {
                    fail(error);
                    return;
                }
                applyActionResponse(resolveActionPayload(response));

                if (values?.sys == 'bx_tasks_time') {
                    emitter.emit(EVENTS.taskTimer, {
                        id: values.timer_id,
                        action: 'log',
                    });
                }

                closeReportForm();
            } catch {
                // The request never got an answer (offline, a timeout).
                fail('');
            } finally {
                setLoading(false);
            }
        },
        [system, objectId, reportForm, loading, applyActionResponse, closeReportForm, t]
    );

    const undoReport = useCallback(async () => {
        if (!system || !objectId || loading) return;

        try {
            setLoading(true);
            const response = await objectRequest(object_params, 'do');
            applyActionResponse(resolveActionPayload(response));
        } finally {
            setLoading(false);
        }
    }, [system, objectId, loading, applyActionResponse]);

    const getPerformedBy = useCallback(async () => {
        if (!system || !objectId || loading || counterState.count <= 0) return;

        try {
            setLoading(true);
            const response = await objectRequest(object_params, 'get_performed_by');
            const payload = response?.data ?? response;
            setPerformedBy(resolvePerformedBy(payload));
            setPerformedByVisible(true);
        } finally {
            setLoading(false);
        }
    }, [system, objectId, loading, counterState.count]);

    const handleActionPress =
        actionState.is_undo && actionState.is_reported
            ? undoReport
            : fetchReportForm;

    const reportFormModal = reportForm ? (
        <Modal
            title={t('Report')}
            onVisible={reportFormVisible}
            onClose={closeReportForm}
        >
            <View className="p-4 sm:p-0 gap-y-3">
                {submitError ? (
                    <Text role="alert" className="text-sm text-destructive">
                        {submitError}
                    </Text>
                ) : null}
                <Form
                    key={reportForm.name}
                    {...reportForm}
                    onFormSubmit={onReportFormSubmit}
                />
            </View>
        </Modal>
    ) : null;

    const performedByModal = (
        <Modal
            title={t('Reports')}
            onVisible={performedByVisible}
            onClose={() => setPerformedByVisible(false)}
        >
            <View className="p-2 gap-y-4 overflow-y-auto text-muted-foreground">
                {performedBy.map((user, index) => (
                    <View key={user.id ?? `${user.name ?? 'user'}-${index}`}>
                        <Profile {...user} />
                    </View>
                ))}
                {performedBy.length === 0 ? (
                    <Text>{t('No reports yet')}</Text>
                ) : null}
            </View>
        </Modal>
    );

    if (props.mode === 'dropdown-menu') {
        return (
            <>
                <DropdownMenuItem
                    disabled={actionState.is_disabled || loading}
                    counter={showCounter ? counterState.count : ''}
                    handleCounter={getPerformedBy}
                    item={{ title: actionState.title, icon: iconName }}
                    icon={iconName}
                    handleSelect={handleActionPress}
                />
                {reportFormModal}
                {performedByModal}
            </>
        );
    }

    const groupButtons = [
        <ButtonMenuGroupItem
            key="report-action"
            startDecorator={iconName}
            title={actionState.title}
            onPress={handleActionPress}
            disabled={actionState.is_disabled || loading}
        />,
    ];

    if (showCounter) {
        groupButtons.push(
            <ButtonMenuGroupItem
                key="report-counter"
                title={String(counterState.count)}
                onPress={getPerformedBy}
                disabled={loading}
            />
        );
    }

    return (
        <View
            className={
                actionState.is_undo && actionState.is_reported ? ' undo' : ' do'
            }
        >
            <ButtonsGroupMenu {...buttonProps}>{groupButtons}</ButtonsGroupMenu>
            {reportFormModal}
            {performedByModal}
        </View>
    );
}
