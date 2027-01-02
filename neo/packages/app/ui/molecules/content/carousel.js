import React, { useState, useEffect, useCallback, useMemo, memo } from 'react';
import { View, Pressable, Row } from 'app/design/view'
import Image from 'app/ui/atoms/image';
import DropdownMenu from 'app/ui/atoms/dropdown-menu';
import { toNormalizedSrc } from 'app/lib/image-helpers';
import { viewerLink } from 'app/lib/image/viewer-link';
import { Modal, NeoButton } from "app/design/controls";
import { Text } from 'app/design/typography';
import { Image as ImageOr, Platform } from 'react-native';
import { appSetting, LAYOUT_BREAKPOINTS, openExternalLink } from 'app/lib/util'
import Video from 'app/ui/atoms/video';
import VideoThumb from 'app/ui/atoms/video-thumb';
import { lazyComponent } from 'app/lib/lazy-component';
import { useWindowSize } from 'app/context/measure';
import { useTranslation } from 'react-i18next';

// Pinch/zoom is only needed inside the lightbox — load it when one opens.
const ReactNativeZoomableView = lazyComponent(
    () => import('@openspacelabs/react-native-zoomable-view').then((m) => ({ default: m.ReactNativeZoomableView })),
    { name: 'ZoomableView' }
);

/**
 * `sizes` for a gallery tile: the full gallery width, or half of it for the two-up rows.
 * The gallery is never wider than `maxWidth`, so phones get 100vw/50vw and wider screens a fixed cap.
 */
function tileSizes(maxWidth, half) {
    return half
        ? `(max-width:${maxWidth}px) 50vw, ${Math.round(maxWidth / 2)}px`
        : `(max-width:${maxWidth}px) 100vw, ${maxWidth}px`;
}

const Image2 = memo((item) => {
    const { t } = useTranslation();
    const handlePress = useCallback(() => item.handleShowImage(item), [item]);
    const sizes = tileSizes(item.maxWidth || LAYOUT_BREAKPOINTS.lg, item.len > 1);
    const media = item.data[item.index];
    // Only preload the lead photo. Its visible neighbor can load at normal priority.
    const loading = item.eagerFirstRow ? 'eager' : undefined;
    const priority = item.eagerFirstRow && item.index === 0 ? 'high' : undefined;
    const action = item.type === 'video' ? t('Play video') : media?.alt || t('item_bx_photos');
    const position = item.data.length > 1 ? ` ${item.index + 1}/${item.data.length}` : '';
    const more = item.row === 1 && item.index2 === 1 && item.data.length > 3 ? `+${item.data.length - 3}` : '';

    return (
        <View className={(item.len > 1 ? 'w-1/2' : 'w-full') + ' h-full bg-muted  '}>
            <Pressable
                style={{ flex: 1, justifyContent: 'center' }}
                onPress={handlePress}
                accessibilityLabel={more ? `${more} ${action}${position}` : `${action}${position}`}
            >
                {/* Video tiles show the poster only; playback starts in the lightbox (or a hover preview on web). */}
                {item.type == 'image' ? ((item.width && item.height) ?
                    <Image loading={loading} priority={priority} sizes={sizes} src={item.src} alt='' height={item.height} width={item.width} className=" u-cover   gap-x-1 " /> :
                    <Image loading={loading} priority={priority} sizes={sizes} src={item.src} alt='' view="cover" className=" u-cover   gap-x-1 " />
                ) : <VideoThumb src={item.src} poster={item.poster} sizes={sizes} />}

                {!!more && <View className='absolute z-50 w-full h-full text-center items-center justify-center'><Text className='text-5xl lg:text-7xl text-white'>{more}</Text></View>}
            </Pressable>
        </View>
    )
});


