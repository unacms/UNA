import { useTranslation } from 'react-i18next';
import { View } from 'app/design/view';
import { NeoButton } from 'app/design/controls';
import { useCurrentUser } from 'app/context/user';
import { setInplaceEditMode, useHasInplaceEditBlocks, useInplaceEditMode } from 'app/context/inplace-edit';

/**
 * The operator's Edit mode switch, at the bottom of the screen while the page has a block they can edit in place
 * (components/elements/inplace-edit/inplace-edit-block). Mounted once by each layout.
 */
export default function InplaceEditToggle() {
    const { t } = useTranslation();
    const { currentUser } = useCurrentUser();
    const hasBlocks = useHasInplaceEditBlocks();
    const on = useInplaceEditMode();

    if (!currentUser || !currentUser.operator || !hasBlocks) return null;

    return (
        <View className="absolute bottom-20 start-4 z-50 lg:bottom-4 web:fixed" pointerEvents="box-none">
            <NeoButton
                label={t('Edit mode')}
                image="PenLine"
                style={on ? 'borderedProminent' : 'glass'}
                borderShape="capsule"
                selected={on}
                accessibilityLabel={t('Edit mode')}
                onPress={() => setInplaceEditMode(!on)}
            />
        </View>
    );
}
