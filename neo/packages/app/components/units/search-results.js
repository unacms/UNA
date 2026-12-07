import { stripTags } from 'app/lib/util';
import { pickUnaDisplaySrc } from 'app/lib/image-helpers';
import { Text } from 'app/design/typography';
import { View, Row, Pressable } from 'app/design/view';
import Image from 'app/ui/atoms/image';
import { Icon } from 'app/ui/atoms/icon';
import { FLUSH_LIST_MODULES } from 'app/components/units/flush-list';
import GeneralContentList from './general-content-list';

export default function UnitSearchResults(props) {
    return <GeneralContentList {...props} unitType="search" />;
}

export function UnitSearchResultsSmall({ data, onPress }) {
    const sText = (data?.title ? stripTags(String(data.title)) : stripTags(String(data?.text ?? ''))).trim();
    const isProfile = data?.search_kind === 'profile'
        || (!!data?.module && data.module !== 'system' && FLUSH_LIST_MODULES.has(data.module));
    const image = pickUnaDisplaySrc(data?.image)
        || (typeof data?.image === 'string' ? data.image : '')
        || (isProfile ? data?.author_data?.url_avatar || '' : '');
    const author = !isProfile ? data?.author_data?.display_name : '';
    const subtitle = [data?.module_title, author].filter(Boolean).join(' · ');
    const letter = (sText || '?').charAt(0).toUpperCase();

    return (
        <Pressable onPress={() => onPress(data.url)}>
            <Row className="min-h-12 items-center gap-3 rounded-xl p-2 web:hover:bg-muted/80 web:transition-colors web:duration-150">
                <View className={'w-10 h-10 shrink-0 items-center justify-center overflow-hidden bg-button ' + (isProfile ? 'rounded-full' : 'rounded-[10px]')}>
                    {image ? (
                        <Image src={image} alt="" view="cover" className="w-10 h-10" sizes="40px" />
                    ) : isProfile ? (
                        <Text className="text-base font-semibold text-secondary-foreground">{letter}</Text>
                    ) : (
                        <Icon icon="Search" size={20} className="text-secondary-foreground" />
                    )}
                </View>
                <View className="min-w-0 flex-1">
                    <Text className="text-sm leading-5 font-medium text-foreground" numberOfLines={1}>{sText}</Text>
                    {!!subtitle && (
                        <Text className="text-xs leading-4 text-muted-foreground" numberOfLines={1}>{subtitle}</Text>
                    )}
                </View>
            </Row>
        </Pressable>
    );
}
