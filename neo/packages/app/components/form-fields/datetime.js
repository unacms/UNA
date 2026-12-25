import Field, { getValidationRules } from './_field';
import DatePicker from 'app/ui/atoms/date-picker'
import { useFormField } from 'app/lib/form/use-form-field';
import { datetimeInitialValue } from 'app/lib/form/field-initial-values';
import { datetimeFieldValue } from 'app/lib/form/datetime-value';

export default function FormFieldDatetime({ name, value = '', type, ...props }) {
    const defaultValue = datetimeInitialValue({ value, type, required: props.required });

    const { field } = useFormField(
        { name, value, type, ...props },
        {
            defaultValue,
            rules: getValidationRules({ type, ...props }),
            syncValue: false,
        }
    );

    // UNA passes the lower bound as the input's `min` attr (unix ts or date string)
    const min = props?.attrs?.min;
    let minDate = min ? new Date(/^\d+$/.test(String(min)) ? Number(min) * 1000 : String(min).replace(' ', 'T')) : undefined;
    if (minDate && isNaN(minDate)) minDate = undefined;

    const setParamValue = (next) => {
        field.onChange(datetimeFieldValue(new Date(next * 1000), { type, pass: props?.db?.pass }));
    };

    return (
        <Field {...props} name={name} type={type}>
            <DatePicker value={field.value} type={type} name={name} minDate={minDate} disabled={!!props?.attrs?.disabled} onChange={setParamValue} />
        </Field>
    );
}
