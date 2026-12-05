import { useState, type ReactNode } from 'react'
import { View, Row, Pressable } from 'app/design/view'
import { Text } from 'app/design/typography'
import Time from 'app/ui/atoms/time'
import Html from 'app/ui/atoms/html'
import { Icon } from 'app/ui/atoms/icon'
import { appSetting, cn, isUrl } from 'app/lib/util'
import { useEditableRequest } from 'app/lib/form/form-helpers'
import Profile from 'app/ui/molecules/profile/profile'
import { BlockWrapper } from 'app/components/block-wrapper'
import DropdownPopup from 'app/ui/atoms/dropdown-popup'
import DatePicker from 'app/ui/atoms/date-picker'
import { useTranslation } from 'react-i18next';
import { formatDate, useDateLocaleTag } from 'app/lib/util'
import { Modal, NeoButton, NeoButtonLink } from 'app/design/controls'
import { SelectUsers, User } from 'app/components/form-fields/initial-members'
import { buildTasksHomeUrl } from 'app/components/elements/tasks/helpers'
import { iconForTaskPriority, iconForTaskStatus } from 'app/lib/tasks-meta'

/** A field of UNA's view form as the API sends it (`BxBaseFormView::getCodeAPI`); modules add keys of their own. */
type InfoField = {
    name: string
    type?: string
    caption?: string
    value?: any
    values?: any
    value_data?: ProfileData[]
    value_currency?: string
    editable?: boolean
    icon?: string
    colors?: Record<string, string>
    ajax_get_suggestions?: string
    [key: string]: any
}

type ProfileData = {
    id?: number | string
    value?: number | string
    display_name?: string
    title?: string
    name?: string
    author_data?: ProfileData
    [key: string]: any
}

type SelectOption = { key: string | number; value: string }

/** A Lucide icon name, or one that depends on the chosen value (a task's state or priority). */
type ChipIcon = string | ((value: string) => string) | null

type EntityInfoData = {
    inputs?: Record<string, InfoField>
    params?: { request_url?: string; _context_id?: number | string; context_id?: number | string }
}

type EntityInfoProps = {
    data: EntityInfoData
    blockWrapperProps?: any
    /** Only these fields, in this order (the chips under a task's title). */
    infoOnly?: string[]
    /** All fields but these (a task's Info block, without the chips). */
    infoExclude?: string[]
    infoVariant?: 'chips'
}

const EDITABLE_VALUE_BUTTON = {
    style: 'borderless',
    controlSize: 'small',
    borderShape: 'capsule',
    align: 'start',
}

/** A value in the row of chips under an entry's title (`infoVariant="chips"`): it has no caption beside it. */
const CHIP_VALUE_BUTTON = {
    style: 'bordered',
    controlSize: 'small',
    borderShape: 'capsule',
    align: 'start',
}

/** A value that is not set yet reads as a hint, not as data. */
const EMPTY_VALUE_CLASS = 'font-normal text-muted-foreground'
const CHIP_ICON_SIZE = 14

function valueButtonProps(chip: boolean) {
    return chip ? CHIP_VALUE_BUTTON : EDITABLE_VALUE_BUTTON
}

/** UNA price fields arrive as `{ value, currency }` (see form-fields/price.js). */
function isPriceObject(value: any): boolean {
    return (
        value != null &&
        typeof value === 'object' &&
        !Array.isArray(value) &&
        'value' in value &&
        'currency' in value
    )
}

function formatPriceLabel(value: any, valueCurrency?: string) {
    if (isPriceObject(value)) {
        const amount = value.value
        const currency = value.currency || valueCurrency || ''
        if (amount == null || amount === '') return ''
        return currency ? `${amount} ${currency}` : String(amount)
    }
    if (value == null || value === '') return ''
    return valueCurrency ? `${value} ${valueCurrency}` : String(value)
}

function TasksListOpenLink({ href, label }: { href?: string | null; label?: string }) {
    if (!href) return null
    return (
        <NeoButtonLink
            href={href}
            style="borderless"
            controlSize="mini"
            borderShape="circle"
            image="ArrowRight"
            accessibilityLabel={label}
        />
    )
}

function withTasksListLink(value: ReactNode, href?: string | null, label?: string) {
    if (!href) return value
    return (
        <Row className="items-center gap-0.5 min-w-0">
            {value}
            <TasksListOpenLink href={href} label={label} />
        </Row>
    )
}

