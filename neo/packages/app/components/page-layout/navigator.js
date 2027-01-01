import { DataByName } from 'app/components/block'
import { Conductor } from 'app/ui/molecules/sections/conductor';
import { useMemo } from 'react';
import { useEffect, useRef } from 'react';
import { useIsFocused } from 'app/lib/hooks/router';
import { appSetting, cloneObject } from 'app/lib/util';
import { resolveNavigatorMenu } from 'app/lib/navigator-menu';
import { clearNotifications } from 'app/context/user'


function removeBlockFromData(dataOrig, blockName) {
    if (!blockName || !dataOrig?.elements) return dataOrig;
    // Only the cells change. Keep the document identity used to match deferred blocks.
    const data = { ...dataOrig, elements: cloneObject(dataOrig.elements) };
    const name = blockName.toString();
    for (const cell of Object.values(data.elements)) {
        if (!cell || typeof cell !== 'object') continue;
        for (const key in cell) {
            if (cell[key]?.source === name) delete cell[key];
        }
    }
    return data;
}

function getMenuAndData(props) {
    let menu = Object.assign({}, props.data.menu);
    if (!menu.items) menu.items = [];
    let data = props.data;
    const categoriesConfig = props.blocks?.categories;
    const categories = DataByName(props.data, categoriesConfig);
    if (categoriesConfig && categories) {
        // 1. build menu items from categories
        const menuItems = categories?.content[0]?.data?.map((obj, index) => ({
            id: index + menu.items.length,
            name: obj.url,
            title: obj.name + ' (' + obj.num + ')',
            link: obj.url.replace('/', ''),
            icon: obj.icon,
            ident: 1,
            hideInTop: false,
        })) ?? [];
        menu.items = [...menu.items, ...menuItems];
        // 2. remove block from data
        data = removeBlockFromData(props.data, categoriesConfig.name);
    }
    return { menu, data };
}

export default function PageLayout(props) {
    const { menu: menuData, data: pageData } = useMemo(
        () => getMenuAndData(props),
        [props.data, props.blocks]
    );

    // Copy, never push into `props.data.menu.items`: that array is the page data's own.
    const menu = useMemo(
        () =>
            resolveNavigatorMenu(menuData, {
                uri: props.data.uri,
                url: props.data.url,
                title: props.data.title,
                name: props.data.name,
            }),
        [menuData, props.data.uri, props.data.url, props.data.title, props.data.name]
    );

    const isNotificationsPage = appSetting('notifications', 'url') === '/' + props?.data?.url;
    useEffect(() => {
        if (isNotificationsPage) {
            clearNotifications();
        }

    }, [])

    // Leaving the notifications page (the apps keep it mounted) clears the badge too: what
    // arrived while the viewer was reading it is not counted as new.
    const isFocused = useIsFocused();
    const wasFocusedRef = useRef(isFocused);
    useEffect(() => {
        const wasFocused = wasFocusedRef.current;
        wasFocusedRef.current = isFocused;
        if (wasFocused && !isFocused && isNotificationsPage) clearNotifications();
    }, [isFocused, isNotificationsPage]);

    return (
        <Conductor
            layoutName={props.layoutName}
            isHideDefaultHeader={false}
            menu={menu}
            ts={props.data.ts}
            data={pageData}
            blocks={props.blocks}
            useSectionAsMenu={false}
        />
    )
}