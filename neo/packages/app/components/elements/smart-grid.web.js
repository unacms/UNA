import "react-grid-layout/css/styles.css";
import "react-resizable/css/styles.css";
import { View, Pressable, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { useState, useMemo, memo } from 'react';
import { NeoButton, Modal } from "app/design/controls";
import { fetcher } from 'app/lib/fetcher';
import Form from 'app/components/elements/form';
import { appSetting } from 'app/lib/util'
import { WidthProvider, Responsive } from "react-grid-layout";
import { components } from 'app/components/registry';
import { BlockWrapper } from 'app/components/block-wrapper'
import { useTranslation } from 'react-i18next'
import { bentoImageSrc, bentoImageView, lastFileId, toSavedBento } from 'app/lib/bento-image'
import { normalizeLink } from 'app/lib/bento-link'
import { BENTO_TEXT_COLORS, BENTO_TEXT_SIZES, bentoTextLook } from 'app/lib/bento-text'
import { BentoImageTile, BentoLinkTile, BentoTextTile } from './bento-tile'
import BentoImageAdjust from './bento-image-adjust'

const ResponsiveReactGridLayout = WidthProvider(Responsive);

const ResponsiveReactGridLayoutM = memo(({ data, bAllowEdit, rowHeight, breakpoint, onBreakpointChange, onResize, onDrag, getCell }) => (
    <View className={bAllowEdit ? 'grid-editable' : 'grid-readonly'}><ResponsiveReactGridLayout
        className="layout w-full"
        layouts={data}
        isResizable={bAllowEdit}
        isDraggable={bAllowEdit}

        breakpoints={{ lg: 700, sm: 0 }}
        cols={{ lg: 4, sm: 1 }}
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

export default function ({ is_allowed_edit, block_id, content_id, content_module, data: inited_data, blockWrapperProps }) {
    const Map = components['element']['map'];
    const { t } = useTranslation()
    const bAllowEdit = is_allowed_edit;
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
        setAddType(tile);
    }
    const [breakpoint, setBreakpoint] = useState('lg')
    // The picture being moved in its tile: {tile, aspect}.
    const [adjusting, setAdjusting] = useState(null);
    const [saveFailed, setSaveFailed] = useState(false);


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

    const onAdd = (type) => {
        openForm({ i: 0, x: 0, y: 0, w: 2, h: 1, type: type })
    }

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
    switch (addType.type) {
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
        case 'image':
            control = {
                name: 'content',
                type: 'files',
                required: true,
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
    const lookControls = addType?.type === 'text' ? [
        { name: 'size', type: 'select', mode: 'buttons', caption: t('Text size'), value: textLook.size, values: toOptions(BENTO_TEXT_SIZES) },
        { name: 'color', type: 'select', mode: 'buttons', caption: t('Tile color'), value: textLook.color, values: toOptions(BENTO_TEXT_COLORS) },
    ] : [];

    let form = {
        data:
        {
            inputs: [
                control,
                ...lookControls,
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

    const onFormSubmit = async (formData, d) => {
        let updatedData = {};
        let content_data = '';
        let content = d.content;
        if (addType.type === 'map') {
            content = d;
        }
        if (addType.type === 'image') {
            content = lastFileId(d.content);
            // Saved without a new picture: the tile stays as it was.
            if (!content) {
                setAddType(false);
                return;
            }
            content_data = { id: content };
        }
        if (addType.type === 'text') {
            content_data = bentoTextLook(d);
        }
        if (addType.type === 'link') {
            content = normalizeLink(d.content);
            const a = await fetcher('/api.php?r=' + appSetting("urls", "embeds_new") + encodeURIComponent(content));
            content_data = a.data;
        }
        if (addType.i > 0) {
            const layout = [addType];

            Object.keys(data).forEach(iter => {
                updatedData[iter] = data[iter].map(item => {
                    const layoutItem = layout.find(l => l.i === item.i);
                    if (layoutItem) {
                        return { ...item, content: content, content_data: content_data };
                    }
                    return item;
                });
            });
        }
        else {

            Object.keys(data).forEach(iter => {
                const maxI = data[iter].length > 0 ? data[iter].reduce((max, item) => (parseInt(item.i) > max ? parseInt(item.i) : max), data[iter][0].i) : 0;
                updatedData[iter] = [...data[iter], addSettings({ i: (maxI + 1).toString(), x: Infinity, y: Infinity, w: 1, h: 1, type: addType.type, content: content, content_data: content_data })];
            })
        }
        setAddType(false);
        const saved = await updateData(updatedData);

        // UNA gives a picture's address only once the saved grid holds it.
        if (saved && addType.type === 'image') {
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
                blockContent = <BentoImageTile tile={block} />;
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
                    <Pressable
                        className="u-neo-btn-link hit-area-8"
                        role="button"
                        tabIndex={0}
                        aria-label={t('Remove')}
                        onMouseDown={(event) => onRemove(event, block.i)}
                        onTouchStart={(event) => onRemove(event, block.i)}
                        onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') onRemove(event, block.i) }}
                    >
                        <NeoButton style="glass" controlSize="mini" borderShape="circle" image="X" interactive />
                    </Pressable>
                    <Pressable
                        className="u-neo-btn-link hit-area-8"
                        role="button"
                        tabIndex={0}
                        aria-label={t('Edit')}
                        onMouseDown={(event) => onChange(event, block.i)}
                        onTouchStart={(event) => onChange(event, block.i)}
                        onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') onChange(event, block.i) }}
                    >
                        <NeoButton style="glass" controlSize="mini" borderShape="circle" image="Pencil" interactive />
                    </Pressable>
                    {block.type === 'image' && !!bentoImageSrc(block) && <Pressable
                        className="u-neo-btn-link hit-area-8"
                        role="button"
                        tabIndex={0}
                        aria-label={t('Adjust photo')}
                        onMouseDown={(event) => onAdjust(event, block.i)}
                        onTouchStart={(event) => onAdjust(event, block.i)}
                        onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') onAdjust(event, block.i) }}
                    >
                        <NeoButton style="glass" controlSize="mini" borderShape="circle" image="Move" interactive />
                    </Pressable>}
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
                    title={(addType.i > 0 ? "Edit " : "Add new ") + addType.type}
                >
                    <View className="p-4 sm:p-0">
                        <Form {...form} key={formKey} name={'bento_tile_' + formKey} resetOnSubmit={true} onFormSubmit={onFormSubmit} />
                    </View>
                </Modal>}
                {bAllowEdit && <Row className="gap-x-4 items-center justify-center pt-1.5">
                    <NeoButton style="borderless" borderShape="circle" image="NotepadText" accessibilityLabel={t('Add text')} onPress={() => { onAdd('text') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Link" accessibilityLabel={t('Add link')} onPress={() => { onAdd('link') }} />
                    <NeoButton style="borderless" borderShape="circle" image="Image" accessibilityLabel={t('Add image')} onPress={() => { onAdd('image') }} />
                </Row>}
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