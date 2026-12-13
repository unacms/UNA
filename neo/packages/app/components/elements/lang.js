import Html from 'app/ui/atoms/html';
import Markdown from 'app/ui/atoms/markdown';
import { BlockWrapper } from 'app/components/block-wrapper'
import InplaceEditBlock from 'app/components/elements/inplace-edit/inplace-edit-block'

export default function ElementLang({ data, blockWrapperProps }) {

    // A block the operator can edit where it is (UNA's sys_page_inplace_edit).
    if (blockWrapperProps?.block?.inplace_edit)
        return <InplaceEditBlock data={data} blockWrapperProps={blockWrapperProps} />;

    // Wiki articles also arrive in html blocks on pages using the standard layout.
    const Body = blockWrapperProps?.block?.module === 'bx_wiki' && data?.info?.added ? Markdown : Html;

    return (
        <BlockWrapper {...blockWrapperProps}>
            <Body data={data.content} />
        </BlockWrapper>
    );
}
