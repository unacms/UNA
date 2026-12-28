import { Text } from 'app/design/typography'
import { View } from 'app/design/view'
import { NeoButton, NeoButtonLink } from 'app/design/controls'
import { useState, useMemo, useEffect } from 'react'
import { useModal } from 'app/context/jotai/modal'
import { appSetting, getHeaderToolbarNeoButtonDefaults } from 'app/lib/util'
import { useCurrentUser, clearNotifications } from 'app/context/user'
import DropdownPopup from 'app/ui/atoms/dropdown-popup'
import { useTranslation } from 'react-i18next'
import Browse from 'app/components/elements/browse'
import { useIsDesktop, useWindowHeight } from 'app/context/measure';

export default function ({ buttonProps, children, tooltip, fullWidth, uri }) {
    const { currentUser } = useCurrentUser()
    const isDesktop = useIsDesktop();
    const windowHeight = useWindowHeight();
    const [ntfsOpen, setNtfsOpen] = useState(false)
    const notifCount = currentUser.notifications
    const { t } = useTranslation()
    const modalVisible = useModal().visible

    // A post notification opens the post in the popup (no link event): close the dropdown under it.
    useEffect(() => {
        if (modalVisible) setNtfsOpen(false)
    }, [modalVisible])

    let data = {
        request_url: '/api.php?r=bx_notifications/get_data/&params[]=',
        type: 'obj_own_and_con',
        unit: 'notifications',
    }

    // Calculate dynamic height: window height minus header (64px), padding (32px), and some bottom margin (100px)
    const notificationHeight = windowHeight - 196;

    const memoizedBrowse = useMemo(() => {
        return (
            <Browse
                key={notifCount}
                only_one_page={false}
                cachePrefix={Date.now()}
                height={notificationHeight}
                data={data}
            />
        )
    }, [notifCount, notificationHeight])

    const defaultButtonProps = {
        ...getHeaderToolbarNeoButtonDefaults(isDesktop),
        tooltip: tooltip || t('Notifications'),
        borderShape: 'circle',
        image: 'Bell',
        accessibilityLabel: tooltip || t('Notifications'),
    }

    buttonProps = { ...defaultButtonProps, ...(buttonProps || {}) }

    buttonProps.addon = { variant: 'primary', text: notifCount, hideZero: true }
    const { neoButton: _neoButton, ...renderButtonProps } = buttonProps;
    const ButtonComponent = NeoButton;

    const handleNotificationsToggle = async (bOpen) => {
        clearNotifications()
        setNtfsOpen(bOpen)
    }

    const dropdown = (
        appSetting('notifications', 'url') === '/' + uri ? <ButtonComponent {...renderButtonProps} selected /> : <DropdownPopup
            open={ntfsOpen}
            align="auto"
            minPopupWidth={360}
            onOpenChange={handleNotificationsToggle}
            buttonProps={children ? undefined : renderButtonProps}
            trigger={children ? children : undefined}
            triggerAccessibilityLabel={renderButtonProps.accessibilityLabel}
            triggerClassName={fullWidth ? 'w-full rounded-xl' : undefined}
        >
            {ntfsOpen && (
                <View key="ddp-content" className="gap-1 pt-1.5">
                    <View className="flex-row items-center px-2">
                        <Text className="text-secondary-foreground text-lg flex-auto font-bold">
                            {t('Notifications')}
                        </Text>
                        {appSetting('notifications', 'url') ? (
                            <NeoButtonLink
                                href={appSetting('notifications', 'url')}
                                style="borderless"
                                controlSize="small"
                                label={t('View all')}
                                classNames={{ root: 'self-center' }}
                                onPress={() => {
                                    setNtfsOpen(false)
                                }}
                            />
                        ) : null}
                    </View>
                    {memoizedBrowse}
                </View>
            )}
        </DropdownPopup>
    )

    return fullWidth ? <View className="w-full">{dropdown}</View> : dropdown
}
