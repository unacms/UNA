'use client'
/**
 * Universal editor toolbar — Enriched visual (flat text buttons), Tentap-parity commands.
 * Shared UI + enriched adapter. Tentap adapter lives in `editor-toolbar-tentap.ts`
 * so enriched does not pull `@10play/tentap-editor`.
 */
import { useState, useCallback, useMemo, useEffect, useRef, type ReactNode } from 'react'
import { Platform, TextInput } from 'react-native'
import { View, Row, ScrollView } from 'app/design/view'
import { NeoButton } from 'app/design/controls'
import { inputFontScaleProps } from 'app/design/typography'
import { appSetting, cn } from 'app/lib/util'
import { fetcher } from 'app/lib/fetcher'
import { getTiptapEditorFromContainer } from 'app/lib/editor/comment-editor-keyboard'
import { useTranslation } from 'react-i18next'
import { toEmbedImageSrc, tableMarkdownFromImageSrc } from 'app/lib/editor/inline-video'
import { UNA_URL } from 'app/config'
import DropdownMenu from 'app/ui/atoms/dropdown-menu'
import {
    resolveToolbarOpen,
    getToolbarScrollEdges,
    getToolbarScrollMask,
    type ToolbarScrollEdges,
} from 'app/lib/editor/editor-toolbar-state'

export const EDITOR_TOOLBAR_COMMAND_IDS = [
    'heading',
    'bold',
    'italic',
    'link',
    'checklist',
    'code',
    'underline',
    'strikethrough',
    'quote',
    'bullet',
    'ordered',
    'indent',
    'outdent',
    'undo',
    'redo',
    'align',
    'image',
    'video',
    'source',
]

/** Accessible names of the toolbar buttons (every button shows an icon). */
export const COMMAND_LABELS: Record<string, string> = {
    heading: 'Heading',
    bold: 'Bold',
    italic: 'Italic',
    link: 'Link',
    checklist: 'Checklist',
    code: 'Code',
    underline: 'Underline',
    strikethrough: 'Strikethrough',
    quote: 'Quote',
    bullet: 'Bulleted list',
    ordered: 'Numbered list',
    indent: 'Indent',
    outdent: 'Outdent',
    undo: 'Undo',
    redo: 'Redo',
    image: 'Image',
    video: 'Video',
    embed: 'Embed',
    align: 'Align',
    source: 'HTML source',
}

/** Formatting buttons show their letter in that style (Lucide's letter icons look cramped at mini size). */
const COMMAND_GLYPHS: Record<string, { text: string; className: string }> = {
    bold: { text: 'B', className: 'font-bold' },
    italic: { text: 'I', className: 'font-normal italic font-serif' },
    underline: { text: 'U', className: 'font-normal underline' },
    strikethrough: { text: 'S', className: 'font-normal line-through' },
    quote: { text: '“', className: 'font-bold font-serif text-xl leading-none' },
}

/** Lucide icons shown instead of the text label (the label stays as the a11y name). */
export const COMMAND_ICONS: Record<string, string> = {
    bullet: 'List',
    ordered: 'ListOrdered',
    indent: 'ListIndentIncrease',
    outdent: 'ListIndentDecrease',
    undo: 'Undo2',
    redo: 'Redo2',
    checklist: 'ListTodo',
    code: 'Braces',
    image: 'Image',
    video: 'Video',
    embed: 'CodeXml',
    source: 'FileCode',
}

/** Paragraph alignments of the align menu; `left` clears it (`auto`). */
const ALIGNMENTS = [
    { id: 'left', title: 'Align left', icon: 'TextAlignStart' },
    { id: 'center', title: 'Align center', icon: 'TextAlignCenter' },
    { id: 'right', title: 'Align right', icon: 'TextAlignEnd' },
]

/** Block types of the heading menu; `paragraph` clears the active heading. */
const HEADINGS = [
    { id: 'paragraph', title: 'Normal text', icon: 'Heading' },
    { id: 'h1', title: 'Heading 1', icon: 'Heading1' },
    { id: 'h2', title: 'Heading 2', icon: 'Heading2' },
    { id: 'h3', title: 'Heading 3', icon: 'Heading3' },
]
const HEADING_TOGGLES: Record<string, string> = { h1: 'toggleH1', h2: 'toggleH2', h3: 'toggleH3' }

