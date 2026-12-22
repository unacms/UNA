import { View } from 'app/design/view'
import { Text } from 'app/design/typography'
import Profile from 'app/ui/molecules/profile/profile'

const medals = {
    1: ['#ffd66b', '#684000'],
    2: ['#d5dfea', '#35465a'],
    3: ['#e9b284', '#612e10'],
}

export default function ReputationAvatar({ profile, position }) {
    const [backgroundColor, color] = medals[position] ?? ['#505968', '#ffffff']
    return (
        <View className="relative shrink-0">
            <Profile {...profile} displayType="unit_wo_info" displaySize="md" showOnline={false} />
            {position > 0 && (
                <View
                    pointerEvents="none"
                    className="absolute -right-1 -bottom-[3px] min-w-[19px] h-[19px] px-[3px] rounded-full border-2 border-card items-center justify-center"
                    style={{ backgroundColor }}
                >
                    <Text className="text-[11px] leading-[15px] font-bold" style={{ color }}>{position}</Text>
                </View>
            )}
        </View>
    )
}