function ReadonlyValue({ href, label, children }: { href?: string; label?: ReactNode; children?: ReactNode }) {
    if (href) {
        const props = {
            ...EDITABLE_VALUE_BUTTON,
            ...(label != null ? { label } : {}),
        }
        return (
            <NeoButtonLink {...props} href={href} target="_blank">
                {children}
            </NeoButtonLink>
        )
    }
    // A value nobody can change is text, lined up with the editable values'
    // buttons (small borderless: 36px high, 12px padding). A disabled button
    // here was dimmed to half opacity, under AA contrast, and announced as a
    // control that does nothing.
    return (
        <View className="min-h-9 px-3 justify-center self-start max-w-full min-w-0">
            {label != null ? (
                <Text className="text-sm font-semibold tracking-tight text-secondary-foreground">{label}</Text>
            ) : children}
        </View>
    )
}

const INFO_ICON_SIZE = 16

function getHandleForDisplay(input: any): any {
    if (typeof input !== 'string') return input;

    const original = input;
    let value = input.trim();
    if (!value) return original;

    if (!/^[a-zA-Z][a-zA-Z\d+\-.]*:\/\//.test(value)) {
        value = 'https://' + value;
    }

    try {
        const url = new URL(value);

        let hostname = url.hostname.toLowerCase();
        hostname = hostname.replace(/^(www|m)\./, '');

        const pathSegments = url.pathname.split('/').filter(Boolean);
        if (pathSegments.length === 0) return original;

        const firstSegment = decodeURIComponent(pathSegments[0] ?? '');

        const getSlug = (segment?: string) => {
            if (!segment) return null;
            const cleaned = segment.replace(/^@/, '').trim();
            return cleaned || null;
        };

        const isTwitter =
            hostname === 'twitter.com' || hostname.endsWith('.twitter.com');
        const isX = hostname === 'x.com' || hostname.endsWith('.x.com');
        const isInstagram =
            hostname === 'instagram.com' || hostname.endsWith('.instagram.com');
        const isGithub =
            hostname === 'github.com' || hostname.endsWith('.github.com');
        const isLinkedIn =
            hostname === 'linkedin.com' || hostname.endsWith('.linkedin.com');
        const isTikTok =
            hostname === 'tiktok.com' || hostname.endsWith('.tiktok.com');
        const isFacebook =
            hostname === 'facebook.com' || hostname.endsWith('.facebook.com');
        const isYouTube =
            hostname === 'youtube.com' ||
            hostname.endsWith('.youtube.com') ||
            hostname === 'youtu.be';

        if (isTwitter || isX || isInstagram) {
            const slug = getSlug(firstSegment);
            return slug ? `@${slug}` : original;
        }

        if (isGithub) {
            const slug = getSlug(firstSegment);
            return slug ?? original;
        }

        if (isLinkedIn) {
            const [first, second] = pathSegments;
            let slug = null;

            if (first === 'in' && second) slug = getSlug(second);
            else if (first === 'company' && second) slug = getSlug(second);
            else if (first === 'school' && second) slug = getSlug(second);

            return slug ?? original;
        }

        if (isTikTok) {
            const slug = getSlug(firstSegment);
            return slug ? `@${slug}` : original;
        }

        if (isFacebook) {
            const slug = getSlug(firstSegment);
            return slug ?? original;
        }

        if (isYouTube) {
            if (hostname === 'youtu.be') {
                return original;
            }

            const [first, second] = pathSegments;

            if (first && first.startsWith('@')) {
                const slug = getSlug(first);
                return slug ? `@${slug}` : original;
            }

            if (
                (first === 'channel' || first === 'user' || first === 'c') &&
                second
            ) {
                const slug = getSlug(second);
                return slug ?? original;
            }

            return original;
        }

        return original;
    } catch {
        return original;
    }
}

function normalizeSelectValues(values: any): SelectOption[] {
    if (!values) return []
    if (Array.isArray(values)) return values
    return Object.entries(values).map(([key, value]) => ({ key, value: value as string }))
}

