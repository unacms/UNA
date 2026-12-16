import { Text } from 'app/design/typography'
import { View } from 'app/design/view'
import { useCurrentUserStore } from 'app/context/user'
import { isWeb } from 'app/lib/util'

export default function CounterIndicator({addon, isTitle}) {
    const isGuest = useCurrentUserStore((state) => !state.currentUser);
    let sButtonAddonText = "";
    let sButtonAddonBg = "bg-accent";
    let sButtonAddonTextColor = "text-accent-foreground";
    if (typeof addon === 'object') {
        sButtonAddonText = addon?.text;
        if (addon?.hideZero && sButtonAddonText == '0')
            return null;
        if (addon?.variant == 'primary') {
            sButtonAddonBg = ' bg-destructive ';
            sButtonAddonTextColor = 'text-white';
        }
        // A count next to a menu item's title (the member's own menu, categories): quiet neutral capsule at rest/hover/press, soft accent tint when active.
        else if (addon?.variant == 'neutral') {
            if (addon?.active) {
                // The selected row is already tinted. Pair its count with the theme's accent surface.
                sButtonAddonBg = isWeb && isGuest && isTitle ? 'bg-accent' : 'bg-accent-foreground/15';
                sButtonAddonTextColor = 'text-accent-foreground';
            } else {
                sButtonAddonBg = 'bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22] web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]';
                sButtonAddonTextColor = 'text-muted-foreground web:group-hover:text-foreground group-active:text-foreground web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]';
            }
        }
    }
    else {
        sButtonAddonText = addon;
    }

    const position = addon?.position == 'bottom' ? 'bottom-0 -right-1' : ' top-[50%] -translate-y-6 translate-x-0.5 start-[50%] ';

    if (!isTitle && sButtonAddonText)
        return <View className={`absolute ${sButtonAddonBg} z-20 border-2 border-card rounded-full px-1 items-center justify-center ${position}`}><Text className={`${sButtonAddonTextColor} text-xs font-semibold tabular-nums`}>{sButtonAddonText}</Text></View>

    return sButtonAddonText ? <View className='flex-none items-end '>
        <View className={sButtonAddonBg + ' rounded-full px-2 py-0.5 text-center items-center'}>
            <Text className={`${sButtonAddonTextColor} text-xs tabular-nums ${addon?.variant == 'neutral' ? 'font-medium' : 'font-semibold'}`}>{sButtonAddonText}</Text></View></View> : null;
}