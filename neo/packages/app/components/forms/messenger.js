import { View, Row, ScrollView } from 'app/design/view'
import { useEffect, useMemo, useRef } from 'react'
import { getFormFieldByData } from 'app/lib/form/form-helpers'
import { Keyboard, Platform } from 'react-native'
import { useFormContext } from 'react-hook-form'
import { useFormInstanceId } from 'app/context/form-instance'
import { IncomingMessage } from './incoming-message'
import { appSetting, editorHtmlHasContent, editorHtmlIsSubmittable, hasFiles, removeEmptyTags } from 'app/lib/util'
import { useCurrentUser } from 'app/context/user'
import Profile from 'app/ui/molecules/profile/profile'
import { FileButton } from 'app/lib/form/form-helpers'
import { useWindowHeight, useIsDesktop } from 'app/context/measure'
import emitter, { EVENTS } from 'app/context/emitter'
import { useTranslation } from 'react-i18next'
import { MessageInput } from 'app/components/elements/chat/parts/message-input'

/** Send time in seconds. Module level on purpose: it is called from the submit handler, never while rendering. */
const nowInSeconds = () => Math.floor(Date.now() / 1000)

export default function FormMessenger(props) {
    const { t } = useTranslation()
    const isWeb = Platform.OS == 'web'
    const screenHeight = useWindowHeight()
    const isDesktop = useIsDesktop()
    const minHeightEditor = 20
    const maxHeightEditor = isWeb ? 160 : (screenHeight - 300) / 2
    const formContext = useFormContext()
    const formInstanceId = useFormInstanceId()
    const attach = useRef(null)
    const { currentUser } = useCurrentUser()

    const rawEditorText = formContext.watch('message')
    const imagesValue = formContext.watch('files')

    const hasText = useMemo(
        () => editorHtmlHasContent(rawEditorText),
        [rawEditorText]
    )

    const hasSubmittableText = useMemo(
        () => editorHtmlIsSubmittable(rawEditorText),
        [rawEditorText]
    )

    useEffect(() => {
        // The success cue plays when UNA returns the sent message (messenger/parts/common.js).
        if (formContext.formState.isSubmitted) {
            formContext.setValue('message', '')
            emitter.emit(EVENTS.editor, { action: 'set_content', value: '', form_instance_id: formInstanceId })
            emitter.emit(EVENTS.fieldFiles('files'), { action: 'clear', form_instance_id: formInstanceId })
            if (!isWeb) {
                emitter.emit(EVENTS.editor, { action: 'blur', form_instance_id: formInstanceId })
                Keyboard.dismiss()
            }
        }
    }, [formContext.formState.isSubmitted, formContext, formInstanceId, isWeb])

    const handleSubmitWithSanitization = () => {
        let sanitizedHtml = removeEmptyTags(formContext.getValues('message') || '')
        const images = formContext.getValues('files')
        if (!editorHtmlIsSubmittable(sanitizedHtml) && !hasFiles(images)) return

        formContext.setValue('message', sanitizedHtml, { shouldValidate: true, shouldDirty: true })
        formContext.setValue('payload', nowInSeconds())
        props.handleSubmit()
    }

    const handleEditorEnterSubmit = () => {
        handleSubmitWithSanitization()
    }

    // Copies with the composer's look; `props` itself is never written to.
    const submitInput = {
        ...props.data.inputs['submit'],
        hide_errors: true,
        icon: 'ArrowUp',
        style: 'bordered',
        rounded: 'true',
        icon_only: true,
    }
    const filesInput = {
        ...props.data.inputs['files'],
        rounded: 'true',
        variant: 'default',
    }

    const hasContent = !!hasText || !!imagesValue

    return (
        <>
        {!isWeb && <IncomingMessage attach={attach} name={props.name} inputs={props.data.inputs} />}
        <MessageInput
            expanded={hasContent}
            header={<>
                {getFormFieldByData(props.data.inputs['action'], props.handleSubmit, 'custom')}
                {getFormFieldByData(props.data.inputs['cf'], props.handleSubmit, 'custom')}
                {getFormFieldByData(props.data.inputs['payload'], props.handleSubmit, 'custom')}
                {getFormFieldByData(props.data.inputs['id'], props.handleSubmit, 'custom')}
                {getFormFieldByData(props.data.inputs['message_id'], props.handleSubmit, 'custom')}
                {getFormFieldByData(props.data.inputs['send'], props.handleSubmit, 'custom')}
            </>}
            avatar={currentUser ? (
                <Profile
                    {...currentUser}
                    url_avatar={currentUser.avatar}
                    color={currentUser.color}
                    displayType="unit_wo_info"
                    displaySize="sm"
                />
            ) : null}
            actions={<>
                <FileButton style="borderless" field_name='files' size="sm" icon="Image" source='library' />
                {!isWeb ? (
                    <FileButton field_name='files' style="borderless" size='sm' icon="Camera" source='camera' />
                ) : null}
                {/* Always mounted, hidden while empty: the button is a code-split form field, and
                    loading it at the first character suspended the composer, which took the
                    editor's focus. */}
                <View className={hasContent ? '' : 'hidden'}>
                        {getFormFieldByData(
                            submitInput,
                            handleSubmitWithSanitization,
                            'custom',
                            {
                                form_name: props.name,
                                disabled: !hasSubmittableText && !hasFiles(imagesValue),
                                className: 'w-full h-full',
                                notFullWidth: true,
                                noPadding: true,
                                icon_only: true,
                                icon: 'ArrowUp',
                                title: t('Send'),
                                size: 'sm',
                                style: 'glassProminent',
                                rounded: true,
                                alt: t('Send'),
                                tooltip: t('Send'),
                            }
                        )}
                </View>
            </>}
            footer={<>
                <ScrollView horizontal={true}>
                    <Row className="flex-wrap  mx-1">
                        {getFormFieldByData(
                            filesInput,
                            props.handleSubmit,
                            'notitle',
                            { hide_button: true, list_only: true, asDefaultStorage: true, scopeToForm: !isWeb, attachRef: isWeb ? undefined : attach, form_name: props.name }
                        )}
                    </Row>
                </ScrollView>
                {getFormFieldByData(props.data.inputs['cmt_mood'], props.handleSubmit, 'custom')}
            </>}
        >
            {getFormFieldByData(
                props.data.inputs['message'],
                props.handleSubmit,
                'custom',
                {
                    form_name: props.name,
                    container_class: 'comments',
                    classes: 'text-card-foreground tiptap-comments',
                    autofocus: false,
                    bg: 'transparent',
                    placeholder: t('Message...'),
                    noPadding: true,
                    initialHeight: minHeightEditor,
                    maxHeight: maxHeightEditor,
                    onEnterSubmit: handleEditorEnterSubmit,
                    enableSubmitOnEnter: isDesktop && appSetting('messenger', 'submit_on_enter_desktop') !== false,
                    focus: true,
                }
            )}
        </MessageInput>
        </>
    )
}
