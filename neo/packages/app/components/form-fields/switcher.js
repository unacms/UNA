import Field from './_field';
import Switch, { resolveControlSize } from 'app/ui/atoms/switcher'
import { Text } from 'app/design/typography'
import { appSetting } from 'app/lib/util'
import { useFormField } from 'app/lib/form/use-form-field';
import { switcherInitialValue } from 'app/lib/form/field-initial-values';

const switcherTheme = appSetting('theme', 'switcher');
const defaultSize = appSetting('theme', 'inputs', 'default_size');

export default function FormFieldSwitcher(props) {
    const { caption, size, attrs } = props;
    const disabled = !!attrs?.disabled;
    // Same height as the text inputs next to it when the field doesn't pass a size.
    const resolvedSize = resolveControlSize(size || defaultSize);
    const sizeClass = switcherTheme.size?.[resolvedSize] ?? switcherTheme.size?.regular ?? '';
    const toggleSize = switcherTheme.toggle_size?.[resolvedSize] ?? resolvedSize;

    const { field } = useFormField(props, {
        defaultValue: switcherInitialValue(props),
        syncValue: false,
    });

    const handleToggle = () => {
        field.onChange(field.value ? 0 : 1);
    };

    return (
        <Field {...props}>
            <Switch
                className={`${switcherTheme['u-controls-switcher-container']} ${sizeClass}`}
                onValueChange={handleToggle}
                value={!!field.value}
                size={toggleSize}
                buttonStyle={props.button_style}
                disabled={disabled}
                label={attrs?.['aria-label'] || (typeof caption === 'string' ? caption : undefined)}
            >
                <Text className={switcherTheme['u-controls-switcher-text']}>
                    {caption}
                </Text>
            </Switch>
        </Field>
    );
}
