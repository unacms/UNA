import { useLayoutSettings } from 'app/context/layout-settings';
import { useCallback, useEffect, useRef, useState } from 'react'
import { useAnimatedValue } from 'app/lib/hooks/use-animated-value';
import { Animated, Platform } from 'react-native'
import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import Link from 'app/ui/atoms/link'
import { appSetting, cn, stripTags } from 'app/lib/util'
import { Icon } from 'app/ui/atoms/icon'
import { NeoButton } from 'app/design/controls'
import i18n from 'i18next'
import { queueFormEnsureVisible } from 'app/lib/form/form-ensure-visible'
import { nativeDriver } from 'app/lib/platform/animation'
import { InputLabelInsideContext } from 'app/design/controls/input-label-context'
import FieldPrivacy from './field-privacy'
import { hasAdaptiveLabel } from 'app/lib/form/label-style'

const isWeb = Platform.OS === 'web'
const inputSettings = appSetting('theme', 'inputs')
const restingOffset = inputSettings.adaptive_label_resting_offset ?? 0
const floatedOffset = inputSettings.adaptive_label_floated_offset ?? -2
const duration = inputSettings.adaptive_label_duration ?? 200
const insideOffset = inputSettings.adaptive_label_floated_inside_offset ?? 6
const insideSizes = inputSettings.adaptive_label_inside_sizes ?? []
// iOS draws the label's glyphs higher in their box than the web does; added to both positions.
const iosTextOffset = Platform.OS === 'ios' ? (inputSettings.adaptive_label_ios_text_offset ?? 0) : 0

export function getFormFieldDomId(name) {
    if (name == null || name === '') return undefined
    return `form-field-${String(name).replace(/[^A-Za-z0-9_-]/g, '-')}`
}

export function getFormFieldErrorDomId(name) {
    const id = getFormFieldDomId(name)
    return id ? `${id}-error` : undefined
}

function FieldCaption({ htmlFor, className, children }) {
    const label = <Text className={className}>{children}</Text>
    if (isWeb && htmlFor) {
        return (
            <label htmlFor={htmlFor} className="block">
                {label}
            </label>
        )
    }
    return label
}

/**
 * A floating label's text with the form's mark (`required_mark`): "(optional)" on an optional
 * field, or an asterisk on a required one. A label above the field draws its mark beside it.
 */
export function adaptiveCaption({ caption, required_mark, required, checker }) {
    if (!caption) return caption
    const isRequired = !!(checker || required)
    if (required_mark === 'optional' && !isRequired) {
        const optionalText = appSetting('forms', 'optional_text')
        return caption + ' (' + (optionalText != '' ? optionalText : i18n.t('optional')) + ')'
    }
    // No asterisk where a fork turned the mandatory icon off, as beside a label above the field.
    if (required_mark === 'required' && isRequired && appSetting('forms', 'mandatory_icon')) return caption + ' *'
    return caption
}

/** Whether the adaptive label of an input of this size floats inside it (`theme.inputs.adaptive_label_inside_sizes`). */
export function isAdaptiveLabelInside(size) {
    return insideSizes.includes(size || inputSettings.default_size || 'regular')
}

const floatedLabelClass = (inside) =>
    inside ? inputSettings.adaptive_label_floated_inside : inputSettings.adaptive_label_floated

const floatedLabelTextClass = (inside) =>
    inside ? inputSettings.adaptive_label_text_floated_inside : inputSettings.adaptive_label_text_floated

/**
 * Floating caption over the input it wraps. `inside`: the floated label stays inside the input near its
 * top edge (large inputs) instead of sitting on the border. Compound fields (phone) wrap only their text
 * input, so the label lines up with it rather than with the whole row.
 */