function fieldValueToUnix(value: unknown): number | null {
    if (value == null || value === '') return null

    if (
        typeof value === 'number' ||
        (typeof value === 'string' && value !== '' && !Number.isNaN(Number(value)) && !value.includes('-'))
    ) {
        return Number(value)
    }

    const str = String(value).replace('Z', '')
    const [datePart, timePart] = str.split(/[T ]/)
    const [year = 0, month = 1, day = 1] = (datePart ?? '').split('-').map(Number)
    const [hours = 0, minutes = 0, seconds = 0] = timePart
        ? timePart.split(':').map(Number)
        : []

    return Math.floor(new Date(year, month - 1, day, hours, minutes, seconds).getTime() / 1000)
}

function calendarDayKey(date: Date | null) {
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) return ''
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function dateToUnixParam(date: Date | null, type?: string) {
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) return ''
    if (type === 'datetime') {
        return Math.floor(date.getTime() / 1000)
    }
    // Date-only fields must not use local midnight: in UTC+N that instant is
    // the previous calendar day on a UTC server, so each save walked the due
    // date back by one day.
    return Math.floor(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()) / 1000)
}

type EditableFieldProps = {
    field: InfoField
    requestUrl?: string
    chip?: boolean
    muted?: boolean
}

function EditableDate({ field, requestUrl, chip = false, muted = false, icon }: EditableFieldProps & { icon?: string | null }) {
    const initialDate =
        field.value == null || field.value === ''
            ? null
            : new Date((fieldValueToUnix(field.value) ?? 0) * 1000)

    const {
        value: pickerValue,
        commit: commitPickerValue,
    } = useEditableRequest({
        initialValue: initialDate,
        requestUrl: requestUrl ?? '',
        fieldName: field.name,
        toParam: (date) => dateToUnixParam(date, field.type),
    })

    const toPickerString = (date: Date | null, type?: string) => {
        if (!(date instanceof Date) || Number.isNaN(date.getTime())) return '';
        const datePart = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        if (type === 'datetime') {
            return `${datePart} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}:00Z`;
        }
        return datePart;
    }


    const handleChange = async (unixTs: number) => {
        const nextPickerValue = new Date(unixTs * 1000)
        if (field.type !== 'datetime' && calendarDayKey(nextPickerValue) === calendarDayKey(pickerValue)) {
            return
        }
        await commitPickerValue(nextPickerValue)
    }


    const { t } = useTranslation();
    return (
        <DatePicker

            value={toPickerString(pickerValue, field.type)}
            type={field.type as 'date' | 'datetime' | undefined}
            name={field.name}
            onChange={handleChange}
            buttonProps={valueButtonProps(chip)}
        >
            <Row className="items-center gap-1.5">
                {chip && icon ? <Icon icon={icon} size={CHIP_ICON_SIZE} className="text-secondary-foreground" /> : null}
                {field.type=='datetime' ? <Time stylesName=" text-sm text-secondary-foreground " ts={field.value}/> :
                <Text className={cn('text-sm', pickerValue || !muted ? 'text-secondary-foreground' : EMPTY_VALUE_CLASS)}>
                    {pickerValue ? formatDate(pickerValue, t, {showTime: false}) : (chip ? field.caption : 'Select...')}
                </Text>}
            </Row>
        </DatePicker>
    )
}

function EditableSelect({ field, requestUrl, openHref, chip = false, muted = false, icon }: EditableFieldProps & {
    openHref?: string | ((key: any) => string | null)
    icon?: ChipIcon
}) {

    const [isOpen, setIsOpen] = useState(false)
    const {
        value: selectedKey,
        commit: commitSelectedKey,
    } = useEditableRequest({
        initialValue: field.value,
        requestUrl: requestUrl ?? '',
        fieldName: field.name,
    })
    const options = normalizeSelectValues(field.values)
    const selected =
        options.find(
            (item) => item.key?.toString() === selectedKey?.toString()
        ) ?? options.find((item) => item.key?.toString() === '')

    // The option with an empty key is the "Please select..." one.
    const isEmpty = !selected || String(selected.key ?? '') === ''
    // A chip has no caption beside it: unset, it names its field.
    const label = chip && isEmpty ? field.caption : (selected?.value ?? '')
    const image = typeof icon === 'function' ? icon(isEmpty ? '' : selected?.value) : icon

    const handleSelect = async (key: string | number) => {
        setIsOpen(false)
        await commitSelectedKey(key)
    }

    const select = (
        <DropdownPopup
            buttonProps={{
                ...valueButtonProps(chip),
                ...(chip && image ? { image } : {}),
                label,
                ...(isEmpty && muted ? { classNames: { text: EMPTY_VALUE_CLASS } } : {}),
                accessibilityLabel: field.caption,
            }}
            minPopupWidth={360}
            open={isOpen}
            onOpenChange={setIsOpen}
        >
            <View className="py-1">
                {options.map((item) => {
                    const isSelected =
                        item.key?.toString() === selected?.key?.toString()
                    return (
                        <Pressable
                            key={item.key}
                            onPress={() => handleSelect(item.key)}
                            className="px-3 py-2.5 web:hover:bg-muted/50"
                        >
                            <Text
                                className={cn(
                                    'text-sm',
                                    isSelected
                                        ? 'text-foreground font-medium'
                                        : 'text-secondary-foreground'
                                )}
                            >
                                {item.value}
                            </Text>
                        </Pressable>
                    )
                })}
            </View>
        </DropdownPopup>
    )

    const href = typeof openHref === 'function' ? openHref(selectedKey) : openHref
    return withTasksListLink(select, href, field.caption)
}

