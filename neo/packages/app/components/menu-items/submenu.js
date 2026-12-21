import { SelectionItem } from 'app/design/controls/selection-control';
import { sanitazeUrl } from 'app/lib/util';

export default function MenuItemSubmenu({ icon, title, pressed, disabled, addon, onPress, href, linkTab }) {
    // The conductor owns in-place switches. A guest link also supports modified clicks and opening a new tab.
    return (
        <SelectionItem section label={title} icon={icon} selected={pressed} disabled={disabled}
            addon={addon} onPress={onPress} href={(!onPress || linkTab) ? sanitazeUrl(href) : undefined} />
    );
}
