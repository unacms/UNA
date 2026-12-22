/**
 * Fields UNA asks for on each file of a `files` input (`file_fields`): Market's type, versions and
 * main file. A value is submitted as `<field>-<file id>`; the `main` field as `<field>` with the id of
 * the chosen file. The values are kept on the file itself (`fields`), next to the stored ones UNA sends,
 * so they follow the file through uploads and remounts.
 */
export type FileField = {
    name: string;
    type: 'select' | 'text' | 'main';
    caption?: string;
    /** Value of a file that has none of its own. */
    value?: string;
    values?: { key: string; value: string }[];
    /** The options are what the product's other files have in this field. */
    values_from?: string;
    /** Shown only while the file's other fields have these values. */
    show_if?: Record<string, string>;
};

export type FieldFile = Record<string, any> & {
    file_id?: number | string;
    fields?: Record<string, string>;
};

const hasId = (file: FieldFile) => file.file_id !== undefined && file.file_id !== null && file.file_id !== '';

export function fileFieldValue(fields: FileField[], file: FieldFile, name: string): string {
    return String(file.fields?.[name] ?? fields.find((field) => field.name === name)?.value ?? '');
}

export function isFileFieldVisible(fields: FileField[], file: FieldFile, field: FileField): boolean {
    return Object.entries(field.show_if ?? {}).every(([name, value]) => fileFieldValue(fields, file, name) === value);
}

/** Options of a select; a stored value that is no longer among them stays selectable.
 * The empty one has a label, or iOS draws a blank button. */
export function fileFieldOptions(fields: FileField[], files: FieldFile[], file: FieldFile, field: FileField) {
    if (!field.values_from) return (field.values ?? []).map(({ key, value }) => ({ value: key, label: value }));

    const source = fields.find((item) => item.name === field.values_from);
    const values = source
        ? files
            .filter((item) => item !== file && isFileFieldVisible(fields, item, source))
            .map((item) => fileFieldValue(fields, item, source.name).trim())
        : [];
    const options = new Set(['', ...values, fileFieldValue(fields, file, field.name)]);
    return [...options].map((value) => ({ value, label: value || '----' }));
}

/** The files with one field of one file changed; choosing the main file unchooses the previous one. */
export function setFileField(files: FieldFile[], target: FieldFile, field: FileField, value: string): FieldFile[] {
    return files.map((file) => {
        if (file === target) return { ...file, fields: { ...file.fields, [field.name]: value } };
        if (field.type === 'main' && value && file.fields?.[field.name])
            return { ...file, fields: { ...file.fields, [field.name]: '' } };
        return file;
    });
}

/** Form values of all the files' fields (a file still uploading has no id yet). */
export function fileFieldsFormValues(fields: FileField[] | undefined, files: FieldFile[] | '' | null | undefined) {
    const values: Record<string, string> = {};
    if (!fields?.length) return values;

    const uploaded = (files || []).filter(hasId);
    for (const field of fields) {
        if (field.type === 'main') {
            const main = uploaded.find(
                (file) => fileFieldValue(fields, file, field.name) && isFileFieldVisible(fields, file, field)
            );
            values[field.name] = String(main?.file_id ?? 0);
            continue;
        }
        for (const file of uploaded) values[`${field.name}-${file.file_id}`] = fileFieldValue(fields, file, field.name);
    }
    return values;
}

/** Whether a form value belongs to one of the files' fields. */
export function isFileFieldKey(fields: FileField[] | undefined, key: string): boolean {
    return !!fields?.some((field) =>
        field.type === 'main'
            ? key === field.name
            : key.startsWith(`${field.name}-`) && /^\d+$/.test(key.slice(field.name.length + 1))
    );
}
