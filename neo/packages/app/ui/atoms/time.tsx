import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { formatDate, useDateLocaleTag } from 'app/lib/util'
import { useHydrated } from 'app/context/measure';
import { Platform } from 'react-native'

const isWeb = Platform.OS === 'web';

type TimeProps = {
    /** Unix timestamp, seconds. */
    ts: number
    format?: 'datetime' | string
    /** `'UTC'` for a clock sent as UTC that is to be shown as it is (an event's start in its own zone). */
    timeZone?: 'UTC'
    /** Replaces the default classes entirely. */
    stylesName?: string
    addClassName?: string
    title?: string
    accessibilityLabel?: string
    variant?: 'default' | 'link'
    [key: string]: unknown
}

export default function ElementTime(props: TimeProps) {
    const { t } = useTranslation();
    const localeTag = useDateLocaleTag();
    const hydrated = useHydrated();
    // Format in UTC during SSR and the initial client hydration pass so the rendered date/time
    // matches across server and browser timezones (preventing React hydration error #418),
    // then switch to the viewer's local timezone after hydration.
    const timeZone = props.timeZone ?? (isWeb && !hydrated ? 'UTC' : undefined);

    const formattedTime = useMemo(() => {
        const d = new Date(props.ts * 1000);
        if (props.format === 'datetime')
            return formatDate(d, t, { showTime: true, locale: localeTag, timeZone })

        return formatDate(d, t, { inPast: true, locale: localeTag, timeZone })
    }, [props.ts, t, props.format, localeTag, timeZone]);

    const { stylesName, addClassName, title, accessibilityLabel, variant = 'default', timeZone: _timeZone, ...otherProps } = props;

    const mergedProps = {
        ...(isWeb ? { title: title || '', suppressHydrationWarning: true } : {}),
        accessibilityLabel: accessibilityLabel || '',
    };

    const defaultClasses =
        variant === 'link'
            ? ' text-accent-foreground '
            : '  ';

    return (
        <Text
            className={stylesName || `${defaultClasses}${addClassName || ''}`}
            {...mergedProps}
            {...otherProps}
        >
            {formattedTime}
        </Text>
    );
}
