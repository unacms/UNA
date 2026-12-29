import { useCallback, useEffect, useState } from 'react'
import { useFormField } from 'app/lib/form/use-form-field'
import { captchaConfig } from 'app/lib/form/captcha'
import { Text } from 'app/design/typography'
import { NeoButton } from 'app/design/controls'
import Field from './_field'
import CaptchaWidget from './captcha-widget'

export default function FormFieldCaptcha(props) {
    const { captcha, attempt } = props
    if (!captcha) return null
    return <Challenge key={JSON.stringify([captcha.provider, captcha.sitekey, attempt])} {...props} />
}

function Challenge(props) {
    const { captcha, caption } = props
    const { field: { value, onChange } } = useFormField(props, { syncValue: false, defaultValue: '' })
    const [failed, setFailed] = useState(false)
    const available = !!captchaConfig(captcha.provider, captcha.sitekey)

    // Each proof belongs to a single attempt, even when a different field failed.
    useEffect(() => {
        onChange('')
    }, [onChange])

    const onResult = useCallback(token => {
        const valid = typeof token === 'string' && !!token.trim()
        onChange(valid ? token : '')
        setFailed(!valid)
    }, [onChange])

    return (
        <Field {...props} value={value} label_style="regular">
            {!available || failed ? (
                <>
                    <Text accessibilityRole="alert">{captcha.unavailable}</Text>
                    {available && <NeoButton label={captcha.retry} onPress={() => setFailed(false)} />}
                </>
            ) : (
                <CaptchaWidget captcha={captcha} caption={caption} solved={!!value} onResult={onResult} />
            )}
        </Field>
    )
}
