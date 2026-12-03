import { createContext, useContext } from 'react';
import { NAVBAR_LOOK_DEFAULT, type NavbarLook } from 'app/lib/navbar-size';

/**
 * The size and shape of the header's tabs (lib/navbar-size.ts), from the UNA menu they come from: MenuTop provides it
 * to its tabs (components/menu-items/topmenu.tsx). Regular rounded tabs outside it.
 */
export const NavbarLookContext = createContext<NavbarLook>(NAVBAR_LOOK_DEFAULT);

export function useNavbarLook(): NavbarLook {
    return useContext(NavbarLookContext);
}
