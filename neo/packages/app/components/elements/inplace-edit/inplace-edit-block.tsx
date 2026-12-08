import { useEffect, useRef, useState } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { NeoButton } from 'app/design/controls';
import Html from 'app/ui/atoms/html';
import Form from 'app/components/form';
import { BlockWrapper } from 'app/components/block-wrapper';
import { fetcher } from 'app/lib/fetcher';
import { useCurrentUser } from 'app/context/user';
import { useInplaceEditBlock, useInplaceEditMode } from 'app/context/inplace-edit';
import { INPLACE_CONTENT_EVENT } from './inplace-marks';

/** What UNA sends to edit a block: its edit form and the language a text block changes in. */
type InplaceEditSource = {
    code: number;
    msg?: string;
    type?: 'raw' | 'html' | 'lang';
    form?: any;
    language_title?: string;
    multilingual?: boolean;
};

type InplaceEditBlockProps = {
    /** The block's content item (`content[0].data`): its HTML in `content`. */
    data: { content?: string; [key: string]: any };
    blockWrapperProps: any;
};

const SOURCE_URL = '/api.php?r=system/get_page_block_source/TemplServicePages&params[]=';
const SAVE_URL = '/api.php?r=system/set_page_block_source/TemplServicePages&params[]=';

/**
 * A text, HTML or raw block the operator can edit where it is (UNA's `sys_page_inplace_edit`; the page marks such
 * a block with `inplace_edit`). In edit mode it is outlined with an Edit button; Edit puts UNA's edit form of the
 * block in its place, and Save draws the block again with what UNA saved.
 */
export default function InplaceEditBlock({ data, blockWrapperProps }: InplaceEditBlockProps) {
    const { t } = useTranslation();
    const { currentUser } = useCurrentUser();
    const block = blockWrapperProps?.block;
    const blockId = Number(block?.id) || 0;
    const allowed = !!(currentUser && currentUser.operator && block?.inplace_edit && blockId);

    useInplaceEditBlock(allowed);
    const modeOn = useInplaceEditMode();

    // The content saved here wins over the page's until the page comes again.
    const [saved, setSaved] = useState<string | null>(null);
    const content = saved ?? data?.content ?? '';

    const [source, setSource] = useState<InplaceEditSource | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const startEdit = async () => {
        setBusy(true);
        setError('');
        try {
            const response = await fetcher(SOURCE_URL + blockId);
            const result: InplaceEditSource | undefined = response?.data;
            if (result && Number(result.code) === 0 && result.form)
                setSource(result);
            else
                setError(result?.msg || t("The block wasn't saved. Try again."));
        } catch {
            setError(t("The block wasn't saved. Try again."));
        }
        setBusy(false);
    };

    const save = async (_formData: FormData, values: Record<string, any>) => {
        setError('');
        try {
            const response = await fetcher([SAVE_URL + blockId, null, JSON.stringify({ content: String(values?.content ?? '') })]);
            const result = response?.data;
            if (result && Number(result.code) === 0) {
                const item = Array.isArray(result.content) ? result.content[0] : null;
                setSaved(String(item?.data?.content ?? values?.content ?? ''));
                setSource(null);
                return;
            }
            setError(result?.msg || t("The block wasn't saved. Try again."));
        } catch {
            setError(t("The block wasn't saved. Try again."));
        }
    };

    // The web edits the block as UNA's site does: the overlay's pencil at the top end corner of its content
    // (inplace-overlay.web.tsx) asks for it; the apps, with no pointer to follow, keep the Edit button.
    const isWeb = Platform.OS === 'web';
    const startEditRef = useRef(startEdit);
    useEffect(() => {
        startEditRef.current = startEdit;
    });
    useEffect(() => {
        if (!isWeb || !allowed || typeof document === 'undefined') return;
        const onEdit = (event: Event) => {
            if (String((event as CustomEvent).detail?.id) === String(blockId)) void startEditRef.current();
        };
        document.addEventListener(INPLACE_CONTENT_EVENT, onEdit);
        return () => document.removeEventListener(INPLACE_CONTENT_EVENT, onEdit);
    }, [isWeb, allowed, blockId]);

    const cancel = () => {
        setSource(null);
        setError('');
    };

    if (!allowed)
        return (
            <BlockWrapper {...blockWrapperProps}>
                <Html data={content} />
            </BlockWrapper>
        );

    const editing = source !== null;
    // A border, not an outline: native draws no outlines.
    const frame = editing
        ? 'rounded-md border-2 border-ring p-2'
        : modeOn && !isWeb ? 'rounded-md border border-dashed border-ring p-2' : '';

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className={`w-full ${frame}`}>
                {editing ? (
                    <View className="w-full gap-3">
                        {/* A text block's form says which language it changes (the field's description, from UNA). */}
                        <Form
                            data={source.form}
                            name={'sys_page_inplace_edit_' + blockId}
                            onFormSubmit={save}
                            exProps={{ skipUnsavedCloseGuard: true }}
                        />
                        <Row className="justify-end">
                            <NeoButton label={t('Cancel')} style="borderless" controlSize="small" role="cancel" onPress={cancel} />
                        </Row>
                    </View>
                ) : (
                    <>
                        {modeOn && !isWeb ? (
                            <Row className="justify-end pb-2">
                                <NeoButton
                                    label={t('Edit')}
                                    image="PenLine"
                                    style="bordered"
                                    controlSize="small"
                                    loading={busy}
                                    onPress={startEdit}
                                />
                            </Row>
                        ) : null}
                        <View className="w-full" data-inplace-content={modeOn && isWeb ? String(blockId) : undefined}>
                            <Html data={content} />
                        </View>
                    </>
                )}
                {error ? (
                    <Text className="pt-2 text-sm leading-5 text-destructive" role="alert">
                        {error}
                    </Text>
                ) : null}
            </View>
        </BlockWrapper>
    );
}