/** Width presets for a selected body image / video / embed (web); inserted media is at most 720px. */
const MEDIA_SIZES = [
    { id: 'size-s', label: 'S', width: 240 },
    { id: 'size-m', label: 'M', width: 360 },
    { id: 'size-l', label: 'L', width: 540 },
    { id: 'size-xl', label: 'XL', width: 720 },
]

type SelectedMedia = { pos: number; width: number; height: number }

/** Menu row: text only (the trigger shows the icon); `selected` marks the current choice. */
type ToolbarMenuItem = { id: string; title: string; selected?: boolean }

/** Toolbar item: a button, or (with `menu`) a dropdown whose choice goes to `onSelect`. */
type ToolbarItem = {
    id: string
    disabled?: boolean
    active?: boolean
    onPress?: () => void
    label?: string
    icon?: string
    menu?: ToolbarMenuItem[]
    focusAfterSelect?: () => void
    onSelect?: (id: string) => void
}

/** Web: the image node TipTap has selected (a click on it), `null` otherwise. */
function useSelectedMedia(tipTap: any): SelectedMedia | null {
    const [media, setMedia] = useState<SelectedMedia | null>(null)
    const lastKey = useRef('')

    useEffect(() => {
        if (!tipTap?.on) return undefined
        const update = () => {
            const sel = tipTap.state?.selection
            const node = sel?.node
            // Table blocks span the body: no size presets.
            const next = node?.type?.name?.toLowerCase().includes('image') && !tableMarkdownFromImageSrc(node.attrs?.src)
                ? { pos: sel.from, width: Number(node.attrs?.width) || 0, height: Number(node.attrs?.height) || 0 }
                : null
            const key = next ? `${next.pos}:${next.width}:${next.height}` : ''
            if (key === lastKey.current) return
            lastKey.current = key
            setMedia(next)
        }
        update()
        tipTap.on('selectionUpdate', update)
        tipTap.on('update', update)
        return () => {
            tipTap.off('selectionUpdate', update)
            tipTap.off('update', update)
        }
    }, [tipTap])

    return media
}

const keepEditorSelectionMouseDown =
    Platform.OS === 'web'
        ? (e: any) => {
            const tag = e?.target?.tagName || e?.nativeEvent?.target?.tagName
            if (tag === 'INPUT' || tag === 'TEXTAREA') return
            e.preventDefault?.()
        }
        : undefined

export type EditorToolbarProps = {
    items?: ToolbarItem[]
    linkBar?: any
    className?: string
    /** Controlled open state (when host renders `FormattingToggleButton` in its own bar). */
    open?: boolean
    /** Initial open state when uncontrolled (collapsed by default, Slack-style). */
    defaultOpen?: boolean
    /** Notifies host when the formatting bar opens or closes. */
    onOpenChange?: (open: boolean) => void
    /** Render the built-in `Aa` formatting toggle button inside EditorToolbar (default true). */
    showToggle?: boolean
    /** Size of the built-in `Aa` toggle button (defaults to `mini`; use `small` in composer rows). */
    toggleControlSize?: 'mini' | 'small'
    /** Border shape of the built-in `Aa` toggle button. */
    toggleBorderShape?: 'circle' | 'roundedRectangle' | 'capsule'
    /** Optional leading controls rendered before the toggle (e.g. attachment `+` button). */
    leading?: ReactNode
    /** Optional trailing controls rendered at the right end of the bar (e.g. Send `↑` button). */
    trailing?: ReactNode
}

/**
 * Slack-style `Aa` button that toggles the extended formatting bar without stealing editor focus.
 */
export function FormattingToggleButton({
    open,
    onToggle,
    controlSize = 'small',
    style = 'borderless',
    borderShape = 'circle',
    className,
}: {
    open: boolean
    onToggle: () => void
    controlSize?: 'mini' | 'small'
    style?: 'borderless' | 'bordered'
    borderShape?: 'circle' | 'roundedRectangle' | 'capsule'
    className?: string
}) {
    const { t } = useTranslation()
    const label = open ? t('Hide formatting') : t('Formatting')
    return (
        <View onMouseDown={keepEditorSelectionMouseDown} className={cn('flex-none', className)}>
            <NeoButton
                style={style}
                controlSize={controlSize}
                borderShape={borderShape}
                image="CaseSensitive"
                selected={open}
                accessibilityLabel={label}
                aria-expanded={open}
                tooltip={label}
                onPress={onToggle}
                haptics={false}
            />
        </View>
    )
}

