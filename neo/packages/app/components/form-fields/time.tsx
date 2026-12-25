import Field from './_field';
import { Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { TimeSelectField, hours, minutes } from 'app/ui/atoms/date-picker';
import { useFormField } from 'app/lib/form/use-form-field';
import { timeParts, withTimePart } from 'app/lib/form/time-value';
import { useTranslation } from 'react-i18next';

// Empty until the viewer picks a time: midnight shown for an empty required field would be refused on save.
const EMPTY = { value: '', label: '--' };
const hourOptions = [EMPTY, ...hours];
const minuteOptions = [EMPTY, ...minutes];

type FormFieldTimeProps = { name: string; value?: string | null } & Record<string, any>;

/** UNA's `time` field: "HH:MM". */
export default function FormFieldTime(props: Readonly<FormFieldTimeProps>) {
    const { t } = useTranslation();
    const { field, readOnly } = useFormField(props);
    const [h, m] = timeParts(field.value);

    return (
        <Field {...props}>
            <Row
                className={`items-center gap-1 ${readOnly ? 'opacity-50' : ''}`}
                pointerEvents={readOnly ? 'none' : 'auto'}
            >
                <TimeSelectField
                    value={h}
                    options={hourOptions}
                    onChange={(next) => field.onChange(withTimePart(field.value, 'h', String(next)))}
                    label={t('hours')}
                    disabled={readOnly}
                />
                <Text className="text-base text-muted-foreground">:</Text>
                <TimeSelectField
                    value={m}
                    options={minuteOptions}
                    onChange={(next) => field.onChange(withTimePart(field.value, 'm', String(next)))}
                    label={t('minutes')}
                    disabled={readOnly}
                />
            </Row>
        </Field>
    );
}
