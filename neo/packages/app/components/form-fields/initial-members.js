import Field from './_field';
import FieldWell from './_well';
import { Text } from 'app/design/typography'
import { View, Row, Pressable, ScrollView } from 'app/design/view'
import { useState, useEffect, useReducer, useRef } from 'react';
import { useDebouncedCallback } from '@tanstack/react-pacer';
import { SEARCH_DEBOUNCE_MS } from 'app/lib/search-debounce';
import { fetcher } from 'app/lib/fetcher';
import Profile from 'app/ui/molecules/profile/profile'
import { NeoButton, Input, Modal } from 'app/design/controls'
import Loading from 'app/ui/atoms/loading'
import { Icon } from 'app/ui/atoms/icon'
import { useTranslation } from 'react-i18next';
import { selectedMembers } from 'app/lib/form/selected-members';
import { useFormField } from 'app/lib/form/use-form-field';
import { Platform } from 'react-native';

const isWeb = Platform.OS === 'web';

function suggestionId(item, index) {
    const id = item?.id ?? item?.value ?? item?.profile_id
    if (id != null && id !== '') return String(id)
    return index != null ? `user-${index}` : ''
}

function normalizeSuggestion(item) {
    if (!item || typeof item !== 'object') return item
    const id = item.id ?? item.value ?? item.profile_id
    return {
        ...item,
        id,
        display_name: item.display_name ?? item.label ?? item.title ?? item.name,
    }
}

export const User = ({ data, onSelect, type }) => {
    if (type !== 'multi'){
        return (
            <Pressable className="" onPress={() => onSelect(data)}>
                <Row className="  p-1.5 h-9 overflow-hidden truncate bg-muted rounded-full items-center justiy-center">
                    {<Profile displaySize="xs" displayType="unit_wo_info" {...data} showLinks={false} />}
                    <Text className="text-card-foreground web:hover:text-primary text-sm px-1.5 font-semibold tracking-tight truncate">
                        {data.display_name}
                    </Text>
                </Row>
            </Pressable>
        )
    }
    return (
        <Pressable className="" onPress={() => onSelect(data)}>
            <Row className=" p-1.5 h-9 overflow-hidden truncate rounded-full shadow-btn-outline dark:shadow-btn-outline-deep bg-card items-center justiy-center">
                {<Profile displaySize="xs" displayType="unit_wo_info" {...data} showLinks={false} />}
                <Text className="text-card-foreground px-1.5 web:hover:text-primary text-sm font-semibold tracking-tight truncate">
                    {data.display_name}
                </Text>
                <Text className="text-card-foreground rounded-full bg-muted p-0.5 my-auto h-6 w-6 items-center justify-center"><Icon icon="X" size={20} /></Text>
            </Row>
        </Pressable>
    );
};


const EMPTY_SUGGESTIONS = [];

/**
 * `instant`: every pick or removal is saved at once with the whole list (`onSave(list)`), with no Save button: the
 * people already chosen, the search and the suggestions are one screen.
 */
