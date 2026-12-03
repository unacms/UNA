import { View, Row, Pressable } from 'app/design/view';
import { useCallback, useState } from 'react';
import * as DocumentPicker from 'expo-document-picker';
import Image from 'app/ui/atoms/image';
import { Modal, NeoButton } from 'app/design/controls'
import { Text } from 'app/design/typography'
import { fetcher } from 'app/lib/fetcher'
import { genRnd, uploadImage, isExtAllowed, attachmentKindByName } from 'app/lib/util'
import Video from 'app/ui/atoms/video';
import VideoThumb from 'app/ui/atoms/video-thumb';
import FileCard from 'app/ui/molecules/content/file-card';
import { FeedbackHaptics } from 'app/lib/util';
import { BlockWrapper } from 'app/components/block-wrapper'
import { useTranslation } from 'react-i18next'

const AttachmentContainer = ({ children }) => (
    <View className="p-1 w-1/4">
        <View className="aspect-video rounded-lg shadow-btn-outline dark:shadow-btn-outline-deep items-center justify-center">
            <View className="h-full w-full overflow-hidden rounded-lg">
                {children}
            </View>
        </View>
    </View>
);

// API `ext` can be a mime subtype (e.g. "x-zip-compressed"), so FileCard prefers the name's extension.
const FileItem = ({ data }) => (
    <View className="p-1 w-full">
        <FileCard href={data.url} name={data.file_name} size={data.size} ext={data.ext} />
    </View>
);

const ImageItem = ({ data, handleShowImage }) => (
    <AttachmentContainer>
        <Pressable className="w-full h-full" onPress={() => handleShowImage({ ...data, type: 'image' })}>
            <Image sizes="160px" src={data.src} alt='' view="cover" />
        </Pressable>
    </AttachmentContainer>
);

const VideoItem = ({ data, handleShowImage }) => (
    <AttachmentContainer>
        <Pressable className="w-full h-full" onPress={() => handleShowImage({ ...data, type: 'video' })}>
            {/* Poster only: decoding a frame from the video itself downloaded part of every file. */}
            <VideoThumb src={data.src} poster={data.src_poster || data.poster} sizes="(max-width:768px) 25vw, 224px" />
        </Pressable>
    </AttachmentContainer>
);

/** 'image' | 'video' | 'file' from the picked file's MIME type, else its name. */
const assetKind = (asset) => {
    const mime = String(asset?.mimeType || '');
    if (mime.startsWith('image/')) return 'image';
    if (mime.startsWith('video/')) return 'video';
    return attachmentKindByName(asset?.name);
};

/** Upload one file into a field's uploader; resolves the ghost id or the error UNA gave. */
const uploadToField = (asset, field) => {
    const url = '/api.php?r=system/get_data_api/TemplUploaderServices/&params[]='
        + '&uo=' + field.uploader + '&so=' + field.storage + '&uid=' + genRnd(8) + '&m=1&c=0&p=0&a=upload';
    return new Promise((resolve) => {
        uploadImage(
            asset.uri,
            url,
            ({ result }) => {
                // UNA answers `{ success: 1, id }` (with `ghost` where the uploader adds it).
                const data = result?.data || {};
                const id = data.ghost?.id || (data.success ? data.id : null);
                resolve(id ? { id, error: null } : { id: null, error: result?.error || null });
            },
            { fileName: asset.name, mimeType: asset.mimeType },
        ).catch(() => resolve({ id: null, error: null }));
    });
};

/**
 * UNA's `attachments_edit` (tasks, for who may edit the entry): the edit form's file fields
 * with their uploaders. One button; each picked file goes to the field of its kind (a picture
 * to pictures, a video to videos), otherwise to the files field, and is attached right away.
 */
