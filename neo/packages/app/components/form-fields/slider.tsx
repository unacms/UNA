import Field from './_field';
import { Text } from 'app/design/typography';
import { Slider } from '@react-native-assets/slider';
import { useThemeName } from 'app/design/theme';
import { Row, View } from 'app/design/view';
import { appSetting } from 'app/lib/util';
import { useFormField } from 'app/lib/form/use-form-field';
import { sliderBounds, sliderInitialValue } from 'app/lib/form/field-initial-values';
import { useClassColor } from 'app/lib/hooks/use-class-color';

// One look with the range slider (doublerange.js).
const themeSettings = appSetting('theme', 'doublerange');

type FormFieldSliderProps = {
    name: string;
    caption?: string;
    value?: string | number | null;
    attrs?: { min?: string | number; max?: string | number; step?: string | number };
} & Record<string, any>;

/** UNA's `slider` field: one number between `attrs.min` and `attrs.max`. */
export default function FormFieldSlider(props: Readonly<FormFieldSliderProps>) {
    const themeName = useThemeName();
    const { min, max, step } = sliderBounds(props);
    const { field, readOnly } = useFormField(props, {
        defaultValue: sliderInitialValue(props),
        syncValue: false,
    });
    const value = Number(field.value);

    const trackColor = useClassColor(themeSettings.track_class);
    const rangeColor = useClassColor(themeSettings.range_class);
    const thumbColor = useClassColor(themeSettings.thumb_class);

    return (
        <Field {...props}>
            <Row className="w-full items-center gap-3">
                <View className="flex-auto px-2">
                    <Slider
                        accessibilityLabel={props.caption}
                        value={Number.isNaN(value) ? min : value}
                        onValueChange={(next: number) => field.onChange(String(Number(next.toFixed(6))))}
                        trackHeight={themeSettings.track_height}
                        thumbSize={themeSettings.thumb_size}
                        slideOnTap={true}
                        enabled={!readOnly}
                        minimumValue={min}
                        maximumValue={max}
                        step={step}
                        maximumTrackTintColor={themeSettings.outbound_color?.[themeName] ?? trackColor}
                        minimumTrackTintColor={themeSettings.inbound_color?.[themeName] ?? rangeColor}
                        thumbTintColor={themeSettings.thumb_tint_color?.[themeName] ?? thumbColor}
                    />
                </View>
                <Text className={themeSettings.text_value}>{field.value}</Text>
            </Row>
        </Field>
    );
}
