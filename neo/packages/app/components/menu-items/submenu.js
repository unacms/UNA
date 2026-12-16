import { Platform } from 'react-native';
import { NeoButton, NeoButtonLink, useNeoButtonExpoUI } from 'app/design/controls';
import { sanitazeUrl } from 'app/lib/util';

const isWeb = Platform.OS === 'web';
const TAB_CLASS_NAMES = { text: 'font-medium' };

export default function MenuItemSubmenu({ icon, title, pressed, disabled, addon, onPress, href, linkTab }) {
    const controlSize = 'small';
    const borderShape = 'capsule';
    // Glass on every platform: native draws Expo UI glass (tinted when
    // selected), web the styled JS glass with its `pressedToggle` accent fill.
    // Do not branch on useIsDesktop() — SSR is forced desktop, then the first
    // layout effect flips it on narrow viewports and React 19 hydration
    // recovery can stack-overflow (see measure.js).
    const style = 'glass';
    const native = useNeoButtonExpoUI({ style, controlSize, borderShape });
    const useNativeGlass = !isWeb && !!native;

    const commonProps = {
        label: title,
        image: icon,
        style,
        selected: pressed,
        selectedState: 'pressedToggle',
        controlSize,
        borderShape,
        disabled,
        // Glass NeoButton keeps Expo UI for selected + addon counters.
        addon,
        haptics: 'Medium',
        onPress,
        // A tab is navigation, not an action: the menus' medium weight (main menu, More, dropdown rows), not the
        // buttons' semibold.
        classNames: TAB_CLASS_NAMES,
    };

    const finalHref = sanitazeUrl(href);
    // The web link owns the only focus stop. For tabs the conductor cancels
    // plain clicks and updates history itself, leaving modified clicks alone.
    if (finalHref && !useNativeGlass && (!onPress || linkTab)) {
        return <NeoButtonLink {...commonProps} href={finalHref} aria-current={linkTab && pressed ? 'page' : undefined} />;
    }

    return <NeoButton {...commonProps} interactive />;
}
