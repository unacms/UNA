import { useRef, useState, type KeyboardEvent, type PointerEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Modal, NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { Row, View } from 'app/design/view';
import { BENTO_MAX_ZOOM, moveBentoImage, toBentoImageView, type BentoImageView } from 'app/lib/bento-image';
import { BentoPicture } from './bento-tile';

const ZOOM_STEP = 0.25;
const KEY_STEP = 5;

const KEY_MOVES: Record<string, [number, number]> = {
    ArrowLeft: [-KEY_STEP, 0],
    ArrowRight: [KEY_STEP, 0],
    ArrowUp: [0, -KEY_STEP],
    ArrowDown: [0, KEY_STEP],
};

type BentoImageAdjustProps = Readonly<{
    src: string;
    view: BentoImageView;
    /** Width by height of the tile, so the frame shows what the tile will. */
    aspect: number;
    onClose: () => void;
    onSave: (view: BentoImageView) => void;
}>;

/** Moves and enlarges a picture in its tile: drag it, or use the arrow keys. */
export default function BentoImageAdjust({ src, view: savedView, aspect, onClose, onSave }: BentoImageAdjustProps) {
    const { t } = useTranslation();
    const [view, setView] = useState(savedView);
    const last = useRef<{ x: number; y: number } | null>(null);

    const zoomBy = (delta: number) => setView((prev) => toBentoImageView({ ...prev, zoom: prev.zoom + delta }));

    const onPointerDown = (event: PointerEvent<HTMLDivElement>) => {
        event.currentTarget.setPointerCapture(event.pointerId);
        last.current = { x: event.clientX, y: event.clientY };
    };

    const onPointerMove = (event: PointerEvent<HTMLDivElement>) => {
        const from = last.current;
        const picture = event.currentTarget.querySelector('img');
        if (!from || !picture) return;
        const { width, height } = event.currentTarget.getBoundingClientRect();
        const dx = event.clientX - from.x;
        const dy = event.clientY - from.y;
        last.current = { x: event.clientX, y: event.clientY };
        setView((prev) => moveBentoImage(prev, dx, dy, { width, height }, { width: picture.naturalWidth, height: picture.naturalHeight }));
    };

    const onPointerEnd = () => {
        last.current = null;
    };

    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        const move = KEY_MOVES[event.key];
        if (!move) return;
        event.preventDefault();
        setView((prev) => toBentoImageView({ ...prev, x: prev.x + move[0], y: prev.y + move[1] }));
    };

    return (
        <Modal onVisible title={t('Adjust photo')} onClose={onClose} skipUnsavedGuard autoHeight scrollable={false} maxWidth="max-w-lg">
            <View className="gap-4">
                <Text className="text-center text-sm text-muted-foreground">{t('Move and zoom to choose what stays in frame')}</Text>
                <div
                    role="application"
                    aria-label={t('Move and zoom to choose what stays in frame')}
                    tabIndex={0}
                    className="mx-auto w-full cursor-grab touch-none select-none overflow-hidden rounded-xl active:cursor-grabbing"
                    style={{ aspectRatio: aspect, maxWidth: `calc(60vh * ${aspect})` }}
                    onPointerDown={onPointerDown}
                    onPointerMove={onPointerMove}
                    onPointerUp={onPointerEnd}
                    onPointerCancel={onPointerEnd}
                    onDragStart={(event) => event.preventDefault()}
                    onKeyDown={onKeyDown}
                >
                    <BentoPicture src={src} view={view} />
                </div>
                <Row className="items-center justify-center gap-3">
                    <NeoButton
                        image="Minus"
                        style="glass"
                        borderShape="circle"
                        disabled={view.zoom <= 1}
                        accessibilityLabel={t('Zoom out')}
                        onPress={() => zoomBy(-ZOOM_STEP)}
                    />
                    <Text className="text-sm text-muted-foreground">{t('Zoom')}</Text>
                    <NeoButton
                        image="Plus"
                        style="glass"
                        borderShape="circle"
                        disabled={view.zoom >= BENTO_MAX_ZOOM}
                        accessibilityLabel={t('Zoom in')}
                        onPress={() => zoomBy(ZOOM_STEP)}
                    />
                </Row>
                <Row className="justify-center gap-3">
                    <NeoButton label={t('Cancel')} onPress={onClose} />
                    <NeoButton style="borderedProminent" label={t('Save')} onPress={() => onSave(view)} />
                </Row>
            </View>
        </Modal>
    );
}
