<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Card Wave 3 (Feed Cards, Compact Feed & Sidebar Rows — UNA + NEO):
 * Verifies:
 * - Part A: Removal of opaque hover jumps on UNA Timeline & Outline feed cards,
 *   standardized 12px media/embed radii, dark-frosted video duration badge, and
 *   consistent semibold (600) title weights.
 * - Part B: NEO Feed standardized aspect-video + rounded-xl media/embed wells,
 *   gap-2 (no legacy space-x-2), unified semantic price pills, removal of invalid
 *   border= props on CardFeed/CardList, and equal-height BrowseItem grid cells.
 * - Part C: UNA narrow-sidebar (.bx-layout-column-thin) compact 44px horizontal
 *   SidebarItemRow for profile cards, NEO UnitProfileRow alignment on invitations
 *   and spaces, and standardized 40x40 live search rows across UNA and NEO.
 */
#[Group('units')]
class CardWave3FeedAndSidebarTest extends PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false) {
            self::fail($sPath . ' is not readable.');
        }

        return str_replace("\r\n", "\n", $s);
    }

    public function testUnaTimelineFeedCardsDropOpaqueHoverAndStandardizeMediaAndDurationBadge(): void
    {
        foreach ([
            'modules/boonex/artificer/data/template/bx_timeline/item_timeline.html',
            'modules/boonex/artificer/data/template/bx_timeline/item_outline.html',
        ] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('bx-def-border-block bx-def-border-radius-block', $sHtml, $sPath);
            $this->assertStringNotContainsString('hover:bg-gray-50', $sHtml, $sPath);
            $this->assertStringNotContainsString('dark:hover:bg-gray-900', $sHtml, $sPath);
            $this->assertStringNotContainsString('hover:shadow-lg', $sHtml, $sPath);
        }

        $sTypePost = self::read('modules/boonex/timeline/template/type_post.html');
        $this->assertStringContainsString('__style_prefix__-item-image flex-shrink-0 px-3 rounded-xl overflow-hidden', $sTypePost);
        $this->assertStringContainsString('__style_prefix__-item-video rounded-xl overflow-hidden', $sTypePost);
        $this->assertStringContainsString('__style_prefix__-item-attachment rounded-xl overflow-hidden', $sTypePost);
        $this->assertStringNotContainsString('bg-white dark:bg-black', $sTypePost);

        $sLinkEmbed = self::read('modules/boonex/timeline/template/link_embed_common.html');
        $this->assertStringContainsString('rounded-xl overflow-hidden', $sLinkEmbed);
        $this->assertStringContainsString('__style_prefix__-il-title font-semibold', $sLinkEmbed);

        $sVideoPreview = self::read('modules/boonex/timeline/template/attach_video_preview.html');
        $this->assertStringContainsString('<div class="__style_prefix__-iv-duration">__duration__</div>', $sVideoPreview);

        foreach ([
            'modules/boonex/timeline/template/css/view.css',
            'modules/boonex/artificer/data/template/bx_timeline/css/view.css',
        ] as $sCssPath) {
            $sCss = self::read($sCssPath);
            $this->assertMatchesRegularExpression('/div\.bx-tl-view-outline div\.bx-tl-item-text div\.bx-tl-title\s*\{\s*font-weight:\s*600;\s*\}/', $sCss, $sCssPath);
            $this->assertStringContainsString('border-radius: calc(0.75rem * var(--bx-radius-scale, 1));', $sCss, $sCssPath);
            $this->assertStringContainsString('background-color: rgba(0, 0, 0, 0.70);', $sCss, $sCssPath);
            $this->assertStringContainsString('backdrop-filter: blur(4px);', $sCss, $sCssPath);
            $this->assertStringContainsString('font-variant-numeric: tabular-nums;', $sCss, $sCssPath);
            $this->assertStringNotContainsString('rgba(255, 255, 255, 0.8)', $sCss, $sCssPath);
        }
    }

    public function testNeoFeedViewsCardPropsAndEqualHeightBrowseItemGrid(): void
    {
        $sFeedViews = self::read('neo/packages/app/components/units/feed-views.js');
        $this->assertStringNotContainsString('aspect-5/2', $sFeedViews);
        $this->assertStringNotContainsString('space-x-2', $sFeedViews);
        $this->assertStringNotContainsString('bg-primary/20', $sFeedViews);
        $this->assertStringNotContainsString('font-bold', $sFeedViews);
        $this->assertStringContainsString("const PRICE_PILL_CLASS = 'mr-auto bg-accent text-accent-foreground rounded-md px-2 py-0.5 text-xs font-semibold flex-none'", $sFeedViews);
        $this->assertStringContainsString('aspect-video rounded-xl overflow-hidden', $sFeedViews);
        $this->assertStringContainsString('bg-embed', $sFeedViews);
        $this->assertStringNotContainsString('bg-bubble', $sFeedViews);
        $this->assertStringContainsString('w-16 h-16 rounded-xl overflow-hidden bg-muted', $sFeedViews);
        $this->assertStringContainsString('gap-2', $sFeedViews);

        $sFeed = self::read('neo/packages/app/components/units/feed.js');
        $this->assertStringNotContainsString('border=', $sFeed);
        $this->assertStringContainsString('ps-4 pt-4 pe-3 pb-3', $sFeed);

        $sFeedSettings = self::read('neo/packages/app/settings/feed.js');
        $this->assertStringContainsString('bare_items: true', $sFeedSettings);
        $this->assertStringContainsString("menu_gap: 'gap-1.5'", $sFeedSettings);

        $sThemeCss = self::read('neo/packages/app/design/styles/theme.css');
        $this->assertStringContainsString('--color-embed:', $sThemeCss);

        $sComments = self::read('neo/packages/app/components/units/comments.js');
        $this->assertStringNotContainsString('border=', $sComments);

        $sCommonHelpers = self::read('neo/packages/app/lib/common-helpers.tsx');
        $this->assertStringContainsString("if (numColumns > 1) return 'w-full h-full pb-2';", $sCommonHelpers);
        $this->assertStringContainsString("if (unit != 'feed') return 'w-full sm:h-full mb-0.5';", $sCommonHelpers);
    }

    public function testUnaThinSidebarRecommendationsUseCompactHorizontalSidebarItemRow(): void
    {
        $sUnitCardCss = self::read('modules/base/profile/template/css/unit_card.css');
        $sScope = 'html .bx-layout-column-thin .bx-base-pofile-units-wrapper:not(.bx-base-unit-showcase-wrapper)';

        $this->assertStringContainsString($sScope, $sUnitCardCss);
        $this->assertStringContainsString('margin-inline: -0.5rem;', $sUnitCardCss);
        $this->assertStringContainsString('min-height: 2.75rem;', $sUnitCardCss);
        $this->assertStringContainsString('background-color: rgba(10, 10, 12, 0.05);', $sUnitCardCss);
        $this->assertStringContainsString('background-color: rgba(250, 250, 252, 0.06);', $sUnitCardCss);
        $this->assertStringContainsString('width: 2.25rem;', $sUnitCardCss);
        $this->assertStringContainsString('height: 2.25rem;', $sUnitCardCss);
        $this->assertStringContainsString('width: 0.75rem;', $sUnitCardCss);
        $this->assertStringContainsString('height: 1.75rem;', $sUnitCardCss);
        $this->assertStringContainsString('bx-menu-item-button-dismiss', $sUnitCardCss);
        $this->assertStringContainsString(':is(i.sys-icon, svg.sys-icon, svg.lucide)', $sUnitCardCss);
        $this->assertStringContainsString('.bx-base-pofile-connections-preview', $sUnitCardCss);

        // Must preserve scaled radii invariant (no fixed 1.25rem or 0.75rem border-radius)
        $this->assertDoesNotMatchRegularExpression('/border-radius:\s*(?:1\.25|0\.75)rem;/', $sUnitCardCss);

        $sMetaMenu = self::read('modules/base/profile/classes/BxBaseModProfileMenuSnippetMeta.php');
        $this->assertStringContainsString("'aria-label' => \$sTitle", $sMetaMenu);
        $this->assertStringContainsString("'title' => \$sTitle", $sMetaMenu);
        $this->assertStringContainsString('bx-menu-item-button-dismiss', $sMetaMenu);
    }

    public function testNeoSidebarRowsAlignOntoCanonicalUnitProfileRow(): void
    {
        $sHelpers = self::read('neo/packages/app/components/units/helpers.js');
        $this->assertSame(1, preg_match('/export function UnitProfileRow\(.*?\n\}$/ms', $sHelpers, $aRow));
        $this->assertStringContainsString("<Row className={cn('@container/profile-row w-full flex-wrap items-center gap-x-2 gap-y-1', className)}>", $aRow[0]);
        $this->assertStringContainsString('<View className="min-w-0 max-w-full grow shrink basis-32 flex-row">', $aRow[0]);
        $this->assertStringContainsString('label={data.title}', $aRow[0]);
        $this->assertStringContainsString('<View className="max-w-full flex-none">{meta}</View>', $aRow[0]);
        $this->assertStringContainsString('showOnline', $aRow[0]);
        $this->assertStringContainsString('accessibilityLabel={t(\'Decline\')}', $sHelpers);

        $sInvitations = self::read('neo/packages/app/components/units/invitations.js');
        $this->assertStringContainsString('<UnitProfileRow', $sInvitations);
        $this->assertDoesNotMatchRegularExpression('/<Profile\b/', $sInvitations);

        $sSpacesContent = self::read('neo/packages/app/components/units/content-list/bx-spaces.js');
        $this->assertStringContainsString('<UnitProfileRow data={data} />', $sSpacesContent);
        $this->assertDoesNotMatchRegularExpression('/<Profile\b/', $sSpacesContent);

        $sSpacesProfile = self::read('neo/packages/app/components/units/profile-list/bx-spaces.js');
        $this->assertStringContainsString("export { default } from './bx-groups'", $sSpacesProfile);
        $sMembershipRow = self::read('neo/packages/app/components/units/profile-list/bx-groups.js');
        $this->assertStringContainsString('<UnitProfileRow', $sMembershipRow);
        $this->assertStringContainsString('<UnitInvitationActions', $sMembershipRow);
        $this->assertStringContainsString('<UnitRecommendation', $sMembershipRow);

        $sActions = self::read('neo/packages/app/ui/molecules/objects/recommendations.js');
        $this->assertStringContainsString('hidden @xs/profile-row:block', $sActions);
        $this->assertStringContainsString('accessibilityLabel={responsive ? title : iconLabel}', $sActions);
    }

    public function testLiveSearchRowsStandardizeThumbnailsTypographyAndHoverAcrossUnaAndNeo(): void
    {
        foreach ([
            'modules/base/general/template/unit_live_search.html',
            'modules/base/text/template/unit_live_search.html',
            'modules/base/text/template/unit_live_search_private.html',
            'modules/boonex/market/template/unit_live_search.html',
            'template/search_pages_results_live.html',
            'modules/boonex/artificer/data/template/system/search_pages_results_live.html',
        ] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('min-h-12', $sHtml, $sPath);
            $this->assertStringContainsString('w-10 h-10', $sHtml, $sPath);
            $this->assertStringContainsString('rounded-lg', $sHtml, $sPath);
            $this->assertStringContainsString('rounded-xl', $sHtml, $sPath);
            $this->assertStringContainsString('text-sm leading-5 font-medium', $sHtml, $sPath);
            $this->assertStringContainsString('text-xs leading-4', $sHtml, $sPath);
        }

        foreach ([
            'modules/base/profile/template/unit_live_search.html',
            'modules/base/groups/template/unit_live_search.html',
            'modules/base/notifications/template/unit_live_search.html',
            'template/comment_live_search.html',
        ] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('min-h-12', $sHtml, $sPath);
            $this->assertStringContainsString('w-10 h-10', $sHtml, $sPath);
            $this->assertStringContainsString('rounded-full', $sHtml, $sPath);
            $this->assertStringContainsString('rounded-xl', $sHtml, $sPath);
            $this->assertStringContainsString('text-sm leading-5 font-medium', $sHtml, $sPath);
            $this->assertStringContainsString('text-xs leading-4', $sHtml, $sPath);
        }

        $sUnaCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('border-radius: calc(0.625rem * var(--bx-radius-scale));', $sUnaCss);
        $this->assertStringContainsString('.bx-def-unit-live-search > a {', $sUnaCss);

        $sNeoSearch = self::read('neo/packages/app/components/units/search-results.js');
        $this->assertStringContainsString('min-h-12 items-center gap-3 rounded-xl p-2 web:hover:bg-muted/80', $sNeoSearch);
        $this->assertStringContainsString("isProfile ? 'rounded-full' : 'rounded-[10px]'", $sNeoSearch);
        $this->assertStringContainsString('w-10 h-10', $sNeoSearch);
        $this->assertStringContainsString('text-sm leading-5 font-medium text-foreground', $sNeoSearch);
        $this->assertStringContainsString('text-xs leading-4 text-muted-foreground', $sNeoSearch);
        $this->assertStringNotContainsString('profile.url_avatar =', $sNeoSearch);
        $this->assertStringNotContainsString('bg-muted flex-row', $sNeoSearch);

        $sNeoHit = self::read('neo/packages/app/ui/molecules/search-window/search-hit.tsx');
        $this->assertStringContainsString('min-h-12 items-center gap-3 rounded-xl p-2', $sNeoHit);
        $this->assertStringContainsString("data.search_kind === 'profile' ? 'rounded-full' : 'rounded-[10px]'", $sNeoHit);
        $this->assertStringContainsString('w-10 h-10', $sNeoHit);
        $this->assertStringContainsString('text-sm leading-5 font-medium text-foreground', $sNeoHit);
        $this->assertStringContainsString('text-xs leading-4 text-muted-foreground', $sNeoHit);
    }

    public function testUnaThinSidebarRecommendationRowsInsetOnceWithIconButtons(): void
    {
        $sUnitCardCss = self::read('modules/base/profile/template/css/unit_card.css');
        $sScope = 'html .bx-layout-column-thin .bx-base-pofile-units-wrapper:not(.bx-base-unit-showcase-wrapper) .bx-base-pofile-unit-with-cover.bx-base-pofile-card';
        $sFirst = $sScope . ' .bx-base-general-unit-meta ul.bx-menu-custom.bx-menu-custom-hor > li.bx-menu-item-button-first';

        // A single suggestion must get a full gallery row before percentage card widths are applied.
        $this->assertMatchesRegularExpression('/\.bx-recommendation\.bx-base-pofile-units-wrapper > \.bx-recommendation-content\.bx-base-pofile-units-wrapper:not\(\.bx-base-unit-showcase-wrapper\) \{\s*flex: 1 1 100%;\s*min-width: 0;/', $sUnitCardCss);
        // recommendation_block.html nests one units wrapper in another: the inner one takes no second -8px inset and stays as wide as the block
        $this->assertMatchesRegularExpression('/html \.bx-layout-column-thin \.bx-base-pofile-units-wrapper \.bx-base-pofile-units-wrapper:not\(\.bx-base-unit-showcase-wrapper\) \{[^}]*min-width: 0;[^}]*max-width: 100%;[^}]*margin-inline: 0;/', $sUnitCardCss);

        // the main button is a 28px icon with its label for screen readers, unless it has no icon
        $this->assertStringContainsString($sFirst . " .bx-btn:has(svg, i, img) {\n    width: 1.75rem;", $sUnitCardCss);
        $this->assertStringContainsString($sFirst . ' .bx-btn:has(svg, i, img) u {' . "\n    position: absolute;", $sUnitCardCss);
        $this->assertStringContainsString($sFirst . ' .bx-btn > u:only-child,', $sUnitCardCss);
        $this->assertStringNotContainsString($sFirst . ' .bx-btn:has(u, .sys-action-do-text) > :is(i.sys-icon, svg.sys-icon, svg.lucide)', $sUnitCardCss);

        // room for two 28px icon buttons 6px apart and 8px before them
        $this->assertStringContainsString($sScope . " .bx-base-pofile-card-info:has(.bx-menu-item-button + .bx-menu-item-button) {\n    padding-inline-end: 4.375rem;", $sUnitCardCss);

        // the pager 12px from the block's bottom edge
        $this->assertStringContainsString("html .bx-layout-column-thin .bx-content-padding-block > .bx-recommendation .bx-recommendation-paginate {\n    margin-bottom: -0.25rem;", $sUnitCardCss);

        // Friend suggestions on the members' home show 5 people a page, on new installs and, by the migration, installed sites
        $sSystemSql = self::read('install/sql/system.sql');
        $this->assertMatchesRegularExpression('/\(\'sys_home\', 4, \'system\', \'_sys_page_block_title_sys_recom_friends\'[^\n]*per_page\\\\";i:5;/', $sSystemSql);
        $this->assertStringContainsString('s:8:"per_page";i:5;', self::read('tests/fixtures/rc5/migrations/2026121000_install_home_friend_suggestions_per_page.sql'));
    }
}