/**
 * Single-row horizontally scrollable formatting bar.
 * On web, translates vertical mouse-wheel deltas to horizontal scrolling when overflowing
 * and applies a subtle edge mask fade on the overflowing edge(s).
 */
function ScrollableToolbarRow({
    items,
    className,
    contentClassName,
}: {
    items: ToolbarItem[]
    className?: string
    contentClassName?: string
}) {
    const scrollRef = useRef<any>(null)
    const [edges, setEdges] = useState<ToolbarScrollEdges>({ canScrollStart: false, canScrollEnd: false })
    const isWeb = Platform.OS === 'web'

    useEffect(() => {
        if (!isWeb) return undefined
        const el = scrollRef.current as HTMLElement | null
        if (!el || typeof el.addEventListener !== 'function') return undefined

        const updateEdges = () => {
            const next = getToolbarScrollEdges(el.scrollLeft, el.scrollWidth, el.clientWidth)
            setEdges((prev) =>
                prev.canScrollStart === next.canScrollStart && prev.canScrollEnd === next.canScrollEnd
                    ? prev
                    : next
            )
        }

        const onWheel = (event: WheelEvent) => {
            if (el.scrollWidth <= el.clientWidth + 2) return
            if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
                const nextLeft = el.scrollLeft + event.deltaY
                el.scrollLeft = nextLeft
                event.preventDefault()
                updateEdges()
            }
        }

        updateEdges()
        el.addEventListener('scroll', updateEdges, { passive: true })
        el.addEventListener('wheel', onWheel, { passive: false })
        let ro: ResizeObserver | null = null
        if (typeof ResizeObserver !== 'undefined') {
            ro = new ResizeObserver(updateEdges)
            ro.observe(el)
        }
        return () => {
            el.removeEventListener('scroll', updateEdges)
            el.removeEventListener('wheel', onWheel)
            ro?.disconnect()
        }
    }, [isWeb, items.length])

    const maskImage = isWeb ? getToolbarScrollMask(edges) : undefined
    const maskStyle = maskImage
        ? ({ WebkitMaskImage: maskImage, maskImage } as any)
        : undefined

    return (
        <ScrollView
            ref={scrollRef}
            horizontal
            showsHorizontalScrollIndicator={false}
            keyboardShouldPersistTaps="always"
            className={cn('min-w-0 flex-1 web:neo-editor-toolbar-scroll', className)}
            contentContainerClassName={cn('items-center gap-1 flex-nowrap py-0.5', contentClassName)}
            style={maskStyle}
        >
            {items.map((item) => (
                <View key={item.id} className="flex-none">
                    {item.menu ? (
                        <ToolbarMenu item={item} />
                    ) : (
                        <ToolbarButton
                            label={item.label ?? COMMAND_LABELS[item.id] ?? item.id}
                            icon={item.icon ?? COMMAND_ICONS[item.id]}
                            glyph={COMMAND_GLYPHS[item.id]}
                            active={!!item.active}
                            disabled={!!item.disabled}
                            onPress={item.onPress}
                        />
                    )}
                </View>
            ))}
        </ScrollView>
    )
}

/**
 * Collapsible, single-row horizontally scrollable formatting toolbar (+ optional inline link bar).
 * Collapsed by default so editors stay focused; toggles open into a scrollable bar.
 */
