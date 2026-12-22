import { useCallback } from 'react'
import type { HtmlProps } from './html.types'
import { EnrichedText } from 'react-native-enriched-html'
import { Linking } from 'react-native'
import { View } from 'app/design/view'
import { isExternalUrl, openExternalLink } from 'app/lib/util'
import { useRouter, useCurrentTabPath } from 'app/lib/hooks/router'
import { nativeTabPageHref } from 'app/lib/navigation/tab-history'
import { preprocessHtml, normalizeRenderedHref, alignClassesToStyles } from 'app/lib/html-helpers'
import { addParagraphGaps, toNativeInlineTags } from 'app/lib/native-html'
import { preToCodeBlock } from 'app/lib/editor/source-html'
import { useEnrichedHtmlStyle, useRichTextColors } from 'app/lib/editor/enriched-html-style'
import { nativeFonts } from 'app/design/fonts/native-fonts'

// EnrichedText is a native view, so the `font-main` class can't reach it: it takes the
// app font (customization/config/fonts.js) by name, and keeps its own for the platform font.
const FONT_FAMILY = nativeFonts.main === 'System' || nativeFonts.main === 'sans-serif' ? undefined : nativeFonts.main

// This file is native-only (web content is rendered by html.web.js), so the
// Tiptap-based web build is never loaded here — a static import is safe.

// Native renderer using the enriched-html library's display component. Renders the
// HTML output of the editor 1:1 (formatting, links, native mention pills).
export default function ElementHtml({ customClassName, data, innerRef, preprocess = true }: HtmlProps) {
    const { text: textColor } = useRichTextColors()
    const router = useRouter()
    const tabPath = useCurrentTabPath()

    const isSmall = customClassName === 'u-vanilla-html-small'
    // Shared with the enriched editor, so a post looks the same while written.
    const htmlStyle = useEnrichedHtmlStyle({ small: isSmall })

    const navigate = useCallback((rawUrl?: string) => {
        if (!rawUrl) return
        // Native / UNA auto-links store bare hrefs (e.g. "example.com",
        // "user@host.com"); add a scheme so they open externally.
        const url = normalizeRenderedHref(rawUrl)
        if (/^(mailto:|tel:)/i.test(url)) {
            Linking.openURL(url).catch(() => {})
            return
        }
        if (isExternalUrl(url)) {
            openExternalLink(url)
            return
        }
        const relative = url.replace(/^https?:\/\/[^/]+/, '') || url
        router.push(nativeTabPageHref(relative, tabPath))
    }, [router, tabPath])

    if (!data) return null
    // The renderer reads alignment from `text-align` only (stored as a `text-*` class).
    const html = toNativeInlineTags(alignClassesToStyles(preprocess ? preprocessHtml(data) : data))
    // Page and entry text gets the paragraph gaps web has; feed and comment text stays
    // as compact as it is in the editor.
    // It draws code as a <codeblock> of lines, not as a <pre>; after the gaps, so none is put between the lines.
    const source = `<html>${preToCodeBlock(isSmall ? html : addParagraphGaps(html))}</html>`

    return (
        <View className={`max-w-full ${customClassName || ''}`} ref={innerRef}>
            {/* EnrichedText's display view doesn't apply lineHeight yet (only the input does), so
                text uses the font's own spacing; the value matches web for when it does. */}
            <EnrichedText
                selectable
                style={{ color: textColor, fontFamily: FONT_FAMILY, fontSize: isSmall ? 14 : 16, lineHeight: isSmall ? 20 : 24 }}
                htmlStyle={htmlStyle}
                onLinkPress={(e) => navigate(e?.url)}
                onMentionPress={(e) => navigate(e?.attributes?.href)}
            >
                {source}
            </EnrichedText>
        </View>
    )
}
