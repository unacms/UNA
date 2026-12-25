/**
 * What the profile switcher offers, from the signed-in user UNA sends (`data.user`). No app imports, so
 * `node --test packages/app/lib/profile-switcher.test.ts` runs it from the NEO root.
 */

type SwitcherUser = {
    menu?: { items?: any[] } | null;
    operator?: unknown;
    profiles_count?: number;
    profiles_limit?: number;
    [key: string]: any;
};

/** The profile types the account can add. UNA leaves `menu` out when it can add none (the limit is reached). */
export function getAddProfileItems(user: SwitcherUser | false | null | undefined): any[] {
    return (user ? user.menu?.items : undefined) ?? [];
}

/**
 * Whether there is a profile to switch to or one to add.
 *
 * Staff can act as a profile of another account ("Switch to any profile"). `profiles_count` is then that
 * account's and UNA sends no `menu`, but the way back to their own profile has to stay. `operator` is about the
 * account signed in, so it still says so there. For a moderator the sign is a missing `menu` with room left under the
 * limit, where an own account would have one.
 */
export function hasProfileSwitcher(user: SwitcherUser | false | null | undefined): boolean {
    if (!user) return false;
    const count = user.profiles_count ?? 0;
    if (count >= 2 || getAddProfileItems(user).length > 0) return true;
    if (user.menu) return false;
    const limit = Number(user.profiles_limit) || 0;
    return !!user.operator || limit === 0 || count < limit;
}

/**
 * An update of the user as it is merged into the current one. UNA's whole user (it has `profiles_count`; a patch of
 * ours does not) without a `menu` clears the one received before the limit was reached.
 */
export function withoutStaleMenu<T extends SwitcherUser>(update: T): T {
    return update.profiles_count != null && !('menu' in update) ? { ...update, menu: undefined } : update;
}