const Gallery = React.memo(({ data, handleShowImage, windowWidthOr, containerWidth, maxWidth, eagerFirstRow }) => {
    const data2 = useMemo(() => data.slice(0, 3), [data]);
    const len = data2.length;
    const dataR1 = useMemo(() => (len === 3 ? data2.slice(0, 1) : data2.slice(0, 2)), [data2, len]);
    const dataR2 = useMemo(() => (len === 3 ? data2.slice(1, 3) : data2.slice(2, 4)), [data2, len]);
    const isWeb = Platform.OS == 'web'
    const max_image_width = appSetting('carousel', 'image_width');
    const max_image_aspect = appSetting('carousel', 'image_aspect_ratio');
    // Prefer measured container width (e.g. messenger max-w-xs) over full window
    const availableWidth = containerWidth > 0 ? containerWidth : Math.max((windowWidthOr || 0) - 20, 0);

    if (data2.length == 1) {

        // back compability for old data
        if (!data[0].height || !data[0].width) {
            return (
                <View className={`${max_image_width} mx-auto ${max_image_aspect} w-full rounded-lg overflow-hidden 005`}>
                    <Image2 eagerFirstRow={eagerFirstRow} handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} row={0} index={0} key={0} src={data[0].src} poster={data[0].poster} type={data[0].type} />
                </View>
            )
        }
        // back compability for old data

        let aspect = max_image_aspect;
        let aspectStyle = '';
        let w = Number(data[0].width);
        let h = Number(data[0].height);
        if (w && h && (w > h)) {
            aspect = '';
            if (isWeb) {
                /*bg-secondary  */
                return (<View className={`${max_image_width} ${aspect} w-full items-start justify-center  rounded-lg  overflow-hidden 003-` + w + '-' + h + '-' + (w > h)}>
                    <View style={{ aspectRatio: aspectStyle }} className='h-full'>
                        <Image2 eagerFirstRow={eagerFirstRow} handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} row={0} index={0} key={0} width={w} height={h} src={data[0].src} poster={data[0].poster} type={data[0].type} />
                    </View>
                </View>)
            }
            aspectStyle = w / h;
            if (availableWidth > 0 && w > availableWidth) {
                h = availableWidth / w * h;
                w = availableWidth;
            }

            return (
                /*bg-secondary  */
                <View className={`${max_image_width}  ${aspect} w-full items-start justify-center rounded-lg overflow-hidden 002`}>
                    <View className='rounded-lg overflow-hidden max-w-full' style={{ aspectRatio: aspectStyle, width: w }} >
                        <Image2 eagerFirstRow={eagerFirstRow} handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} row={0} index={0} key={0} src={data[0].src} poster={data[0].poster} type={data[0].type} />
                    </View>
                </View>
            );
        }
        else {
            aspectStyle = w / h;
            h = undefined;
            w = undefined;
            return (
                /*bg-secondary  */
                <View className={`${max_image_width}  ${aspect} w-full items-center justify-center bg-muted/50 rounded-lg overflow-hidden`}>
                    <View style={{ aspectRatio: aspectStyle }} className='h-full max-w-full'>
                        <Image2 eagerFirstRow={eagerFirstRow} handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} row={0} index={0} key={0} width={w} height={h} src={data[0].src} poster={data[0].poster} type={data[0].type} />
                    </View>
                </View>
            );
        }

    }

    return (
        <View className={(data.length == 2 ? "aspect-video" : "aspect-square") + " w-full " + max_image_width + " gap-y-0.5 rounded sm:rounded-lg overflow-hidden mx-auto "}>
            <Row className={(len > 2 ? 'h-1/2' : 'h-full') + ' gap-x-0.5 w-full '}>
                {dataR1?.map((item, index) => (
                    <Image2 eagerFirstRow={eagerFirstRow} handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} len={dataR1.length} row={0} index={index} key={index} src={item.src} poster={item.poster} type={item.type} />
                ))}
            </Row>
            <Row className={(len > 2 ? 'h-1/2 gap-y-0.5 ' : 'h-full') + ' gap-x-0.5 w-full '}>
                {
                    dataR2?.map((item, index) => (
                        <Image2 handleShowImage={handleShowImage} data={data} maxWidth={maxWidth} len={dataR2.length} row={1} index={dataR1.length + index} index2={index} key={index} src={item.src} poster={item.poster} type={item.type} />
                    ))}

            </Row>
        </View>
    )
});

