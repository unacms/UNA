import Field from './_field';
import { Text } from 'app/design/typography';
import { useTranslation } from 'react-i18next';

type FormFieldUnsupportedProps = {
    required?: boolean | number | string;
    checker?: { func?: string } | null;
    error?: string | string[] | null;
} & Record<string, any>;

/**
 * A field of a type NEO has no component for (`file`, `nested_form`, a type of a custom module). An optional one isn't
 * shown. A required one, one UNA checks (`checker`) and one it refused are: the form isn't saved without them, and the
 * reason has to be visible.
 */
export default function FormFieldUnsupported(props: Readonly<FormFieldUnsupportedProps>) {
    const { t } = useTranslation();
    const { required, checker, error } = props;
    const isRequired = (!!required && required !== '0') || !!checker?.func;
    const errorText = Array.isArray(error) ? error[0] : error;

    if (!isRequired && !errorText) return null;

    return (
        <Field {...props}>
            <Text className="px-0.5 text-sm text-muted-foreground">
                {t('This required field can’t be filled in here. Please contact the site administrator.')}
            </Text>
        </Field>
    );
}
