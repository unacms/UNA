
import { memo, useState, useEffect, useCallback, useMemo, useRef } from 'react';
import { parseUrl } from 'app/lib/util'
import Messenger from 'app/components/elements/messenger/parts/common'
import { CreateConvoButton } from 'app/components/elements/messenger/parts/new-convo'
import { fetcher } from 'app/lib/fetcher';
import { Platform } from 'react-native'
import { useIsDesktop } from 'app/context/measure';
import { BlockWrapper } from 'app/components/block-wrapper'

const CONVO_LOOKUP_PAGES = 20;

const convosListUrl = (params) => '/api.php?r=bx_messenger/get_convos_list/Services&params[]=' + JSON.stringify(params);

const convoFirst = (convo, list) => [convo, ...list.filter(item => item.id !== convo.id)];

/**
 * A conversation that isn't among the latest ones, which is all UNA sends at once: its number (`lot`),
 * where it is known, asks for it alone; else the list is read on until it is there (`count` is where
 * a part starts). Undefined: there is no such conversation; null: UNA's answer can't be read.
 */
async function findConvo(convoId, group, list, lot) {
    if (lot) {
        const response = await fetcher(convosListUrl({ group, count: 0, lot }));
        return Array.isArray(response?.data) ? response.data.find(item => item.id === convoId) : null;
    }
    let count = list.length;
    for (let page = 0; page < CONVO_LOOKUP_PAGES && count; page++) {
        const response = await fetcher(convosListUrl({ group, count }));
        const items = response?.data;
        if (!Array.isArray(items)) return null;
        const convo = items.find(item => item.id === convoId);
        if (convo || !items.length) return convo;
        count += items.length;
    }
    return undefined;
}

