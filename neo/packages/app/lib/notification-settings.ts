type SettingRow = {
    id?: number | string;
    checkbox?: { data?: number | string };
    title?: { value?: string };
    switcher?: { data?: number | string };
};

type Delivery = { delivery: string; items: (string | SettingRow)[] };

type Setting = { type: 'header'; title: string } | { type: 'item'; id: number; title: string; value: number };

export function notificationSettings(deliveries: Delivery[] = []) {
    return deliveries.map(({ delivery, items }) => {
        const rows: Setting[] = [];
        for (const row of items) {
            if (typeof row === 'string') {
                rows.push({ type: 'header', title: row });
                continue;
            }

            // RC5 has no selection column. Older grids can also supply the row ID in the checkbox.
            const id = Number(row.id ?? row.checkbox?.data);
            if (!Number.isSafeInteger(id) || id <= 0 || !row.title?.value || row.switcher?.data == null) {
                continue;
            }

            rows.push({ type: 'item', title: row.title.value, value: Number(row.switcher.data), id });
        }
        return { title: delivery, items: rows };
    });
}