export function SelectUsers({ onSave, initedData, requestUrl, isSingle = false, extraSuggestions = EMPTY_SUGGESTIONS, autoFocus = false, instant = false }) {

    const { t } = useTranslation();
    const extraList = Array.isArray(extraSuggestions) ? extraSuggestions : EMPTY_SUGGESTIONS;
    const initialState = {
        suggestedUsers: extraList,
        selectedUsers: Array.isArray(initedData) ? initedData : [],
        showLoading: false,
        searchText: ''
    };

    const [state, dispatch] = useReducer(reducer, initialState);

    function reducer(state, action) {
        if (action.suggestedUsers)
            action.suggestedUsers = action.suggestedUsers
                .map(normalizeSuggestion)
                .filter((v, i, a) => a.map(e => e.id).indexOf(v.id) === i);

        if (action.selectedUsers)
            action.selectedUsers = action.selectedUsers.filter((v, i, a) => a.map(e => e.id).indexOf(v.id) === i);

        switch (action.type) {
            case 'setSelectedUsers': {
                // Someone chosen again (a failed removal put back) is no suggestion any more.
                const chosenIds = new Set(action.selectedUsers.map(user => user.id));
                return { ...state, selectedUsers: action.selectedUsers, suggestedUsers: state.suggestedUsers.filter(user => !chosenIds.has(user.id)) };
            }
            case 'setLoading':
                return { ...state, showLoading: true };
            case 'searchFinished':
                const selectedUserIds = state.selectedUsers.map(user => user.id);
                action.suggestedUsers = action.suggestedUsers.filter(user => !selectedUserIds.includes(user.id));
                return { ...state, suggestedUsers: action.suggestedUsers, showLoading: false, searchText: action.searchText };
            case 'userSelected':
                return { ...state, suggestedUsers: action.suggestedUsers, selectedUsers: action.selectedUsers };
        }
    }

    // Plain handlers: React Compiler memoizes them with the real dependencies
    // (the manual useCallback deps here were incomplete, e.g. requestUrl /
    // state.selectedUsers were read but not listed).
    const matchExtra = (term) => {
        const q = String(term || '').trim().toLowerCase();
        if (!q) return extraList;
        return extraList.filter((item) => String(item?.display_name || item?.title || '').toLowerCase().includes(q));
    };

    useEffect(() => {
        if (state.searchText) return;
        dispatch({ type: 'searchFinished', suggestedUsers: extraList, searchText: '' });
    }, [extraList]);

    // One request per typing pause; the current suggestions stay until it answers.
    const searchIdRef = useRef(0);
    const onChangeText = useDebouncedCallback(async (sValue) => {
        const searchId = ++searchIdRef.current;
        dispatch({ type: 'setLoading' })
        let suggestions = []
        try {
            const sResponse = await fetcher(requestUrl + JSON.stringify({ term: sValue }));
            suggestions = Array.isArray(sResponse.data) ? sResponse.data : []
        } catch {
            suggestions = []
        }
        // Drop the response if a newer search has started since.
        if (searchId !== searchIdRef.current) return;
        dispatch({ type: 'searchFinished', suggestedUsers: [...matchExtra(sValue), ...suggestions], searchText: sValue })
    }, { wait: SEARCH_DEBOUNCE_MS });

    const onSelectUser = (oData) => {
        const selectedUsers = [...state.selectedUsers, oData];
        dispatch({ type: 'userSelected', selectedUsers, suggestedUsers: state.suggestedUsers.filter((user) => user.id !== oData.id) })
        if (instant && !isSingle)
            onSave(selectedUsers);
    };

    // Instant: the caller's list is the truth (a failed save puts the saved list back), so follow it.
    useEffect(() => {
        if (instant && !isSingle && Array.isArray(initedData))
            dispatch({ type: 'setSelectedUsers', selectedUsers: initedData });
    }, [instant, isSingle, initedData]);

    useEffect(() => {
        if (isSingle && state.selectedUsers.length > 0)
            onSave(state.selectedUsers);
    }, [state.selectedUsers]);

    const onRemove = (oData) => {
        const selectedUsers = state.selectedUsers.filter((user) => user.id !== oData.id);
        dispatch({ type: 'userSelected', selectedUsers, suggestedUsers: [...state.suggestedUsers, oData] })
        if (instant && !isSingle)
            onSave(selectedUsers);
    };

    const onSaveInt = async () => {
        onSave(state.selectedUsers, !isSingle);
    };

    const saveOnReturn = () => {
        if (state.selectedUsers.length > 0) void onSaveInt();
    };
    // Web: act on keyup and stop it there, or the parent Form's window keyup listener submits the
    // whole form (on keydown the modal would close before the keyup).
    const saveOnReturnProps = isWeb
        ? {
            onKeyUp: (event) => {
                event.stopPropagation();
                if (event.key === 'Enter' && !event.nativeEvent?.isComposing) saveOnReturn();
            },
        }
        : { onSubmitEditing: saveOnReturn };

    return <View className="px-1">
        <ScrollView keyboardDismissMode="none" keyboardShouldPersistTaps="handled" className="w-full overflow-visible min-h-64" >
            <Row className="text-center w-full flex-wrap gap-1 pb-4">
                {state.selectedUsers?.map((item, index) => <User key={suggestionId(item, index)} type={instant ? 'multi' : ''} data={item} onSelect={onRemove} />)}
            </Row>
            <Row className="pb-4 gap-2 px-1">
                <Input
                    placeholder={t('Type a name')}
                    accessibilityLabel={t('Type a name')}
                    className="px-2 mr-2  w-full"
                    onChangeText={onChangeText}
                    role="textbox"
                    autoFocus={autoFocus}
                    returnKeyType="done"
                    {...saveOnReturnProps}
                />
                {instant && !isSingle ? null : <NeoButton style="borderedProminent" controlSize="large" image="Check" accessibilityLabel={t('Save')} disabled={state.selectedUsers.length == 0} onPress={() => onSaveInt()} />}
            </Row>
            <Row className="text-center w-full flex-wrap gap-1 ">
                {!state.searchText && extraList.length > 0 && state.suggestedUsers.length > 0 && !state.showLoading ? (
                    <Text className="text-sm text-muted-foreground w-full px-1 pb-1">{t('messenger_agents')}</Text>
                ) : null}
                {state.suggestedUsers && !state.showLoading && state.suggestedUsers.map((item, index) => <User key={suggestionId(item, index)} data={item} onSelect={onSelectUser} />)}
                {state.showLoading && <View className=' w-full items-center justify-center py-2'><Loading /></View>}
                {state.suggestedUsers.length == 0 && state.searchText != '' && !state.showLoading && <Text className="text-sm py-2">{t('Nothing found')}</Text>}
            </Row>
        </ScrollView>
    </View>
};

