import { Text } from 'app/design/typography'
import Link from 'app/ui/atoms/link'
import { appSetting } from 'app/lib/util'
import { noticeParts } from 'app/lib/notice-parts'

const blockTheme = appSetting('theme', 'blocks')

/**
 * A block footer's notice (UNA's `footer`: plain text with links, the terms a form's visitor
 * agrees to): small, muted, centred, wrapped lines balanced on web. Drawn as text with links,
 * styled by `theme.blocks` (`u-block-notice`, `u-block-notice-link`).
 */
export default function BlockNotice({ html }: Readonly<{ html: string }>) {
    return (
        <Text className={blockTheme['u-block-notice']}>
            {noticeParts(html).map(({ text, href }, i) => href ? (
                <Link key={i} href={href} mode="text" hitarea={false} className={blockTheme['u-block-notice-link']}>
                    {text}
                </Link>
            ) : text)}
        </Text>
    )
}
