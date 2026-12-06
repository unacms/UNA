import { useCallback, useEffect, useState } from 'react';
import { Linking } from 'react-native';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row, Pressable } from 'app/design/view';
import { NeoButton } from 'app/design/controls';
import Image from 'app/ui/atoms/image';
import { Icon } from 'app/ui/atoms/icon';
import { fetcher } from 'app/lib/fetcher';
import { pickUnaDisplaySrc } from 'app/lib/image-helpers';
import { MENU_HIGHLIGHT_CLASS, useMenuHighlight } from 'app/ui/atoms/menu-highlight';
import { cn } from 'app/lib/util';

type ConvoFile = {
    id: number;
    name: string;
    url: string;
    image?: unknown;
};

type ConvoFilesProps = {
    lotId: string | number;
};

const openFile = (url: string) => {
    if (url) Linking.openURL(url).catch(() => {});
};

/** Files sent in a conversation (UNA `bx_messenger/get_convo_files`): image grid, then other files. */
export default function ConvoFiles({ lotId }: ConvoFilesProps) {
    const { t } = useTranslation();
    const [files, setFiles] = useState<ConvoFile[]>([]);
    const [total, setTotal] = useState(0);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const highlightRef = useMenuHighlight();

    // No state is set before the request: the first page loads from an effect.
    const load = useCallback(async (start: number) => {
        try {
            const params = JSON.stringify({ lot: lotId, start });
            const response = await fetcher('/api.php?r=bx_messenger/get_convo_files/Services&params=' + params);
            const data = response?.data;
            if (data?.code != 0 || !Array.isArray(data?.files)) {
                setError(data?.message || t('Error'));
                return;
            }
            setFiles((prev) => (start ? [...prev, ...data.files] : data.files));
            setTotal(data.params?.total ?? 0);
        } finally {
            setLoading(false);
        }
    }, [lotId, t]);

    useEffect(() => {
        load(0);
    }, [load]);

    if (error)
        return <Text className="text-muted-foreground text-base text-center py-4">{error}</Text>;

    if (!loading && !files.length)
        return <Text className="text-muted-foreground text-base text-center py-4">{t('No files')}</Text>;

    const images = files.filter((file) => pickUnaDisplaySrc(file.image));
    const others = files.filter((file) => !pickUnaDisplaySrc(file.image));

    return (
        <View className="w-full gap-y-4 pb-4">
            {images.length > 0 ? (
                <Row className="flex-wrap -mx-1">
                    {images.map((file) => (
                        <View key={file.id} className="w-1/3 sm:w-1/4 p-1">
                            <Pressable
                                className="w-full aspect-square rounded-xl overflow-hidden bg-muted"
                                accessibilityLabel={file.name}
                                onPress={() => openFile(file.url)}
                            >
                                <Image src={pickUnaDisplaySrc(file.image)} alt={file.name} view="cover" sizes="160px" />
                            </Pressable>
                        </View>
                    ))}
                </Row>
            ) : null}
            {others.length > 0 ? (
                <View ref={highlightRef} className={cn('gap-1', MENU_HIGHLIGHT_CLASS)}>
                    {others.map((file) => (
                        <Pressable
                            key={file.id}
                            className="group rounded-xl web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] web:active:bg-neutral-950/[0.11] web:dark:active:bg-neutral-50/[0.14] web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]"
                            onPress={() => openFile(file.url)}
                        >
                            <Row className="min-h-11 items-center gap-2 ps-2 pe-3">
                                <View className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22] text-secondary-foreground web:group-hover:text-foreground web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]">
                                    <Icon icon="File" size={20} className="text-secondary-foreground web:group-hover:text-foreground" />
                                </View>
                                <Text className="flex-1 min-w-0 text-popover-foreground text-sm font-medium" numberOfLines={1}>{file.name}</Text>
                            </Row>
                        </Pressable>
                    ))}
                </View>
            ) : null}
            {files.length < total || loading ? (
                <Row className="justify-center">
                    <NeoButton style="bordered" controlSize="regular" loading={loading} label={t('Load more')} onPress={() => {
                        setLoading(true);
                        load(files.length);
                    }} />
                </Row>
            ) : null}
        </View>
    );
}
