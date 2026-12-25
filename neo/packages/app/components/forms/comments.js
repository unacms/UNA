import { View, Row, ScrollView } from 'app/design/view'
import { useDeferredValue, useEffect, useMemo, useState } from 'react'
import { getFormFieldByData } from 'app/lib/form/form-helpers'
import { Keyboard, Platform } from 'react-native'
import { useFormContext } from 'react-hook-form'
import { editorHtmlHasContent, editorHtmlIsSubmittable, hasFiles, removeEmptyTags, getStoragePickerKind } from 'app/lib/util'
import { useCurrentUser } from 'app/context/user'
import Profile from 'app/ui/molecules/profile/profile'
import { FileButton, useFormUploading } from 'app/lib/form/form-helpers'
import { useWindowHeight, useIsDesktop } from 'app/context/measure';
import emitter, { EVENTS } from 'app/context/emitter';
import { useTranslation } from 'react-i18next'
import { StarsAction } from 'app/ui/atoms/stars'
import { focusInputOnMouseDown } from 'app/components/elements/chat/parts/message-input'

export default function FormComments(props) {
    const { t } = useTranslation()
    const isWeb = Platform.OS == 'web'
    const screenHeight = useWindowHeight();
    const isDesktop = useIsDesktop();
    const exProps = props?.exProps ?? {};
    const isModalForm = !!exProps.isModal;
    const shouldGrowFromBottom = isModalForm || !isDesktop;
    const minHeightEditor = props.data.inputs['cmt_id']?.value ? 160 : 20;
    const maxHeightEditor = isWeb ? 160 : (screenHeight - 300) / 2 // 300 is approximate keyboard height
    const formContext = useFormContext()
    const { register, setValue } = formContext
    const { currentUser } = useCurrentUser()
    let isAutoFocus = false;
    if (props.data.inputs['cmt_text']?.value){
        isAutoFocus = true;
    }
    if (props.data.inputs['cmt_text'].autofocus){
        isAutoFocus = props.data.inputs['cmt_text'].autofocus;
    }
   
  

    // Jobs reviews send `cmt_mood` (star rating).
    const hasMood = !!props.data.inputs['cmt_mood']
    // Slack-style formatting toggle: collapsed by default so rich comment composers stay uncluttered.
    const [formattingOpen, setFormattingOpen] = useState(false)

    const rawEditorText = formContext.watch('cmt_text')
    const imagesValue = formContext.watch('cmt_image')
    const moodValue = formContext.watch('cmt_mood')

    const hasText = useMemo(
        () => editorHtmlHasContent(rawEditorText),
        [rawEditorText]
    );

    const hasSubmittableText = useMemo(
        () => editorHtmlIsSubmittable(rawEditorText),
        [rawEditorText]
    );

    function setIsFocus() {
        // setIsExImage(false)
    }

    useEffect(() => {
        // The success cue plays when UNA returns the new comment (comments-browse).
        if (formContext.formState.isSubmitted) {
            formContext.setValue('cmt_text', '');
            if (hasMood) {
                formContext.setValue('cmt_mood', 0);
            }
            emitter.emit(EVENTS.comment, { action: 'send'})
            emitter.emit(EVENTS.editor, { action: 'set_content', value: '' })
            emitter.emit(EVENTS.fieldFiles('cmt_image'), { action: 'clear' })
            if (!isWeb) {
                emitter.emit(EVENTS.editor, { action: 'blur' })
                Keyboard.dismiss()
            }
        }
    }, [formContext.formState.isSubmitted, formContext, isWeb, hasMood]);

    const handleSubmitWithSanitization = () => {
        let sanitizedHtml = removeEmptyTags(formContext.getValues('cmt_text') || '');
        const images = formContext.getValues('cmt_image');
        if (!editorHtmlIsSubmittable(sanitizedHtml) && !hasFiles(images)) return;

        formContext.setValue('cmt_text', sanitizedHtml, { shouldValidate: true, shouldDirty: true });
        setFormattingOpen(false);
        props.handleSubmit();
    };

    const handleEditorEnterSubmit = () => {
        handleSubmitWithSanitization();
    };

    // Copies with the composer's look; `props` itself is never written to.
    const submitInput = {
        ...props.data.inputs['cmt_submit'],
        hide_errors: true,
        icon: 'ArrowUp',
        style: 'bordered',
        rounded: 'true',
        icon_only: true,
    }
    const imageInput = {
        ...props.data.inputs['cmt_image'],
        rounded: 'true',
        variant: 'default',
    }
    // Comment storage decides: images-only modules keep the photo icon, others get a generic attachment.
    const attachIcon = getStoragePickerKind(imageInput.ext_allow) === 'any' ? 'Paperclip' : 'Image'

    // UNA's editor with a toolbar (Discussions): Slack-style single box with text on top,
    // an optional horizontally scrollable formatting bar when toggled, and a clean bottom bar
    // showing `+` (attachments) and `Aa` (formatting toggle) on the left and Send on the right.
    // The editor draws no box of its own (`bg: 'transparent'`), and the avatar is left out.
    // With rating stars the actions stay on the standard composer row.
    const isRich = props.data.inputs['cmt_text'].html == 2 || props.data.inputs['cmt_text'].html == 1
    const isRichBar = isRich && !hasMood
    // A picture shows while it uploads, before it is in the field's value.
    const isUploading = useFormUploading(props.name)
    // The upload ends one render before its file is in the value: the deferred copy covers that render.
    const wasUploading = useDeferredValue(isUploading)
    const hasContent = !!hasText || hasFiles(imagesValue) || isUploading || wasUploading || isRich

    // The attached files, between the text and the buttons. Always mounted: the field holds the uploads.
    const attachments = (
        <ScrollView horizontal={true} className="w-full grow-0">
            <Row className="flex-wrap">
                {getFormFieldByData(
                    imageInput,
                    props.handleSubmit,
                    'notitle',
                    { hide_button: true, list_only: true, asDefaultStorage: true, form_name: props.name }
                )}
            </Row>
        </ScrollView>
    )

    // Class strings picked by plain statements (each one written out for Tailwind).
    let textBoxClass = 'px-4 pt-3 pb-2 min-h-10 flex-auto min-w-0 w-full'
    if (!isRichBar) {
        const justify = shouldGrowFromBottom ? 'justify-center' : 'justify-start'
        const room = hasContent ? 'mb-10 w-full' : 'ms-10'
        textBoxClass = `p-3 min-h-12 flex-auto min-w-0 items-center ${justify} ${room}`
    }
    // The mood stars sit on the composer toolbar so the empty pill stays a single
    // line — same row as the placeholder and attach button — then drop to the
    // bottom with attach/send once the composer expands.
    const moodInline = hasMood && !hasContent
    let actionsClass = 'absolute bottom-1.5 right-1.5'
    if (moodInline) actionsClass = 'pe-1.5'

    useEffect(() => {
        if (!hasMood) return
        register('cmt_mood')
    }, [register, hasMood])

    return (
        
        // Resting composer is a single-line pill; once there's content (or the
        // rich toolbar expands it) the taller box switches to a card radius.
        <View
            className={`w-full flex-auto web:cursor-text bg-popover/80 backdrop-blur-lg shadow-input-outline dark:shadow-input-outline-deep ${hasContent ? 'rounded-xl' : 'rounded-full'}`}
            {...(isWeb ? { onMouseDown: focusInputOnMouseDown } : null)}
        >
            {getFormFieldByData(
                props.data.inputs['action'],
                props.handleSubmit,
                'custom'
            )}
            {getFormFieldByData(
                props.data.inputs['cmt_cf'],
                props.handleSubmit,
                'custom'
            )}
            {getFormFieldByData(
                props.data.inputs['cmt_parent_id'],
                props.handleSubmit,
                'custom'
            )}
            {getFormFieldByData(
                props.data.inputs['id'],
                props.handleSubmit,
                'custom'
            )}
            {getFormFieldByData(
                props.data.inputs['sys'],
                props.handleSubmit,
                'custom'
            )}
            <Row className={`w-full gap-1 flex-auto ${shouldGrowFromBottom ? 'items-end' : 'items-start'} `}>
                <View className="flex-auto min-w-0">
                    {isRichBar ? (
                        <View className="items-stretch min-w-0">
                            <View
                                className={textBoxClass}
                                style={{
                                    ...(isWeb && { transition: 'height 0.1s cubic-bezier(0.25, 0.1, 0.25, 1), padding-bottom 0.1s cubic-bezier(0.25, 0.1, 0.25, 1)' }),
                                }}
                            >
                                {getFormFieldByData(
                                    props.data.inputs['cmt_text'],
                                    props.handleSubmit,
                                    'custom',
                                    {
                                        form_name: props.name,
                                        container_class: 'comments',
                                        classes: 'text-card-foreground tiptap-comments',
                                        autofocus: isAutoFocus,
                                        bg: 'transparent',
                                        toolbarOpen: formattingOpen,
                                        onToolbarOpenChange: setFormattingOpen,
                                        showToolbarToggle: true,
                                        toolbarToggleSize: 'small',
                                        toolbarToggleShape: 'circle',
                                        toolbarClassName: '-mx-1.5 pt-1',
                                        toolbarLeading: (
                                            <>
                                                <FileButton
                                                    style="bordered"
                                                    controlSize="small"
                                                    borderShape="circle"
                                                    field_name="cmt_image"
                                                    icon="Plus"
                                                    tooltip={t('Add attachment')}
                                                    source="library"
                                                />
                                                {!isWeb && !formattingOpen ? (
                                                    <FileButton
                                                        field_name="cmt_image"
                                                        style="borderless"
                                                        controlSize="small"
                                                        borderShape="circle"
                                                        icon="Camera"
                                                        source="camera"
                                                    />
                                                ) : null}
                                            </>
                                        ),
                                        aboveToolbar: attachments,
                                        toolbarTrailing: getFormFieldByData(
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
                                                alt: t('Post'),
                                                tooltip: t('Post'),
                                            }
                                        ),
                                        placeholder: t('Leave a comment...'),
                                        noPadding: true,
                                        initialHeight: minHeightEditor,
                                        maxHeight: maxHeightEditor,
                                        onFocus: setIsFocus,
                                        // Cmd/Ctrl+Enter submits; plain Enter is a newline
                                        // unless `comments.submit_comment_on_enter` is on.
                                        onEnterSubmit: handleEditorEnterSubmit,
                                    }
                                )}
                            </View>
                        </View>
                    ) : (
                    <View className="relative items-stretch">
                        <Row className={moodInline ? 'items-center' : undefined}>
                            <View
                                className={textBoxClass}
                                style={{
                                    ...(isWeb && { transition: 'height 0.1s cubic-bezier(0.25, 0.1, 0.25, 1), padding-bottom 0.1s cubic-bezier(0.25, 0.1, 0.25, 1)' }),
                                }}
                            >
                                {getFormFieldByData(
                                    props.data.inputs['cmt_text'],
                                    props.handleSubmit,
                                    'custom',
                                    {
                                        form_name: props.name,
                                        container_class: 'comments',
                                        classes: 'text-card-foreground tiptap-comments',
                                        autofocus: isAutoFocus,
                                        bg: 'transparent',
                                        // With stars a rich editor still draws its own toolbar.
                                        aboveToolbar: isRich ? attachments : undefined,
                                        placeholder: t('Leave a comment...'),
                                        noPadding: true,
                                        initialHeight: minHeightEditor,
                                        maxHeight: maxHeightEditor,
                                        onFocus: setIsFocus,
                                        // Cmd/Ctrl+Enter submits; plain Enter is a newline
                                        // unless `comments.submit_comment_on_enter` is on.
                                        onEnterSubmit: handleEditorEnterSubmit,
                                    }
                                )}
                                {isRich ? null : attachments}
                            </View>
                            <View className={actionsClass}>
                                <Row className="items-center justify-center gap-1.5">
                                    {hasMood ? (
                                        <StarsAction
                                            rating={Number(moodValue) || 0}
                                            onChange={(next) => setValue('cmt_mood', next, { shouldDirty: true })}
                                            starSize={isDesktop ? 22 : 20}
                                            hitSize={isDesktop ? 40 : 36}
                                        />
                                    ) : null}
                                    <FileButton style="borderless" field_name="cmt_image" size="sm" icon={attachIcon} source="library" />
                                    {!isWeb ? (
                                        <FileButton field_name="cmt_image" style="borderless" size="sm" icon="Camera" source="camera" />
                                    ) : null}
                                    {/* Always mounted, hidden while empty: the button is a code-split
                                        form field, and loading it at the first character suspended
                                        the composer, which took the editor's focus. */}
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
                                                    alt: t('Post'),
                                                    tooltip: t('Post'),
                                                }
                                            )}
                                    </View>
                                </Row>
                            </View>
                        </Row>
                        {currentUser ? (
                            <View className="absolute flex bottom-1.5 left-1.5 items-center justify-center">
                                <Profile
                                    {...currentUser}
                                    url_avatar={currentUser.avatar}
                                    color={currentUser.color}
                                    displayType="unit_wo_info"
                                    displaySize="md"
                                />
                            </View>
                        ) : null}
                    </View>
                    )}
                </View>
            </Row>
        </View>
    )
}
