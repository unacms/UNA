import { useMemo, useState } from 'react';
import CountryFlag from 'react-native-country-flag';
import { getCountries, getCountryCallingCode } from 'libphonenumber-js/min';
import { phoneEntry } from 'app/lib/form/phone-entry';
import { useTranslation } from 'react-i18next';
import { Row, View } from 'app/design/view';
import { NeoButton, Input, Modal } from 'app/design/controls';
import RbList from 'app/ui/molecules/form-controls/radio-list';
import Field, { AdaptiveLabel, adaptiveCaption, isAdaptiveLabelInside } from './_field';
import { useFormField } from 'app/lib/form/use-form-field';

function countryOptions(language) {
    let names;
    try {
        names = new Intl.DisplayNames(language?.replace(/_/g, '-'), { type: 'region' });
    } catch {
        // Older runtimes and custom language codes fall back to country codes.
    }
    return getCountries().map(code => {
        const dial = '+' + getCountryCallingCode(code);
        return {
            value: code,
            label: (names?.of(code) || code) + ' (' + dial + ')',
            icon: <CountryFlag isoCode={code} size={20} />,
        };
    }).sort((a, b) => a.label.localeCompare(b.label));
}

export default function FormFieldPhone(props) {
    const {
        name,
        field,
        placeholder,
        readOnly,
        placeholderTextColor,
        focused,
        onFocus,
        onBlur,
        isAdaptiveLabel,
    } = useFormField(props, { returnKey: false });

    const { t, i18n } = useTranslation();
    const [modalVisible, setModalVisible] = useState(false);
    const [searchValue, setSearchValue] = useState('');
    const [country, setCountry] = useState('');
    const [draft, setDraft] = useState(null);
    const value = String(field.value ?? '');
    const selection = country || phoneEntry(value).country;
    const query = searchValue.trim().toLowerCase();
    const options = useMemo(() => modalVisible ? countryOptions(i18n.language) : [], [modalVisible, i18n.language]);
    const filteredCountries = query
        ? options.filter(option => option.label.toLowerCase().includes(query))
        : options;

    function commit(text, selected, changeCountry = false) {
        const next = phoneEntry(text, selected, changeCountry);
        setCountry(next.country);
        // Leave the caret alone while typing. Submit the formatted value even on a keyboard submit.
        setDraft(changeCountry ? null : { raw: text, value: next.value });
        field.onChange(next.value);
    }

    const input = (
        <Input
            value={focused && draft?.value === value ? draft.raw : value}
            keyboardType="phone-pad"
            placeholder={placeholder}
            autoComplete="tel"
            onChangeText={(text) => commit(text, selection)}
            autoFocus={props.auto_focus}
            name={name}
            readOnly={readOnly}
            placeholderTextColor={placeholderTextColor}
            onFocus={onFocus}
            onBlur={(event) => { setDraft(null); onBlur(event); }}
            aria-label={props.caption}
        />
    );

    // The adaptive caption belongs to the number input, not the whole row, or it would sit over the
    // country button; so the field renders no label of its own and the input gets one here.
    return (
        <Field {...props} value={field.value} focused={focused} isAdaptiveLabel={false}>
            <Row className="gap-x-2">
                <NeoButton
                    controlSize="large"
                    image={selection ? <CountryFlag isoCode={selection} size={24} /> : undefined}
                    label={selection ? '+' + getCountryCallingCode(selection) : t('Country code')}
                    accessibilityLabel={selection ? t('Country code') + ' +' + getCountryCallingCode(selection) : t('Country code')}
                    disabled={readOnly}
                    expoUI={false}
                    onPress={() => setModalVisible(true)}
                />
                {/* Field hides the caption for `notitle` (grouped fields in an input set); so does this label. */}
                {isAdaptiveLabel && props.caption && props.format !== 'notitle' ? (
                    <AdaptiveLabel
                        caption={adaptiveCaption(props)}
                        value={value}
                        focused={focused}
                        inside={isAdaptiveLabelInside(props.size)}
                        className="flex-1 w-auto"
                    >
                        {input}
                    </AdaptiveLabel>
                ) : input}
                <Modal
                    title={t('Choose country')}
                    onClose={() => setModalVisible(false)}
                    onVisible={modalVisible}
                    transparent
                    headerBorder
                    scrollable
                >
                    <View className="pb-2">
                        <Input
                            autoFocus
                            name="search"
                            placeholder={t('Search...')}
                            defaultValue={searchValue}
                            onChangeText={setSearchValue}
                        />
                    </View>
                    <RbList
                        values={filteredCountries}
                        selectedValue={selection}
                        setValue={(code) => {
                            commit(value, code, true);
                            setSearchValue('');
                            setModalVisible(false);
                        }}
                    />
                </Modal>
            </Row>
        </Field>
    );
}