export function AdaptiveLabel({ caption, value, focused, htmlFor, inside, className, children }) {
    const hasValue = value != null && String(value).length > 0
    const floated = !!focused || hasValue

    const [boxH, setBoxH] = useState(0)
    const [labelH, setLabelH] = useState(0)
    const translateY = useAnimatedValue(0)
    const readyRef = useRef(false)
    // Set once translateY holds the measured position. Until then a resting label on web is
    // centred by CSS, so the server HTML shows it and measuring doesn't move it (native keeps it
    // hidden, as there is no server HTML).
    const [placed, setPlaced] = useState(false)

    const restingY =
        boxH > 0 && labelH > 0
            ? Math.max(0, (boxH - labelH) / 2) + restingOffset + iosTextOffset
            : 0
    let floatedY = floatedOffset
    if (inside) floatedY = insideOffset
    else if (labelH > 0) floatedY = -labelH / 2 + floatedOffset
    floatedY += iosTextOffset

    useEffect(() => {
        if (boxH <= 0 || labelH <= 0) return

        const toValue = floated ? floatedY : restingY

        if (!readyRef.current) {
            readyRef.current = true
            translateY.setValue(toValue)
            setPlaced(true)
            return
        }

        Animated.timing(translateY, {
            toValue,
            duration,
            useNativeDriver: nativeDriver,
        }).start()
    }, [floated, restingY, floatedY, boxH, labelH, translateY])

    const onBoxLayout = useCallback((event) => {
        const next = event?.nativeEvent?.layout?.height ?? 0
        setBoxH((prev) => (prev === next ? prev : next))
    }, [])

    const onLabelLayout = useCallback((event) => {
        const next = event?.nativeEvent?.layout?.height ?? 0
        setLabelH((prev) => (prev === next ? prev : next))
    }, [])

    let labelBoxStyle = { position: 'absolute', top: 0, zIndex: 10, opacity: 0 }
    if (placed) {
        labelBoxStyle = { position: 'absolute', top: 0, zIndex: 10, transform: [{ translateY }] }
    } else if (isWeb && !floated) {
        // display / flexDirection inline: react-native-web adds its base View class only on the client.
        labelBoxStyle = { position: 'absolute', top: 0, bottom: 0, zIndex: 10, display: 'flex', flexDirection: 'column', justifyContent: 'center', transform: [{ translateY: restingOffset }] }
    }

    return (
        <View className={cn('relative w-full', className)} onLayout={onBoxLayout}>
            <Animated.View
                pointerEvents="none"
                collapsable={false}
                style={labelBoxStyle}
            >
                <View
                    onLayout={onLabelLayout}
                    className={cn(
                        inputSettings.adaptive_label,
                        inside && inputSettings.adaptive_label_inside,
                        floated && floatedLabelClass(inside)
                    )}
                >
                    <FieldCaption
                        htmlFor={htmlFor}
                        className={
                            floated ? floatedLabelTextClass(inside) : inputSettings.adaptive_label_text_resting
                        }
                    >
                        {caption}
                    </FieldCaption>
                </View>
            </Animated.View>
            <InputLabelInsideContext.Provider value={!!inside}>
                {children}
            </InputLabelInsideContext.Provider>
        </View>
    )
}

/** Whether a field draws its label above or beside it (not a floating label, a placeholder or a switch's own). */
export function fieldShowsCaption({ caption, format, use_caption_as_placeholder, label_style, type }) {
    return (
        !!caption &&
        format == 'default' &&
        !use_caption_as_placeholder &&
        // a floating label is the field's caption (drawn below, or by the field itself: phone)
        !hasAdaptiveLabel({ label_style, caption, format, type }) &&
        ['switcher', 'checkbox'].includes(type) == false
    )
}

