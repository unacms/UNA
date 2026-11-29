import React from 'react';
import { View } from 'app/design/view';
import { appSetting, getPageContentPaddingTiers, getPageSettings } from 'app/lib/util';
import { responsiveClasses } from 'app/lib/responsive-classes';
import { sidePaddingTiers } from 'app/lib/page-inset';
import {
    resolveSplitCenteredLayoutClasses,
    type SplitCenteredPageClasses,
} from 'app/lib/split-centered-classes';
import { PageFooter } from 'app/components/nav/menu-footer';
import Page from 'app/ui/molecules/page/page';
import { PageTitle } from 'app/ui/molecules/page/page-title';
import type { PageTitleProps } from 'app/ui/molecules/page/page-title.types';
import { PageCoverBand } from 'app/components/elements/covers/page-cover-band';
import { PageChromeProvider } from 'app/ui/molecules/page/page-chrome';

type CellMap = Record<string, unknown[] | undefined>;

type SplitCenteredPageData = NonNullable<PageTitleProps['data']> &
    NonNullable<React.ComponentProps<typeof PageCoverBand>['data']> & {
        uri?: string | number;
        config?: unknown;
        elements?: CellMap;
        layout_parsed?: boolean;
        [key: string]: unknown;
    };

type SplitCenteredProps = {
    data?: SplitCenteredPageData | null;
    children?: React.ReactNode;
    layoutName?: string;
    pageClasses?: SplitCenteredPageClasses;
};

const hasData = (cellData: unknown): boolean => Array.isArray(cellData) && cellData.length > 0;

const normalizeKey = (key: React.Key | null): string =>
    typeof key === 'string' ? key.replace(/^\.\$/, '') : '';

function pickCell(
    elements: CellMap | undefined,
    childList: React.ReactElement[],
    keys: readonly string[],
    fallbackIndex: number,
): { present: boolean; node: React.ReactElement | undefined } {
    for (const key of keys) {
        if (elements && Object.prototype.hasOwnProperty.call(elements, key)) {
            return {
                present: hasData(elements[key]),
                node: childList.find((child) => normalizeKey(child.key) === key),
            };
        }
    }
    const fallback = childList[fallbackIndex];
    const fallbackKey = fallback ? normalizeKey(fallback.key) : '';
    return {
        present: Boolean(fallback) && (!fallbackKey || hasData(elements?.[fallbackKey])),
        node: fallback,
    };
}

/**
 * Centered split layout (`layout_2_columns_centered`, UNA `sys_pages_layouts` id 22):
 * a wide flexible left column beside a thin (`max-w-md` / 28rem) right column, vertically centred
 * between the header and footer, matching the guest splash frame on web and native.
 */
export default function PageLayoutSplitCentered({ data, children, layoutName, pageClasses }: Readonly<SplitCenteredProps>) {
    const uri = data?.uri !== undefined ? String(data.uri) : '';
    const pageConfig = getPageSettings(data?.config, uri);
    const { contentWidth, padding, paddingTiers, gap, columnGap } = resolveSplitCenteredLayoutClasses({
        pageConfig,
        layoutPaddingTiers: getPageContentPaddingTiers(layoutName || 'layout_2_columns_centered'),
        pageClasses,
        fallbackContentWidth: appSetting('layout', 'max_width_landing'),
        computePadding: (tiers) => responsiveClasses('padding', tiers),
        computeGap: (tiers) => responsiveClasses('gap', tiers),
        getSidePaddingTiers: sidePaddingTiers,
    });
    const childList = React.Children.toArray(children).filter(React.isValidElement);

    const first = pickCell(data?.elements, childList, ['cell_left', 'cell_1'], 0);
    const second = pickCell(data?.elements, childList, ['cell_right', 'cell_2'], 1);

    return (
        <Page data={data}>
            <PageCoverBand data={data} />
            <View className={`mx-auto w-full ${contentWidth} ${paddingTiers === false ? '' : 'px-4'}`}>
                <PageTitle data={data} />
            </View>
            <View
                className={`flex-auto items-center justify-center lg:flex-row ${padding} ${gap} w-full mx-auto ${contentWidth}`}
            >
                <PageChromeProvider inset={paddingTiers}>
                    {first.present ? (
                        <View className={`w-full min-w-0 lg:flex-1 ${columnGap}`}>
                            {first.node}
                        </View>
                    ) : null}
                    {second.present ? (
                        <View className={`w-full max-w-md lg:flex-none ${columnGap}`}>
                            {second.node}
                        </View>
                    ) : null}
                </PageChromeProvider>
            </View>
            <PageFooter />
        </Page>
    );
}
