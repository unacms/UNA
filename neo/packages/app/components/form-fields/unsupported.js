import Field from './_field';
import { Text } from 'app/design/typography';
import { useTranslation } from 'react-i18next';

/**
 * A field of a type NEO has no component for (`file`, `nested_form`, a type of a custom module). An optional one isn't
 * shown. A required one is: UNA refuses the form without it, and the reason has to be visible.
 */
export default function FormFieldUnsupported(props) {
    const { t } = useTranslation();
    const { required } = props;

    if (!required || required === '0') return null;

    return (
        <Field {...props}>
            <Text className="px-0.5 text-sm text-muted-foreground">
                {t('This required field can’t be filled in here. Please contact the site administrator.')}
            </Text>
        </Field>
    );
}
