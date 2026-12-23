import Field from './_field';
import { useFormContext } from 'react-hook-form';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { stripTags } from 'app/lib/util';
import { getFormFieldByData } from 'app/lib/form/form-helpers';
import Submit from './submit';

function getInputSetChildren(props) {
    return Object.keys(props)
        .filter((key) => /^\d+$/.test(key))
        .sort((a, b) => Number(a) - Number(b))
        .map((key) => props[key])
        .filter((child) => child && typeof child === 'object' && child.type);
}

export default function FormFieldControls(props) {
    // Unconditional: hooks must not follow the early returns below.
    const formContext = useFormContext();

    if (props[0].type == 'submit')
        return <Submit {...props[0]} handleSubmit={props.handleSubmit}/>

    if (props[1] && props[1].type == 'submit')
        return <Submit {...props[1]} handleSubmit={props.handleSubmit}/>

    if (props[0].type == 'button')
        return <Submit {...props[0]} handleSubmit={props.handleSubmit}/>

    const children = getInputSetChildren(props);
    if (!children.length) return null;

    const childProps = {
        use_caption_as_placeholder: props.use_caption_as_placeholder,
        form_layout: props.form_layout,
        noPadding: true,
        // The set draws the label column of a wide form; a field in the row fills its own share of it.
        caption_column: false,
    };

    return (
        <Field {...props} error2={formContext.formState.errors[props.name]}>
            <Row className="items-end gap-2 flex-wrap w-full">
                {children.map((child, index) => {
                    const childKey = `${props.name || 'input_set'}_${child.name || child.type || 'field'}_${index}`
                    // A text between inputs (the `:` between hours and minutes): as wide as itself, centred on the inputs.
                    if (child.type == 'value') {
                        const text = stripTags(String(child.value ?? '')).trim();
                        return text ? (
                            <View key={childKey} className="flex-none self-center">
                                <Text className="text-base text-muted-foreground">{text}</Text>
                            </View>
                        ) : null;
                    }
                    return (
                    <View
                        key={childKey}
                        className="flex-1 min-w-16"
                    >
                        {getFormFieldByData(child, props.handleSubmit, 'notitle', childProps, childKey)}
                    </View>
                    )
                })}
            </Row>
        </Field>
    );
}
