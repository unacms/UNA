import { useState } from 'react';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import RadioButton from 'app/ui/atoms/radiobutton';
import Dropdown from 'app/ui/atoms/dropdown';
import { fetcher } from 'app/lib/fetcher';
import { playCue } from 'app/lib/sound';

/**
 * The member's frequency of emails or push notifications (digests), as UNA sends it with the notification settings
 * block (`digest`, `digest_push`, BxNtfsModule::getDigestApi). The words come from UNA.
 */
export type NotificationsDigestData = {
    frequency: string;
    daily_hour: number;
    frequencies: { value: string; title: string; info?: string }[];
    hours: { value: number; title: string }[];
    titles: {
        frequency: string;
        daily_hour: string;
    };
    /** email or push; an older UNA sends none for emails */
    delivery?: string;
    request_url: string;
};

/**
 * How often the member gets notification emails or push notifications: As it happens, Hourly, Daily (at an hour) or Never.
 * Each change shows at once and is saved, like the switches below it. The parent keeps the values (`onChange`), so
 * they stay when the member switches tabs: UNA's answer replaces them, and a save that fails puts back the old ones.
 * One save at a time: a change made while one is on its way is ignored, so an older answer never replaces a newer
 * choice.
 */
export default function NotificationsDigest({
    digest,
    onChange,
}: Readonly<{ digest: NotificationsDigestData; onChange: (digest: NotificationsDigestData) => void }>) {
    const frequency = digest.frequency;
    const hour = digest.daily_hour;

    const [saving, setSaving] = useState(false);

    const save = async (set: { frequency?: string; daily_hour?: number }) => {
        if (saving) return;

        const before = digest;
        setSaving(true);
        onChange({ ...digest, ...set });

        try {
            const reply = await fetcher(digest.request_url + encodeURIComponent(JSON.stringify({ ...set, delivery: digest.delivery ?? 'email' })));
            const saved = reply?.data as NotificationsDigestData | false | undefined;
            if (saved && typeof saved === 'object' && typeof saved.frequency === 'string') {
                onChange({ ...before, frequency: saved.frequency, daily_hour: saved.daily_hour });
                return;
            }

            onChange(before);
            playCue('error');
        } catch {
            // as a refusal: the old values come back
            onChange(before);
            playCue('error');
        } finally {
            setSaving(false);
        }
    };

    return (
        <View className="px-2 pb-4 gap-y-3">
            <View className="gap-y-1">
                <Text className="text-popover-foreground text-sm font-semibold">{digest.titles.frequency}</Text>
            </View>
            <View role="radiogroup" aria-label={digest.titles.frequency}>
                {digest.frequencies.map((item) => (
                    <RadioButton
                        key={item.value}
                        value={item.value}
                        status={frequency === item.value ? 'checked' : 'unchecked'}
                        title={item.title}
                        info={item.info}
                        onPress={() => {
                            if (saving || frequency === item.value) return;
                            void save({ frequency: item.value });
                        }}
                    />
                ))}
            </View>
            {frequency === 'daily' ? (
                <Row className="items-center gap-x-3">
                    <Text className="text-popover-foreground text-sm">{digest.titles.daily_hour}</Text>
                    <View className="w-32">
                        <Dropdown
                            data={digest.hours}
                            labelField="title"
                            valueField="value"
                            value={hour}
                            size="small"
                            accessibilityLabel={digest.titles.daily_hour}
                            onChange={(value) => {
                                void save({ daily_hour: Number(value) });
                            }}
                        />
                    </View>
                </Row>
            ) : null}
        </View>
    );
}
