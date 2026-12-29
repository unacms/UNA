import { useLayoutSettings } from 'app/context/layout-settings';
import { Suspense, useEffect, useState, useMemo, useCallback, useId, useRef } from 'react';
import { useForm, FormProvider } from 'react-hook-form';
import { getFormFieldByData, isFormResponseComplete, normalizeFormResponseData, updateFormDirtyState, isFormUnsavedCloseGuardSkipped, formHasPendingUploads, clearFormPendingUploads, formResponseHasFieldErrors, FILES_FIELD_MIRRORS } from 'app/lib/form/form-helpers'
import { dispatchFormSubmit, finishFormResponseEffect, formRedirectPath } from 'app/lib/form/submit-lifecycle'
import { formDataValue } from 'app/lib/form/form-data-value'
import { getDefaultPasteStorageKey } from 'app/components/form-fields/media-attachments'
import { markFormBaseline } from 'app/lib/form/use-form-field'
import { getFormInitialValues } from 'app/lib/form/form-initial-values'
import { selectorInitialValue } from 'app/lib/form/field-initial-values'
import { isFileFieldKey } from 'app/lib/form/file-fields'
import { View, Row } from 'app/design/view'
import { components } from 'app/components/registry';
import { FeedbackHaptics, appSetting, isNumeric, isObjectsEqual, decodeText, stripTags } from 'app/lib/util';
import { playCue } from 'app/lib/sound';
import { sessionCacheGet, sessionCacheSet, storageClear } from 'app/lib/util/storage';
import { getPageData } from 'app/lib/util/page-data';
import { useCurrentUserStore } from 'app/context/user';
import { clearClientSessionState } from 'app/lib/platform/session-cleanup';
import { Platform } from 'react-native';
import emitter, { EVENTS } from 'app/context/emitter';
import { FormInstanceProvider } from 'app/context/form-instance';
import { useDebouncer } from '@tanstack/react-pacer'
import { NeoButton } from 'app/design/controls';
import useFetchForm from 'app/lib/hooks/use-fetch-form'
import { FormError, fieldShowsCaption } from 'app/components/form-fields/_field'
import { resolveLabelStyle, resolveRequiredMark } from 'app/lib/form/label-style'
import { drawnFields } from 'app/lib/form/form-field-list'
import { useTranslation } from 'react-i18next'
import { useRouter, usePathname, redirectTo, useIsFocused } from 'app/lib/hooks/router'
import { getTabKeyFromPathname } from 'app/lib/navigation/tab-history'
import { inplaceField, useInplaceFormDisplay } from 'app/components/elements/inplace-edit/inplace-form';

const isWeb = Platform.OS === 'web';

const LOGIN_FORM = 'sys_login';
const LOGIN_USER_RETRY_DELAYS_MS = [0, 700, 1500];

/**
 * Native: after a successful login, make sure the app switches to the signed-in user even if the
 * redirected page renders before (or without) the new session. Resolves once the user is set or
 * the retries are over; does nothing when a user is already set.
 */
async function ensureLoggedInUser() {
    for (const delay of LOGIN_USER_RETRY_DELAYS_MS) {
        if (delay) await new Promise((resolve) => setTimeout(resolve, delay));
        const { currentUser, setCurrentUser } = useCurrentUserStore.getState();
        if (currentUser?.id) return;
        try {
            const page = await getPageData('home', false, { maxAttempts: 1, silent: true });
            const user = page?.data?.user;
            if (user?.id) {
                const now = useCurrentUserStore.getState().currentUser;
                if (!now?.id) {
                    // The same cleanup as root.js does on login.
                    clearClientSessionState();
                    setCurrentUser(user);
                    storageClear();
                }
                return;
            }
        } catch {
            // try again after the next delay
        }
    }
}
const EMPTY_WATCH = {};

function FormProviders({ instanceId, methods, children }) {
    return (
        <FormInstanceProvider instanceId={instanceId}>
            <FormProvider {...methods}>
                {children}
            </FormProvider>
        </FormInstanceProvider>
    );
}

// A form mapped by name wins; otherwise UNA's `form_type` (module entry forms) picks the layout.
function getFormType(name, formType) {
    return components['form'][String(name)] ?? (formType ? components['form'][String(formType)] : undefined)
}

