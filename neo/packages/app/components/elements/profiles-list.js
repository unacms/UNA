import { View } from 'app/design/view'
import Html from 'app/ui/atoms/html'
import Profile from 'app/ui/molecules/profile/profile'
import ProfilesList from 'app/ui/molecules/profile/profile-list'
import { BlockWrapper } from 'app/components/block-wrapper'

export default function ElementProfilesList({ data, blockWrapperProps }) {

    if (data.guest_context && data.data?.[0]) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="min-w-0 gap-2">
                    <Profile {...data.data[0]} displayType="unit" displaySize="base" emulate={false} />
                    {!!data.guest_context.description && <Html data={data.guest_context.description} />}
                    {!!data.guest_context.addon && <Html data={data.guest_context.addon} />}
                </View>
            </BlockWrapper>
        );
    }

    return (
        <BlockWrapper {...blockWrapperProps}>
            <ProfilesList data={data.data} showEmpty={false} maxCount={12} displaySize="lg" />
        </BlockWrapper>
    );
}