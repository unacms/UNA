import { useTranslation } from 'react-i18next';
import { Modal } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { Pressable, View } from 'app/design/view';
import { BENTO_TOPICS, type BentoTopicName } from 'app/lib/bento-topics';
import { Icon } from 'app/ui/atoms/icon';

const TOPIC_NAMES = Object.keys(BENTO_TOPICS) as BentoTopicName[];

type BentoTopicPickerProps = Readonly<{ onClose: () => void; onPick: (topic: BentoTopicName) => void }>;

export default function BentoTopicPicker({ onClose, onPick }: BentoTopicPickerProps) {
    const { t } = useTranslation();

    return (
        <Modal onVisible title={t('Choose a topic')} onClose={onClose} skipUnsavedGuard autoHeight maxWidth="max-w-lg">
            <View className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                {TOPIC_NAMES.map((name) => {
                    const { title, icon, color } = BENTO_TOPICS[name];
                    return (
                        <Pressable
                            key={name}
                            role="button"
                            className="items-center gap-2 rounded-xl bg-button p-4 hover:bg-button-hover"
                            onPress={() => onPick(name)}
                        >
                            <Icon icon={icon} size={28} className={color} />
                            <Text className="text-center text-sm font-medium text-button-foreground">{t(title)}</Text>
                        </Pressable>
                    );
                })}
            </View>
        </Modal>
    );
}
