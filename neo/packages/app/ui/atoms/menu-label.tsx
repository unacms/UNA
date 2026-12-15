import type { ReactNode } from 'react';
import { useLayoutSettings } from 'app/context/layout-settings';
import { Text } from 'app/design/typography';
import { appSetting, cn } from 'app/lib/util';

const menu = appSetting('theme', 'dropdown_menu');

/** Keep the full label for accessibility. Only the title wraps, independently of the row's icon and controls. */
export function MenuLabel({ children, className }: Readonly<{ children: ReactNode; className: string }>) {
    const { densityPref } = useLayoutSettings();
    const leading = densityPref === 'compact' ? menu.item_compact?.label_leading : undefined;

    return (
        <Text numberOfLines={2} className={cn(className, 'whitespace-normal web:wrap-anywhere', leading ?? menu.label_leading)}>
            {children}
        </Text>
    );
}
