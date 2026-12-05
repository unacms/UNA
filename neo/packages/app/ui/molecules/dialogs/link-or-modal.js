import { Pressable } from 'app/design/view';
import Link from 'app/ui/atoms/link'
import { Platform } from 'react-native';
import { useOpenModalByUrl } from 'app/context/jotai/modal';

export default function LinkModal({
    href,
    children,
    showInModal = false,
    className = '',
    onPress,
    onClick,
    onPressIn,
    onPointerDown,
    alt,
    accessibilityLabel,
    ...rest
}) {
    const openModalByUrl = useOpenModalByUrl();
    if (!href){
        return children;
    }
    if (!showInModal) {
        return (
            <Link
                href={href}
                className={className}
                onPress={onPress}
                onClick={onClick}
                {...(alt !== undefined ? { alt } : null)}
                {...(accessibilityLabel !== undefined ? { accessibilityLabel } : null)}
                {...(onPressIn ? { onPressIn } : null)}
                {...(onPointerDown ? { onPointerDown } : null)}
                {...rest}
            >
                {children}
            </Link>
        );
    }

    const modalLabel = alt || accessibilityLabel;

    return (
        <Pressable
            href={href}
            className={className}
            onPressIn={onPressIn}
            onPointerDown={onPointerDown}
            {...(modalLabel ? { accessibilityLabel: modalLabel } : null)}
            onPress={(e) => {
                onPress?.(e);
                if (Platform.OS === "web") e.preventDefault();
                openModalByUrl(href);
            }}
            {...rest}
        >
            {children}
        </Pressable>
    );
}