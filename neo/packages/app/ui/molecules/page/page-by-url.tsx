import { isWeb } from 'app/lib/util';
import { isHiddenOn } from 'app/lib/hidden-on';
import { useEmbeddedPage } from 'app/lib/hooks/use-embedded-page';
import { BlockByDataInt as BlockByData } from 'app/components/block';
import Page from 'app/ui/molecules/page/page';

export default function PageByUrl({ url }: { url: string }) {
    const { page, dismiss, tier } = useEmbeddedPage(url, 'inline');
    if (!page) return null;

    // Inline forms bypass BlockWrapper. Respect Studio on resize and on older servers too.
    return (
        <Page>
            {Object.entries(page.elements ?? {}).flatMap(([cell, blocks]) =>
                Object.entries(blocks ?? {}).map(([key, block]) =>
                    isHiddenOn(block.hidden_on, tier, !isWeb) ? null : (
                        <BlockByData
                            key={`${cell}-${block.id ?? key}`}
                            onFormEmpty={dismiss}
                            block={block}
                            exProps={{
                                onClose: dismiss,
                                resetOnSubmit: true,
                                formOnly: true,
                                classes: 'p-3 sm:p-4',
                            }}
                        />
                    )
                )
            )}
        </Page>
    );
}