export function EditorToolbar({
    items = [],
    linkBar,
    className,
    open,
    defaultOpen = false,
    onOpenChange,
    showToggle = true,
    toggleControlSize = 'mini',
    toggleBorderShape = 'roundedRectangle',
    leading,
    trailing,
}: EditorToolbarProps) {
    const [uncontrolledOpen, setUncontrolledOpen] = useState(defaultOpen)
    const sourceActive = items.some((item) => item.id === 'source' && item.active)
    const effectiveOpen = resolveToolbarOpen({ open, uncontrolledOpen, sourceActive })
    const hasComposerChrome = !!(leading || trailing)

    const handleToggle = useCallback(() => {
        const next = !effectiveOpen
        if (typeof open !== 'boolean') setUncontrolledOpen(next)
        onOpenChange?.(next)
    }, [effectiveOpen, open, onOpenChange])

    if (linkBar?.visible && !hasComposerChrome) {
        return (
            <View onMouseDown={keepEditorSelectionMouseDown}>
                <LinkBar
                    initialUrl={linkBar.initialUrl}
                    placeholder={linkBar.placeholder}
                    onSubmit={linkBar.onSubmit}
                    onCancel={linkBar.onCancel}
                    className={className}
                />
            </View>
        )
    }

    if (!items.length && !hasComposerChrome) return null

    // Strip-only mode: host renders its own `FormattingToggleButton`.
    if (!showToggle) {
        if (!effectiveOpen || !items.length) return null
        return (
            <View
                onMouseDown={keepEditorSelectionMouseDown}
                className={cn('mt-2 pt-1.5 border-t border-border/50 -mx-1', className)}
            >
                <ScrollableToolbarRow items={items} contentClassName="px-1" />
            </View>
        )
    }

    // Inline single-row mode: `+` (if any) + pinned `Aa` toggle on the left; when toggled open,
    // all formatting buttons sit on the SAME line in a horizontally scrollable bar, with any
    // trailing action (e.g. Send `↑`) anchored on the right.
    const showScrollableBar = effectiveOpen && items.length > 0 && !linkBar?.visible

    return (
        <View onMouseDown={keepEditorSelectionMouseDown} className="w-full min-w-0">
            {linkBar?.visible ? (
                <LinkBar
                    initialUrl={linkBar.initialUrl}
                    placeholder={linkBar.placeholder}
                    onSubmit={linkBar.onSubmit}
                    onCancel={linkBar.onCancel}
                    className="mb-1"
                />
            ) : null}
            <Row
                className={cn(
                    'items-center gap-1.5 mt-2 min-w-0',
                    !hasComposerChrome && '-ms-1',
                    className,
                )}
            >
                {leading ? <Row className="items-center gap-1 flex-none">{leading}</Row> : null}
                <FormattingToggleButton
                    open={effectiveOpen}
                    onToggle={handleToggle}
                    controlSize={toggleControlSize}
                    style="borderless"
                    borderShape={toggleBorderShape}
                />
                {showScrollableBar ? (
                    <>
                        <View className="w-px h-4 bg-border/60 flex-none" />
                        <ScrollableToolbarRow items={items} />
                    </>
                ) : trailing ? (
                    <View className="flex-1" />
                ) : null}
                {trailing ? <Row className="items-center gap-1.5 flex-none">{trailing}</Row> : null}
            </Row>
        </View>
    )
}

/** Compact toolbar menus: short labels, no need for the default 256px popup. */
const MENU_MIN_WIDTH = 160

function ToolbarMenu({ item }: { item: ToolbarItem }) {
    const label = item.label ?? COMMAND_LABELS[item.id] ?? item.id
    const icon = item.icon ?? COMMAND_ICONS[item.id]
    return (
        <DropdownMenu
            items={item.menu!}
            onSelect={(choice) => item.onSelect?.(String(choice.id))}
            mode="popup"
            variant="tabs-overflow"
            // Restoring trigger focus after dismissal must not reopen the menu.
            openOnFocus={false}
            focusAfterSelect={item.focusAfterSelect}
            tabsOverflowSize="sm"
            minPopupWidth={MENU_MIN_WIDTH}
            buttonProps={{
                style: 'borderless',
                controlSize: 'mini',
                selected: !!item.active,
                disabled: !!item.disabled,
                haptics: false,
                ...(icon ? { image: icon, accessibilityLabel: label } : { label }),
            }}
            triggerAccessibilityLabel={label}
        />
    )
}

function ToolbarButton({ label, icon, glyph, active, disabled, onPress }: { label: string; icon?: string; glyph?: { text: string; className: string }; active?: boolean; disabled?: boolean; onPress?: () => void }) {
    const content = glyph
        ? { label: glyph.text, accessibilityLabel: label, classNames: { text: cn('text-base', glyph.className) }, expoUI: false }
        : icon ? { image: icon, accessibilityLabel: label } : { label }
    return (
        <NeoButton
            style="borderless"
            controlSize="mini"
            selected={!!active}
            disabled={!!disabled}
            {...content}
            onPress={onPress}
            haptics={false}
        />
    )
}