export default function MessengerEl(props) {
    const url = props.url;

    let defaultMenuName = 'inbox';
    let defaultConvoId = '';
    let b = parseUrl(url);
    const aUrl = b['path'].split('/');
    if (aUrl.length > 1)
        defaultMenuName = aUrl[1];
    if (aUrl.length > 2)
        defaultConvoId = aUrl[2];

    const menuDefaultList = useMemo(() => {
        return (props.data?.menu?.items ?? []).filter(item => ['inbox', 'direct', 'favorites', 'saved'].includes(item.name));
    }, [props]);

    const [menu, setMenu] = useState(() => {
        const index = menuDefaultList.findIndex(item => item.name == defaultMenuName);
        return { data: menuDefaultList, index: index >= 0 ? index : 0 };
    });
    const [convos, setConvos] = useState(false);
    const [initedConvoId, setInitedConvoId] = useState(defaultConvoId);
    const menuRef = useRef(menu);
    menuRef.current = menu;
    const initedConvoIdRef = useRef(initedConvoId);
    useEffect(() => {
        initedConvoIdRef.current = initedConvoId;
    }, [initedConvoId]);
    const lookupRef = useRef({ id: '', lot: 0, missing: false });
    const fetchRequestId = useRef(0);

    const fetchConvos = useCallback(async (term = '') => {
        const menuItem = menuRef.current?.data?.[menuRef.current?.index]?.name;
        if (!menuItem) return;

        const requestId = ++fetchRequestId.current;
        const request_url = term
            ? '/api.php?r=bx_messenger/search_lots/Services&params=' + JSON.stringify({ term, group: menuItem })
            : convosListUrl({ group: menuItem, count: 0 });

        try {
            const sResponse = await fetcher(request_url);
            if (requestId !== fetchRequestId.current) return;
            const list = term
                ? (sResponse.data?.lots ? sResponse.data.lots : [])
                : sResponse.data;
            // `menu`: which inbox/direct group this list belongs to — consumers use
            // it to ignore stale lists right after a menu switch.
            const show = (data) => setConvos({ data, menu: menuItem });

            // The conversation the page was opened with (the Message button of a profile) goes first,
            // also when it is too old to be among the latest ones.
            const id = initedConvoIdRef.current;
            if (term || !id || menuItem === 'saved' || !Array.isArray(list)) return show(list);
            const listed = list.find(item => item.id === id);
            if (listed) return show(convoFirst(listed, list));

            if (lookupRef.current.id !== id) lookupRef.current = { id, lot: 0, missing: false };
            const lookup = lookupRef.current;
            // found before: the list waits for it, so it doesn't leave the list for a moment
            if (!lookup.lot) show(list);
            if (lookup.missing) return;
            const convo = await findConvo(id, menuItem, list, lookup.lot).catch(() => null);
            // null: the request failed, the next refresh looks again
            if (convo !== null) lookupRef.current = { id, lot: Number(convo?.id2) || 0, missing: !convo };
            if (requestId !== fetchRequestId.current) return;
            // the list on screen holds the conversation: it stays rather than lose it to a failed request
            if (convo === null && lookup.lot) return;
            show(convo ? convoFirst(convo, list) : list);
        } catch {
            if (requestId !== fetchRequestId.current) return;
        }
    }, []);

    useEffect(() => {
        fetchConvos();
    }, [menu.index, fetchConvos]);

    const onSave = useCallback((data) => {
        setConvos(prevConvos => ({
            ...prevConvos,
            data: [data.convo, ...prevConvos.data]
        }));
        setInitedConvoId(data.convo.id)
    }, []);

    // Inbox / direct switch: drop any deep-linked conversation so the new
    // list drives selection (desktop auto-selects its first conversation).
    const onMenuChange = useCallback((index) => {
        setInitedConvoId('');
        setMenu(prev => (prev.index === index ? prev : { ...prev, index }));
    }, []);

    const addButtons = useMemo(() => {
        if (!props.data?.config?.permissions || props.data?.config?.permissions?.create_talk == 1){
        return [
            <CreateConvoButton key="a" onSave={onSave} style="glass" />
        ]
        }
        return null
    }, []);

    const messengerContainer = (menu && convos) && <MessengerContainer
        fetchConvos={fetchConvos}
        convos={convos}
        blockData={props.data}
        pageData={props.pageData}
        block={props.block}
        alreadyWrapped={Boolean(props.blockWrapperProps)}
        selectedMenu={menu?.data[menu?.index]?.name}
        menuItems={menu.data}
        menuIndex={menu.index}
        onMenuChange={onMenuChange}
        defaultConvoId={initedConvoId}
        onSave={onSave}
        addButtons={addButtons}
    />

    return messengerContainer;
}

const MessengerContainer = memo(({ convos, selectedMenu, blockData, pageData, fetchConvos, defaultConvoId, onSave, addButtons, menuItems, menuIndex, onMenuChange, block, alreadyWrapped }) => {
    const isWeb = Platform.OS == 'web'
    const isDesktop = useIsDesktop();

    const messenger = (
        <Messenger
            pageData={pageData}
            data={blockData}
            addButtons={addButtons}
            onSave={onSave}
            fetchConvos={fetchConvos}
            selectedMenu={selectedMenu}
            menuItems={menuItems}
            menuIndex={menuIndex}
            onMenuChange={onMenuChange}
            convos={convos}
            defaultConvoId={defaultConvoId}
        />
    );

    // Cell already wraps. Native uses the injected page header only.
    // Web always goes through BlockWrapper so desktop ↔ mobile does not
    // remount; contentOnly skips UNA chrome on small screens.
    // Inbox/direct live in the conversation list — drop block.menu so
    // BlockWrapper does not force a header (or duplicate those tabs)
    // when UNA has the title designbox off.
    if (alreadyWrapped || !isWeb) {
        return messenger;
    }

    const blockForWrapper = block?.menu ? { ...block, menu: undefined } : block;

    return (
        <BlockWrapper
            block={blockForWrapper}
            config={block?.config_api}
            fullWidth
            fill={isDesktop}
            contentOnly={!isDesktop}
            wrapperClassses={isDesktop ? 'h-full min-h-0' : undefined}
        >
            {messenger}
        </BlockWrapper>
    );
});