export default function FormFieldInitialMembers(props) {
    const { field } = useFormField(props);
    const [additions, setAdditions] = useState([]);
    const selected = selectedMembers({
        value: field.value,
        profiles: Array.isArray(props.value_data) ? props.value_data.map(normalizeSuggestion) : [],
        additions,
    });
    const [isModal, setIsModal] = useState(false);
    const isSingle = props?.custom?.only_once;
    const onSave = (data, isAdd = false) => {
        if (isAdd) {
            data = [...selected, ...data]
        }
        data = [...new Map(data.map(item => [String(item.id), item])).values()];
        const value = data.map(item => item.id);
        setAdditions(data)
        field.onChange(value);
        setIsModal(false);
    }

    const showSelect = () => {
        setIsModal(true);
    }

    const onRemove = (valueToRemove) => {
        if (!isSingle) {
            onSave(selected.filter(item => item.id !== valueToRemove.id))
        }
    };

    return (
        <Field {...props}>
            <Modal id='file-preview2' title={props.title || "Choose users"} onVisible={!!isModal} onClose={() => { setIsModal(false) }}>
                <SelectUsers isSingle={isSingle} onSave={onSave} requestUrl={'/api.php?r=' + props.ajax_get_suggestions + (props.ajax_get_suggestions.includes("params[]") ? '' : "&params=")} initedData={[]} />
            </Modal>
            <FieldWell className='justify-between flex-nowrap'>
                <Row className='gap-2 items-center flex-wrap flex-1'>
                    {selected && selected.map((oItem) => <User type={isSingle ? '' : "multi"} key={oItem.id} data={oItem} onSelect={isSingle ? showSelect : onRemove} />)}
                </Row>
                <NeoButton
                    image={isSingle ? 'RefreshCw' : 'Plus'}
                    style="borderless"
                    controlSize="small"
                    accessibilityLabel={isSingle ? 'Change' : 'Add'}
                    onPress={() => showSelect()}
                />
            </FieldWell>
        </Field>
    );
}
