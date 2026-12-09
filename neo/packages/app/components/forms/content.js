import { View } from 'app/design/view'
import { resolveRequiredMark } from 'app/lib/form/label-style'
import { getFormFieldByData, getHiddenFields } from 'app/lib/form/form-helpers'
import { appSetting } from 'app/lib/util'
import MediaAttachments, { getMediaFields } from 'app/components/form-fields/media-attachments'
import { useTranslation } from 'react-i18next'
import { inplaceField, useInplaceFormDisplay } from 'app/components/elements/inplace-edit/inplace-form'

export default function FormAds(props) {
    const { t } = useTranslation()
    const { data, handleSubmit, name } = props
    const inputs = data.inputs

    const visibleKeys = Object.keys(inputs).filter(
        (key) => inputs[key] && inputs[key].type !== 'hidden'
    )
    const mediaFields = getMediaFields(inputs).filter((f) => visibleKeys.includes(f.key))
    const firstMediaKey = mediaFields[0]?.key
    const renderKeys = visibleKeys.filter(
        (key) => !mediaFields.some((f) => f.key === key) || key === firstMediaKey
    )
    const lastKey = renderKeys[renderKeys.length - 1]
    const useCaptionAsPlaceholder = appSetting('forms', 'without_captions').includes(name)
    const requiredMark = resolveRequiredMark(data?.params?.required_mark)
    // The operator's edit mode moves the fields and edits their captions here too, as on UNA's site.
    const inplaceDisplay = useInplaceFormDisplay(data, name)

    return (
        <View className={appSetting('forms', 'form_container')}>
            {getHiddenFields(inputs, handleSubmit)}
            <View className="w-full gap-4" data-inplace-form={inplaceDisplay || undefined}>
                {renderKeys.map((key) => {
                    if (key === firstMediaKey) {
                        return (
                            <MediaAttachments
                                key="media-attachments"
                                inputs={inputs}
                                handleSubmit={handleSubmit}
                                formName={name}
                                label={t('Attachments')}
                            />
                        )
                    }

                    return inplaceField(getFormFieldByData(
                        inputs[key],
                        handleSubmit,
                        'default',
                        {
                            form_name: name,
                            noPadding: key === lastKey,
                            use_caption_as_placeholder: useCaptionAsPlaceholder,
                            required_mark: requiredMark,
                        },
                        key
                    ), inplaceDisplay)
                })}
            </View>
        </View>
    )
}
