type Member = { id: string | number };

// UNA can replace the form after a preview without remounting the picker.
// Follow the submitted IDs, with local profile data for additions made since the response.
export function selectedMembers<T extends Member>({
    value,
    profiles,
    additions,
}: {
    value: unknown;
    profiles: readonly T[];
    additions: readonly T[];
}): T[] {
    const ids = Array.isArray(value) ? value : typeof value === 'string' ? value.split(',') : [value];
    const byId = new Map<string, T>();
    for (const profile of [...additions, ...profiles]) {
        byId.set(String(profile.id), profile);
    }
    const result: T[] = [];
    for (const id of ids) {
        const key = String(id).trim();
        const profile = byId.get(key);
        if (profile) {
            result.push(profile);
            byId.delete(key);
        }
    }
    return result;
}
