'use client';

import type { CSSProperties } from 'react';
import NextImage, { getImageProps as nextImageProps } from 'next/image';
import { preload } from 'react-dom';
import type { ImageInnerProps, ImageProps } from './image.types';
import { cn, decodeText } from 'app/lib/util';
import {
    canOptimizeSrc,
    createOptimizedLoader,
    hasSizeClass,
    getSizesAttr,
    getImageProps,
    useImageOptimizerRetry,
} from 'app/lib/image-helpers';

export {
    POST_ENTRY_COVER_SIZES,
    POST_ENTRY_COVER_WIDTH_CAP,
} from 'app/lib/image-helpers';

function ElementImageInner(props: ImageInnerProps) {
    const {
        width,
        height,
        alt = '',
        style: styleProp,
        sizes,
        optimizedWidthCap,
        unoptimized: forceUnoptimized = false,
        className,
        contentFit,
        contentPosition,
        priority,
        preloadMedia,
        loading,
        onError,
        onLoad,
        normalizedSrc,
        isCover,
    } = props;

    // Web only ever gets CSS styles here (ViewStyle is the native half of ImageProps).
    const style = styleProp as CSSProperties | undefined;
    const sizesAttr = getSizesAttr(sizes);
    const canOptimize = canOptimizeSrc(normalizedSrc, { forceUnoptimized });

    const { useOriginalImage, handleError } = useImageOptimizerRetry({
        retryKey: normalizedSrc,
        canRetry: canOptimize,
        onError,
    });

    const useOptimized = canOptimize && !useOriginalImage;
    const loader = useOptimized ? createOptimizedLoader(optimizedWidthCap) : undefined;
    const objectFit = contentFit ?? (isCover ? 'cover' : undefined);
    const imageKey = `${normalizedSrc}-${useOptimized ? 'opt' : 'orig'}`;

    // Leave the image lazy outside the matching layout. Use the same Next
    // loader and sizes so the browser can reuse its selected candidate.
    if (preloadMedia && !priority && isCover && useOptimized) {
        const { props: candidate } = nextImageProps({ src: normalizedSrc, alt: '', fill: true, sizes: sizesAttr, loader });
        preload(candidate.src, {
            as: 'image',
            media: preloadMedia,
            fetchPriority: 'high',
            imageSrcSet: candidate.srcSet,
            imageSizes: candidate.sizes,
        });
    }

    const image = (
        <NextImage
            key={imageKey}
            src={normalizedSrc}
            alt={decodeText(alt)}
            sizes={sizesAttr}
            className={className}
            onError={handleError}
            onLoad={onLoad}
            unoptimized={!useOptimized}
            loader={loader}
            priority={priority ? true : undefined}
            fetchPriority={priority === 'high' ? 'high' : undefined}
            loading={priority ? (loading ?? 'eager') : loading}
            fill={isCover || undefined}
            width={isCover ? undefined : width}
            height={isCover ? undefined : height}
            style={isCover
                ? { objectFit, objectPosition: typeof contentPosition === 'object' ? `${contentPosition.left} ${contentPosition.top}` : contentPosition }
                : (objectFit ? { ...style, objectFit } : style)}
        />
    );

    if (!isCover) return image;

    return (
        <span
            className={cn(
                'relative block overflow-hidden',
                hasSizeClass(className) ? '' : 'w-full h-full',
                className,
            )}
            style={style}
        >
            {image}
        </span>
    );
}

export default function ElementImage(props: ImageProps) {
    const imageProps = getImageProps(props);
    if (!imageProps.src) return null;
    return <ElementImageInner {...props} {...imageProps} />;
}