function checkboxSetSelected(value: unknown): string[] {
    const list = Array.isArray(value) ? value : String(value ?? '').split(',')
    return list.map((v) => String(v).trim()).filter(Boolean)
}

/** A label (UNA sticker): a pill in the colour the module gives it, as UNA draws `.bx-def-label`. */
function LabelChip({ title, color }: { title: string; color?: string }) {
    return (
        <View
            className={cn('px-2.5 py-0.5 rounded-full max-w-full', !color && 'bg-button')}
            style={color ? { backgroundColor: color } : undefined}
        >
            <Text
                className={cn('text-xs font-medium', color ? 'text-white' : 'text-secondary-foreground')}
                numberOfLines={1}
            >
                {title}
            </Text>
        </View>
    )
}

function LabelChips({ options, selected, colors }: { options: SelectOption[]; selected: string[]; colors?: Record<string, string> }) {
    const chosen = options.filter((o) => selected.includes(String(o.key)))
    return (
        <Row className="items-center flex-wrap gap-1 min-w-0 max-w-full">
            {chosen.map((o) => (
                <LabelChip key={o.key} title={o.value} color={colors?.[o.key]} />
            ))}
        </Row>
    )
}

/** checkbox_set (tasks' Labels): coloured pills; when editable a popup toggles each one and saves at once. */
function EditableCheckboxSet({ field, requestUrl, chip = false, muted = false, icon }: EditableFieldProps & { icon?: string | null }) {
    const [isOpen, setIsOpen] = useState(false)
    const options = normalizeSelectValues(field.values).filter((o) => String(o.key) !== '')
    const { value: selected, commit } = useEditableRequest({
        initialValue: checkboxSetSelected(field.value),
        requestUrl: requestUrl ?? '',
        fieldName: field.name,
        toParam: (ids) => encodeURIComponent((Array.isArray(ids) ? ids : []).join(',')),
    })

    const toggle = (key: string | number) => {
        const id = String(key)
        commit(selected.includes(id) ? selected.filter((v: string) => v !== id) : [...selected, id])
    }

    const chips = selected.length ? (
        <LabelChips options={options} selected={selected} colors={field.colors} />
    ) : (
        <Row className="items-center gap-1.5">
            {chip && icon ? <Icon icon={icon} size={CHIP_ICON_SIZE} className="text-muted-foreground" /> : null}
            <Text className={cn('text-sm', muted ? EMPTY_VALUE_CLASS : 'text-secondary-foreground')}>{chip ? field.caption : 'Select...'}</Text>
        </Row>
    )

    if (!field.editable) return selected.length ? chips : false

    return (
        <DropdownPopup
            trigger={<View className={cn('min-h-9 justify-center self-start max-w-full min-w-0', chip ? (selected.length ? 'px-1.5' : 'px-3 rounded-full shadow-btn-outline dark:shadow-btn-outline-deep') : 'px-3')}>{chips}</View>}
            triggerAccessibilityLabel={field.caption}
            minPopupWidth={280}
            open={isOpen}
            onOpenChange={setIsOpen}
        >
            <View className="py-1">
                {options.map((o) => {
                    const checked = selected.includes(String(o.key))
                    return (
                        <Pressable
                            key={o.key}
                            onPress={() => toggle(o.key)}
                            accessibilityRole="checkbox"
                            accessibilityState={{ checked }}
                            className="px-3 py-2 web:hover:bg-muted/50 flex-row items-center gap-2"
                        >
                            <View className="w-5 items-center">
                                {checked ? <Icon icon="Check" size={16} /> : null}
                            </View>
                            <LabelChip title={o.value} color={field.colors?.[o.key]} />
                        </Pressable>
                    )
                })}
            </View>
        </DropdownPopup>
    )
}