function LinkBar({ initialUrl = '', placeholder, onSubmit, onCancel, className }: { initialUrl?: string; placeholder?: string; onSubmit?: (value: string) => void; onCancel?: () => void; className?: string }) {
    const { t } = useTranslation()
    const [url, setUrl] = useState(initialUrl || '')
    const value = url.trim()
    const canSubmit = /^https?:\/\/\S+\.\S+/i.test(value)
    const submit = () => {
        if (canSubmit) onSubmit?.(value)
    }

    return (
        <View className={cn('flex-row items-center gap-2 mt-2', className)}>
            <View className="flex-1 min-w-0 flex-row items-center rounded-lg border border-border bg-background px-3 h-9">
                <TextInput
                    {...inputFontScaleProps()}
                    value={url}
                    onChangeText={setUrl}
                    placeholder={placeholder || 'https://'}
                    placeholderTextColor="rgba(120,130,145,1)"
                    autoCapitalize="none"
                    autoCorrect={false}
                    keyboardType="url"
                    autoFocus
                    onSubmitEditing={submit}
                    className="flex-1 min-w-0 w-full text-sm text-foreground bg-transparent"
                    style={Platform.OS === 'web' ? ({ outlineStyle: 'none' } as any) : undefined}
                />
            </View>
            <NeoButton
                style="borderedProminent"
                controlSize="small"
                label={t('Insert')}
                disabled={!canSubmit}
                onPress={submit}
                haptics={false}
                classNames={{ root: 'self-center' }}
            />
            <NeoButton
                style="borderless"
                controlSize="small"
                image="X"
                accessibilityLabel={t('Cancel')}
                onPress={onCancel}
                haptics={false}
                classNames={{ root: 'self-center' }}
            />
        </View>
    )
}

/**
 * Enriched engine: map styleState + ref (+ TipTap on web) → toolbar items.
 */
