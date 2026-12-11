import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import { NeoButton } from 'app/design/controls';
import Switch from 'app/ui/atoms/switcher';
import { fetcher } from 'app/lib/fetcher';
import { playCue } from 'app/lib/sound';

export type ConvoSettingsData = {
    title?: string;
    options: { key: string; value: string }[];
    values: string[];
    /** Replies only in their threads: the feed shows the messages that start them. */
    hide_replies?: { title: string; value: number | string };
};

type ConvoSettingsProps = {
    lotId: string | number;
    settings: ConvoSettingsData;
    /** With the thread setting: its saved value. */
    onSaved: (hideReplies?: boolean) => void;
    onError: (message: string) => void;
};

/** Actions participants may perform in a conversation (UNA `bx_messenger/get_convo_settings`). */
export default function ConvoSettings({ lotId, settings, onSaved, onError }: ConvoSettingsProps) {
    const { t } = useTranslation();
    const [values, setValues] = useState<string[]>(settings.values || []);
    const [hideReplies, setHideReplies] = useState(Number(settings.hide_replies?.value) === 1);
    const [saving, setSaving] = useState(false);

    const toggle = (key: string) => {
        setValues((prev) => (prev.includes(key) ? prev.filter((value) => value !== key) : [...prev, key]));
    };

    const save = async () => {
        setSaving(true);
        try {
            const params = encodeURIComponent(JSON.stringify({ lot: lotId, options: values, ...(settings.hide_replies ? { hide_replies: hideReplies ? 1 : 0 } : {}) }));
            const response = await fetcher('/api.php?r=bx_messenger/save_convo_settings/Services&params=' + params);
            if (response?.data?.code == 0) {
                playCue('success', { emphasis: 'subtle' });
                onSaved(settings.hide_replies ? hideReplies : undefined);
            }
            else {
                playCue('error');
                onError(response?.data?.message || t('Error'));
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <View className="w-full gap-y-4 pb-4">
            {settings.title ? <Text className="text-muted-foreground text-sm font-medium">{settings.title}</Text> : null}
            <View className="gap-1">
                {settings.options.map((option) => (
                    <Row key={option.key} className="min-h-11 items-center justify-between gap-3 rounded-xl px-3">
                        <Text className="flex-1 min-w-0 text-popover-foreground text-sm font-medium">{option.value}</Text>
                        <View className="shrink-0">
                            <Switch value={values.includes(option.key)} onValueChange={() => toggle(option.key)} label={option.value} />
                        </View>
                    </Row>
                ))}
                {settings.hide_replies ? (
                    <Row className="min-h-11 items-center justify-between gap-3 rounded-xl px-3">
                        <Text className="flex-1 min-w-0 text-popover-foreground text-sm font-medium">{settings.hide_replies.title}</Text>
                        <View className="shrink-0">
                            <Switch value={hideReplies} onValueChange={() => setHideReplies((prev) => !prev)} label={settings.hide_replies.title} />
                        </View>
                    </Row>
                ) : null}
            </View>
            <Row className="justify-end">
                <NeoButton style="borderedProminent" controlSize="regular" loading={saving} label={t('Save')} onPress={save} />
            </Row>
        </View>
    );
}
