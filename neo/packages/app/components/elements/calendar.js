import { useFetch } from 'app/lib/hooks/use-fetch'
import { calendarDayLinks, calendarDayRequest } from 'app/lib/calendar-day'
import Loading from 'app/ui/atoms/loading'
import Link from 'app/ui/atoms/link'
import EmptyState from 'app/ui/molecules/misc/empty-state'
import { View, Row } from 'app/design/view'
import Dropdown from 'app/ui/atoms/dropdown'
import { useState, useReducer, useMemo, useEffect } from 'react';
import { Modal } from 'app/design/controls'
import { NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { Icon } from 'app/ui/atoms/icon';
import { useHydrated } from 'app/context/measure';
import { useTheme } from 'app/design/theme';
import { BlockWrapper } from 'app/components/block-wrapper'
import i18n from 'i18next'
import { useTranslation } from 'react-i18next'

const formatValueDate = (v) => {
    const date = new Date(v.dt);
    const localDate = new Date(date.getUTCFullYear(), date.getUTCMonth(), date.getUTCDate());
    return localDate.toLocaleDateString();
}

const formatValue = (v, bIsTime) => {
    if (v.dt != '') {
        let v3 = formatValueDate(v);
        if (bIsTime)
            return `${v3} ${v.h}:${v.m}`
        else
            return v3;
    }
    else {
        return bIsTime ? i18n.t('Select date/time') : i18n.t('Select date');
    }
}

const setdValue_ = (state, action) => {
    return { ...state, [action.type]: action.value };
}

const CalendarHeader = (dValue, addMonth) => {
    
    if (dValue.dt == ''){
        return (<Row className='w-full justify-center mb-4 items-center mt-2'><Text className=" font-medium text-muted-foreground text-lg">{i18n.t('Select date')}</Text></Row>)
    }

    return (<Row className='w-full justify-between gap-2 mb-4 items-center mt-2'>
        <NeoButton controlSize="small" borderShape="circle" image="ChevronsLeft" accessibilityLabel={i18n.t('Previous year')} classNames={{ root: 'self-center' }} onPress={() => addMonth('y', -1)} />
        <NeoButton controlSize="small" borderShape="circle" image="ChevronLeft" accessibilityLabel={i18n.t('Previous month')} classNames={{ root: 'self-center' }} onPress={() => addMonth('m', -1)} />
        <Text className=" font-medium text-muted-foreground text-lg">{formatValueDate(dValue)}</Text>
        <NeoButton controlSize="small" borderShape="circle" image="ChevronRight" accessibilityLabel={i18n.t('Next month')} classNames={{ root: 'self-center' }} onPress={() => addMonth('m', 1)} />
        <NeoButton controlSize="small" borderShape="circle" image="ChevronsRight" accessibilityLabel={i18n.t('Next year')} classNames={{ root: 'self-center' }} onPress={() => addMonth('y', 1)} />
    </Row>)
};

const generateValues = range => Array.from({ length: range }, (_, i) => ({ label: i.toString().padStart(2, '0'), value: i.toString().padStart(2, '0') }));

function CalendarDay({ endpoint, day }) {
    const { t } = useTranslation();
    const request = calendarDayRequest(endpoint, day);
    const { data, isLoading, error } = useFetch(request);
    if (request && isLoading) return <Loading />;
    const links = calendarDayLinks(data, day);
    if (error || !links || links.length === 0)
        return <EmptyState fallbackTitle={error || !links ? t('Something went wrong') : t('Nothing here yet')} fill={false} />;

    return (
        <View className="gap-2" aria-live="polite">
            {links.map(({ title, url }, index) => (
                <Link key={url + index} href={url} alt={title}>
                    <Text className="text-base text-accent-foreground">{title}</Text>
                </Link>
            ))}
        </View>
    );
}

export default function Calendar(props) {
    const endpoint = !props.onChange ? props.data?.request_url : undefined;
    return <CalendarControl key={endpoint} {...props} endpoint={endpoint} />;
}

function CalendarControl({ value = '', type, onChange, blockWrapperProps, endpoint }) {
    const { t } = useTranslation();
    const { colors } = useTheme();
    const hydrated = useHydrated();
    const bIsTime = type === 'datetime';
    const [showModal, setShowModal] = useState(false);
    const [DynamicCalendar, setDynamicCalendar] = useState(null);
    
    const [date, hour = '00', minute = '00'] = value.split(/[: ]/);
    const [dValue, setdValue] = useReducer(setdValue_, { dt: date, h: hour, m: minute });
    const [cValue, setcValue] = useState({ dt: date, h: hour, m: minute });

    const [loadError, setLoadError] = useState(false);
    const loadPicker = !endpoint || showModal;
    useEffect(() => {
        if (!loadPicker || DynamicCalendar || loadError) return;
        let active = true;
        import('react-native-calendars').then(
            ({ Calendar }) => { if (active) setDynamicCalendar(() => Calendar); },
            () => { if (active) setLoadError(true); },
        );
        return () => { active = false; };
    }, [loadPicker, DynamicCalendar, loadError]);

    const setFieldValue = (val, hide = true) => {
        setcValue(val)
        onChange?.((new Date(`${val.dt} ${val.h}:${val.m}`).getTime()) / 1000)
        if (hide)
            setShowModal(false);
    }

    const setValueDay = (day, hide = true) => {
        setdValue({ type: 'dt', value: day.dateString })
        if (!bIsTime) {
            setFieldValue({ dt: day.dateString, h: dValue.h, m: dValue.m }, hide);
        }
    };

    const addMonth = (type, val) => {
        if (endpoint) {
            const next = new Date(dValue.dt);
            next.setUTCDate(1);
            next.setUTCMonth(next.getUTCMonth() + (type === 'y' ? 12 : 1) * val);
            setdValue({ type: 'dt', value: next.toISOString().slice(0, 10) });
            return;
        }
        let newDate = new Date(dValue.dt);
        if (type === 'y')
            newDate.setFullYear(newDate.getFullYear() + val);
        if (type === 'm')
            newDate.setMonth(newDate.getMonth() + val);

        setValueDay({ dateString: newDate.toISOString().slice(0, 10) }, false)
    };

    const hours = useMemo(() => generateValues(24), []);
    const minutes = useMemo(() => generateValues(60), []);

    return (
        <BlockWrapper {...blockWrapperProps}>
            <Modal onVisible={!!showModal} onClose={() => { setShowModal(false) }} transparent={false}>
                <View className='  max-w-sm w-full mx-auto'>
                    <View className='  max-w-sm w-full mx-auto '>
                        {showModal && !DynamicCalendar && (loadError ? <Text>{t('Something went wrong')}</Text> : <Loading />)}
                        {DynamicCalendar && <DynamicCalendar
                            className=' bg-card'
                            theme={{
                                calendarBackground: colors.background2,
                                dayTextColor: colors.text,
                                textDisabledColor: colors.text,
                                monthTextColor: colors.text,
                            }}
                            renderArrow={direction => { return <View className="text-secondary-foreground "><Icon icon={direction == 'left' ? 'ArrowLeft' : 'ArrowRight'} width={24} height={24} /></View> }}
                            initialDate={dValue.dt}
                            customHeader={() => CalendarHeader(dValue, addMonth)}
                            onDayPress={day => {
                                setValueDay(day)
                            }}
                            markedDates={{
                                [dValue.dt]: { selected: true, selectedColor: colors.primary }
                            }}
                        />}
                    </View>

                    {
                        bIsTime && (<View className='w-full justify-center items-center gap-y-4'><Row className='justify-center items-center w-64 mt-2'>
                            <Text className=" text-base justify-center items-center text-popover-foreground "> {t('Time')} </Text>
                            <View>
                                <Dropdown
                                    labelField="label"
                                    valueField="value"
                                    onChange={(v) => setdValue({ type: 'h', value: v })}
                                    value={dValue.h}
                                    data={hours}
                                />
                            </View>
                            <Text className=" text-base justify-center items-center text-popover-foreground "> : </Text>
                            <View>
                                <Dropdown
                                    labelField="label"
                                    valueField="value"
                                    onChange={(v) => setdValue({ type: 'm', value: v })}
                                    value={dValue.m}
                                    data={minutes}
                                />
                            </View>
                        </Row>
                            <NeoButton label={t('Apply')} classNames={{ root: 'self-center' }} onPress={() => { setFieldValue(dValue) }} />
                        </View>
                        )
                    }
                </View>
            </Modal>
            <Row>
                {/* The streamed block can move into the desktop sidebar during hydration. */}
                <NeoButton disabled={!!endpoint && !hydrated} label={formatValue(cValue, bIsTime)} image="Calendar" imagePlacement="trailing" onPress={() => {
                    if (endpoint) {
                        const now = new Date();
                        const today = new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
                        setdValue({ type: 'dt', value: cValue.dt || today.toISOString().slice(0, 10) });
                    }
                    setLoadError(false);
                    setShowModal(true);
                }} />
            </Row>
            {endpoint && cValue.dt ? <CalendarDay endpoint={endpoint} day={cValue.dt} /> : null}
        </BlockWrapper>
    );
}
