import type { ReactElement, ReactNode } from 'react';
import { View } from 'app/design/view';
import { useInplacePage } from 'app/context/inplace-edit';

/** The edit mode's own window, whose fields are never marked. */
const INPLACE_WINDOW_FORM = 'sys_page_inplace_edit';

/**
 * The form's display while the operator's edit mode marks its fields from Studio for its overlay
 * (inplace-overlay.web.tsx), as UNA's site marks them (BxBaseFormView: data-bx-inplace-field); else ''.
 * Every form that draws UNA's fields uses it: Form's own list and the forms with a layout of their own (content).
 */
export function useInplaceFormDisplay(form: { params?: Record<string, any> } | null | undefined, formName?: string): string {
    const page = useInplacePage();
    return page && form?.params?.inplace && formName !== INPLACE_WINDOW_FORM ? String(form?.params?.display || '') : '';
}

/** A field of the form (from getFormFieldByData), marked for the overlay when UNA marks it (its `inplace`). */
export function inplaceField(input: ReactNode, display: string): ReactNode {
    const el = input as ReactElement<Record<string, any>> | null;
    const mark = el?.props?.inplace;
    if (!display || !el || !mark || !(Number(mark.field) > 0) || el.props?.type === 'hidden') return input;
    return (
        <View
            key={el.key ?? undefined}
            className="w-full"
            data-inplace-field={String(mark.field)}
            data-inplace-display={display}
            data-inplace-caption={mark.caption ? String(el.props?.caption || '') : undefined}
        >
            {input}
        </View>
    );
}