function dedupeProfiles(list: unknown): ProfileData[] {
    if (!Array.isArray(list)) return []
    return list.filter((item, index, arr) => arr.findIndex((x) => x.id === item.id) === index)
}

function profileDisplayName(profile?: ProfileData) {
    return profile?.display_name || profile?.title || profile?.name || ''
}

type AssigneeProps = { onPress?: () => void; disabled?: boolean }

function AssigneeChip({ profile, onPress, disabled }: AssigneeProps & { profile: ProfileData }) {
    const data = profile?.author_data || profile
    const name = profileDisplayName(data)
    return (
        <NeoButton
            {...EDITABLE_VALUE_BUTTON}
            controlSize="mini"
            image={
                <Profile
                    {...data}
                    displayType="unit_wo_info"
                    displaySize="3xs"
                    showLinks={false}
                />
            }
            label={name}
            accessibilityLabel={name}
            onPress={onPress}
            disabled={disabled || !onPress}
        />
    )
}

/** All the people in one chip: their avatars overlapped, one name, or the first one and how many more. */
function AssigneeGroupChip({ profiles, onPress, disabled, caption }: AssigneeProps & { profiles: ProfileData[]; caption?: string }) {
    const list = dedupeProfiles(profiles).map((item) => item?.author_data || item)
    if (!list.length) return null
    const names = list.map(profileDisplayName).filter(Boolean)
    const label = list.length > 2 ? `${names[0]} +${list.length - 1}` : names.join(', ')
    return (
        <NeoButton
            {...CHIP_VALUE_BUTTON}
            image={
                <Row className="items-center">
                    {list.slice(0, 3).map((data, index) => (
                        <View key={data.id ?? index} className={cn('rounded-full ring-2 ring-background', index > 0 && '-ml-1.5')}>
                            <Profile {...data} displayType="unit_wo_info" displaySize="3xs" showLinks={false} />
                        </View>
                    ))}
                </Row>
            }
            label={label}
            accessibilityLabel={[caption, names.join(', ')].filter(Boolean).join(': ')}
            onPress={onPress}
            disabled={disabled || !onPress}
        />
    )
}

function AssigneeChips({ profiles, onPress, disabled, chip = false, caption }: AssigneeProps & { profiles?: ProfileData[]; chip?: boolean; caption?: string }) {
    const list = dedupeProfiles(profiles)
    if (!list.length) return null
    if (chip) return <AssigneeGroupChip profiles={list} onPress={onPress} disabled={disabled} caption={caption} />
    return (
        <Row className="items-center flex-wrap gap-0.5 min-w-0 self-start">
            {list.map((item) => (
                <AssigneeChip
                    key={item.id}
                    profile={item}
                    onPress={onPress}
                    disabled={disabled}
                />
            ))}
        </Row>
    )
}

function suggestionsRequestUrl(ajaxGetSuggestions?: string) {
    if (!ajaxGetSuggestions) return null
    // Same URL build as FormFieldInitialMembers
    return '/api.php?r=' + ajaxGetSuggestions + (ajaxGetSuggestions.includes('params[]') ? '' : '&params=')
}

