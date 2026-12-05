export type PanelSizeProps = {
    defaultSize?: number;
    minSize?: number;
    maxSize?: number;
    [key: string]: unknown;
};

export type ResponsivePanelSizes<T extends PanelSizeProps = PanelSizeProps> = Record<string, Partial<T>>;

export function resolvePanelProps<T extends PanelSizeProps>(
    base: T,
    responsive: ResponsivePanelSizes<T> | undefined,
    bpName: string,
): T {
    const override = responsive?.[bpName];
    return override ? { ...base, ...override } : base;
}
