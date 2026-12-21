import { useGuestWiki } from './wiki/use-guest-wiki';
import Html from 'app/ui/atoms/html';
import dynamic from 'next/dynamic';
import { DynamicFallback } from 'app/lib/dynamic-fallback';
import { BlockWrapper } from 'app/components/block-wrapper'
import InplaceEditBlock from 'app/components/elements/inplace-edit/inplace-edit-block'

const Markdown = dynamic(() => import('app/ui/atoms/markdown'), { loading: DynamicFallback });

export default function ElementLang({ data, blockWrapperProps }) {

    // Standard layouts deliver Wiki articles in HTML blocks.
    const wiki = blockWrapperProps?.block?.module === 'bx_wiki' && Boolean(data?.info?.added);
    const guestArticle = useGuestWiki(wiki);

    // A block the operator can edit where it is (UNA's sys_page_inplace_edit).
    if (blockWrapperProps?.block?.inplace_edit)
        return <InplaceEditBlock data={data} blockWrapperProps={blockWrapperProps} />;

    return (
        <BlockWrapper {...blockWrapperProps} visibleOnEnter={guestArticle}>
            {wiki ? <Markdown renderOnServer={guestArticle} data={data.content} /> : <Html data={data.content} />}
        </BlockWrapper>
    );
}
