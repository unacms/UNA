import { Platform } from 'react-native'
import { components } from 'app/components/registry'
import { NeoButton, NeoButtonLink } from 'app/design/controls'

export default function MenuItemSidebarWithWrapper({
    link,
    title,
    icon = '',
    iconEnd,
    userUrl,
    isActive,
    onPress,
    addon,
    // A row that shows or hides others ("Show more"): whether they show, for `aria-expanded`.
    expanded,
    className = '',
}) {
    const MenuItemSidebar = components['menu-item']['sidebar']
    const finalLink = link?.includes('{profile}')
        ? link.replace('{profile}', userUrl || '')
        : link

    const content = (
        <MenuItemSidebar
            title={title}
            icon={icon}
            iconEnd={iconEnd}
            isActive={isActive}
            addon={addon}
        />
    )

    const commonProps = {
        // The web link already contains the visible title and counter.
        // A title-only aria-label would hide the count from assistive tech.
        alt: Platform.OS === 'web' && finalLink && title && addon ? undefined : title,
        style: 'borderless',
        controlSize: 'regular',
        width: 'fill',
        align: 'start',
        contentInsets: icon ? { left: 8, right: 12 } : { x: 12 },
        selected: isActive,
        selectedState: 'pressedToggle',
        className: `group ${isActive ? 'neo-menu-current' : ''} ${className}`.trim(),
        onPress,
        ...(expanded === undefined ? {} : { 'aria-expanded': !!expanded }),
    }

    if (finalLink) {
        return (
            <NeoButtonLink href={finalLink} {...commonProps}>
                {content}
            </NeoButtonLink>
        )
    }

    return (
        <NeoButton {...commonProps} interactive>
            {content}
        </NeoButton>
    )
}
