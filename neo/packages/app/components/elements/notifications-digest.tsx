import { useState } from 'react';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import Switch from 'app/ui/atoms/switcher';
import RadioButton from 'app/ui/atoms/radiobutton';
import Dropdown from 'app/ui/atoms/dropdown';
import { fetcher } from 'app/lib/fetcher';

/**
 * The member's email frequency (email digests), as UNA sends it with the notification settings block
 * (`digest`, BxNtfsModule::getDigestApi). The words come from UNA.
 */
export type NotificationsDigestData = {
    frequency: string;
    daily_hour: number;
    skip_seen: boolean;
    frequencies: { value: string; title: string; info?: string }[];
    hours: { value: number; title: string }[];
    titles: {
        frequency: string;
        frequency_info: string;
        daily_hour: string;
        skip_seen: string;
    };
    request_url: string;
};

/**
 * How often the member gets notification emails: Instantly, Hourly, Daily (at an hour) or Never, and whether
 * notifications already seen on the site are left out. Each change is saved at once, like the switches below it.
 */
export default function NotificationsDigest({ digest }: Readonly<{ digest: NotificationsDigestData }>) {
    const [frequency, setFrequency] = useState(digest.frequency);
    const [hour, setHour] = useState(digest.daily_hour);
    const [skipSeen, setSkipSeen] = useState(digest.skip_seen);

    const save = (set: Record<string, string | number>) => {
        void fetcher(digest.request_url + encodeURIComponent(JSON.stringify(set)));
    };

    return (
        <View className="px-2 pb-4 gap-y-3">
            <View className="gap-y-1">
                <Text className="text-popover-foreground text-sm font-semibold">{digest.titles.frequency}</Text>
                <Text className="text-muted-foreground text-sm">{digest.titles.frequency_info}</Text>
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
                            if (frequency === item.value) return;
                            setFrequency(item.value);
                            save({ frequency: item.value });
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
                                const next = Number(value);
                                setHour(next);
                                save({ daily_hour: next });
                            }}
                        />
                    </View>
                </Row>
            ) : null}
            {frequency === 'never' ? null : (
                <Row className="items-center">
                    <Switch
                        value={skipSeen}
                        label={digest.titles.skip_seen}
                        onValueChange={(value) => {
                            setSkipSeen(value);
                            save({ skip_seen: value ? 1 : 0 });
                        }}
                    />
                    <Text className="ml-2 text-popover-foreground text-sm">{digest.titles.skip_seen}</Text>
                </Row>
            )}
        </View>
    );
}
