import { appSetting } from 'app/lib/util';

/** How a form labels its fields: above them, or floating inside them (UNA's "adaptive"). */
export type FormLabelStyle = 'regular' | 'adaptive';

/** Field types that can draw a floating label; every other field keeps its label above it. */
// Not price: its currency sits where a resting label would.
const ADAPTIVE_LABEL_TYPES = new Set(['text', 'number', 'password', 'phone', 'embed']);

/**
 * The label style of a form. UNA sends it with every form as `params.label_style`
 * (Studio > Designer > Settings, or the form display's own style). `forms.adaptive_labels`
 * overrides it for the whole app: `false` never floats labels, `true` always does. A list of
 * form names floats labels in those forms where UNA sends no style (a UNA without the setting).
 * Anything else is regular.
 */
export function resolveLabelStyle(unaStyle?: unknown, formNames: unknown[] = []): FormLabelStyle {
    const forced = appSetting('forms', 'adaptive_labels');
    if (forced === true) return 'adaptive';
    if (forced === false) return 'regular';
    if (unaStyle === 'adaptive' || unaStyle === 'regular') return unaStyle;
    if (Array.isArray(forced) && formNames.some((name) => !!name && forced.includes(name))) return 'adaptive';
    return 'regular';
}

/** Whether this field (its UNA input JSON plus the `label_style` its form adds) floats its label. */
export function hasAdaptiveLabel(props: {
    label_style?: unknown;
    caption?: unknown;
    format?: unknown;
    type?: unknown;
    use_caption_as_placeholder?: unknown;
} | null | undefined): boolean {
    if (props?.label_style !== 'adaptive') return false;
    if (!props.caption || props.format === 'notitle' || props.use_caption_as_placeholder) return false;
    return typeof props.type === 'string' && ADAPTIVE_LABEL_TYPES.has(props.type);
}

/** Which fields of a form carry a mark after their label (UNA's `params.required_mark`). */
export type FormRequiredMark = 'none' | 'optional' | 'required';

/**
 * UNA marks the fewer: nothing when every field is required (login, sign-up) or none is,
 * "(optional)" on the optional fields, or an asterisk on the required ones. A UNA that sends
 * no mode keeps the asterisk on required fields.
 */
export function resolveRequiredMark(unaMark?: unknown): FormRequiredMark {
    return unaMark === 'none' || unaMark === 'optional' ? unaMark : 'required';
}
