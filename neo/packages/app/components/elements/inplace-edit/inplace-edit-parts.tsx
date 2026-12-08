import { useEffect, useState } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';
import { View } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Modal } from 'app/design/controls';
import Form from 'app/components/form';
import { fetcher } from 'app/lib/fetcher';
import emitter, { EVENTS } from 'app/context/emitter';
import type { InplacePage } from 'app/context/inplace-edit';

/**
 * The windows of the apps' edit mode, as on UNA's site (BxDolPageInplaceEdit.js): a caption in every language, and
 * Studio's own Edit window of a block, a menu, a menu item, a form or a field, as UNA's form.
 */

/** What the edit mode points at, as UNA's edit services take it (BxBaseServicePages::serviceGetInplaceText). */
export type InplaceTarget = {
    /** page, block, menu or form (a caption) */
    t?: string;
    i?: string | number;
    n?: string;
    d?: string;
    f?: string;
};

const SERVICE = '/api.php?r=system/{method}/TemplServicePages';

function serviceUrl(method: string, params: string[]) {
    return SERVICE.replace('{method}', method) + params.map((p) => '&params[]=' + encodeURIComponent(p)).join('');
}

/** The page again, with what was saved (native; the web refreshes its route). */
export function reloadInplacePage() {
    if (Platform.OS === 'web' && typeof window !== 'undefined') window.location.reload();
    else emitter.emit(EVENTS.page, { action: 'reload' });
}

/** Save the order of blocks, a menu's items or a form's fields (BxBaseServicePages::serviceSetInplaceOrder). */
export async function saveInplaceOrder(page: string, data: Record<string, any>): Promise<string> {
    try {
        const response = await fetcher([serviceUrl('set_inplace_order', [page]), null, JSON.stringify(data)]);
        const result = response?.data;
        return result && Number(result.code) === 0 ? '' : String(result?.msg || 'error');
    } catch {
        return 'error';
    }
}

export type InplaceWindow = {
    title: string;
    load: string;
    save: string;
};

/** The URLs of the window that edits a caption. */
export function inplaceTextWindow(page: string, target: InplaceTarget, title: string): InplaceWindow {
    const json = JSON.stringify(target);
    return { title, load: serviceUrl('get_inplace_text', [page, json]), save: serviceUrl('set_inplace_text', [page, json]) };
}

/** The URLs of Studio's Edit window of a block, a menu, a menu item, a form or a field. */
export function inplaceSettingsWindow(page: string, kind: string, target: InplaceTarget, title: string): InplaceWindow {
    const json = JSON.stringify(target);
    return {
        title,
        load: serviceUrl('get_inplace_settings', [page, kind, json]),
        save: serviceUrl('set_inplace_settings', [page, kind, json]),
    };
}

/** Whether the page lets the edit mode open Studio's settings of this kind. */
export function canInplaceSettings(page: InplacePage | null, kind: string) {
    return !!page && Array.isArray(page.caps?.settings) && page.caps.settings.includes(kind);
}

/**
 * A window with UNA's form: what get_* sends, saved with set_*. A reply with a form shows it again (with its
 * errors); one without is saved, and the page comes again (`onSaved`).
 */
export function InplaceFormDialog({ window: win, onClose, onSaved = reloadInplacePage }: { window: InplaceWindow; onClose: () => void; onSaved?: () => void }) {
    const { t } = useTranslation();
    const [form, setForm] = useState<any>(null);
    const [title, setTitle] = useState(win.title);
    const [error, setError] = useState('');
    const [version, setVersion] = useState(0);
    const failed = t("The changes weren't saved. Try again.");

    useEffect(() => {
        let alive = true;
        fetcher(win.load)
            .then((response: any) => {
                if (!alive) return;
                const result = response?.data;
                if (result && Number(result.code) === 0 && result.form) {
                    setForm(result.form);
                    if (result.title) setTitle(String(result.title));
                } else setError(String(result?.msg || failed));
            })
            .catch(() => alive && setError(failed));
        return () => {
            alive = false;
        };
    }, [win.load, failed]);

    const save = async (_formData: FormData, values: Record<string, any>) => {
        setError('');
        try {
            const response = await fetcher([win.save, null, JSON.stringify(values ?? {})]);
            const result = response?.data;
            if (result && Number(result.code) === 0) {
                if (result.form) {
                    setForm(result.form);
                    setVersion((v) => v + 1);
                    return;
                }
                onClose();
                onSaved();
                return;
            }
            setError(String(result?.msg || failed));
        } catch {
            setError(failed);
        }
    };

    return (
        <Modal title={title} onVisible onClose={onClose} scrollable maxWidth="max-w-3xl" skipUnsavedGuard>
            <View className="w-full gap-3" data-inplace-window>
                {form ? (
                    <Form key={version} data={form} name="sys_page_inplace_edit" onFormSubmit={save} exProps={{ skipUnsavedCloseGuard: true }} />
                ) : !error ? (
                    <Text className="text-sm text-muted-foreground">{t('Loading...')}</Text>
                ) : null}
                {error ? (
                    <Text className="text-sm leading-5 text-destructive" role="alert">
                        {error}
                    </Text>
                ) : null}
            </View>
        </Modal>
    );
}
