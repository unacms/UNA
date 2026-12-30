import { View } from 'app/design/view'
import { BlockWrapper } from 'app/components/block-wrapper'
import { BentoImageTile, BentoLinkTile, BentoTextTile } from './bento-tile'

export default function ({ blockWrapperProps, data }) {
    const initedData = data.content.sm;
    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className='w-full'>
                {initedData?.map(getCell)}
            </View>
        </BlockWrapper>
    )
}

function getCell(block) {
    let blockContent;
    switch (block.type) {
        case "image":
            blockContent = <View className='w-full aspect-video'><BentoImageTile tile={block} /></View>
            break;
        case "text":
            blockContent = <BentoTextTile tile={block} />;
            break;
        case "link":
            blockContent = <BentoLinkTile tile={block} />;
            break;
        // A map isn't drawn in the apps.
        default:
            blockContent = null;
    }

    return (
        <View key={block.i} className="mb-1 mx-1 shadow groupweb:duration-200 overflow-hidden bg-card">
            {blockContent}
        </View>
    );
}
