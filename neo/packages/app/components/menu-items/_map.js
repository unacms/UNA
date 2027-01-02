import { documentMenu } from 'app/lib/document-menu';
import { guestAction } from 'app/lib/guest-action';
import { memo, Suspense, useState } from "react";
import { useHydrated } from 'app/context/measure';
import dynamic from 'next/dynamic';
import { DynamicFallback } from 'app/lib/dynamic-fallback';
// Every dropdown draws its rows with this. As a chunk it held each first open
// behind DropdownPopup's loading row for most of a second.
import DropdownItem from './dropdown-item';
// The header's tabs. As a chunk the bar stood empty between its placeholders and its tabs while the chunk loaded.
import TopMenu from './topmenu';
// Keep the server-rendered section tabs visible while the page hydrates.
import Submenu from './submenu';

// The other menu item types are each their own chunk (see lib/dynamic-fallback.js).
const Link = dynamic(() => import('./link'), { loading: DynamicFallback });
const Button = dynamic(() => import('./button'), { loading: DynamicFallback });
const Element = dynamic(() => import('./element'));
const Callback = dynamic(() => import('./callback'));
const Modal = dynamic(() => import('./modal'), { loading: DynamicFallback });
const Blockmenu = dynamic(() => import('./blockmenu'), { loading: DynamicFallback });
const Sidebar = documentMenu(dynamic(() => import('./sidebar')));
const Unit = dynamic(() => import('./unit'));
const SidebarWithWrapper = documentMenu(dynamic(() => import('./sidebar-with-wrapper')));

// A guest card's server-rendered action must keep its height while the list hydrates.
// Actions mounted later still load independently.
const UnitAction = memo(function UnitAction({ guestCard, ...props }) {
    const hydrated = useHydrated();
    const [serverAction] = useState(() => guestCard && !hydrated);
    const action = <Unit {...props} />;
    return serverAction ? action : <Suspense fallback={null}>{action}</Suspense>;
});

export const componentsMapDefault = {
    link: memo(Link),
    button: memo(Button),
    element: memo(guestAction(Element)),
    callback: memo(guestAction(Callback)),
   // modal: memo(Callback),
    modal: memo(Modal),
    dropdown: memo(DropdownItem),
    sidebar: memo(Sidebar),
    unit: UnitAction,
    sidebar_with_wrapper: memo(SidebarWithWrapper),
    submenu: memo(Submenu),
    blockmenu: memo(Blockmenu),
    topmenu: memo(TopMenu),
};