function useAttachFiles(edit, onAttached) {
    const { t } = useTranslation();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const fields = Array.isArray(edit?.fields) ? edit.fields : [];

    // The React Compiler memoizes it.
    const attach = async () => {
        if (busy || !edit?.request_url || !fields.length) return;
        let picked;
        try {
            picked = await DocumentPicker.getDocumentAsync({ type: '*/*', multiple: true });
        } catch {
            return;
        }
        if (picked.canceled || !picked.assets?.length) return;

        const fieldFor = (asset) => {
            const kind = assetKind(asset);
            const field = fields.find((f) => f.kind === kind) || fields.find((f) => f.kind === 'file');
            return field && isExtAllowed(asset.name, field.ext_allow, field.ext_deny) ? field : null;
        };

        setBusy(true);
        setError(null);
        let lastError = null;
        try {
            for (const asset of picked.assets) {
                const field = fieldFor(asset);
                if (!field) {
                    lastError = t('Some files are not supported.');
                    continue;
                }
                const { id, error: uploadError } = await uploadToField(asset, field);
                if (!id) {
                    lastError = uploadError || t('Upload failed');
                    continue;
                }
                const res = await fetcher('/api.php?r=' + edit.request_url + encodeURIComponent(field.field) + '&params[]=' + id);
                if (Array.isArray(res?.data)) onAttached(res.data);
                else lastError = res?.data?.msg || t('Upload failed');
            }
        } finally {
            setBusy(false);
            setError(lastError);
        }
    };

    return { canAttach: !!edit?.request_url && fields.length > 0, attach, busy, error };
}

export default function ElementEntityAttachments({ data: dataProp, blockWrapperProps, attachments_edit }) {
    const { t } = useTranslation();
    const [showImage, setShowImage] = useState(false);
    // Attaching on the page answers with the new list; a new page brings its own.
    const [attached, setAttached] = useState(null);
    const data = (attached && attached.from === dataProp ? attached.list : dataProp) || [];
    const onAttached = useCallback((list) => setAttached({ from: dataProp, list }), [dataProp]);
    const { canAttach, attach, busy, error } = useAttachFiles(attachments_edit, onAttached);

    const handleShowImage = (img) => {
        FeedbackHaptics('Medium');
        setShowImage(img);
    } 
    
    // Media go to the thumbnail grid, everything else to a file list below it.
    const aMedia = [];
    const aFiles = [];
    data.forEach((item, index) => {
        switch(item.type) {
            case 'image':
                aMedia.push(<ImageItem data={item.data} key={`link-${index}`} handleShowImage={handleShowImage} />);
                break;
            case 'video':
                aMedia.push(<VideoItem data={item.data} key={`link-${index}`} handleShowImage={handleShowImage} />);
                break;
            default:
                aFiles.push(<FileItem data={item} key={`link-${index}`} />);
        }
    });

    if (aMedia.length === 0 && aFiles.length === 0 && !canAttach) {
        return null;
    }
    
    return (
        <BlockWrapper {...blockWrapperProps}>
            <Modal id={'file-preview'} title={t('Media')} onVisible={!!showImage} onClose={() => {setShowImage(null)}}>
                {showImage && (
                    // Real proportions from API width/height; contain so nothing is cropped even when capped by max-h.
                    <View className="w-full max-h-[75vh]" style={{ aspectRatio: showImage.width && showImage.height ? showImage.width / showImage.height : 16 / 9 }}>
                        {showImage.type == 'image' && <Image src={showImage.src} alt='' view="cover" contentFit="contain" />}
                        {showImage.type == 'video' && <Video fill controls autoplay src={showImage.src} poster={showImage.src_poster || showImage.poster} />}
                    </View>
                )}
            </Modal>
            {aMedia.length > 0 && (
                // Stretched with -mx-1 so the tiles' p-1 gutter doesn't inset the outer edges from the post text.
                <Row className="relative flex-wrap -mx-1 max-w-4xl">
                    {aMedia}
                </Row>
            )}
            {aFiles.length > 0 && (
                <Row className={`flex-wrap -mx-1 max-w-4xl${aMedia.length > 0 ? ' mt-2' : ''}`}>
                    {aFiles}
                </Row>
            )}
            {canAttach && (
                <View className={`items-start${aMedia.length > 0 || aFiles.length > 0 ? ' mt-2' : ''}`}>
                    <NeoButton
                        style="bordered"
                        controlSize="small"
                        image="Paperclip"
                        label={t('Attach file')}
                        loading={busy}
                        disabled={busy}
                        onPress={attach}
                    />
                    {!!error && <Text className="mt-1 text-sm text-destructive">{error}</Text>}
                </View>
            )}
        </BlockWrapper>
    );
   
    
}