function EditableInitialMembers({ field, requestUrl, chip = false }: Omit<EditableFieldProps, 'muted'>) {
    const [isEditorOpen, setIsEditorOpen] = useState(false)
    const [isSelectOpen, setIsSelectOpen] = useState(false)
    const [profiles, setProfiles] = useState(() => dedupeProfiles(field.value_data || []))
    const {
        commit: commitIds,
    } = useEditableRequest({
        initialValue: field.value || (field.value_data || []).map((item) => item.id),
        requestUrl: requestUrl ?? '',
        fieldName: field.name,
        toParam: (ids) => encodeURIComponent((Array.isArray(ids) ? ids : []).join(',')),
    })

    const saveProfiles = async (nextProfiles: ProfileData[]) => {
        const deduped = dedupeProfiles(nextProfiles)
        const prevProfiles = profiles
        setProfiles(deduped)
        setIsSelectOpen(false)
        const ok = await commitIds(deduped.map((item) => item.id))
        if (!ok) setProfiles(prevProfiles)
    }

    // Same as FormFieldInitialMembers.onSave
    const onSave = (data: ProfileData[], isAdd = false) => {
        if (isAdd) {
            data = [...profiles, ...data]
        }
        // saveProfiles reverts the chips itself when the request fails: nothing to wait for here.
        void saveProfiles(data)
    }

    const onRemove = (profile: ProfileData) => {
        void saveProfiles(profiles.filter((item) => item.id !== profile.id))
    }

    const suggestUrl = suggestionsRequestUrl(field.ajax_get_suggestions)
    const openEditor = () => setIsEditorOpen(true)

    // Screen 1: named profile chips. Click → modal with form control (screen 2).
    return (
        <>
            <Modal
                title={field.caption || 'Assign to'}
                onVisible={!!isEditorOpen}
                onClose={() => {
                    setIsEditorOpen(false)
                    setIsSelectOpen(false)
                }}
            >
                {suggestUrl && isSelectOpen ? (
                    <Modal
                        title={field.caption || 'Choose users'}
                        onVisible={!!isSelectOpen}
                        onClose={() => setIsSelectOpen(false)}
                    >
                        <SelectUsers
                            onSave={onSave}
                            requestUrl={suggestUrl}
                            initedData={[]}
                        />
                    </Modal>
                ) : null}
                <Row className="w-full px-1.5 py-1 items-center justify-between flex-wrap shadow-input-outline dark:shadow-input-outline-deep rounded-lg bg-card">
                    <Row className="gap-2 items-center flex-wrap my-auto flex-1">
                        {profiles.map((item, index) => (
                            <User
                                type="multi"
                                key={item.id ?? item.value ?? `assigned-${index}`}
                                data={item}
                                onSelect={onRemove}
                            />
                        ))}
                    </Row>
                    <NeoButton
                        image="Plus"
                        style="borderless"
                        controlSize="small"
                        accessibilityLabel={field.caption || 'Add'}
                        onPress={() => setIsSelectOpen(true)}
                        disabled={!suggestUrl}
                    />
                </Row>
            </Modal>

            {profiles.length > 0 ? (
                <AssigneeChips profiles={profiles} onPress={openEditor} chip={chip} caption={field.caption} />
            ) : chip ? (
                <NeoButton
                    {...CHIP_VALUE_BUTTON}
                    image="UserPlus"
                    label={field.caption}
                    classNames={{ text: EMPTY_VALUE_CLASS }}
                    accessibilityLabel={field.caption || 'Add'}
                    onPress={openEditor}
                    disabled={!suggestUrl}
                />
            ) : (
                <NeoButton
                    image="Plus"
                    style="borderless"
                    controlSize="small"
                    accessibilityLabel={field.caption || 'Add'}
                    onPress={openEditor}
                    disabled={!suggestUrl}
                />
            )}
        </>
    )
}

/**
 * `infoOnly` / `infoExclude` (field names) split one info block between two places: a task shows its
 * state, people, priority, due date and labels as chips under the title (`infoVariant="chips"`, in the
 * order of `infoOnly`) and the rest in the Info block.
 */
