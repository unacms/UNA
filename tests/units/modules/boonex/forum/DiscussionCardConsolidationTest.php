<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Card Wave 1 (Discussions & Compact Upvote/Downvote bx_score):
 * Verifies UNA Featured Discussion Option A card, flat translucent bx_score capsule,
 * unified 20px shadow-only grouped discussion list container & rows, segmented tab padding,
 * and NEO bx-forum / ElementScore parity.
 */
#[Group('units')]
class DiscussionCardConsolidationTest extends PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false) {
            self::fail($sPath . ' is not readable.');
        }

        return str_replace("\r\n", "\n", $s);
    }

    public function testCarouselControlsLeaveDiscussionLinksClickable(): void
    {
        $sCss = self::read('modules/boonex/forum/template/css/carusel.css');

        $this->assertMatchesRegularExpression('/\.unaca-cc\s*\{[^}]*pointer-events:\s*none\s*;/', $sCss);
        $this->assertMatchesRegularExpression('/\.unaca-c\s*\{[^}]*pointer-events:\s*auto\s*;/', $sCss);
    }

    public function testCarouselUsesNativeScrollingUntilInitialized(): void
    {
        $sCss = self::read('modules/boonex/forum/template/css/carusel.css');
        $sJs = self::read('modules/boonex/forum/js/carusel.js');

        $this->assertMatchesRegularExpression('/\.unaca:not\(\.unaca-ready\) \.unaca-cc[^{]*\{[^}]*display:\s*none;/', $sCss);
        $this->assertMatchesRegularExpression('/\.unaca:not\(\.unaca-ready\) \.unaca-t[^{]*\{[^}]*overflow-x:\s*auto/', $sCss);
        $this->assertStringContainsString(".closest('.unaca').addClass('unaca-ready')", $sJs);
    }

    public function testCarouselAlignsCardsOnlyForKeyboardFocus(): void
    {
        $sCss = self::read('modules/boonex/forum/template/css/carusel.css');

        $this->assertMatchesRegularExpression('/\.unaca-t:has\(:focus-visible\)\s*\{[^}]*--tw-scroll-snap-strictness:\s*mandatory;/', $sCss);
        $this->assertMatchesRegularExpression('/\.unaca-t:has\(:focus-visible\) > div\s*\{[^}]*scroll-snap-align:\s*start;/', $sCss);
    }

    public function testStaleArtificerForumGalleryOverrideIsRemoved(): void
    {
        $this->assertFileDoesNotExist(
            self::ROOT . 'modules/boonex/artificer/data/template/bx_forum/unit_gallery.html',
            'Stale Artificer override with opaque bg-white ring-1 rounded-md and 407px blank void must be removed.'
        );
    }

    public function testFeaturedDiscussionCardUsesOptionACompactMetadataFooter(): void
    {
        $sGallery = self::read('modules/boonex/forum/template/unit_gallery.html');

        $this->assertStringContainsString('bx-def-box bx-def-color-bg-box bx-def-box-round-corners', $sGallery);
        $this->assertStringNotContainsString('ring-1 ring-gray-300', $sGallery);
        $this->assertStringNotContainsString('<bx_if:no_thumb>', $sGallery, 'No-thumb discussions omit media cleanly instead of rendering an empty box.');
        $this->assertStringNotContainsString('sm:aspect-video', $sGallery, 'No fixed aspect-video void for text-only discussions.');
        $this->assertDoesNotMatchRegularExpression('/bx-forum-unit-gallery[^"]*p-2/', $sGallery, 'Outer gallery unit must not add p-2 on top of grid gap-4.');

        // Optional 16:9 concentric media
        $this->assertStringContainsString('<bx_if:thumb>', $sGallery);
        $this->assertStringContainsString('aspect-video rounded-xl', $sGallery);

        // Top meta row: category chip + status icons + date
        $this->assertStringContainsString('bx-forum-card-cat', $sGallery);
        $this->assertStringContainsString('sys-icon pin', $sGallery);
        $this->assertStringContainsString('sys-icon circle-check', $sGallery);
        $this->assertStringContainsString('sys-icon lock', $sGallery);
        $this->assertStringContainsString('__date__', $sGallery);

        // 2-line clamped title + excerpt
        $this->assertStringContainsString('text-base leading-6 font-semibold tracking-tight text-gray-950 dark:text-gray-50 line-clamp-2', $sGallery);
        $this->assertStringContainsString('text-sm leading-5 text-gray-600 dark:text-gray-400 line-clamp-2', $sGallery);

        // Compact footer: 20px author left, score pill + compact replies right
        $this->assertStringContainsString('bx-forum-card-footer mt-auto pt-3', $sGallery);
        $this->assertStringContainsString('__author_avatar_unit__', $sGallery);
        $this->assertStringContainsString('__author_name__', $sGallery);
        $this->assertStringContainsString('__score__', $sGallery);
        $this->assertStringContainsString('sys-icon message-circle', $sGallery);
        $this->assertStringContainsString('tabular-nums', $sGallery);

        // Template PHP wiring
        $sTemplate = self::read('modules/boonex/forum/classes/BxForumTemplate.php');
        $this->assertStringContainsString('_getDiscussionCardScoreHtml', $sTemplate);
        $this->assertStringContainsString("'author_avatar_unit'", $sTemplate);
        $this->assertStringContainsString("'name' => 'unit_wo_info_links', 'size' => 'icon'", $sTemplate, 'Author avatar inside a.bx-forum-card-author must use linkless unit_wo_info_links to avoid nested <a> tags.');
        $this->assertStringContainsString("'bx_if:has_score'", $sTemplate);

        // Grid CSS has no double gap and does not clip card shadows
        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('.bx-forum-wrapper .bx-forum-unit-gallery', $sTailwind);
        $this->assertStringContainsString('@apply p-0 overflow-visible;', $sTailwind);
    }

    public function testScoreWidgetUsesFlatTranslucentCapsuleAndArrowBigIcons(): void
    {
        foreach ([
            'template/score_element_inline.html',
            'modules/boonex/forum/template/score_element_inline.html',
        ] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('bx-score-capsule', $sHtml, $sPath);
            $this->assertStringNotContainsString('border-gray-300', $sHtml, $sPath . ' must not use legacy bordered box.');
            $this->assertStringNotContainsString('shadow-sm', $sHtml, $sPath . ' must not use legacy drop shadow.');
            $this->assertStringNotContainsString('rounded-md', $sHtml, $sPath . ' must use capsule corners.');
        }

        $sLabel = self::read('modules/boonex/artificer/data/template/bx_forum/score_do_vote_label.html');
        $this->assertStringNotContainsString('text-gray-700', $sLabel, 'Score label inherits voted capsule tone.');

        $sScorePhp = self::read('inc/classes/BxDolScore.php');
        $this->assertStringContainsString("arrow-big-up sys-icon-filled", $sScorePhp);
        $this->assertStringContainsString("arrow-big-down sys-icon-filled", $sScorePhp);
        $this->assertStringNotContainsString("'arrow-up'", $sScorePhp);
        $this->assertStringNotContainsString("'arrow-down'", $sScorePhp);

        $sBaseScore = self::read('template/scripts/BxBaseScore.php');
        $this->assertStringContainsString("'-voted-'", $sBaseScore);
        $this->assertStringContainsString("'-voted'", $sBaseScore);
        $this->assertStringContainsString("'is_voted_this'", $sBaseScore);

        $sScoreJs = self::read('inc/js/classes/BxDolScore.js');
        $this->assertStringContainsString("'-voted-up '", $sScoreJs);
        $this->assertStringContainsString("'-voted-down'", $sScoreJs);
        $this->assertStringNotContainsString('$this._sSP', $sScoreJs, 'Fix undefined $this reference in _onVote.');

        $sScoreCss = self::read('template/css/score.css');
        $this->assertStringContainsString('.bx-score .bx-score-capsule', $sScoreCss);
        $this->assertStringContainsString('height: 1.75rem;', $sScoreCss);
        $this->assertStringContainsString('height: 2.25rem;', $sScoreCss);
        $this->assertStringContainsString('font-variant-numeric: tabular-nums;', $sScoreCss);
        $this->assertStringContainsString('.bx-score.bx-score-voted-up .bx-score-capsule', $sScoreCss);
        $this->assertStringContainsString('.bx-score.bx-score-voted-down .bx-score-capsule', $sScoreCss);
        $this->assertStringContainsString('@media (hover: hover)', $sScoreCss);

        $sIconsCss = self::read('template/css/icons_lucide.css');
        $this->assertStringContainsString('.bx-score .bx-score-capsule .bx-score-do-icon i.sys-icon:empty:not([data-lucide])', $sIconsCss);
    }

    public function testGroupedDiscussionListContainerRowsPopupAndSegmentedTabsAreUnified(): void
    {
        $sForumCss = self::read('modules/boonex/forum/template/css/main.css');
        $this->assertStringNotContainsString('border: 1px solid #e5e7eb;', $sForumCss, 'Grid wrapper must not use legacy opaque bordered 12px box.');
        $this->assertStringNotContainsString('background-color: #ffffff;', $sForumCss, 'Grid wrapper must use translucent white/60 surface.');
        $this->assertMatchesRegularExpression('/\.bx-forum-grid \.bx-grid-table-wrapper2\s*\{[^}]*border:\s*0;[^}]*calc\(1\.25rem \* var\(--bx-radius-scale, 1\)\)[^}]*rgb\(255 255 255 \/ 0\.6\)/s', $sForumCss);
        $this->assertStringContainsString('@media (forced-colors: active)', $sForumCss);

        $sRow = self::read('modules/boonex/forum/template/discussion-row.html');
        $this->assertStringContainsString('w-8 h-8 rounded-full', $sRow, 'More trigger must be 32x32px circle.');
        $this->assertStringNotContainsString('w-7 h-7', $sRow, 'Legacy 28px more trigger must be replaced.');

        $sMore = self::read('modules/boonex/forum/template/discussion-row-more.html');
        $this->assertStringContainsString('rounded-xl', $sMore, 'Popup rows must use canonical rounded-xl MenuRow geometry.');
        $this->assertStringContainsString('min-h-10', $sMore);
        $this->assertStringContainsString('font-medium', $sMore);
        $this->assertStringNotContainsString('rounded-md', $sMore);

        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('> li:not(.bx-stl-mil-sm)', $sTailwind, 'p-0 must not wipe out the tab padding on li.bx-stl-mil-sm (Created | Commented tabs).');
        $this->assertStringContainsString('> li.bx-stl-mil-sm > a {', $sTailwind);
        $this->assertMatchesRegularExpression('/> li\.bx-stl-mil-sm > a \{\s*@apply flex items-center justify-center h-full [^;]+;\s*padding-inline: var\(--bx-tab-padding\);/', $sTailwind);
    }

    public function testNeoScoresAndForumCardsMatchWave1Spec(): void
    {
        $sScores = self::read('neo/packages/app/ui/molecules/objects/scores.js');
        $this->assertStringNotContainsString('transition-allweb:duration-500', $sScores, 'ClassName typo must be fixed.');
        $this->assertStringContainsString('transition-all web:duration-500', $sScores);
        $this->assertStringNotContainsString("' h-5 overflow'", $sScores, 'Missing overflow-hidden must be fixed.');
        $this->assertStringContainsString('overflow-hidden', $sScores);
        $this->assertStringContainsString('bg-accent-200/60 dark:bg-accent-900/60', $sScores);
        $this->assertStringContainsString('bg-rose-500/15 dark:bg-rose-500/20', $sScores);
        $this->assertStringContainsString("fill={isVotedThis ? 'currentColor' : undefined}", $sScores);
        $this->assertStringContainsString('rounded-full bg-button', $sScores);

        $sForumJs = self::read('neo/packages/app/components/units/content-list/bx-forum.js');
        $this->assertStringNotContainsString('sm:h-40', $sForumJs, 'Featured card must not clip at sm:h-40.');
        $this->assertStringContainsString('displaySize="2xs"', $sForumJs);
        $this->assertStringContainsString('ElementScore', $sForumJs);
        $this->assertStringContainsString("surface: 'w-8 h-8 min-w-8'", $sForumJs);

        $sForumHelpers = self::read('neo/packages/app/components/units/content-list/bx-forum-helpers.ts');
        $this->assertStringContainsString('shadow-card-outline', $sForumHelpers);
        $this->assertStringContainsString('dark:shadow-card-outline-deep', $sForumHelpers);

        $sStickyHook = self::read('neo/packages/app/lib/hooks/use-sticky-header-offset.ts');
        $this->assertStringContainsString('computeHeaderFixedOffset', $sStickyHook);
        $this->assertStringContainsString("closest('.header-fixed')", $sStickyHook);
        $this->assertStringContainsString('ResizeObserver', $sStickyHook);

        $sConductorWebUi = self::read('neo/packages/app/ui/molecules/sections/conductor/web-ui.js');
        $this->assertStringNotContainsString('<View className={`header-fixed w-full `}>', $sConductorWebUi, 'Tab bar must not unconditionally tag header-fixed inside PageHeader.');
        $this->assertStringContainsString(' header-fixed lg:sticky', $sConductorWebUi);
    }
}
