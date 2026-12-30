import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Platform } from 'react-native';
import { get, useController, useFormContext } from 'react-hook-form';
import { useGoogleAutocomplete } from '@appandflow/react-native-google-autocomplete';
import { getValidationRules, getFormFieldDomId, getFormFieldErrorDomId } from 'app/components/form-fields/_field';
import { APP_ORIGIN } from 'app/config';
import { apiPrefix, fetcher } from 'app/lib/fetcher';
import { hasAdaptiveLabel } from 'app/lib/form/label-style';
import { useNativeReturnKeyNav } from 'app/context/form-focus-chain';
import {
    LOCATION_SUFFIX_FIELDS,
    locationFormValues,
    locationStringOf,
    ownInitialValue,
    syncedInitialValue,
} from 'app/lib/form/field-initial-values';

export const PLACEHOLDER_TEXT_COLOR = '#6b7280';

/**
 * Native: iOS autofill (password manager) can fill a field without `onChangeText`; when editing
 * ends, the field's text goes into the form. Nothing on web.
 */
export function autofillSyncProps(value: unknown, onChange: (text: string) => void) {
    if (Platform.OS === 'web') return {};
    return {
        onEndEditing: (event: any) => {
            const text = event?.nativeEvent?.text;
            if (typeof text === 'string' && text !== String(value ?? '')) onChange(text);
        },
    };
}

const EMPTY_RULES = {};

/**
 * Shared RHF wiring for UNA form fields.
 *
 * @param {object} props UNA input JSON (name, value, caption, placeholder, attrs, …)
 * @param {object} [options]
 * @param {*} [options.defaultValue] Override RHF default (price, checkbox-set, …)
 * @param {object} [options.rules] RHF rules; defaults to {}
 * @param {boolean} [options.syncValue=true] Mirror `props.value` into RHF when it changes
 */
export type FormFieldOptions = {
    /** Initial value when `props.value` is empty. */
    defaultValue?: any;
    /** react-hook-form rules; defaults to {}. */
    rules?: Record<string, any>;
    /** Mirror `props.value` into the form when it changes (default true). */
    syncValue?: boolean;
    /** Native return key: `true` always, `false` never, default only for single-line inputs. */
    returnKey?: boolean;
};

/** Forms whose default values Form has already set (from field-initial-values). */
const baselinedForms = new WeakSet<object>();

export function markFormBaseline(control: object) {
    baselinedForms.add(control);
}

/**
 * useController for UNA fields. Core field types get their default from Form
 * (field-initial-values) before they mount. A field Form has no default for
 * (fork override, input_set child, translatable, …) takes its value at mount
 * as its default instead — code-split fields mount after Form set the others,
 * and an `undefined` default would make the untouched form dirty. Call before
 * the field's own effects.
 */