/** @param {Record<string, any>} props UNA's input, with what the form adds to it */
export default function Field({
    format,
    caption: captionProp,
    error,
    name,
    form_layout,
    noPadding,
    classes,
    use_caption_as_placeholder,
    type,
    label_style,
    required_mark,
    checker,
    required,
    children,
    last_changed,
    handleSubmit,
    value,
    focused,
    isAdaptiveLabel,
    info,
    size,
    captionAccessory: captionAccessoryProp,
    fieldLink,
    privacy_chooser,
    caption_column,
}) {
    const { densityPref } = useLayoutSettings()
    const compact = densityPref === 'compact' ? appSetting('forms', 'compact') : undefined
    const labelGap = compact?.label_gap ?? appSetting('forms', 'label_gap')
    const caption = format === 'notitle' ? '' : captionProp
    const wrapRef = useRef(null)
    const inputId = getFormFieldDomId(name)
    const errorText = Array.isArray(error) ? error[0] : error
    const errorId = errorText ? getFormFieldErrorDomId(name) : undefined

    useEffect(() => {
        if (!errorText) return

        const node = wrapRef.current
        if (!node) return

        const reportY = (y) => {
            if (typeof y === 'number' && !Number.isNaN(y)) {
                queueFormEnsureVisible(y)
            }
        }

        // Defer until after layout paints the error bubble.
        const id = requestAnimationFrame(() => {
            // Web: prefer real DOM node — RN View ref often has no scrollIntoView,
            // and modal RemoveScroll needs the modal ScrollView handler path.
            if (isWeb && typeof document !== 'undefined' && name) {
                const el = document.querySelector(
                    `.form-control-${CSS.escape(String(name))}`
                )
                // The viewer is already in this field: an error that changes while they type moves nothing.
                if (el?.contains(document.activeElement)) return
                if (el?.getBoundingClientRect) {
                    reportY(el.getBoundingClientRect().top)
                    const control = el.querySelector?.('input, textarea, select')
                    if (control) {
                        const scope = control.closest('form') || document
                        const firstInvalid = scope.querySelector('[aria-invalid="true"]')
                        if (!firstInvalid || firstInvalid === control) {
                            control.focus()
                        }
                    }
                    return
                }
            }

            if (typeof node.measureInWindow === 'function') {
                node.measureInWindow((_x, y) => reportY(y))
            }
        })

        return () => cancelAnimationFrame(id)
    }, [errorText, name])

    const sClassName =
        '  form-control' +
        (name ? ' form-control-' + name : '') +
        (form_layout !== 'hor' ? ' w-full ' : '') +
        (noPadding === true ? '  ' : ' ' + appSetting('forms', 'field_padding') + ' ') +
        (classes ? ' ' + classes : '')

    const optionalText = appSetting('forms', 'optional_text')
    const mandatoryIcon = appSetting('forms', 'mandatory_icon')
    // UNA says which fields are marked (`required_mark`, see lib/form/label-style): the optional
    // ones with "(optional)", the required ones with the icon, or none.
    const isRequired = !!(checker || required)
    const optionalLabel = '(' + (optionalText != '' ? optionalText : i18n.t('optional')) + ')'
    const showOptional = required_mark === 'optional' && !isRequired
    const showAsterisk = required_mark !== 'none' && required_mark !== 'optional' && isRequired && !!mandatoryIcon
    const isShowCaption = fieldShowsCaption({ caption: captionProp, format, use_caption_as_placeholder, label_style, type })

    // Wide form container: caption column 1/4, control column 3/4.
    // Captionless fields (switcher, checkbox, notitle, submit) keep the
    // control column aligned via ml-auto. Inline ('hor') and placeholder-caption
    // forms keep the flat full-width layout.
    const isGrid = form_layout !== 'hor' && !use_caption_as_placeholder
    // A form whose fields have no labels (a block's text edited in place) has no label column: its fields fill it.
    const hasLabelColumn = caption_column !== false

    // `fieldLink` (the sign-in form's "Forgot password?") shares the label's line, at its end. With no
    // label line (a floating label) it goes under the control, at the end of the description's line.
    // On web it comes after the control in the page and is ordered before it (`linkOrdered`), so Tab
    // goes from the field above to this one and reaches the link after it, as on the site (its
    // `#bx-form-element-submit_text`). Native has no tab order: the link is in the label's row.
    const linkOnLabelLine = isShowCaption && isGrid && !captionAccessoryProp ? fieldLink : null
    const linkOrdered = isWeb ? linkOnLabelLine : null
    const captionAccessory = captionAccessoryProp ?? (isWeb ? null : linkOnLabelLine)
    const linkUnderControl = !isShowCaption && !captionAccessoryProp ? fieldLink : null

    const captionLabel = isShowCaption ? (
        <Text className={cn('text-secondary-foreground block px-0.5 text-sm', !captionAccessory && 'w-full')}>
            <Row className="items-center gap-0.5">
                <FieldCaption
                    htmlFor={inputId}
                    className={appSetting('forms', 'caption_classes')}
                >
                    {caption}
                </FieldCaption>
                {showOptional && (
                    <Text className="text-sm text-muted-foreground">
                        {optionalLabel}
                    </Text>
                )}
                {showAsterisk && (
                    // A View, not Text: an icon inside a native Text is clipped at the line's top.
                    <View className="self-start pt-0.5">
                        <Icon icon={mandatoryIcon} size={12} className="text-destructive" />
                    </View>
                )}
            </Row>
        </Text>
    ) : null

    // `captionAccessory` (the language tabs of a translatable field) shares the caption's line,
    // at its end, and wraps under it when both don't fit. Without a caption it sits above the control.
    const captionElement = isShowCaption ? (
        <View
            className={cn(
                '@5xl/form-container:w-1/4 @5xl/form-container:pr-4 @5xl/form-container:min-h-11 @5xl/form-container:justify-center',
                // beside `linkOrdered` the label is as wide as its text, so the link fits on its line
                linkOrdered ? 'order-1 max-w-full' : 'w-full'
            )}
        >
            {captionAccessory ? (
                <Row className="w-full flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    {captionLabel}
                    {captionAccessory}
                </Row>
            ) : captionLabel}
        </View>
    ) : null

    const control = (
        <>
            {!isShowCaption && captionAccessory}
            {!isShowCaption && isAdaptiveLabel && caption ? (
                <AdaptiveLabel
                    caption={adaptiveCaption({ caption, required_mark, required, checker })}
                    value={value}
                    focused={focused}
                    htmlFor={inputId}
                    inside={isAdaptiveLabelInside(size)}
                >
                    {children}
                </AdaptiveLabel>
            ) : (
                children
            )}
            {!!error && Array.isArray(error) && (
                <FormError
                    errorText={error[0]}
                    errorLink={error[1]}
                    errorId={errorId}
                />
            )}
            {!!error && !Array.isArray(error) && (
                <FormError errorText={error} errorId={errorId} />
            )}
            {!!privacy_chooser && (
                <FieldPrivacy
                    key={`${privacy_chooser.input_id}-${privacy_chooser.value}`}
                    chooser={privacy_chooser}
                />
            )}
            {linkUnderControl ? (
                <Row className="items-start justify-between gap-3">
                    <Text className="flex-1 px-0.5 text-xs text-muted-foreground">
                        {info ? stripTags(info) : ''}
                    </Text>
                    {linkUnderControl}
                </Row>
            ) : !!info && (
                <View className="label">
                    <Text className="px-0.5 text-xs text-muted-foreground">
                        {stripTags(info)}
                    </Text>
                </View>
            )}
        </>
    )

    return (
        <View ref={wrapRef} collapsable={false} className={sClassName}>
            {name && last_changed == name && (
                <View className="absolute right-0 top-0 mb-1">
                    <NeoButton
                        style="borderedProminent"
                        controlSize="mini"
                        borderShape="circle"
                        image="RotateCw"
                        accessibilityLabel={i18n.t('Refresh')}
                        haptics={false}
                        onPress={handleSubmit}
                    />
                </View>
            )}
            {isGrid ? (
                <View
                    className={cn(
                        '@5xl/form-container:flex-row @5xl/form-container:items-start z-10', labelGap,
                        // A wrapping row: the label and the link share the first line (the link goes
                        // under the label when both don't fit), the control takes the next one.
                        // No column gap in a wide form: the label and the control fill the row there.
                        linkOrdered && 'flex-row flex-wrap items-center justify-between gap-x-3 @5xl/form-container:gap-x-0'
                    )}
                >
                    {captionElement}
                    <View
                        className={cn(
                            hasLabelColumn ? 'w-full gap-2 @5xl/form-container:w-3/4' : 'w-full gap-2',
                            !isShowCaption && hasLabelColumn && '@5xl/form-container:ml-auto',
                            linkOrdered && 'order-3'
                        )}
                    >
                        {control}
                    </View>
                    {linkOrdered ? (
                        // After the control in the page, before it on screen. In a wide form the
                        // label is beside the control, so the link goes under the control, at its end.
                        <View className="order-2 max-w-full @5xl/form-container:order-last @5xl/form-container:w-full @5xl/form-container:items-end">
                            {linkOrdered}
                        </View>
                    ) : null}
                </View>
            ) : (
                // No label above (placeholder captions, horizontal forms): the same 8px column, so
                // the description is as far under the field as in the grid.
                <View className={cn('gap-2', labelGap, form_layout !== 'hor' && 'w-full')}>
                    {control}
                </View>
            )}
        </View>
    )
}