function getFormFieldList(name, inputs, handleSubmit, isInitial = false, lastChangedField, saveOnChanges, formProps, formType) {

    const ElementForm = getFormType(name, formType);

    if ('undefined' !== typeof ElementForm && isInitial) {
        return;
    }

    if (!inputs) {
        return;
    }

    const defaultStorageKey = getDefaultPasteStorageKey(inputs)

    return Object.keys(inputs).map(function (key) {
        return getFormFieldByData(
            inputs[key],
            handleSubmit,
            'default',
            {
                ...formProps,
                form_name: name,
                last_changed: lastChangedField,
                saveOnChanges: saveOnChanges,
                ...(defaultStorageKey && key === defaultStorageKey ? { asDefaultStorage: true } : null),
            },
            key
        )
    });
}

const checkInputType = (name, form_name, input_name) => {
    const setting = appSetting('forms', name + '_control_names');
    if (setting && (setting.includes(form_name + '_' + input_name) || setting.includes('*_' + input_name)))
        return true;

    return false;
}

/**
 * One Suspense boundary for the form and its fields, which are code-split without boundaries of
 * their own (form-fields/_map.js). A server-rendered form hydrates with all its fields at once, and
 * a field whose code is still loading (a form opened by a click) blanks only this form, not the page.
 */
export default function Form(props) {
    return (
        <Suspense fallback={null}>
            <FormContent {...props} />
        </Suspense>
    );
}