export function useEnrichedToolbar({
    editorRef,
    containerRef,
    tipTap: tipTapProp = null,
    styleState,
    selection,
    enabled = true,
    onInsertImage,
    onInsertVideo,
    embeds = false,
    source = null,
}: { editorRef: any; containerRef: any; tipTap?: any; styleState: any; selection: any; enabled?: boolean; onInsertImage?: () => void; onInsertVideo?: () => void; embeds?: boolean; source?: { active: boolean; onToggle: () => void } | null }) {
    const { t } = useTranslation()
    const [linkOpen, setLinkOpen] = useState(false)
    const [embedOpen, setEmbedOpen] = useState(false)
    const isWeb = Platform.OS === 'web'

    // Prefer the instance resolved by `useTiptapEditor`; fall back to a DOM
    // lookup per styleState change for callers that only pass a container.
    const tipTap = useMemo(() => {
        if (!isWeb || !enabled) return null
        if (tipTapProp) return tipTapProp
        return getTiptapEditorFromContainer(containerRef?.current)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isWeb, enabled, tipTapProp, styleState, containerRef])

    const selectedMedia = useSelectedMedia(tipTap)

    const closeLink = useCallback(() => setLinkOpen(false), [])

    const submitLink = useCallback((url: string) => {
        const ed = editorRef?.current
        if (!ed) return
        const start = selection?.start ?? 0
        const end = selection?.end ?? start
        const text = selection?.text || url
        if (!url) {
            ed.removeLink?.(start, end)
        } else {
            ed.setLink?.(start, end, text, url)
        }
        setLinkOpen(false)
        ed.focus?.()
    }, [editorRef, selection])

    // Embed: an image at the caret (atomic on every platform) — the page image from UNA,
    // else UNA's embed-na.png — carrying the URL (toEmbedImageSrc); the post view renders
    // it as an embed card / player (see splitInlineMedia).
    const closeEmbed = useCallback(() => setEmbedOpen(false), [])
    const submitEmbed = useCallback(async (url: string) => {
        setEmbedOpen(false)
        if (!editorRef?.current || !/^https?:\/\/\S+$/i.test(url)) return
        let image = ''
        try {
            const res = await fetcher(
                `/api.php?r=${appSetting('urls', 'embeds_new')}${encodeURIComponent(url)}`,
                false,
                { maxAttempts: 1, silent: true },
            )
            image = String(res?.data?.image || '').trim()
        } catch {
            // placeholder below
        }
        if (!/^https?:\/\//i.test(image)) image = `${UNA_URL}/template/images/embed-na.png`
        editorRef?.current?.setImage?.(toEmbedImageSrc(image, url), 720, 405)
    }, [editorRef])

    const items = useMemo(() => {
        if (!enabled || !styleState) return []
        const s = styleState
        const ed = () => editorRef?.current

        const run = (fn: (...args: any[]) => any) => () => {
            fn()
            ed()?.focus?.()
        }

        const tip = tipTap
        // On touch devices TipTap's focus command restores selection a frame after
        // DOM focus, which can undo a caret movement. Focus the view in one step.
        const focusAfterSelect = () => {
            if (tip && !tip.isDestroyed) tip.view.focus()
            else ed()?.focus?.()
        }
        const canUndo = !!(tip?.can?.()?.undo?.())
        const canRedo = !!(tip?.can?.()?.redo?.())
        const canSink = !!(tip?.can?.()?.sinkListItem?.('listItem'))
        const canLift = !!(tip?.can?.()?.liftListItem?.('listItem'))

        // Block type; toggling the active level clears it, so `paragraph` toggles that one.
        const heading = HEADINGS.find((h) => h.id !== 'paragraph' && s[h.id]?.isActive)?.id ?? 'paragraph'
        const defs: ToolbarItem[] = [
            {
                id: 'heading',
                label: t('Heading'),
                icon: HEADINGS.find((h) => h.id === heading)?.icon,
                active: heading !== 'paragraph',
                disabled: !!(s.h1?.isBlocking && s.h2?.isBlocking && s.h3?.isBlocking),
                focusAfterSelect,
                menu: HEADINGS.map((h) => ({ id: h.id, title: t(h.title), selected: h.id === heading })),
                onSelect: (id) => {
                    const toggle = HEADING_TOGGLES[id === 'paragraph' ? heading : id]
                    if (toggle && id !== heading) ed()?.[toggle]?.()
                    if (!isWeb) ed()?.focus?.()
                },
            },
            {
                id: 'bold',
                active: s.bold?.isActive,
                disabled: s.bold?.isBlocking,
                onPress: run(() => ed()?.toggleBold?.()),
            },
            {
                id: 'italic',
                active: s.italic?.isActive,
                disabled: s.italic?.isBlocking,
                onPress: run(() => ed()?.toggleItalic?.()),
            },
            // Link — временно отключён
            // {
            //     id: 'link',
            //     active: s.link?.isActive,
            //     disabled: s.link?.isBlocking,
            //     onPress: () => {
            //         if (s.link?.isActive) {
            //             const start = selection?.start ?? 0
            //             const end = selection?.end ?? start
            //             ed()?.removeLink?.(start, end)
            //             ed()?.focus?.()
            //         } else {
            //             setLinkOpen(true)
            //         }
            //     },
            // },
            {
                id: 'underline',
                active: s.underline?.isActive,
                disabled: s.underline?.isBlocking,
                onPress: run(() => ed()?.toggleUnderline?.()),
            },
            {
                id: 'strikethrough',
                active: s.strikeThrough?.isActive,
                disabled: s.strikeThrough?.isBlocking,
                onPress: run(() => ed()?.toggleStrikeThrough?.()),
            },
            {
                id: 'quote',
                active: s.blockQuote?.isActive,
                disabled: s.blockQuote?.isBlocking,
                onPress: run(() => ed()?.toggleBlockQuote?.()),
            },
            {
                id: 'bullet',
                active: s.unorderedList?.isActive,
                disabled: s.unorderedList?.isBlocking,
                onPress: run(() => ed()?.toggleUnorderedList?.()),
            },
            {
                id: 'ordered',
                active: s.orderedList?.isActive,
                disabled: s.orderedList?.isBlocking,
                onPress: run(() => ed()?.toggleOrderedList?.()),
            },
        ]

        // Paragraph alignment; body media sit in their own paragraph, so it places them too.
        const align = ['center', 'right'].includes(s.alignment) ? s.alignment : 'left'
        defs.push({
            id: 'align',
            label: t('Alignment'),
            icon: ALIGNMENTS.find((a) => a.id === align)?.icon,
            active: align !== 'left',
            focusAfterSelect,
            menu: ALIGNMENTS.map((a) => ({ id: a.id, title: t(a.title), selected: a.id === align })),
            onSelect: (id) => {
                ed()?.setTextAlignment?.(id === 'left' ? 'auto' : id)
                if (!isWeb) ed()?.focus?.()
            },
        })

        // Picker → upload → inserted into the body (handlers live in the editor).
        if (onInsertImage) {
            defs.push({ id: 'image', onPress: onInsertImage })
        }
        if (onInsertVideo) {
            defs.push({ id: 'video', onPress: onInsertVideo })
        }
        if (embeds) {
            defs.push({ id: 'embed', onPress: () => setEmbedOpen(true) })
        }

        defs.push(
            {
                id: 'checklist',
                active: s.checkboxList?.isActive,
                disabled: s.checkboxList?.isBlocking,
                onPress: run(() => ed()?.toggleCheckboxList?.(false)),
            },
            {
                id: 'code',
                active: s.inlineCode?.isActive,
                disabled: s.inlineCode?.isBlocking,
                onPress: run(() => ed()?.toggleInlineCode?.()),
            },
        )

        // Size of the selected body media: width preset, height keeps the ratio (web only).
        if (tip && selectedMedia) {
            const { pos, width, height } = selectedMedia
            const current = MEDIA_SIZES.find((size) => size.width === width)
            defs.push({
                id: 'size',
                label: current?.label,
                icon: current ? undefined : 'Scaling',
                focusAfterSelect,
                menu: MEDIA_SIZES.map((size) => ({ id: size.id, title: `${size.label} · ${size.width}px`, selected: size.width === width })),
                onSelect: (id) => {
                    const size = MEDIA_SIZES.find((item) => item.id === id)
                    if (!size) return
                    tip.chain().focus().command(({ tr }: any) => {
                        const node = tr.doc.nodeAt(pos)
                        if (!node) return false
                        tr.setNodeMarkup(pos, undefined, {
                            ...node.attrs,
                            width: size.width,
                            height: width && height ? Math.round(size.width * height / width) : node.attrs.height,
                        })
                        return true
                    }).setNodeSelection(pos).run()
                },
            })
        }

        // Indent / outdent / undo / redo via TipTap on web only.
        if (isWeb) {
            defs.push(
                {
                    // List item nesting: only the moves possible at the caret.
                    id: 'indent',
                    label: t('Indentation'),
                    disabled: !canSink && !canLift,
                    focusAfterSelect,
                    menu: [
                        ...(canSink ? [{ id: 'indent', title: t('Indent') }] : []),
                        ...(canLift ? [{ id: 'outdent', title: t('Outdent') }] : []),
                    ],
                    onSelect: (id) => {
                        const chain = tip?.chain?.().focus()
                        if (id === 'indent') chain?.sinkListItem('listItem').run()
                        else chain?.liftListItem('listItem').run()
                    },
                },
                {
                    id: 'undo',
                    disabled: !canUndo,
                    onPress: run(() => tip?.chain?.().focus().undo().run()),
                },
                {
                    id: 'redo',
                    disabled: !canRedo,
                    onPress: run(() => tip?.chain?.().focus().redo().run()),
                },
            )
        }

        // HTML source view: the editor is hidden, so only the toggle back stays usable.
        if (source) {
            defs.push({ id: 'source', label: t('HTML source'), active: source.active, onPress: source.onToggle })
            if (source.active) {
                return defs.map((item) => (item.id === 'source' ? item : { ...item, active: false, disabled: true }))
            }
        }

        return defs
    }, [enabled, styleState, editorRef, tipTap, isWeb, selection, selectedMedia, onInsertImage, onInsertVideo, embeds, source, t])

    const linkBar = !source?.active && (linkOpen || embedOpen)
        ? {
            visible: true,
            placeholder: embedOpen ? t('Paste a link to embed') : undefined,
            initialUrl: '',
            onSubmit: embedOpen ? submitEmbed : submitLink,
            onCancel: embedOpen ? closeEmbed : closeLink,
        }
        : null

    return { items, linkBar }
}
