import { forwardRef, useContext, useState, type ReactNode } from 'react';
import { TextInput as TextInputDef, Platform, TextInputProps } from 'react-native'
import type { TextInputInstance } from 'react-native';
import { View, Row } from 'app/design/view'
import { Icon } from 'app/ui/atoms/icon'
import { iosContinuousCurveStyle } from 'app/design/corner-smoothing'
import { appSetting, cn } from 'app/lib/util'
import { InputLabelInsideContext } from './input-label-context'
import { inputFontScaleProps } from 'app/design/typography'
import { Picker as PickerDef, type PickerProps } from '@react-native-picker/picker';

const inputSettings = appSetting('theme', 'inputs');
const isWeb = Platform.OS === 'web';
const isIos = Platform.OS === 'ios';
const isAndroid = Platform.OS === 'android';

export const InputRounded = {
    full: 'full',        // key equals value
    default: 'default',
} as const;

export const InputSize = {
    small: 'small',
    regular: 'regular',
    large: 'large',
} as const;

/** Size for fields that don't pass one: `theme.inputs.default_size`, else regular. */
const DEFAULT_SIZE: keyof typeof InputSize = inputSettings.default_size in InputSize ? inputSettings.default_size : InputSize.regular;

/** Start/end position of an input's 20px icon for its size (`theme.inputs.decorator_inset`). */
const decoratorInset = (size?: string): { start: string; end: string } =>
    inputSettings.decorator_inset?.[size ?? DEFAULT_SIZE]
    ?? inputSettings.decorator_inset?.regular
    ?? { start: 'left-3', end: 'right-3' };

/** Sizes whose adaptive label floats inside the input (`theme.inputs.adaptive_label_inside_sizes`). */
const isLabelInsideSize = (size: string) => (inputSettings.adaptive_label_inside_sizes ?? []).includes(size);

interface CustomInputProps extends Omit<TextInputProps, 'style'> {
    className?: string;
    style?: any;
    rounded?: keyof typeof InputRounded;
    size?: keyof typeof InputSize;
    /** Read only, but opens a picker (a date field): drawn as an ordinary field, not locked. */
    pickerTrigger?: boolean;
}

interface InputWithIconsProps extends CustomInputProps {
    startDecorator?: string | ReactNode;
    endDecorator?: string | ReactNode;
}

interface InputMultiProps extends CustomInputProps {
    onHeight?: (height: number) => void;
}

export const TextInputClear = TextInputDef

// A single-line UITextField applies the size's line height (leading-*) to typed text but not to the
// empty field, so the text jumped down on the first keystroke and the caret grew to the full line.
// Without it the field centres the font's own line, the same before and after typing.
const IOS_SINGLE_LINE_STYLE = { lineHeight: undefined };

const getInputStyleProps = (style: any, multiline?: boolean) =>
    (isIos || style)
        ? { style: [isIos && iosContinuousCurveStyle, isIos && !multiline && IOS_SINGLE_LINE_STYLE, style].filter(Boolean) }
        : {};

/** The field's ring for its state (`theme.inputs.ring`); none while it is locked. */
function fieldRing({ locked, invalid, focused }: { locked: boolean; invalid: boolean; focused: boolean }): string {
    if (locked) return '';
    // Android drops a field's padding when its box-shadow changes while it is shown (React Native gives the
    // view a new background), so the text jumps to the edge on focus. There the shadow stays the rest one,
    // and a 1px border, there from the start, takes the state's colour (`theme.inputs.ring.android`).
    const android = isAndroid ? inputSettings.ring?.android : null;
    if (android)
        return cn(inputSettings.ring?.rest, android.base, invalid ? android.invalid : focused ? android.focused : '');
    if (invalid) return inputSettings.ring?.invalid ?? '';
    return (focused ? inputSettings.ring?.focused : inputSettings.ring?.rest) ?? '';
}

export const Input = forwardRef<TextInputInstance, CustomInputProps>(
    ({ className, style, rounded = InputRounded.default, size = DEFAULT_SIZE, pickerTrigger, ...props }, ref) => {
        const labelInside = useContext(InputLabelInsideContext) && isLabelInsideSize(size);
        // A read only field takes no focus either, and looks it.
        const locked = !!props.readOnly || props.editable === false;
        const ariaInvalid = (props as { 'aria-invalid'?: boolean | 'true' | 'false' })['aria-invalid'];
        const invalid = ariaInvalid === true || ariaInvalid === 'true';
        // No `:focus` on native: the focused ring follows the field's own focus events. One ring per state
        // (`theme.inputs.ring`), a box-shadow inside the field, so the text stays put.
        const [focused, setFocused] = useState(false);
        const { onFocus, onBlur } = props;
        return (
            <TextInputDef
                className={cn(
                    inputSettings.base,
                    inputSettings.size[size] ?? inputSettings.size.regular,
                    labelInside && inputSettings.adaptive_input_inside,
                    rounded === InputRounded.full && inputSettings.rounded.full,
                    fieldRing({ locked: locked && !pickerTrigger, invalid, focused }),
                    locked && !pickerTrigger && inputSettings.locked,
                    className,
                )}
                {...getInputStyleProps(style, props.multiline)}
                {...inputFontScaleProps()}
                {...props}
                onFocus={(e) => { setFocused(true); onFocus?.(e); }}
                onBlur={(e) => { setFocused(false); onBlur?.(e); }}
                {...(locked ? { editable: false } : null)}
                ref={ref}
            />
        );
    }
);

