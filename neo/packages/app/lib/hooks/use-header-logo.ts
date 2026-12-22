import { useLayoutSettings } from 'app/context/layout-settings';
import { appSetting } from 'app/lib/util';

/** Header and drawer artwork follow density, independently of inline and footer logos. */
export function useHeaderLogo() {
    const { densityPref } = useLayoutSettings();
    const logo = appSetting('layout', 'header', 'logo');
    return densityPref === 'compact' ? logo.compact : logo.regular;
}