export default function ElementEntityInfo({ data, blockWrapperProps, infoOnly, infoExclude, infoVariant }: EntityInfoProps) {
    const defaultIcon = appSetting('entry', 'default_info_icon');
    const chip = infoVariant === 'chips'
    // Only a task's Info (split into chips and the rest) gets the task look: muted empty values, no "Updated" that repeats "Created".
    const isTask = chip || Array.isArray(infoExclude)
    const { t } = useTranslation()
    const localeTag = useDateLocaleTag()
    const contextPid = data.params?._context_id ?? data.params?.context_id
    function getValue(a: InfoField): ReactNode {
        switch (a.type) {
            case 'datepicker':
            case 'datetime':
                if (a.editable) {
                    return (
                        <EditableDate
                            field={a}
                            requestUrl={data.params?.request_url}
                            chip={chip}
                            muted={isTask}
                            icon={getIcon(a, true)}
                        />
                    )
                }

                if (isNaN(a.value)) {
                    a.value = (new Date(a.value).getTime() / 1000);
                }

                return (
                    <ReadonlyValue>
                        <Time stylesName=" text-sm text-secondary-foreground " ts={a.type=='datetime' ? a.value : (new Date(a.value).getTime() / 1000)} />
                    </ReadonlyValue>
                )

            case 'select': {
                const isTasksList = a.name === 'tasks_list'
                const listHref = isTasksList
                    ? (listId: any) => buildTasksHomeUrl(contextPid, listId)
                    : undefined

                if (a.editable) {
                    return (
                        <EditableSelect
                            field={a}
                            requestUrl={data.params?.request_url}
                            openHref={listHref}
                            chip={chip}
                            muted={isTask}
                            icon={chipSelectIcon(a)}
                        />
                    )
                }

                const hasValue = (a.value != 0 && a.value != '') || isTasksList
                if (!hasValue) return false

                const sel = a?.values?.find((item: SelectOption) => item.key?.toString() === a.value?.toString())
                const value = (
                    <ReadonlyValue
                        label={a.values ? (sel ? sel.value : a.values[a.value]) : a.value}
                    />
                )
                return withTasksListLink(
                    value,
                    listHref?.(a.value),
                    a.caption
                )
            }

            case 'textarea':
                return <Html data={a.values ? a.values[a.value] : a.value} customClassName="u-vanilla-html-small" />

            case 'location':
                return <ReadonlyValue label={a.value.location_string} />

            case 'initial_members':
                if (a.editable) {
                    return (
                        <EditableInitialMembers
                            field={a}
                            requestUrl={data.params?.request_url}
                            chip={chip}
                        />
                    )
                }
                return <AssigneeChips profiles={a.value_data} chip={chip} caption={a.caption} />

            case 'checkbox_set':
                return (
                    <EditableCheckboxSet
                        field={a}
                        requestUrl={data.params?.request_url}
                        chip={chip}
                        muted={isTask}
                        icon={getIcon(a, true)}
                    />
                )

            case 'switcher':
                return <ReadonlyValue label={a.value == 1 ? 'Yes' : 'No'} />

            case 'files':
            case 'file':
            case 'hidden':
                return false

            case 'price': {
                const label = formatPriceLabel(a.value, a.value_currency)
                return label ? <ReadonlyValue label={label} /> : false
            }

            default:
                if (a.name == "profile_last_active") {
                    if (isNaN(a.value)) {
                        a.value = (new Date(a.value).getTime() / 1000);
                    }

                    return (
                        <ReadonlyValue>
                            <Time stylesName=" text-base text-secondary-foreground " ts={a.value} />
                        </ReadonlyValue>
                    )
                }

                if (isUrl(a.value)) {
                    return (
                        <ReadonlyValue href={a.value}>
                            <Text className=" text-secondary-foreground text-sm whitespace-normal wrap-break-words">
                                {getHandleForDisplay(a.value)}
                            </Text>
                        </ReadonlyValue>
                    )
                }

                if (isPriceObject(a.value)) {
                    const label = formatPriceLabel(a.value, a.value_currency)
                    return label ? <ReadonlyValue label={label} /> : false
                }

                return <ReadonlyValue label={a.value} />
        }
    }

    /** A state or a priority chip shows the icon of its value, as the task lists do. */
    function chipSelectIcon(a: InfoField): ChipIcon {
        if (a.name === 'state') return iconForTaskStatus
        if (a.name === 'priority') return iconForTaskPriority
        return getIcon(a, true)
    }

    /** The field's icon; `asName` gives its name, for a button's `image`. */
    function getIcon(a: InfoField, asName = false): any {
        const infoIcon = (icon: string): any => (asName ? icon : <Icon icon={icon} size={INFO_ICON_SIZE} />)

        if (a.icon) {
            return infoIcon(a.icon.charAt(0).toUpperCase() + a.icon.slice(1))
        }
        switch (a.name) {
            case 'gender':
                return infoIcon('VenusAndMars')

            case 'birthday':
                return infoIcon('Cake')

            case 'fullname':
            case 'first_name':
            case 'last_name':
            case 'name':
                return infoIcon('Signature')

            case 'description':
                return infoIcon('Shapes')

            case 'friends_count':
            case 'initial_members':
                return infoIcon('Users')

            case 'followers_count':
                return infoIcon('UserPlus')

            case 'profile_last_active':
                return infoIcon('Clock')

            case 'location':
            case 'city':
                return infoIcon('MapPin')

            case 'email':
                return infoIcon('Mail')

            case 'phone':
                return infoIcon('Phone')

            case 'website':
            case 'country':
                return infoIcon('Globe')

            case 'added':
                return infoIcon('CirclePlus')

            case 'changed':
            case 'updated':
                return infoIcon('CircleCheck')

            case 'cat':
                return infoIcon('Folder')

            case 'labels':
                return infoIcon('Tags')

            case 'stickers':
                return infoIcon('Tag')

            case 'type':
                return infoIcon('Shapes')

            case 'priority':
                return infoIcon('Flag')

            case 'estimate':
                return infoIcon('Hash')

            case 'state':
                return infoIcon('CircleDot')

            case 'tasks_list':
                return infoIcon('ListTodo')

            case 'gh_issue_url':
                return infoIcon('GitBranch')

            case 'views':
                return infoIcon('Eye')

            case 'space_name':
                return infoIcon('Boxes')

            case 'start':
            case 'start_date':
            case 'period_start':
                return infoIcon('Calendar')

            case 'end':
            case 'end_date':
            case 'period_end':
                return infoIcon('CalendarCheck')

            case 'price':
                return infoIcon('DollarSign')

            default:
                return defaultIcon ? infoIcon(defaultIcon) : null
        }
    }

    const allFields: InfoField[] = Object.values(data.inputs || {})
    const fields = Array.isArray(infoOnly)
        ? infoOnly.map((name) => allFields.find((a) => a?.name === name)).filter((a): a is InfoField => !!a)
        : allFields.filter((a) => !infoExclude?.includes(a?.name))

    // "Updated" that reads as "Created" says nothing: both show as relative time ("2d"), so it is left out
    // when it would read exactly the same, formatted as the `Time` atom formats it.
    const relativeTime = (value: unknown) => {
        const ts = fieldValueToUnix(value)
        return ts == null ? null : formatDate(new Date(ts * 1000), t, { inPast: true, locale: localeTag })
    }
    const addedText = relativeTime(allFields.find((a) => a?.name === 'added')?.value)
    const isUnchanged = (a: InfoField) =>
        isTask && a.name === 'changed' && !a.editable && addedText != null && relativeTime(a.value) === addedText

    const inputs = fields.map(function (a: InfoField) {
        if (isUnchanged(a)) return null
        if (a.type === 'files' || a.type === 'file' || a.type === 'hidden') return null
        const v = a.type === 'checkbox_set'
            ? checkboxSetSelected(a.value).length
            : a.values ? a.values[a.value] : a.value
        if (v || a.editable) {
            if (a.type) {
                let value = getValue(a);
                if (value || a.editable) {
                    if (chip) {
                        // An editable value carries its own icon; a read-only one gets it in front, in place of the caption.
                        const lead = !a.editable && !['initial_members', 'checkbox_set'].includes(a.type) ? getIcon(a) : null
                        return (
                            <Row className="items-center min-w-0 max-w-full" key={a.name}>
                                {lead ? (
                                    <View className="text-secondary-foreground items-center justify-center w-5 h-5">{lead}</View>
                                ) : null}
                                {value}
                            </Row>
                        )
                    }
                    const icon = getIcon(a)
                    return (
                        <View className={(a.type != 'textarea' ? 'flex-row items-center flex-wrap  ' : '') + " gap-2"} key={a.name}>
                            <Row className="items-center gap-2 flex-none w-1/3">
                                {icon ? (
                                    <View className="text-secondary-foreground overflow-hidden items-center justify-center w-5 h-5">{icon}</View>
                                ) : null}
                                <View className="flex-auto">
                                    <Text className=" text-sm leading-tight text-secondary-foreground ellipsis">
                                        {a.caption}
                                    </Text>
                                </View>
                            </Row>
                            {/* A set's pills wrap inside the value column: with `flex-auto` (basis = content) the whole column dropped under the caption. */}
                            <View className={a.type === 'checkbox_set' ? 'flex-1 min-w-0' : 'flex-auto'}>
                                {value}
                            </View>
                        </View>
                    )
                }
            } else {
                return <Text key={a.name}>Unsupporded field type: {a.type}</Text>
            }
        }
        return null
    }).filter(Boolean)

    // A split block with nothing on its side draws nothing, not an empty box.
    if ((chip || infoOnly || infoExclude) && inputs.length === 0) return null

    if (chip) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <Row className="flex-wrap items-center gap-x-1.5 gap-y-1">
                    {inputs}
                </Row>
            </BlockWrapper>
        )
    }

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className='gap-1'>
                {inputs}
            </View>
        </BlockWrapper>
    )
}