/**
 * @param data     items `{ src, type: 'image'|'video', width?, height?, poster? }`
 * @param maxWidth widest the gallery is laid out (px); sizes the tile images. Default: lg.
 */
function CarouselContent({ data, maxWidth, eagerFirstRow }) {
    const { t } = useTranslation();
    const [currentImageIndex, setCurrentImageIndex] = useState(false);
    const [imageSize2, setImageSize2] = useState([0, 0]);
    const [viewerSize, setViewerSize] = useState({ width: 0, height: 0 });
    const [containerWidth, setContainerWidth] = useState(0);
    // Bottom of the close button's row; a native video starts below it (see the video branch).
    const [closeRowBottom, setCloseRowBottom] = useState(0);

    const { width: windowWidthOr, height: windowHeightOr } = useWindowSize();
    const isWeb = Platform.OS === 'web';
    // Prefer measured modal content size; fall back to window (needed on desktop web where Modal height is auto).
    const lightboxWidth = (viewerSize.width > 0 ? viewerSize.width : windowWidthOr) || 0;
    const lightboxHeight = (viewerSize.height > 0 ? viewerSize.height : windowHeightOr) || 0;

    const handleShowImage = useCallback((img) => {
        setImageSize2([0, 0]);
        setCurrentImageIndex(img.index);
    }, []);

    const handleLayout = useCallback((event) => {
        const nextWidth = event.nativeEvent.layout.width;
        setContainerWidth((prev) => (prev !== nextWidth ? nextWidth : prev));
    }, []);

    const handleViewerLayout = useCallback((event) => {
        const { width, height } = event.nativeEvent.layout;
        setViewerSize((prev) =>
            prev.width === width && prev.height === height ? prev : { width, height }
        );
    }, []);

    useEffect(() => {
        if (currentImageIndex === false) return;

        const item = data[currentImageIndex];
        if (!item || item.type !== 'image') return;

        const ww = lightboxWidth;
        const wh = lightboxHeight;
        if (!ww || !wh) return;

        ImageOr.getSize(item.src, (width, height) => {
            if (!width || !height) return;

            const imageAspectRatio = width / height;
            const viewerAspectRatio = ww / wh;

            let newImageWidth;
            let newImageHeight;
            if (imageAspectRatio > viewerAspectRatio) {
                newImageWidth = ww;
                newImageHeight = ww / imageAspectRatio;
            } else {
                newImageHeight = wh;
                newImageWidth = wh * imageAspectRatio;
            }
            setImageSize2([newImageWidth, newImageHeight]);
        });
    }, [currentImageIndex, data, lightboxWidth, lightboxHeight]);

    const selected = currentImageIndex === false ? undefined : data[currentImageIndex];
    const href = viewerLink(selected, src => toNormalizedSrc(src, { useProxy: isWeb }));
    const viewerStyle = isWeb && windowHeightOr > 0
        ? { height: windowHeightOr, minHeight: windowHeightOr, width: '100%' }
        : { flex: 1, width: '100%' };

    return <>
        {selected && (
            <Modal
                padding=""
                maxWidth="max-w-full"
                skipUnsavedGuard
                onVisible={currentImageIndex !== false}
                onClose={() => setCurrentImageIndex(false)}
            >
                <View
                    className="relative w-full h-full flex-1 items-center justify-center overflow-hidden"
                    style={viewerStyle}
                    onLayout={handleViewerLayout}
                >
                    <View
                        className="absolute right-3 top-3 z-50 flex-row items-center gap-2"
                        onLayout={(event) => {
                            const { y, height } = event.nativeEvent.layout;
                            setCloseRowBottom(y + height);
                        }}
                    >
                        {href && (
                            <DropdownMenu
                                key={currentImageIndex}
                                mode="alert"
                                title={t('image_actions')}
                                cancelable
                                buttonProps={{
                                    style: 'bordered',
                                    controlSize: 'regular',
                                    borderShape: 'circle',
                                    image: 'Ellipsis',
                                    accessibilityLabel: t('image_actions'),
                                }}
                                items={[{ id: 'view', title: t('image_view'), icon: 'ExternalLink' }]}
                                onSelect={() => {
                                    if (isWeb) window.open(href, '_blank', 'noopener,noreferrer');
                                    else openExternalLink(href).catch(() => {});
                                }}
                            />
                        )}
                        <NeoButton
                            style="bordered"
                            controlSize="regular"
                            borderShape="circle"
                            image="X"
                            accessibilityLabel={t('Close')}
                            onPress={() => setCurrentImageIndex(false)}
                        />
                    </View>

                    {imageSize2[0] > 0 && selected.type === 'image' ? (
                        <Pressable
                            style={{
                                width: lightboxWidth || '100%',
                                height: lightboxHeight || '100%',
                                justifyContent: 'center',
                                alignItems: 'center',
                                overflow: 'hidden',
                            }}
                            accessibilityLabel={t('Close')}
                            onPress={() => setCurrentImageIndex(false)}
                        >
                            <ReactNativeZoomableView
                                maxZoom={30}
                                contentWidth={imageSize2[0]}
                                contentHeight={imageSize2[1]}
                                style={{
                                    width: lightboxWidth || undefined,
                                    height: lightboxHeight || undefined,
                                }}
                            >
                                <Image
                                    width={imageSize2[0]}
                                    height={imageSize2[1]}
                                    sizes={LAYOUT_BREAKPOINTS.xl}
                                    src={selected.src}
                                    alt=""
                                    nobg
                                    contentFit="contain"
                                />
                            </ReactNativeZoomableView>
                        </Pressable>
                    ) : null}

                    {selected.type === 'video' ? (
                        // Not a close-on-press Pressable like images: taps belong to the native player
                        // controls (on Android a tap on Play also fired onPress and closed the lightbox).
                        // Native players draw controls along the video's top edge (iOS: fullscreen and
                        // AirPlay on the left, volume on the right), so the video starts below the close
                        // button. Web's controls sit at the bottom.
                        <View
                            style={{
                                width: lightboxWidth || '100%',
                                height: lightboxHeight || '100%',
                                paddingTop: isWeb ? 0 : closeRowBottom,
                            }}
                        >
                            <Video
                                fill
                                autoplay="autoplay"
                                muted={false}
                                controls={true}
                                src={selected.src}
                                poster={selected.poster}
                            />
                        </View>
                    ) : null}

                    {selected.type === 'image' ? (
                        <Row style={{ pointerEvents: 'box-none' }} className="absolute inset-x-0 top-1/2 -mt-4 items-center justify-between px-4">
                            {currentImageIndex > 0 ? (
                                <NeoButton
                                    style="glass"
                                    borderShape="circle"
                                    image="ArrowLeft"
                                    accessibilityLabel={t('Previous')}
                                    classNames={{ root: 'self-center' }}
                                    onPress={() => {
                                        setImageSize2([0, 0]);
                                        setCurrentImageIndex(currentImageIndex - 1);
                                    }}
                                />
                            ) : (
                                <View className="w-10" />
                            )}
                            {currentImageIndex !== data.length - 1 ? (
                                <NeoButton
                                    style="glass"
                                    borderShape="circle"
                                    image="ArrowRight"
                                    accessibilityLabel={t('Next')}
                                    classNames={{ root: 'self-center' }}
                                    onPress={() => {
                                        setImageSize2([0, 0]);
                                        setCurrentImageIndex(currentImageIndex + 1);
                                    }}
                                />
                            ) : (
                                <View className="w-10" />
                            )}
                        </Row>
                    ) : null}
                </View>
            </Modal>
        )}
        <View className="w-full mx-auto overflow-hidden" onLayout={handleLayout}>
            <Gallery eagerFirstRow={eagerFirstRow} windowWidthOr={windowWidthOr} containerWidth={containerWidth} maxWidth={maxWidth} data={data} handleShowImage={handleShowImage} />
        </View>
    </>
}

const Carousel = memo(({ data = [], maxWidth, eagerFirstRow = false }) => {
    if (!data.length) return null;

    return <CarouselContent eagerFirstRow={eagerFirstRow} data={data} maxWidth={maxWidth} />;
});

export default Carousel;