/**
 * @param {{
 *   errorText: string,
 *   errorLink?: string,
 *   errorId?: string,
 * }} props
 */
export function FormError({ errorText, errorLink, errorId }) {
    if (!errorText.trim())
        return 
    const errorMessage = (
        <View className="items-start mr-auto mt-0.5">
            <View
                className="ml-3 w-0 h-0 border-l-transparent border-r-transparent border-b-destructive/20 dark:border-b-destructive"
                style={{
                    borderLeftWidth: 6,
                    borderRightWidth: 6,
                    borderBottomWidth: 6,
                }}
            />
            <Text
                nativeID={errorId}
                id={errorId}
                role="alert"
                className="text-destructive text-xs bg-destructive/20 p-2 rounded-xl dark:bg-destructive dark:text-destructive-foreground"
            >
                {errorText}
            </Text>
        </View>
    )

    return errorLink ? (
        <Link href={errorLink}>{errorMessage}</Link>
    ) : (
        errorMessage
    )
}

export function getValidationRules({ checker, caption, type }) {
    return {}
    const funct = checker?.func.toLowerCase()
    if (funct) {
        if (
            funct == 'avail' ||
            funct == 'date_time' /*&& (type!= 'files' && type != 'datepicker')*/
        ) {
            return {
                required: {
                    value: true,
                    message: caption + ' - ' + checker.error,
                },
            }
        }

        if (funct == 'date_range' /* && (type != 'datepicker')*/) {
            return {
                validate: (value) => {
                    const age = Math.abs(
                        new Date(
                            Date.now() - new Date(value).getTime()
                        ).getUTCFullYear() - 1970
                    )
                    if (age < checker.params.min || age > checker.params.max) {
                        return checker.error
                    }
                },
            }
        }

        if (funct == 'length') {
            return {
                required: {
                    value: true,
                    message: caption + ' - ' + checker.error,
                },
                minLength: {
                    value: checker.params.min,
                    message: caption + ' - ' + checker.error,
                },
                maxLength: {
                    value: checker.params.max,
                    message: caption + ' - ' + checker.error,
                },
            }
        }
    }

    return {}
}
