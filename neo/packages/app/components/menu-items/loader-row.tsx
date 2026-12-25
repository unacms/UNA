import { View } from 'app/design/view';
import { useLayoutSettings } from 'app/context/layout-settings';
import { appSetting, cn } from 'app/lib/util';

const menuSettings = appSetting('theme', 'dropdown_menu');

/** A row of a dropdown menu that is still loading: as tall as a real row, so the popup keeps its size when they arrive. */
export default function MenuLoaderRow() {
    const { densityPref } = useLayoutSettings();
    const compactRow = densityPref === 'compact' && !!menuSettings.item_icon && menuSettings.item_compact?.row;

    return (
        <View className={cn(menuSettings.item_ver, compactRow, 'web:pointer-events-none')} aria-hidden>
            <View className="h-4 w-28 rounded-full bg-muted animate-pulse" />
        </View>
    );
}
