// Servers without a zoom preference use the original app camera setting.
export function mapZoom(zoom: unknown): number {
    return typeof zoom === 'number' && Number.isInteger(zoom) && zoom >= 1 && zoom <= 22 ? zoom : 14;
}