/** Room for the start decorator: a 20px icon by name, or a node of its own (1px under the inset; the border makes it up). */
function startDecoratorPad(decorator?: string | ReactNode): string {
    if (!decorator) return '';
    return typeof decorator === 'string' ? 'pl-11.75' : 'pl-9.75';
}

function renderInputDecorator(decorator?: string | ReactNode) {
    if (!decorator) return null;
    if (typeof decorator === 'string') {
        return <Icon icon={decorator} size={20} className="text-muted-foreground" />;
    }
    return decorator;
}

export const InputWithIcons = forwardRef<TextInputInstance, InputWithIconsProps>(
    ({ className, startDecorator, endDecorator, style, rounded = InputRounded.full, ...props }, ref) => (
        <Row className="relative w-full items-center">
            {startDecorator ? (
                <View className={`absolute ${decoratorInset(props.size).start} h-full items-center justify-center`} pointerEvents="none">
                    {renderInputDecorator(startDecorator)}
                </View>
            ) : null}
            <Input
                ref={ref}
                className={`w-full ${className || ''} ${startDecoratorPad(startDecorator)} ${endDecorator ? 'pr-10.75' : ''}`}
                style={style}
                rounded={rounded}
                {...props}
            />
            {endDecorator ? (
                <View className={`absolute ${decoratorInset(props.size).end} h-full items-center justify-center`} pointerEvents="none">
                    {renderInputDecorator(endDecorator)}
                </View>
            ) : null}
        </Row>
    )
);

export const InputMulti = forwardRef<TextInputInstance, InputMultiProps>(
    ({ className, onHeight, style, onContentSizeChange, ...props }, ref) => (
        <Input
            ref={ref}
            className={className}
            style={style}
            multiline={true}
            {...props}
            onContentSizeChange={(e) => {
                onContentSizeChange?.(e);
                if (onHeight && e.nativeEvent?.contentSize?.height) {
                    onHeight(e.nativeEvent.contentSize.height);
                }
            }}
        />
    )
);

export const Hidden = forwardRef<TextInputInstance, CustomInputProps>(
    (props, ref) => {
        // Native: do not mount a display:none TextInput — Yoga relayout on keyboard
        // focus can SIGABRT (react-native#52349). Form values use useController.
        if (!isWeb) {
            return null;
        }
        return <TextInputDef className="hidden" ref={ref} {...props} />;
    }
);

interface CustomPickerProps extends PickerProps {
    className?: string;
    size?: keyof typeof InputSize;
}

interface PickerStyledRefProps extends PickerProps {
    classes?: string;
    className?: string;
    size?: keyof typeof InputSize;
    /** Mapped to the native Picker's `enabled`. */
    disabled?: boolean;
}

const getPickerSurfaceClass = (size?: keyof typeof InputSize) => {
    const sizeClass = inputSettings.size[size ?? DEFAULT_SIZE] ?? inputSettings.size.regular;
    // Radius comes from size.* (small/regular/large); keep select second so its trailing `pr-9.75` wins over `px-*`.
    return cn(sizeClass, inputSettings.select);
};
const Picker = PickerDef as any;

const getPickerStyleProps = (style: any) =>
    (isIos || style)
        ? { style: [isIos && iosContinuousCurveStyle, style].filter(Boolean) }
        : {};

export const PickerStyled = ({ className, style, size = DEFAULT_SIZE, ...props }: CustomPickerProps) => (
    <Picker
        className={`${getPickerSurfaceClass(size)} ${className || ''}`}
        {...getPickerStyleProps(style)}
        {...props}
    />
);
PickerStyled.displayName = 'PickerStyled';

export const PickerStyledRef = forwardRef<any, PickerStyledRefProps>(
    ({ classes, className, style, size = DEFAULT_SIZE, disabled, ...props }, ref) => (
        <View className={`relative ${isWeb ? 'flex-auto items-center flex-row' : ''}`}>
            <Picker
                ref={ref}
                className={`${classes ? classes : getPickerSurfaceClass(size)} ${className || ''} w-full`}
                {...getPickerStyleProps(style)}
                {...props}
                {...(disabled !== undefined ? { enabled: !disabled } : {})}
            />
            {isWeb && (
                <View className={`absolute inset-y-0 ${decoratorInset(size).end} items-center justify-center pointer-events-none`}>
                    <Icon icon="ChevronDown" size={20} className="text-muted-foreground" />
                </View>
            )}
        </View>
    )
);


export const PickerStyledIos = PickerStyled;
