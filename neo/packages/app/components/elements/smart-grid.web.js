import "react-grid-layout/css/styles.css";
import "react-resizable/css/styles.css";
import { View, Pressable, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { useState, useMemo, memo, useSyncExternalStore } from 'react';
import { NeoButton, Modal } from "app/design/controls";
import { fetcher } from 'app/lib/fetcher';
import Form from 'app/components/elements/form';
import { appSetting, getYouTubeVideoId } from 'app/lib/util'
import { WidthProvider, Responsive } from "react-grid-layout";
import { components } from 'app/components/registry';
import { BlockWrapper } from 'app/components/block-wrapper'
import { useTranslation } from 'react-i18next'
import { bentoImageSrc, bentoImageView, lastFileId, nextPlace, toSavedBento } from 'app/lib/bento-image'
import { normalizeLink } from 'app/lib/bento-link'
import { BENTO_TEXT_COLORS, BENTO_TEXT_SIZES, bentoTextLook } from 'app/lib/bento-text'
import { BENTO_MOODS, BENTO_TOPICS, bentoCaption, bentoMood, bentoTopic, topicTileContent } from 'app/lib/bento-topics'
import BentoTopicPicker from './bento-topic-picker'
import { BentoImageTile, BentoLinkTile, BentoTextTile } from './bento-tile'
import BentoImageAdjust from './bento-image-adjust'

const ResponsiveReactGridLayout = WidthProvider(Responsive);

const GRID_COLS = { lg: 4, sm: 1 };

// The grid takes a touch that starts a drag away from the page, so on a screen that takes a finger a tile is dragged
// by its handle only: a finger anywhere else on it scrolls the page.
const DRAG_HANDLE = 'bento-tile-drag';
const TILE_ACTION = 'bento-tile-action';
const TOUCH_SCREEN = '(any-pointer: coarse)';

function subscribeTouchScreen(onChange) {
    const query = window.matchMedia(TOUCH_SCREEN);
    query.addEventListener('change', onChange);
    return () => query.removeEventListener('change', onChange);
}

const useTouchScreen = () => useSyncExternalStore(subscribeTouchScreen, () => window.matchMedia(TOUCH_SCREEN).matches, () => false);

// Acts on a full press: a touch that scrolls the page may start on the button.
function TileAction({ label, image, onAction }) {
    return (
        <Pressable
            className={`u-neo-btn-link hit-area-8 ${TILE_ACTION}`}
            role="button"
            tabIndex={0}
            aria-label={label}
            onPress={onAction}
            onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') onAction(event) }}
        >
            <NeoButton style="glass" controlSize="mini" borderShape="circle" image={image} interactive />
        </Pressable>
    );
}

const ResponsiveReactGridLayoutM = memo(({ data, bAllowEdit, dragByHandle, rowHeight, breakpoint, onBreakpointChange, onResize, onDrag, getCell }) => (
    <View className={bAllowEdit ? 'grid-editable' : 'grid-readonly'}><ResponsiveReactGridLayout
        className="layout w-full"
        layouts={data}
        isResizable={bAllowEdit}
        isDraggable={bAllowEdit}
        draggableHandle={dragByHandle ? `.${DRAG_HANDLE}` : ''}
        draggableCancel={`.${TILE_ACTION}`}

        breakpoints={{ lg: 700, sm: 0 }}
        cols={GRID_COLS}
        rowHeight={rowHeight}
        onBreakpointChange={onBreakpointChange}
        onResizeStop={onResize}
        onDragStop={onDrag}

    >
        {data[breakpoint].map((block) => {
            return getCell(block, bAllowEdit);
        })}
    </ResponsiveReactGridLayout></View>
));

function tileKind(tile) {
    if (!tile) return '';
    if (bentoTopic(tile)) return 'topic';
    if (bentoMood(tile)) return 'mood';
    if (tile.type === 'link' && getYouTubeVideoId(String(tile.content ?? ''))) return 'video';
    return tile.type;
}

function getFormTitle(t, kind, tile) {
    if (kind === 'topic') return t(BENTO_TOPICS[tile.topic].title);
    if (tile.i > 0) return t('Edit');
    switch (kind) {
        case 'text': return t('Add text');
        case 'link': return t('Add link');
        case 'image': return t('Add image');
        case 'video': return t('Add video');
        case 'mood': return t('Add mood');
        default: return t('Edit');
    }
}

export default function ({ is_allowed_edit, block_id, content_id, content_module, data: inited_data, blockWrapperProps }) {
    const Map = components['element']['map'];
    const { t } = useTranslation()
    const bAllowEdit = is_allowed_edit;
    const dragByHandle = useTouchScreen();
    const blockId = block_id;
    const contentId = content_id;
    const contentModule = content_module;

    const settings = { minW: 1, maxW: 2, minH: 1, maxH: 2, resizeHandles: ["s", "w", "e", "n", "sw", "nw", "se", "ne"] };
    const rowHeight = 260;
    const addSettings = (item) => {
        return {
            ...item,
            minW: settings.minW,
            maxW: settings.maxW,
            minH: settings.minH,
            maxH: settings.maxH,
            resizeHandles: settings.resizeHandles,
        }
    }
    const [data, setData] = useState(() => {
        const content = inited_data.content;
        return {
            lg: (content?.lg ?? []).map(addSettings),
            sm: (content?.sm ?? []).map(addSettings),
        };
    })

    const [addType, setAddType] = useState(false);
    // A form of its own for every tile: the files field keeps its uploads by the form's name.
    const [formKey, setFormKey] = useState(0);
    const openForm = (tile) => {
        setFormKey((key) => key + 1);
        setFormError('');
        setAddType(tile);
    }
    const [breakpoint, setBreakpoint] = useState('lg')
    // The picture being moved in its tile: {tile, aspect}.
    const [adjusting, setAdjusting] = useState(null);
    const [saveFailed, setSaveFailed] = useState(false);
    const [formError, setFormError] = useState('');
    const [topicPicker, setTopicPicker] = useState(false);


    const onDrag = (layout) => {
        const updatedData1 = data[breakpoint].map(item => {
            const layoutItem = layout.find(l => l.i === item.i);
            if (layoutItem) {
                return { ...item, x: layoutItem.x, y: layoutItem.y, w: layoutItem.w, h: layoutItem.h };
            }
            return item;
        });
        const updatedData = { ...data, [breakpoint]: updatedData1 };
        void updateData(updatedData);

    }

    const onResize = (layout) => {
        const updatedData1 = data[breakpoint].map(item => {
            const layoutItem = layout.find(l => l.i === item.i);
            if (layoutItem) {
                return { ...item, x: layoutItem.x, y: layoutItem.y, w: layoutItem.w, h: layoutItem.h };
            }
            return item;
        });
        const updatedData = { ...data, [breakpoint]: updatedData1 };
        void updateData(updatedData);
    }


    const onRemove = (e, key) => {
        e.preventDefault();
        e.stopPropagation();
        let updatedData = {};
        Object.keys(data).forEach(iter => {
            updatedData[iter] = data[iter].filter(item => item.i.toString() !== key.toString());
        });
        void updateData(updatedData);

    }
    const onChange = (e, key) => {
        e.preventDefault();
        e.stopPropagation();
        let a = data[breakpoint].find(item => item.i.toString() === key.toString());
        openForm(a)
    }

    const onAdd = (type, extra = {}) => {
        openForm({ i: 0, x: 0, y: 0, w: 2, h: 1, type: type, ...extra })
    }

    const onPickTopic = (topic) => {
        setTopicPicker(false);
        onAdd('text', { topic });
    }

    // The form a tile is edited with: a topic, a mood and a video are kept as picture, link or text tiles.
    const formKind = tileKind(addType);

    const saveData = (data) => fetcher(['/api.php?r=' + appSetting('urls', 'page_block_data_save') + blockId + '&params[]=' + contentId + '&params[]=' + contentModule, null, JSON.stringify(toSavedBento(data))])
        // UNA answers `false` when the viewer may not change the grid.
        .then((answer) => answer?.data !== false)
        .catch((error) => {
            console.warn('[bento] the grid was not saved', error);
            return false;
        });

    const updateData = async (data) => {
        setData(data);
        const saved = await saveData(data);
        setSaveFailed(!saved);
        return saved;
    }

    const onAdjust = (e, key) => {
        e.preventDefault();
        e.stopPropagation();
        const tile = data[breakpoint].find(item => item.i.toString() === key.toString());
        const box = e.currentTarget.closest('.react-grid-item')?.getBoundingClientRect();
        setAdjusting({ tile, aspect: box?.height ? box.width / box.height : 1 });
    }

    const onAdjusted = (view) => {
        const { i } = adjusting.tile;
        const withView = (item) => item.i === i ? { ...item, content_data: { ...item.content_data, ...view } } : item;
        setAdjusting(null);
        void updateData({ lg: data.lg.map(withView), sm: data.sm.map(withView) });
    }


    let control
    switch (formKind) {
        case 'video':
            control = {
                name: 'content',
                type: 'text',
                required: true,
                value: addType.content,
                caption: t('YouTube link'),
                placeholder: 'https://www.youtube.com/watch?v=',
            };
            break;
        case 'mood':
            control = {
                name: 'mood',
                type: 'select',
                mode: 'buttons',
                caption: t('My mood is'),
                value: bentoMood(addType) || BENTO_MOODS[0],
                values: BENTO_MOODS.map((mood) => ({ key: mood, value: mood })),
            };
            break;
        case 'text':
            control = {
                name: 'content',
                type: 'textarea',
                required: true,
                value: addType.content,
                caption: '',
                placeholder: 'Content',
            };
            break;
        case 'link':
            control = {
                name: 'content',
                type: 'text',
                required: true,
                value: addType.content,
                caption: '',
                placeholder: 'Content',
            };
            break;
        case 'topic':
        case 'image':
            control = {
                name: 'content',
                type: 'files',
                required: formKind === 'image',
                value: bentoImageSrc(addType),
                storage_object: 'sys_images_editor',
                images_transcoder: 'sys_images_editor',
                multiple: false,
                // One picture, uploaded beside the others: a plain single field makes UNA delete the pictures
                // of the other tiles that it still counts as pending uploads.
                image_type: 'image',
                uploaders: [
                    "sys_html5"
                ],
                useUrl: true,
                useSingle: true,
                ext_allow: "jpg,jpeg,jpe,gif,png,webp",
                ext_deny: "",
                caption: '',
                placeholder: 'Content',
            };
            break;
        // No button adds a map any more; a map saved before can still be edited.
        case 'map':
            control = {
                name: 'content',
                type: 'location',
                required: true,
                value: '',
                caption: '',
                placeholder: 'Content',
            };
            break;
    }

    const textLabels = {
        regular: t('Regular'),
        large: t('Large'),
        xlarge: t('Extra large'),
        plain: t('Plain'),
        accent: t('Accent'),
        bright: t('Bright'),
        contrast: t('Contrast'),
    };
    const textLook = bentoTextLook(addType?.content_data);
    const toOptions = (values) => values.map((value) => ({ key: value, value: textLabels[value] }));
    const lookControls = formKind === 'text' ? [
        { name: 'size', type: 'select', mode: 'buttons', caption: t('Text size'), value: textLook.size, values: toOptions(BENTO_TEXT_SIZES) },
        { name: 'color', type: 'select', mode: 'buttons', caption: t('Tile color'), value: textLook.color, values: toOptions(BENTO_TEXT_COLORS) },
    ] : [];

    const topicControls = formKind === 'topic' ? [
        { name: 'caption', type: 'text', caption: t('Caption'), value: bentoCaption(addType) },
        { name: 'url', type: 'text', caption: t('Link'), value: addType.url ?? '', placeholder: 'https://' },
    ] : [];
    const moodControls = formKind === 'mood' ? [
        { name: 'content', type: 'text', caption: t('A few words'), value: addType.content ?? '' },
    ] : [];

    let form = {
        data:
        {
            inputs: [
                control,
                ...lookControls,
                ...topicControls,
                ...moodControls,
                {
                    name: 'submit',
                    type: 'submit',
                    label: 'Content',
                    required: true,
                    value: 'Save',
                },
            ],
        }
    }

    const onBreakpointChange = (breakpoint, cols) => {
        setBreakpoint(breakpoint);
    }

    const getLinkData = async (url) => {
        const a = await fetcher('/api.php?r=' + appSetting("urls", "embeds_new") + encodeURIComponent(url));
        return a?.data;
    }

    const onFormSubmit = async (formData, d) => {
        let updatedData = {};
        let content_data = '';
        let content = d.content;
        // Keys of the tile besides its content, and its type where the form decides it.
        let extra = {};
        if (formKind === 'topic') {
            const url = normalizeLink(d.url);
            const pictureId = lastFileId(d.content);
            const tile = topicTileContent({
                topic: addType.topic,
                caption: (d.caption ?? '').trim(),
                url,
                pictureId,
                // A tile with a picture shows no link card.
                linkData: url && !pictureId && !bentoImageSrc(addType) ? await getLinkData(url) : null,
                previous: addType,
            });
            if (!tile) {
                setFormError(t('Add a picture, a caption or a link.'));
                return;
            }
            ({ content, content_data, ...extra } = tile);
        }
        if (formKind === 'mood') {
            content = (d.content ?? '').trim();
            extra = { mood: d.mood || BENTO_MOODS[0] };
        }
        if (formKind === 'video') {
            content = normalizeLink(d.content);
            if (!getYouTubeVideoId(content)) {
                setFormError(t('Enter a link to a YouTube video.'));
                return;
            }
            extra = { type: 'link' };
            content_data = { url: content };
        }
        if (formKind === 'map') {
            content = d;
        }
        if (formKind === 'image') {
            content = lastFileId(d.content);
            // Saved without a new picture: the tile stays as it was.
            if (!content) {
                setAddType(false);
                return;
            }
            content_data = { id: content };
        }
        if (formKind === 'text') {
            content_data = bentoTextLook(d);
        }
        if (formKind === 'link') {
            content = normalizeLink(d.content);
            content_data = await getLinkData(content);
        }
        if (addType.i > 0) {
            const layout = [addType];

            Object.keys(data).forEach(iter => {
                updatedData[iter] = data[iter].map(item => {
                    const layoutItem = layout.find(l => l.i === item.i);
                    if (layoutItem) {
                        return { ...item, ...extra, content: content, content_data: content_data };
                    }
                    return item;
                });
            });
        }
        else {

            Object.keys(data).forEach(iter => {
                // A video is wide: a player of one column is too small.
                const w = formKind === 'video' ? Math.min(2, GRID_COLS[iter]) : 1;
                const maxI = data[iter].reduce((max, item) => Math.max(max, parseInt(item.i) || 0), 0);
                updatedData[iter] = [...data[iter], addSettings({ i: (maxI + 1).toString(), ...nextPlace(data[iter], GRID_COLS[iter], w), w, h: 1, type: addType.type, ...extra, content: content, content_data: content_data })];
            })
        }
        setAddType(false);
        const saved = await updateData(updatedData);

        // UNA gives a picture's address only once the saved grid holds it.
        const newPicture = formKind === 'image' || (formKind === 'topic' && lastFileId(d.content) > 0);
        if (saved && newPicture) {
            const a = await fetcher('/api.php?r=' + appSetting('urls', 'page_block_image_data') + content);
            if (a?.data?.src) {
                const withImage = (item) => item.type === 'image' && item.content === content ? { ...item, content_data: { ...a.data, id: content } } : item;
                setData((prev) => ({ lg: prev.lg.map(withImage), sm: prev.sm.map(withImage) }));
            }
        }
    }

    const memoizedCells = useMemo(() => {
        if (data && data[breakpoint]) {
            return data[breakpoint].map(getCell);
        }
        return [];
    }, [data, breakpoint, getCell]);

    function getCell(block, bAllowEdit) {
        let blockContent;
        switch (block.type) {
            case "image":
                blockContent = <BentoImageTile tile={block} pressable={!bAllowEdit} />;
                break;
            case "text":
                blockContent = <BentoTextTile tile={block} />;
                break;
            case "link":
                blockContent = <BentoLinkTile tile={block} pressable={!bAllowEdit} />;
                break;
            case "map":
                blockContent = <Map height={rowHeight * block.h} data={{ caption: block.content.content_state + ', ' + block.content.content_city + ', ' + block.content.content_street, location: { lat: block.content.content_lat, lng: block.content.content_lng } }} />
                break;
            default:
                blockContent = null;
        }

        return (
            <View key={block.i} className=" shadow groupweb:duration-200 overflow-hidden sm:rounded-2xl bg-card">
                {blockContent}
                {bAllowEdit && <View className="absolute left-1/4 w-1/2 flex-row justify-center gap-x-4  items-center bottom-5 z-50">
                    {dragByHandle && <View aria-hidden={true} className={`${DRAG_HANDLE} hit-area-8 touch-none`}>
                        <NeoButton style="glass" controlSize="mini" borderShape="circle" image="GripVertical" interactive tabIndex={-1} />
                    </View>}
                    <TileAction label={t('Remove')} image="X" onAction={(event) => onRemove(event, block.i)} />
                    <TileAction label={t('Edit')} image="Pencil" onAction={(event) => onChange(event, block.i)} />
                    {block.type === 'image' && !!bentoImageSrc(block) && <TileAction label={t('Adjust photo')} image="Move" onAction={(event) => onAdjust(event, block.i)} />}
                </View>}

            </View>
        );
    }


    if (!bAllowEdit && Object.values(data).flat().length == 0) {
        return null
    }
    const input = form?.data?.inputs?.find(item => item?.type === "files");

    if (input) {
        input.placeholder = t("Add image");
        //input.previewPlaceHolder = true;
    }
    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className="w-full overflow-hidden">
                {addType && <Modal

                    onVisible={addType}
                    onClose={() => {
                        setAddType(false)
                    }}
                    transparent={true}
                    headerBorder={true}
                    title={getFormTitle(t, formKind, addType)}
                >
                    <View className="p-4 sm:p-0">
                        <Form {...form} key={formKey} name={'bento_tile_' + formKey} resetOnSubmit={true} onFormSubmit={onFormSubmit} />
                        {!!formError && <Text role="alert" className="pt-2 text-sm text-destructive">{formError}</Text>}
                    </View>
                </Modal>}
                {bAllowEdit && <Row className="gap-x-4 items-center justify-center pt-1.5">
                    <NeoButton style="borderless" borderShape="circle" image="NotepadText" accessibilityLabel={t('Add text')} onPress={() => { onAdd('text') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Link" accessibilityLabel={t('Add link')} onPress={() => { onAdd('link') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Image" accessibilityLabel={t('Add image')} onPress={() => { onAdd('image') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Video" accessibilityLabel={t('Add video')} onPress={() => { onAdd('video') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Smile" accessibilityLabel={t('Add mood')} onPress={() => { onAdd('text', { mood: BENTO_MOODS[0] }) }} />
                    <NeoButton style="borderless" borderShape="circle" image="Shapes" accessibilityLabel={t('Add topic')} onPress={() => { setTopicPicker(true) }} />
                </Row>}
                {topicPicker && <BentoTopicPicker onClose={() => setTopicPicker(false)} onPick={onPickTopic} />}
                {adjusting && <BentoImageAdjust
                    src={bentoImageSrc(adjusting.tile)}
                    view={bentoImageView(adjusting.tile)}
                    aspect={adjusting.aspect}
                    onClose={() => setAdjusting(null)}
                    onSave={onAdjusted}
                />}
                {saveFailed && <Text role="alert" className="py-2 text-center text-sm text-destructive">{t('Could not save the changes. Try again.')}</Text>}
                <View className="-ml-2 -mr-2">
                    <ResponsiveReactGridLayoutM
                        rowHeight={rowHeight}
                        data={data}
                        bAllowEdit={bAllowEdit}
                        dragByHandle={dragByHandle}
                        breakpoint={breakpoint}
                        onBreakpointChange={onBreakpointChange}
                        onResize={onResize}
                        onDrag={onDrag}
                        getCell={getCell}
                        resizeHandles={["s", "w", "e", "n", "sw", "nw", "se", "ne"]}
                    />
                </View>
            </View>
        </BlockWrapper>

    );
}