import { Platform } from 'react-native';
import { View } from 'app/design/view';
import { appStatic } from 'app/lib/app-static';
import Page from 'app/ui/molecules/page/page';
import { PageTitle } from 'app/ui/molecules/page/page-title';
import { PageCoverBand } from 'app/components/elements/covers/page-cover-band';
import { PageChromeProvider } from 'app/ui/molecules/page/page-chrome';
import { shouldRenderDefaultPageBody } from 'app/lib/page-recovery';
import { blockRepeatingPageTitle, resolvePageTitleMode } from 'app/lib/page-cover';
import { useCurrentUser } from 'app/context/user';
import { decodeTextNode, isOwnHeadingPage, stripTags } from 'app/lib/util';

const plainTitle = (title) => decodeTextNode(stripTags(title));

// Numbered cells match UNA's API even with disabled blocks or gaps in the response.
function PageRows({ children, data, pageClasses, titleBlockId }) {
    const { contentWidth, padding, paddingTiers, gap } = pageClasses;
    const cells = new Map(children.map(child => [child.key, child]));
    let cell = 0;
    return (
        <View className={`w-full ${gap}`}>
            <View className={`mx-auto ${contentWidth} ${padding}`}>
                <PageTitle data={data} />
            </View>
            {data.layout_rows.map(({ columns, full }, index) => (
                <View key={index} className={`${full ? 'w-full' : `mx-auto ${contentWidth} ${padding}`} ${gap} sm:flex-row`}>
                    <PageChromeProvider fullRow={full} inset={full ? false : paddingTiers} titleBlockId={titleBlockId}>
                        {columns.map(weight => {
                            const key = `cell_${++cell}`;
                            const visibility = data.elements[key]?.length ? '' : 'hidden sm:flex';
                            return (
                                <View key={key} className={`min-w-0 sm:basis-0 ${gap} ${visibility}`} style={{ flexGrow: weight }}>
                                    {cells.get(key)}
                                </View>
                            );
                        })}
                    </PageChromeProvider>
                </View>
            ))}
        </View>
    );
}

export default function PageLayout({ children, data, pageClasses, layoutName }) {
    const { width, contentWidth, padding, paddingTiers, gap } = pageClasses ?? {};
    const staticOverride = data?.uri ? appStatic('components_' + data?.uri, data) : null;
    const isMember = Boolean(useCurrentUser().currentUser);
    // PageTitle draws the title on the web only.
    const titleBlockId = Platform.OS === 'web' && resolvePageTitleMode(data, isMember, isOwnHeadingPage(data, !isMember)) === 'visible'
        ? blockRepeatingPageTitle(data, plainTitle) ?? null
        : null;
    const showBody = shouldRenderDefaultPageBody(data, Boolean(staticOverride));

    return (
        <Page data={data}>
            {/* The page's cover band above its title, as on the site (desktop). */}
            <PageCoverBand data={data} />
            {/* Page override slot: the static component `components_<uri>` renders above the
                UNA blocks when the registry has one (see appStatic). UNA shows nothing about it,
                and only layouts mapped to this component get it (page-layout/_map.js). */}
            {staticOverride}
            {showBody && layoutName === 'layout_rows' && Array.isArray(data.layout_rows) ? (
                <PageRows data={data} pageClasses={pageClasses} titleBlockId={titleBlockId}>{children}</PageRows>
            ) : showBody ? (
                <View className={width}>
                    <View className={`${contentWidth} ${padding} ${gap} mx-auto`}>
                        <PageTitle data={data} />
                        <PageChromeProvider inset={paddingTiers} titleBlockId={titleBlockId}>{children}</PageChromeProvider>
                    </View>
                </View>
            ) : null}
            {appStatic('components_footer')}
        </Page>
    );
}