export function useFieldController(params: Parameters<typeof useController>[0]) {
    const controller = useController(params);
    const { control, resetField, getValues } = useFormContext();
    const { name } = params;

    useEffect(() => {
        if (!name || !baselinedForms.has(control)) return;
        if (get(control._defaultValues, name) !== undefined) return;
        resetField(name, { defaultValue: getValues(name), keepError: true });
    // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [control, name]);

    return controller;
}

const TEXT_INPUT_TYPES = new Set(['text', 'email', 'password', 'search', 'tel', 'url', 'number']);
const useIsoLayoutEffect = typeof document !== 'undefined' ? useLayoutEffect : useEffect;

/**
 * Web: text the input holds that the form doesn't. Typing into a server-rendered form (or the
 * browser's autofill) before it hydrates reaches the DOM but not react-hook-form. It is read from
 * the field's own input in a layout effect, right after hydration, because the next render of the
 * controlled input puts the form's empty value back in the DOM. It is applied after the mount
 * effects (the field's own value sync and Form's first reset would empty it again), so call this
 * after that sync. On a client mount the input holds the form's value, so nothing happens.
 */
function useTextFromBeforeHydration(name: string, inputRef: { current: unknown }, onChange: (value: string) => void) {
    const { getValues } = useFormContext();
    const typedRef = useRef('');

    useIsoLayoutEffect(() => {
        if (typeof document === 'undefined' || !name) return;
        const el = inputRef.current;
        const isText =
            (el instanceof HTMLInputElement && TEXT_INPUT_TYPES.has(el.type)) || el instanceof HTMLTextAreaElement;
        if (isText && el.value) typedRef.current = el.value;
    // eslint-disable-next-line react-hooks/exhaustive-deps -- once, at mount
    }, []);

    useEffect(() => {
        const typed = typedRef.current;
        if (!typed) return;
        typedRef.current = '';
        // Form's first reset runs later in the same flush of effects.
        queueMicrotask(() => {
            const current = getValues(name);
            if (current === undefined || current === null || current === '') onChange(typed);
        });
    // eslint-disable-next-line react-hooks/exhaustive-deps -- once, at mount
    }, []);
}

export function useFormField(props: any, options: FormFieldOptions = {}) {
    const { setValue, getValues } = useFormContext();
    const name = props.name || '';
    const value = props.value;
    const rules = options.rules ?? EMPTY_RULES;
    const syncValue = options.syncValue !== false;
    // Same rule as Form's default for the type (field-initial-values).
    const defaultValue =
        options.defaultValue !== undefined
            ? options.defaultValue
            : syncValue
              ? syncedInitialValue(value)
              : ownInitialValue(value);

    const { field } = useFieldController({ name, rules, defaultValue });
    const { onBlur: fieldOnBlur } = field;

    // The form's label style comes from UNA (`label_style`, added by Form); regular unless it says adaptive.
    const isAdaptiveLabel = hasAdaptiveLabel(props);
    const placeholder = isAdaptiveLabel
        ? ''
        : props.use_caption_as_placeholder
          ? props.caption
          : props.placeholder;
    const readOnly =
        props?.attrs?.readonly == 'readonly' ||
        props?.attrs?.disabled == 'disabled';

    const [focused, setFocused] = useState(false);
    const onFocus = useCallback(() => setFocused(true), []);
    const onBlur = useCallback(
        (event: any) => {
            setFocused(false);
            // RHF's onBlur takes no args; the event is passed as before (ignored).
            (fieldOnBlur as (event?: unknown) => void)(event);
        },
        [fieldOnBlur]
    );

    useEffect(() => {
        if (!syncValue || value === undefined) return;
        if (getValues(name) === value) return;
        setValue(name, value);
    }, [syncValue, name, value, getValues, setValue]);

    const skipReturnKey =
        options.returnKey === false ||
        props.type === 'value' ||
        (options.returnKey !== true &&
            props.type !== 'text' &&
            props.type !== 'password');
    const { inputRef, returnKeyProps } = useNativeReturnKeyNav(
        skipReturnKey ? null : name,
        props.handleSubmit
    );
    useTextFromBeforeHydration(name, inputRef, field.onChange);

    const fieldErrorText = Array.isArray(props.error) ? props.error[0] : props.error;
    const invalid = !!fieldErrorText;

    return {
        name,
        field,
        placeholder,
        readOnly,
        placeholderTextColor: PLACEHOLDER_TEXT_COLOR,
        isAdaptiveLabel,
        focused,
        onFocus,
        onBlur,
        inputRef,
        returnKeyProps,
        inputId: getFormFieldDomId(name),
        errorId: invalid ? getFormFieldErrorDomId(name) : undefined,
        invalid,
        // The caption's star (Field shows it for a checker or `required`), for screen readers too.
        required: !!(props.checker || props.required),
    };
}

/**
 * RHF wiring for rich-text editors (tentap / enriched).
 * `syncValue` stays off: engines push normalized HTML themselves and re-baseline
 * the first emission so an untouched form is not dirty.
 */
export function useEditorFormField(props: any) {
    return useFormField(props, {
        rules: getValidationRules(props),
        returnKey: false,
        syncValue: false,
    });
}

const PLACES_LIST_PATH = '/api.php?goo=list&';

// The library fetches `proxyUrl` itself: an app has no page address to resolve a path against, and
// UNA answers it only with the app's Origin.
const GOOGLE_AUTOCOMPLETE_OPTIONS = {
    language: 'en',
    debounce: 300,
    ...(Platform.OS === 'web'
        ? { proxyUrl: PLACES_LIST_PATH }
        : { proxyUrl: apiPrefix() + PLACES_LIST_PATH, ...(APP_ORIGIN ? { headers: { Origin: APP_ORIGIN } } : {}) }),
};

const EMPTY_LOCATION = {
    location_string: '',
    lat: '',
    lng: '',
    street: '',
    street_number: '',
    city: '',
    state: '',
    country: '',
    zipCode: '',
};

function toOnChangePayload(place: any) {
    const locationString = locationStringOf(place);
    return {
        location_string: locationString,
        lat: place.lat,
        lng: place.lng,
        street: place.street,
        street_number: place.street_number,
        city: place.city,
        state: place.state,
        country: place.country,
        zipCode: place.zip,
    };
}

/**
 * Shared Google Places + RHF suffix wiring for location / location_radius fields.
 *
 * @param {object} options
 * @param {string} options.name
 * @param {object} [options.value]
 * @param {function} [options.onChange]
 * @param {boolean} [options.syncName=true] Write the formatted address to `name`
 * @param {string[]} [options.extraSuffixes] Extra RHF keys to unregister on clear (`_rad`)
 */
export function useLocationField({
    name,
    value,
    onChange,
    syncName = true,
    extraSuffixes = [],
}: { name: string; value: any; onChange: any; syncName?: any; extraSuffixes?: any }) {
    const [selectionMade, setSelectionMade] = useState(false);
    const formContext = useFormContext();
    const { field } = useFieldController({ name, rules: {}, defaultValue: ownInitialValue(value) });
    const {
        locationResults,
        searchError,
        term,
        setTerm,
        clearSearch,
    } = useGoogleAutocomplete('', GOOGLE_AUTOCOMPLETE_OPTIONS);

    const incoming = locationStringOf(value);

    const applyPlace = useCallback((place: any) => {
        // Same values as Form's default for a saved place (field-initial-values).
        Object.entries(locationFormValues(name, place, !!syncName)).forEach(([key, val]) => {
            formContext?.setValue(key, val);
        });
        onChange?.(toOnChangePayload(place));
        setTerm(locationStringOf(place));
    }, [formContext, name, onChange, setTerm, syncName]);

    useEffect(() => {
        if (!incoming) return;
        applyPlace(value);
        setSelectionMade(true);
    }, [incoming]);

    // An address set from outside the field (filters from the AI search block): show it.
    // Typing changes only the term, so this runs for outside writes and picked places.
    const [seenValue, setSeenValue] = useState(field.value);
    if (field.value !== seenValue) {
        setSeenValue(field.value);
        const address = typeof field.value === 'string' ? field.value : '';
        // an address replaced, or one shown before and now emptied
        if (syncName && address !== term && (address || (typeof seenValue === 'string' && seenValue))) {
            setTerm(address);
            setSelectionMade(!!address);
        }
    }

    useEffect(() => {
        if (incoming || field.value) return;
        setTerm('');
        LOCATION_SUFFIX_FIELDS.forEach(([suffix]) => {
            formContext?.unregister(name + suffix);
        });
        extraSuffixes.forEach((suffix: string) => {
            formContext?.unregister(name + suffix);
        });
        onChange?.(EMPTY_LOCATION);
    }, [field.value]);

    const onSelect = async (placeId: number | string) => {
        try {
            const res = await fetcher(`/api.php?goo=place&place_id=${placeId}`);
            applyPlace(res);
            setSelectionMade(true);
        } catch (err) {
            console.warn('Error fetching details:', err);
        }
        clearSearch();
    };

    const onChangeText = (text: string) => {
        setTerm(text);
        setSelectionMade(false);
    };

    const setRadius = (radius: number) => {
        formContext?.setValue(name + '_rad', radius);
    };

    return {
        term,
        searchError,
        locationResults,
        selectionMade,
        onChangeText,
        onSelect,
        setRadius,
    };
}
