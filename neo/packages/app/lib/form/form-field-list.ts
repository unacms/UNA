type FieldElement = { key: string | number | null; props: { type?: string } };

/**
 * The fields of a form that are drawn: without the inputs that have no field here (`reset`), and without unnamed ones,
 * except the end of a block. No app imports, so `node --test packages/app/lib/form/form-field-list.test.ts` runs it
 * from the NEO root.
 */
export function drawnFields<T extends FieldElement>(items: readonly (T | null | undefined)[]): T[] {
    return items.filter((item): item is T => (
        !!item && ((item.key !== null && String(item.key) !== '') || item.props.type === 'block_end')
    ));
}