function FormContent({
    layout,
    data: initedData,
    name: formName,
    onFormEmpty,
    onFormSubmit: onFormSubmitInternal,
    formProps: initedFormProps,
    resetOnSubmit,
    isSubmit,
    onChange,
    saveOnChanges,
    exProps,
    request,
    url,
    form_type: formType,
}) {
    const { t } = useTranslation();
    const { densityPref } = useLayoutSettings();
    const compact = densityPref === 'compact' ? appSetting('forms', 'compact') : undefined;
    const fieldGap = compact?.field_gap ?? appSetting('forms', 'field_gap');
    const router = useRouter();
    const pathname = usePathname();
    const isAutoChange = !!onChange;
    const { auto_focus, ...formProps } = initedFormProps ?? {};

    const { ...methods } = useForm({ mode: 'onChange' });
    // Proxy formState: only accessed properties subscribe. Reading isDirty on a
    // 30-field form (playground, create) re-renders the whole tree on every
    // setValue and can loop with editors that sync HTML back into RHF.
    const formInstanceId = useId();
    // Avoid double navigation if the response effect re-runs with the same redirect.
    const redirectedUriRef = useRef(null);

    const [postData, setPostData] = useState(null);

    const [formBundle, setFormBundle] = useState({
        form: initedData,
        extra: null,
        response: null,
        //request: request,
    });

    const name = formBundle.form?.params?.display?.includes('_delete') ? '' : (formName || formBundle.form?.params?.display)
    // The operator's edit mode marks the fields from Studio for its overlay, as UNA's site (inplace-form.tsx).
    const inplaceDisplay = useInplaceFormDisplay(formBundle.form, formName);

    const skipUnsavedCloseGuard =
        exProps?.skipUnsavedCloseGuard === true || isFormUnsavedCloseGuardSkipped(name);
    const trackUnsavedDirty = !skipUnsavedCloseGuard && !isAutoChange;
    const isSubmitted = methods.formState.isSubmitted;
    const isSubmitSuccessful = methods.formState.isSubmitSuccessful;
    const isDirty = trackUnsavedDirty ? methods.formState.isDirty : false;

    useEffect(() => {
        // Auto-change forms (filters etc.) persist on every change, so they can
        // never hold unsaved changes — never let them block closing.
        if (!trackUnsavedDirty) {
            updateFormDirtyState(formInstanceId, false);
            return () => updateFormDirtyState(formInstanceId, false);
        }
        const dirty = isDirty && !isSubmitSuccessful;
        updateFormDirtyState(formInstanceId, dirty);
        return () => updateFormDirtyState(formInstanceId, false);
    }, [formInstanceId, isDirty, isSubmitSuccessful, trackUnsavedDirty]);

    // Pending uploads live in a module Map keyed by useId() — that id is often
    // reused when Create Post remounts, so orphaned ids would stick Publish in
    // loading until a full page refresh. Clear markers only (do not abort
    // network): ImagePicker remounts resume via uploadId + inFlightUploadIds.
    useEffect(() => {
        return () => clearFormPendingUploads(name, formInstanceId);
    }, [name, formInstanceId]);

    const { data: dynamicData, error: submitError, outcome: submitOutcome } = useFetchForm(request?.url, postData);
    // A new submit may redirect to the same uri again (a form that stays mounted, e.g. login retried).
    useEffect(() => {
        redirectedUriRef.current = null;
    }, [postData]);
    // A submit whose result makes no sound: the `isSubmit` auto-submit.
    const quietResultRef = useRef(false);

    useEffect(() => {
        if (submitOutcome?.kind === 'error' || submitOutcome?.kind === 'aborted') {
            emitter.emit(EVENTS.form(name), { action: 'received', formInstanceId });
        }
    }, [submitOutcome, name, formInstanceId]);

    // The result of a submit: subtle success once UNA takes it, error when it
    // rejects it (field errors, or a message with a non-zero code). A message
    // without a code can say either, so it plays nothing unless a redirect or
    // reload says the form went through. The next step of a wizard is neither.
    // Filter forms and forms that save every change stay quiet: their controls
    // sound already.
    useEffect(() => {
        if (!dynamicData && !submitError) return;
        const quiet = quietResultRef.current || isAutoChange || saveOnChanges;
        quietResultRef.current = false;
        if (quiet) return;
        const items = normalizeFormResponseData(dynamicData?.data);
        const message = items.find((item) => item?.type === 'msg');
        const hasCode = message?.code !== undefined && message?.code !== null;
        if (submitError || formResponseHasFieldErrors(dynamicData?.data) || (hasCode && Number(message.code) !== 0)) {
            playCue('error');
            return;
        }
        if (message && !hasCode && !items.some((item) => item?.type === 'redirect' || item?.reload)) return;
        const formItem = items.find((item) => item?.type === 'form');
        const nextDisplay = formItem?.data?.params?.display || formItem?.name;
        const currentDisplay = formName || formBundle.form?.params?.display;
        if (nextDisplay && currentDisplay && nextDisplay !== currentDisplay) return;
        playCue('success', { emphasis: 'subtle' });
    // eslint-disable-next-line react-hooks/exhaustive-deps -- once per reply
    }, [dynamicData, submitError]);

    // update state when form is submitted
    const onFormSubmit = onFormSubmitInternal ?? ((formData, d) => {
        if (request?.url) {
            setPostData(formData);
        }
    });
    useEffect(() => {

        if (!dynamicData) {

            // No dynamic data — revert to original
            setFormBundle(prev => ({
                ...prev,
                form: initedData,
                extra: null,
                response: null,
            }));
            return;
        }

        const rawData = dynamicData.data;
        // Login succeeded (native): the form reports its response once the user is switched,
        // so the button stays busy until then.
        let pendingLogin = null;

        finishFormResponseEffect({
            rawData,
            formInstanceId,
            emit: (payload) => {
                const send = () => emitter.emit(EVENTS.form(name), payload);
                if (pendingLogin) pendingLogin.finally(send);
                else send();
            },
            run: () => {
                if (isFormResponseComplete(rawData)) {
                    setFormBundle(prev => ({
                        ...prev,
                        form: { ...prev.form, completed: Date.now() },
                        extra: null,
                        response: null,
                    }));
                    return;
                }

                const items = normalizeFormResponseData(rawData);

                if (!items.length) return;

                const formItem = items.find(item => item?.type === 'form');
                const redirectItem = items.find(item => item?.type === 'redirect');
                // Prefer non-redirect extras for Element rendering; redirect is handled below
                // (formOnly modals close before ElementRedirect can run its effect).
                const otherItem = items.find(
                    item => item?.type && item?.type !== 'form' && item?.type !== 'redirect'
                );
                // hide_on_msg: replace form only when response is msg-only (success).
                // If UNA also returns a form (validation errors), keep the form and drop the msg.
                const hideOnMsg = !!(appSetting('forms', name) || {}).hide_on_msg;

                if (redirectItem) {
                    const uri = formRedirectPath(
                        redirectItem.data?.uri,
                        name,
                        isWeb && name === LOGIN_FORM ? window.location.search : '',
                        appSetting('messenger', 'url')
                    );
                    if (redirectedUriRef.current !== uri) {
                        redirectedUriRef.current = uri;
                        redirectTo(router, uri, getTabKeyFromPathname(pathname));
                        if (!isWeb && name === LOGIN_FORM) pendingLogin = ensureLoggedInUser();
                    }
                }

                setFormBundle(prev => {
                    const nextForm = formItem?.data
                        ? { ...formItem.data, updated: Date.now() }
                        : { ...prev.form, updated: Date.now() };

                    const nextResponse = formItem?.response ?? prev.response;
                    // Redirect is navigated above — do not mount ElementRedirect (double nav /
                    // formOnly unmount race). Keep msg and other extras as usual.
                    const nextExtra = hideOnMsg && formItem && formResponseHasFieldErrors(rawData)
                        ? null
                        : (otherItem ?? (redirectItem ? null : prev.extra));

                    // Optional: skip setState when nothing actually changed
                    const isSameForm = isObjectsEqual(prev.form, nextForm);
                    const isSameExtra = isObjectsEqual(prev.extra, nextExtra);
                    const isSameResponse = prev.response === nextResponse;

                    if (isSameForm && isSameExtra && isSameResponse) {
                        return prev;
                    }

                    return {
                        ...prev,
                        form: nextForm,
                        extra: nextExtra,
                        response: nextResponse,
                    };
                });
            },
        });
    }, [dynamicData, initedData, formInstanceId, name, router, pathname]);

    useEffect(() => {
        if (!onFormEmpty || !dynamicData) return;
        if (isFormResponseComplete(dynamicData.data)) {
            onFormEmpty();
            return;
        }
        // Modal / formOnly: UNA often returns msg, redirect, or the same form
        // again with no field errors — treat those as done so parents can reload.
        // A different form (wizard / next step) must keep the modal open.
        if (!exProps?.formOnly) return;

        const items = normalizeFormResponseData(dynamicData.data);
        if (!items.length) {
            onFormEmpty();
            return;
        }

        const formItem = items.find((item) => item?.type === 'form');
        const nextDisplay = formItem?.data?.params?.display || formItem?.name;
        const currentDisplay = formName || formBundle.form?.params?.display;
        const isNextStepForm =
            !!formItem &&
            !!nextDisplay &&
            !!currentDisplay &&
            nextDisplay !== currentDisplay;
        if (isNextStepForm) return;

        if (formResponseHasFieldErrors(dynamicData.data)) return;

        const done = items.some(
            (item) =>
                item?.type === 'msg' ||
                item?.type === 'redirect' ||
                item?.type === 'form'
        );
        if (done) onFormEmpty();
    }, [onFormEmpty, dynamicData, exProps?.formOnly, formName, formBundle.form?.params?.display]);

    const { processedInputs, defaultValues } = useMemo(() => {
        const dv = {};
        const processed = {};

        const inputs = formBundle.form?.inputs;
        if (!inputs) {
            return { processedInputs: null, defaultValues: dv };
        }

        const inputKeys = Object.keys(inputs);
        let isAutofocusEnabledForForm = auto_focus === true;

        for (const key of inputKeys) {
            const src = inputs[key];
            if (!src) continue;

            // Copy — do NOT mutate the original
            const input = { ...src };

            // switcher/checkbox: false > value = 0
            if (
                (input.type === 'switcher' || input.type === 'checkbox') &&
                input.checked === false
            ) {
                input.value = 0;
            }

            // autofocus only the first text/textarea field
            if (input.type === 'text' || input.type === 'textarea') {
                if (isAutofocusEnabledForForm) {
                    input.auto_focus = true;
                    isAutofocusEnabledForForm = false;
                } else {
                    input.auto_focus = false;
                }
            }

            // visibility / selector
            ['visibility', 'selector'].forEach(type => {
                if (checkInputType(type, name, input.name)) {
                    input.origtype = input.origtype || input.type;
                    input.type = type;
                }
            });

            // Plain textareas are stored with HTML entities (&quot; etc.): show them as characters.
            // Strict scope: only `&name;`, so `?a=1&copy=2` stays as is.
            if (
                input.type === 'textarea' &&
                ![1, 2, 3].includes(Number(input.html)) &&
                typeof input.value === 'string'
            ) {
                input.value = decodeText(input.value, { scope: 'strict' });
            }

            // defaultValues — price comes as `{ value, currency }` from UNA API
            if (input.type === 'price') {
                const amount =
                    input.value != null && typeof input.value === 'object'
                        ? input.value.value
                        : input.value;
                dv[key] = amount == null || amount === '' ? '' : String(amount);
            } else if (input.value || input.value === 0) {
                dv[key] = input.value;
            }

            processed[key] = input;
        }

        return { processedInputs: processed, defaultValues: dv };
    }, [formBundle.form?.inputs, auto_focus, name]);

    useEffect(() => {
        if (!processedInputs) return;
    
        Object.entries(processedInputs).forEach(([key, input]) => {
            if (!input?.error) return;
            const message = Array.isArray(input.error) ? input.error[0] : input.error;
            const link = Array.isArray(input.error) ? input.error[1] : null;
            if (message) {
                methods.setError(key, {
                    type: 'server',
                    message,
                    ...(link && { link }),
                });
            }
        });
    // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [processedInputs]);

    // Form default values = every field's untouched value (field-initial-values),
    // set as soon as the form data arrives — code-split fields may not have
    // loaded yet, so isDirty must not depend on what has mounted. RHF does not
    // merge a field's own defaultValue into the form defaults. Types without an
    // initial-value rule keep what they hold now; later ones baseline themselves
    // at mount (useFieldController).
    const isFirstResetRef = useRef(true);
    useEffect(() => {
        if (!processedInputs) return;
        const initialValues = getFormInitialValues(processedInputs);

        if (isFirstResetRef.current) {
            isFirstResetRef.current = false;
            methods.reset({ ...methods.getValues(), ...initialValues }, {
                keepErrors: true,
                keepTouched: true,
                keepIsSubmitted: true,
                keepSubmitCount: true,
            });
            markFormBaseline(methods.control);
            return;
        }
        if (!formBundle?.form?.updated) return;

        const legacyValues = Object.keys(processedInputs).reduce((result, key) => {
            const input = processedInputs[key];
            if (input?.value || input?.value === 0) {
                result[key] = input.value;
            } else if (input?.type === 'switcher' || input?.type === 'checkbox') {
                result[key] = input.checked ? input.value : '0';
            } else {
                result[key] = '';
            }
            return result;
        }, {});
        const values = { ...legacyValues, ...initialValues };

        // Validation errors: UNA re-renders the form without the files uploaded for this
        // submit, so keep what the files fields (and the ids they mirror) hold now.
        if (formResponseHasFieldErrors(dynamicData?.data)) {
            for (const [key, input] of Object.entries(processedInputs)) {
                if (input?.type !== 'files') continue;
                for (const k of [key, FILES_FIELD_MIRRORS[key]]) {
                    if (k) values[k] = methods.getValues(k) ?? '';
                }
                for (const [k, v] of Object.entries(methods.getValues())) {
                    if (isFileFieldKey(input.file_fields, k)) values[k] = v;
                }
            }
        }

        // No keepDefaultValues: the server-provided values become the new baseline,
        // so a just-updated (untouched) form is not treated as dirty by the
        // unsaved-changes close guard.
        methods.reset(values);
        methods.clearErrors();
    // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [processedInputs, formBundle?.form?.updated]);

    const { csrf_token, ...restDefaultValues } = defaultValues;
    // Include page url (not uri — uri can be shared across different pages) so
    // auto-change filter drafts do not bleed between routes.
    const cacheKey = `${formName}_${request?.url || false}_${url || ''}`;

    const onSubmit = async d => {
        FeedbackHaptics('Medium')
        const formData = new FormData();
        Object.keys(d).map(function (key) {
            formData.append(key, formDataValue(d[key]));
            //if (processedInputs[key])
            //      processedInputs[key].value = d[key];
        });
        await onFormSubmit(formData, d);
    }

    const onError = async d => {
        // A field failed validation before the submit left the browser.
        playCue('error', { emphasis: 'subtle' });
    }


    useEffect(() => {
        if (methods.formState.isSubmitSuccessful) {
            if (resetOnSubmit)
                methods.reset();
        }
    }, [methods.formState, methods.submittedData, methods.reset]);

    const requestUrl = request?.url;
    const _handleSubmit = useMemo(
        () =>
            methods.handleSubmit(
                async (data) => {
                    await dispatchFormSubmit({
                        hasPendingUploads: formHasPendingUploads(name, formInstanceId),
                        hasCustomHandler: !!onFormSubmitInternal,
                        hasRequestUrl: !!requestUrl,
                        formInstanceId,
                        emit: (payload) => emitter.emit(EVENTS.form(name), payload),
                        submit: () => onSubmit(data),
                    });
                },
                onError
            ),
        [methods, name, formInstanceId, onSubmit, onError, onFormSubmitInternal, requestUrl]
    );

    const handleKeyUp = useCallback((event) => {
        if (event.key !== 'Enter' && event.keyCode !== 13) return;
        // TipTap is a DIV; after submit it blurs and keyup lands on BODY,
        // which used to submit the now-empty comment form a second time.
        if (event.target?.tagName !== 'INPUT') return;
        _handleSubmit();
    }, [_handleSubmit]);

    useEffect(() => {
        if (isWeb) {
            window.addEventListener('keyup', handleKeyUp);
            return () => {
                window.removeEventListener('keyup', handleKeyUp);
            };
        }
    }, [handleKeyUp]);

    useEffect(() => {
        if (!formBundle?.form?.reset) return;
        if (defaultValues['cmt_parent_id'] === undefined) return;

        const id = setTimeout(() => {
            methods.setValue('cmt_parent_id', defaultValues['cmt_parent_id']);
        }, 100);

        return () => clearTimeout(id);
    }, [formBundle?.form?.reset, defaultValues['cmt_parent_id'], methods]);


    useEffect(() => {
        if (isSubmit) {
            quietResultRef.current = true;
            _handleSubmit();
        }
    }, [isSubmit, _handleSubmit]);

    // Field links (`forms.field_links`): a person's edit of a trigger field sets dependent fields.
    // Only `type === 'change'` (their input), so server prefill / reset / setValue never trigger it.
    const formDisplay = formBundle.form?.params?.display;
    const { watch: watchForm, setValue: setFormValue } = methods;
    useEffect(() => {
        const links = appSetting('forms', 'field_links')?.[formDisplay];
        if (!Array.isArray(links) || !links.length) return undefined;
        const sub = watchForm((values, { name: changed, type }) => {
            if (type !== 'change' || !changed) return;
            // Only a non-empty edit counts (clearing a field shouldn't turn anything on).
            const text = stripTags(String(values[changed] ?? '')).replaceAll('&nbsp;', ' ').trim();
            if (!text) return;
            links.forEach(({ on, set }) => {
                if (!on?.includes(changed) || !set) return;
                Object.keys(set).forEach((target) => {
                    if (values[target] != set[target]) setFormValue(target, set[target], { shouldDirty: true });
                });
            });
        });
        return () => sub.unsubscribe();
    }, [formDisplay, watchForm, setFormValue]);

    // watch() subscribes the whole Form to every field write. Only filter
    // (onChange) forms need that; kitchen-sink / regular submit forms do not.
    const allFields = isAutoChange ? methods.watch() : EMPTY_WATCH;
    const fieldsDebouncer = useDebouncer((fields) => {
        sessionCacheSet('form:' + cacheKey, fields);
        onChange(fields);
    }, { wait: 500 });

    // watch() returns a new object on every render, so compare deeply and
    // schedule only real changes. The first values go out at once.
    const lastFieldsRef = useRef(null);
    useEffect(() => {
        if (!isAutoChange || !onChange || Object.keys(allFields).length === 0) return;
        if (isObjectsEqual(lastFieldsRef.current, allFields)) return;
        const isFirst = lastFieldsRef.current === null;
        lastFieldsRef.current = allFields;
        fieldsDebouncer.maybeExecute(allFields);
        if (isFirst) fieldsDebouncer.flush();
    });

    // A filter form shows the filters another block sets on the page (the AI search block):
    // the conductor applies them to the list, the form only takes the values. Fields the
    // filters leave out go back to their initial values, unless `merge` keeps them.
    // Subscribed once per form: `methods` and the debouncer are new objects on every render, and
    // a re-subscription in the same commit as the block's emit would miss the event.
    const { reset: resetForm, getValues: getFormValues } = methods;
    const fieldsDebouncerRef = useRef(fieldsDebouncer);
    // native tabs keep their pages mounted: only the focused page's form takes the filters,
    // like the conductor's own listener (isFocusedRef in useConductorFilters)
    const isFocused = useIsFocused();
    const isFocusedRef = useRef(isFocused);
    useEffect(() => {
        fieldsDebouncerRef.current = fieldsDebouncer;
        isFocusedRef.current = isFocused;
    });
    useEffect(() => {
        if (!isAutoChange || !processedInputs) return;
        const sub = emitter.addListener(EVENTS.conductor, (payload) => {
            if (payload?.action !== 'filters' || !isFocusedRef.current) return;
            const values = payload.values && typeof payload.values === 'object' ? payload.values : {};
            const current = getFormValues();
            let base = current;
            if (!payload.merge) {
                // values a field adds besides its own (location_lat, location_country, …) have no
                // initial value: empty them too, or the old place stays in the filters
                base = {};
                Object.keys(current).forEach((key) => {
                    base[key] = Array.isArray(current[key]) ? [] : '';
                });
                Object.assign(base, getFormInitialValues(processedInputs));
            }
            const next = { ...base };
            Object.keys(values).forEach((key) => {
                // a field that holds a list (selector, checkbox set) takes a single value as a list
                // of string keys: a language comes as "1", the selector holds ["1"]
                next[key] = Array.isArray(base[key]) ? selectorInitialValue(values[key]) : values[key];
            });
            resetForm(next, { keepDefaultValues: true });
            // the list has these filters already: do not send them back through onChange
            lastFieldsRef.current = getFormValues();
            fieldsDebouncerRef.current.cancel();
            sessionCacheSet('form:' + cacheKey, lastFieldsRef.current);
        });
        return () => sub.remove();
    }, [isAutoChange, processedInputs, resetForm, getFormValues, cacheKey]);


    
    useEffect(() => {
        if (isAutoChange && onChange) {
            if (!processedInputs) return
            const raw = cacheKey ? sessionCacheGet('form:' + cacheKey) : null
            if (raw) {
                const draft = typeof raw === 'string' ? JSON.parse(raw) : raw
                const current = methods.getValues();
                const updates = {};

                const keysWithHtml = Object.keys(processedInputs).filter(
                    (key) => processedInputs[key].html > 0
                );

                keysWithHtml.forEach((key) => { // HUCK FOR rtf inputs
                    if (draft[key] !== undefined) {
                        // updates[key] = '<!--INITED-->' + draft[key];
                    }
                });
                methods.reset({ ...current, ...draft, ...updates }, { keepDefaultValues: true });
            }
        }
    }, [isAutoChange, onChange, cacheKey, processedInputs]);


    const filteredInputs = useMemo(() => {
        if (!processedInputs) return null;
        if (!isAutoChange) return processedInputs;

        const result = {};

        Object.entries(processedInputs).forEach(([key, input]) => {
            if (!input || typeof input !== 'object') return;

            if (input.type === 'submit') return;
            if (input.name === 'csrf_token') return;

            result[key] = input;
        });

        return result;
    }, [processedInputs, isAutoChange]);

    // Reset a single-use challenge once per request outcome. RHF's submit count also
    // changes when the form is reset with server errors and would render it twice.
    const renderInputs = filteredInputs?.captcha?.type === 'captcha'
        ? { ...filteredInputs, captcha: { ...filteredInputs.captcha, attempt: submitOutcome?.id } }
        : filteredInputs;
    let inputs = getFormFieldList(name, renderInputs, _handleSubmit, true, null, saveOnChanges, formProps, formType);

    if (inputs?.length) {
        inputs = drawnFields(inputs);

        const lastNonHiddenIndexFromEnd = [...inputs].reverse().findIndex(
            input => input.props?.type !== 'hidden'
        );

        const lastNonHiddenIndex = lastNonHiddenIndexFromEnd === -1 ? -1 : inputs.length - 1 - lastNonHiddenIndexFromEnd;

        // One style for the whole form, set in UNA; fields that can't float a label keep it above.
        const labelStyle = resolveLabelStyle(formBundle.form?.params?.label_style, [name, formBundle.form?.params?.display]);
        const requiredMark = resolveRequiredMark(formBundle.form?.params?.required_mark);

        inputs = inputs.map((input, index) => ({
            ...input,
            props: {
                ...input.props,
                form_layout: layout,
                label_style: labelStyle,
                required_mark: requiredMark,
                use_caption_as_placeholder:
                    input.props.use_caption_as_placeholder ??
                    appSetting('forms', 'without_captions').includes(name),
                ...(index === lastNonHiddenIndex && { noPadding: true }),
            },
        }));
        // Fields beside a label column only where some field has a label (not a block's text edited in place). A
        // switcher's or a checkbox's label is its own, but its control keeps to the column as before.
        const captionColumn = inputs.some((input) => {
            const props = input.props || {};
            return props.type !== 'hidden' && (fieldShowsCaption(props) || (['switcher', 'checkbox'].includes(props.type) && !!props.caption));
        });
        if (!captionColumn) inputs = inputs.map((input) => ({ ...input, props: { ...input.props, caption_column: false } }));
    }
    const ElementForm = getFormType(name, formType)


    const defaultFormValues = Object.keys(allFields).reduce((result, key) => {
        const field = filteredInputs?.[key];
        const fieldType = field?.type;
        const hasDefaultValue = key in defaultValues;

        if (fieldType === 'location') {
            result[key] = '';
            return result;
        }

        if (fieldType === 'switcher') {
            result[key] = field?.checked || '0';
            return result;
        }

        result[key] = hasDefaultValue ? defaultValues[key] : '';
        return result;
    }, {});

    const currentFormValues = filteredInputs ? Object.keys(filteredInputs).reduce((result, key) => {
        if (filteredInputs?.[key].type !== 'location') {
            result[key] = isNumeric(allFields[key]) ? allFields[key].toString() : allFields[key];
        }
        else {
            if (allFields[key + '_country'])
                result[key] = allFields[key + '_country'];
            else
                result[key] = '';
        }
        return result;
    }, {}) : [];


    const Element = formBundle.extra ? components['element'][String(formBundle.extra.type)] : null;
    const formSettings = appSetting('forms', name) || {};
    const hideFormOnMsg = formSettings.hide_on_msg && formBundle.extra?.type === 'msg';

    function stableStringify(obj) {
        return JSON.stringify(
            Object.keys(obj).sort().reduce((acc, k) => (acc[k] = obj[k], acc), {})
        );
    }

    const errorMessage = submitError ? (
        <FormError errorText={t('Something didn’t go as planned. Please try again or reload the page.')} />
    ) : null;

    if ('undefined' !== typeof ElementForm) {
        inputs = <ElementForm name={name} data={{ ...formBundle?.form, inputs: filteredInputs }} response={formBundle.response} handleSubmit={_handleSubmit} exProps={exProps}></ElementForm>
        return (
            <FormProviders instanceId={formInstanceId} methods={methods}>
                {Element && <Element {...formBundle.extra} />}
                {errorMessage}
                {!hideFormOnMsg ? inputs : null}
            </FormProviders>
        )
    }

    return (
        <FormProviders instanceId={formInstanceId} methods={methods}>
            <View className={`${layout !== 'hor' ? appSetting('forms', 'form_container') : 'w-full'} ${exProps?.classes}`}>
                {Element && <Element {...formBundle.extra} />}
                {errorMessage}
                {!hideFormOnMsg ? (
                    <View className={`${layout === 'hor' ? 'flex-row gap-x-4 items-center w-full' : 'w-full ' + fieldGap}`} data-inplace-form={inplaceDisplay || undefined}>
                        {inplaceDisplay && Array.isArray(inputs) ? inputs.map((input) => inplaceField(input, inplaceDisplay)) : inputs}
                        {(isAutoChange) && <Row className={`items-center justify-between  ${layout === 'hor' ? ' ' : ' '} `}>
                            {(stableStringify(defaultFormValues) != stableStringify(currentFormValues)) && <NeoButton
                                controlSize="small"
                                width="fill"
                                image="X"
                                label={t('Reset Filters')}
                                onPress={() => {
                                    if (isWeb) {
                                        const url = new URL(window.location.href);
                                        if (url.searchParams.has('filters')) {
                                            url.searchParams.delete('filters');
                                            window.location.replace(`${url.pathname}${url.search}${url.hash}`);
                                        }
                                    }
                                    methods.reset();
                                }}
                            />
                            }
                        </Row>}
                    </View>
                ) : null}
            </View>
        </FormProviders>
    );
}
