import { useEffect, useRef, useState, type RefObject } from 'react'
import { useFormContext, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { NeoButton } from 'app/design/controls'
import { Text } from 'app/design/typography'
import { Row, View } from 'app/design/view'
import { useFormInstanceId } from 'app/context/form-instance'
import emitter, { EVENTS } from 'app/context/emitter'
import { formHasPendingUploads, useFormUploading } from 'app/lib/form/form-helpers'
import { useIsFocused } from 'app/lib/hooks/router'
import { dismissShare, usePendingShare, type PendingShare } from 'app/lib/navigation/pending-share'
import { messageValue, type SharedMedia } from 'app/lib/navigation/shared-message'
import { editorHtmlHasContent, hasFiles, isExtAllowed } from 'app/lib/util'

export function ShareNotice() {
    const share = usePendingShare()
    const { t } = useTranslation()
    if (!share) return null
    return (
        <Row className="items-center px-4 py-2 gap-2 bg-accent">
            <Text className="flex-1 text-accent-foreground">{share.message ? t('share_choose_chat') : t('share_unavailable')}</Text>
            <NeoButton style="borderless" label={t('Cancel')} onPress={() => dismissShare(share)} />
        </Row>
    )
}

type Input = { disabled?: boolean; html?: number | string; attrs?: { disabled?: string; readonly?: string } }

function locked(input: Input) {
    return input.disabled || input.attrs?.disabled === 'disabled' || input.attrs?.readonly === 'readonly'
}

type Props = {
    name: string
    attach: RefObject<((assets: SharedMedia[]) => Promise<void>) | null>
    inputs: {
        message?: Input
        files?: Input & { multiple?: boolean; ext_allow?: string; ext_deny?: string }
    }
}

export function IncomingMessage(props: Readonly<Props>) {
    const share = usePendingShare()
    const focused = useIsFocused()
    if (!share || !focused) return null
    return <Preview {...props} share={share} />
}

function Preview({ name, inputs, share, attach }: Readonly<Props & { share: PendingShare }>) {
    const { t } = useTranslation()
    const instance = useFormInstanceId()
    const form = useFormContext()
    const [busy, setBusy] = useState(false)
    const [failed, setFailed] = useState<PendingShare | null>(null)
    const active = useRef(false)
    const message = share.message
    const { files } = inputs
    const [chat, draft, attachments] = useWatch({ control: form.control, name: ['id', 'message', 'files'] })
    const uploading = useFormUploading(name)
    const hasDraft = uploading || editorHtmlHasContent(draft) || hasFiles(attachments)
    useEffect(() => {
        active.current = true
        return () => { active.current = false }
    }, [])

    const unavailable = !message || !instance || !inputs.message || locked(inputs.message) ||
        (message.media.length > 0 && (!files || locked(files) ||
            (!files.multiple && message.media.length > 1) ||
            message.media.some(item => !isExtAllowed(item.fileName, files.ext_allow, files.ext_deny))))
    const occupied = () => editorHtmlHasContent(form.getValues('message')) || hasFiles(form.getValues('files')) ||
        formHasPendingUploads(name, instance)
    const add = async () => {
        if (!message || unavailable || busy || occupied()) return
        setBusy(true)
        try {
            const { assets, discard } = await share.prepare()
            // The member can navigate, switch profiles, or start typing during a copy.
            if (!active.current || share !== usePendingShare.getState() || chat !== form.getValues('id') || occupied()) {
                discard()
                return
            }
            if (assets.length && !attach.current) {
                discard()
                setFailed(share)
                return
            }
            if (message.text) {
                const rich = Number(inputs.message?.html) > 0
                const value = messageValue(message.text, rich)
                form.setValue('message', value, { shouldDirty: true, shouldValidate: true })
                if (rich) emitter.emit(EVENTS.editor, { action: 'set_content', value, form_instance_id: instance })
            }
            if (assets.length) await attach.current?.(assets)
            dismissShare(share)
        } catch {
            if (active.current) setFailed(share)
        } finally {
            if (active.current) setBusy(false)
        }
    }

    return (
        <View className="w-full rounded-2xl bg-popover shadow-card-outline dark:shadow-card-outline-deep p-3 mb-2 gap-2">
            {unavailable || failed === share ? <Text className="text-popover-foreground">{t('share_unavailable')}</Text> : <>
                {message.text ? <Text className="text-popover-foreground" numberOfLines={2}>{message.text}</Text> : null}
                {message.media.length ? <Text className="text-muted-foreground">{t('share_media', { total: message.media.length })}</Text> : null}
                {hasDraft ? <Text className="text-muted-foreground">{t('share_finish_draft')}</Text> : null}
            </>}
            <Row className="items-center justify-end flex-wrap gap-2">
                <NeoButton style="borderless" label={t('Cancel')} onPress={() => dismissShare(share)} />
                {!unavailable && failed !== share && (
                    <NeoButton label={t('share_add')} disabled={busy || hasDraft} onPress={add} />
                )}
            </Row>
        </View>
    )
}
