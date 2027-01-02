import { decodeTextNode, isOwnHeadingPage } from 'app/lib/util';
import { useCurrentUser } from 'app/context/user';
import { resolvePageTitleMode } from 'app/lib/page-cover';
import { useInplacePage } from 'app/context/inplace-edit';
import type { PageTitleProps } from './page-title.types';

/**
 * The page's title above its blocks, on desktop, where the header holds the site menu instead
 * (phones and tablets show the title in the header). Like the header title it follows the
 * page's title settings for this viewer (Studio → Pages → page → Title), with or without the cover.
 * Below `lg`, and on pages whose visible title is off without their own heading (e.g. `/contact`),
 * keep an `sr-only` `<h1>` so assistive technology always has a page-level heading.
 */
export function PageTitle({ data, rowClassName }: Readonly<PageTitleProps>) {
    const { currentUser } = useCurrentUser();
    const inplace = !!useInplacePage();
    const isMember = Boolean(currentUser);
    const mode = resolvePageTitleMode(data, isMember, isOwnHeadingPage(data, !isMember));
    if (mode === 'none') return null;

    const title = decodeTextNode(data?.cover_title || data?.name);
    if (!title) return null;

    if (mode === 'sr-only') {
        return <h1 className="sr-only">{title}</h1>;
    }

    // The operator's edit mode edits the heading in place (inplace-overlay.web.tsx).
    const heading = (
        <h1
            className="sr-only lg:not-sr-only lg:block font-main text-4xl font-bold tracking-tight leading-tight text-foreground"
            data-inplace-text={inplace ? JSON.stringify({ t: 'page' }) : undefined}
        >
            {title}
        </h1>
    );
    // Below desktop the screen-reader heading must not reserve a row or a gap.
    return rowClassName ? <div className={`contents lg:block ${rowClassName}`}>{heading}</div> : heading;
}
