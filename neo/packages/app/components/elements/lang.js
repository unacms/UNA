import Html from 'app/ui/atoms/html';
import { BlockWrapper } from 'app/components/block-wrapper'
import InplaceEditBlock from 'app/components/elements/inplace-edit/inplace-edit-block'

export default function ElementLang({ data, blockWrapperProps }) {

    // A block the operator can edit where it is (UNA's sys_page_inplace_edit).
    if (blockWrapperProps?.block?.inplace_edit)
        return <InplaceEditBlock data={data} blockWrapperProps={blockWrapperProps} />;

    return (
        <BlockWrapper {...blockWrapperProps}>
            <Html data={data.content} />
        </BlockWrapper>
    );
}
