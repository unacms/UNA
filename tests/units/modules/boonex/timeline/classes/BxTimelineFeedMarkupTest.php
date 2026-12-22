<?php

/**
 * Feed markup: post titles are headings, hidden carousel slides leave the tab order, a finished feed shows no
 * disabled Load More, and the action bar keeps one row on narrow cards.
 */
class BxTimelineFeedMarkupTest extends BxDolTestCase
{
    private static function read(string $sPath, bool $bNormalizeEol = true): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return $bNormalizeEol ? str_replace("\r\n", "\n", $s) : $s;
    }

    public function testContextCardWithoutCoverKeepsDetailsAndEscapesMetadata(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('bx_timeline module is not installed.');

        $oModule = BxDolModule::getInstance('bx_timeline');
        $oTemplate = $oModule->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject', BxDolModuleProxy::class);

        $aEvent = [
            'id' => 1, 'type' => 'test_context', 'action' => 'added', 'object_id' => 1,
            'content' => [
                'context_card' => true, 'title' => 'Walk', 'url' => '/', 'text' => 'Meet outside',
                'raw' => '12:00', 'category' => 'Arts <Club>', 'members_label' => '2 going',
            ],
        ];
        $aParams = $oModule->getParams(BX_TIMELINE_VIEW_TIMELINE);
        $aVars = (new ReflectionMethod($oTemplate, '_getTmplVarsContentPost'))->invokeArgs($oTemplate, [&$aEvent, $aParams]);
        $sHtml = $oTemplate->parseHtmlByName('type_post.html', $aVars);
        $this->assertStringContainsString('bx-tl-context-meta', $sHtml);
        $this->assertStringContainsString('12:00', $sHtml);
        $this->assertStringContainsString('Arts &lt;Club&gt;', $sHtml);
        $this->assertStringContainsString('2 going', $sHtml);
        $this->assertStringNotContainsString('bx-tl-item-images', $sHtml);
    }

    public function testPostTitleIsAHeading(): void
    {
        $this->assertStringContainsString('<h2 class="__style_prefix__-title-cnt mr-2">__title__</h2>', self::read('modules/boonex/timeline/template/type_post.html'), 'Post titles are h2, the level of a block title, so they never skip a level and screen reader users can jump between posts.');

        foreach (['modules/boonex/timeline/template/css/view.css', 'modules/boonex/artificer/data/template/bx_timeline/css/view.css'] as $sPath)
            $this->assertMatchesRegularExpression('/div\.bx-tl-title \.bx-tl-title-cnt \{[^}]*margin: 0;[^}]*font: inherit;/', self::read($sPath), "$sPath keeps the heading at the title's own size.");
    }

    public function testHiddenCarouselSlidesLeaveTheTabOrder(): void
    {
        $s = self::read('modules/boonex/timeline/js/main.js');

        $this->assertStringContainsString('BxTimelineMain.prototype.syncFlickityFocus = function(oCarousel) {', $s);
        $this->assertSame(3, substr_count($s, "this.syncFlickityFocus(oCarousel);"), 'The image, video and attachment carousels all keep their hidden slides out of the tab order.');
        $this->assertStringContainsString("oCarousel.on('select.flickity', fSync);", $s, 'Focus follows the slide that shows.');
    }

    public function testActionBarHidesLabelsOnNarrowCards(): void
    {
        $s = self::read('modules/boonex/artificer/data/template/bx_timeline/css/view.css');

        $this->assertMatchesRegularExpression('/div\.bx-tl-item-cnt \{\s*container-type: inline-size;/', $s);
        $this->assertMatchesRegularExpression('/@container \(max-width: 24rem\) \{\s*\.bx-menu-object-bx_timeline_menu_item_actions a:not\(\[data-cmt-count\]\) \.bx-menu-item-title,\s*\.bx-menu-object-bx_timeline_menu_item_actions \.sys-action-do-text \{[^}]*clip: rect\(0, 0, 0, 0\);/', $s, 'Labels are visually hidden, not removed, so they still name the controls.');
    }

    public function testFeedManagePopupReusesConsolidatedMenuRows(): void
    {
        $sList = self::read('modules/boonex/artificer/data/template/bx_timeline/menu_custom_ver.html');
        $this->assertStringContainsString('bx-stl-mil-wo-gaps rounded-xl group', $sList);
        $this->assertStringNotContainsString('rounded-full', $sList);
        $sMenuCss = self::read('modules/boonex/artificer/data/template/system/css/menu.css');
        $this->assertMatchesRegularExpression('/\.sys-action\.bx-report,[^{]*\.bx-report-element-holder\s*\{[^}]*width: 100%;/', $sMenuCss);
        $this->assertStringNotContainsString('__menu_class__', self::read('template/report_do_report_label.html'));
        $sLabel = self::read('modules/boonex/artificer/data/template/system/report_do_report_label.html');
        $this->assertSame(2, substr_count($sLabel, '__menu_class__'));

        foreach ([
            'modules/boonex/artificer/data/template/bx_timeline/menu_custom_item_ver.html',
            'modules/boonex/artificer/data/template/system/menu_custom_item_sys_cmts_item_manage.html',
        ] as $sPath) {
            $sItem = self::read($sPath);
            $this->assertStringContainsString('bx-stl-mil-gaps', $sItem, "$sPath uses consolidated popup row link class.");
            $this->assertStringContainsString('bx-menu-item-icon bx-stl-mii flex-none', $sItem, "$sPath uses consolidated menu icon circle class.");
            $this->assertStringContainsString('bx-menu-item-title bx-stl-mit', $sItem, "$sPath uses consolidated label class.");
            $this->assertStringNotContainsString('bx-stl-mii-sm', $sItem, "$sPath does not use legacy small icon wrapper.");
            $this->assertStringContainsString('__class_wrp__', $sItem);
            $this->assertStringContainsString('</a>' . PHP_EOL . '<bx_if:addon>', $sItem);
            $this->assertStringNotContainsString('menu-custom-item-ver', $sItem, "$sPath omits redundant outer span so > li > a rules match.");
        }
    }

    public function testFooterButtonsAreSmall36pxWith20pxIcons(): void
    {
        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/\.bx-stl-mil-gaps-sm \{\s*@apply px-2 py-2;\s*\}/', $sTailwind, 'Small menu item link padding is 8px around a 20px glyph/line for 36px height.');
        $this->assertMatchesRegularExpression('/\.bx-stl-mil-sm,\s*\.bx-stl-mil-wo-gaps-sm \{\s*@apply text-sm rounded-\[calc\(10px_\*_var\(--bx-radius-scale\)\)\];\s*\}/', $sTailwind, 'Small menu items share the 10px small button corner radius (NEO rounded-control-sm).');
        $this->assertMatchesRegularExpression('/\.bx-stl-mil-sm \{\s*@apply px-2 py-2;\s*\}/', $sTailwind, 'Small menu item buttons are 36px high (never 34px).');
        $this->assertMatchesRegularExpression('/\.bx-stl-mil,\s*\.bx-stl-mil-wo-gaps \{\s*@apply border border-transparent;\s*\}/', $sTailwind, 'Small menu item buttons omit the extra 1px transparent border.');

        $sView = self::read('modules/boonex/artificer/data/template/bx_timeline/css/view.css');
        $this->assertMatchesRegularExpression('/div\.bx-tl-item div\.bx-tl-item-manage \.bx-menu-item-icon > \.sys-icon \{\s*width: 1\.25rem;\s*height: 1\.25rem;\s*\}/', $sView, 'The manage ellipsis glyph matches the 20x20px small action icons.');

        $sLucide = self::read('template/css/icons_lucide.css');
        $this->assertStringContainsString('.bx-tl-item-manage .bx-menu-item-icon i.sys-icon:empty:not([data-lucide])', $sLucide, 'The pre-swap Lucide placeholder for the manage icon is 20x20px too.');

        foreach (['modules/boonex/artificer/data/template/bx_timeline/item_timeline.html', 'modules/boonex/artificer/data/template/bx_timeline/item_outline.html'] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('class="__style_prefix__-item-footer flex items-center justify-between gap-2 p-3"', $sHtml, "$sPath places actions and counters on a single 12px-inset footer row with no divider.");
            $this->assertStringNotContainsString('border-t border-gray-200 dark:border-gray-700', $sHtml, "$sPath omits the top divider on the feed action bar.");
            $iOwnerPos = strpos($sHtml, '__style_prefix__-item-owner');
            $iManagePos = strpos($sHtml, '<bx_if:show_manage>');
            $iContentPos = strpos($sHtml, '__style_prefix__-item-content');
            $this->assertNotFalse($iOwnerPos, "$sPath contains the owner header.");
            $this->assertNotFalse($iManagePos, "$sPath contains the manage trigger.");
            $this->assertNotFalse($iContentPos, "$sPath contains the content container.");
            $this->assertGreaterThan($iOwnerPos, $iManagePos, "$sPath places manage trigger inside the top owner header.");
            $this->assertLessThan($iContentPos, $iManagePos, "$sPath places manage trigger before item content (top-right).");
        }

        $this->assertStringNotContainsString('html[data-density="compact"] body:not(.bx-std) .bx-tl-item-owner', self::read('template/css/tailwind.css'), 'Feed headers own their top inset in both site densities.');
        $this->assertMatchesRegularExpression('/\.bx-tl-view-compact \.bx-tl-item-footer\s*\{\s*display: contents !important;\s*\}/', $sView, 'Compact rows place the footer controls in the grid.');
        $this->assertStringContainsString('.bx-artificer .bx-tl-item-owner .bx-tl-item-manage', $sView, 'Artificer pins the top-right manage trigger at concentric 12px insets.');
        $this->assertStringContainsString('.bx-artificer .bx-tl-item-footer .bx-tl-ia-counters .bx-vc-hidden', $sView, 'Artificer hides zero-count reaction icons inside footer counter pills.');
        $this->assertStringContainsString('var(--bx-color-embed, rgb(10 10 12 / 0.045))', $sView, 'Artificer styles shared entity and link embed wells with the borderless --bx-color-embed token.');
    }

    public function testInitialLoadAndFeedSwitchShareTheSameSkeleton(): void
    {
        $sDir = 'modules/boonex/timeline/template/';
        foreach (['block_async_timeline.html', 'block_views.html'] as $sTemplate) {
            $sHtml = self::read($sDir . $sTemplate);
            $this->assertStringContainsString('<bx_include_auto:feed_skeleton.html />', $sHtml);
            $this->assertStringNotContainsString('h-48', $sHtml);
        }

        $sSkeleton = self::read($sDir . 'feed_skeleton.html');
        $this->assertStringContainsString('bx-tl-view-timeline', $sSkeleton, 'The density switch applies to the placeholder too.');
        $this->assertStringContainsString('aria-busy="true"', $sSkeleton);
        $this->assertStringContainsString('bx-tl-skeleton-actions', self::read($sDir . 'feed_skeleton_card.html'));
    }

    public function testFullFeedKeepsTheSameCardGapAtEveryBreakpoint(): void
    {
        $sItem = self::read('modules/boonex/artificer/data/template/bx_timeline/item_timeline.html');
        $sWrapper = explode('>', $sItem, 2)[0];
        $this->assertStringContainsString(' pb-3 ', $sWrapper);
        $this->assertStringNotContainsString(':pb-', $sWrapper);
    }

    public function testFinishedFeedHasNoDisabledLoadMore(): void
    {
        bx_import('BxDolModule');
        $oModule = BxDolModule::getInstance('bx_timeline');
        if (!$oModule)
            $this->markTestSkipped('bx_timeline module is not installed.');

        $oTemplate = $oModule->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject', BxDolModuleProxy::class);

        $aParams = ['view' => BX_TIMELINE_VIEW_OUTLINE, 'type' => 'public', 'start' => 0, 'per_page' => 10];

        $s = $oTemplate->getLoadMore($aParams, true);
        $this->assertStringContainsString('<button class="bx-btn" onclick=', $s);
        $this->assertStringContainsString('display:block', $s);

        $s = $oTemplate->getLoadMore($aParams, false);
        $this->assertStringNotContainsString('<button', $s, 'Nothing more to load: no button at all.');
        $this->assertStringNotContainsString('bx-btn-disabled', $s);
        $this->assertStringContainsString('display:none', $s);
    }

    public function testTimelineMetaOmitsActionIconAndSizesRemainingIconsTo14px(): void
    {
        foreach ([
            'modules/boonex/artificer/data/template/bx_timeline/item_timeline.html',
            'modules/boonex/timeline/template/item_timeline.html',
        ] as $sPath) {
            $this->assertStringNotContainsString(
                '__item_icon__',
                self::read($sPath),
                "$sPath omits the redundant action icon to match NEO and item_outline.html."
            );
        }

        foreach ([
            'modules/boonex/timeline/template/css/view.css',
            'modules/boonex/artificer/data/template/bx_timeline/css/view.css',
        ] as $sPath) {
            $this->assertMatchesRegularExpression(
                '/\.bx-tl-item-meta \.sys-icon \{[^}]*width: 0\.875rem;[^}]*height: 0\.875rem;/',
                self::read($sPath),
                "$sPath sizes timeline meta icons to 14x14px (0.875rem)."
            );
        }

        $this->assertMatchesRegularExpression(
            '/\.bx-tl-item-meta i\.sys-icon:empty:not\(\[data-lucide\]\) \{\s*width: 0\.875rem;\s*height: 0\.875rem;\s*\}/',
            self::read('template/css/icons_lucide.css'),
            'icons_lucide.css reserves 14x14px for pre-swap timeline meta icons.'
        );
    }

    public function testTimelineLikeCounterHoverPaddingMatchesComments(): void
    {
        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertStringNotContainsString(
            '.bx-artificer .bx-tl-item-activity .bx-stl-mil-wo-gaps-sm .sys-action-element-holder + .sys-action-counter-holder',
            $sTailwind,
            'tailwind.css does not place timeline counter overrides inside @layer components where @layer utilities wins.'
        );

        $sView = self::read('modules/boonex/artificer/data/template/bx_timeline/css/view.css');
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-tl-item-activity \.bx-stl-mil-wo-gaps-sm \.sys-action-element-holder \+ \.sys-action-counter-holder \{\s*margin-left: 0;\s*margin-right: 0;\s*margin-inline-start: -0\.125rem;\s*padding-inline-end: 0\.5rem;\s*\}/',
            $sView,
            'Artificer timeline view.css uses an unlayered rule to override ltr:ml-2 / rtl:mr-2 / ml-2 and align Like counter gap (6px) and pill inline-end padding (8px) with Comments.'
        );
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-tl-item-activity \.bx-stl-mil-wo-gaps-sm \.sys-action-element-holder \+ \.sys-action-counter-holder:has\(> \.bx-vc-hidden\),\s*\.bx-artificer \.bx-tl-item-activity \.bx-stl-mil-wo-gaps-sm \.sys-action-element-holder \+ \.sys-action-counter-holder:empty \{\s*display: none;\s*\}/',
            $sView,
            'Artificer timeline view.css collapses hidden or empty action counter holders so zero-count buttons remain symmetric.'
        );
    }

    public function testNeoTimelineMetaIconsAreVerticallyCentered(): void
    {
        $sFeedParts = self::read('neo/packages/app/components/elements/feed-item-parts.js');
        $this->assertStringNotContainsString(
            'text-secondary-foreground py-0.5',
            $sFeedParts,
            'NEO timeline meta icons omit stray py-0.5 vertical padding that pushed inline SVGs down.'
        );

        $sIconsWeb = self::read('neo/packages/app/default/icons-svg.web.js');
        $this->assertStringContainsString(
            "display: 'inline-flex', alignItems: 'center', justifyContent: 'center'",
            $sIconsWeb,
            'NEO web inline Lucide icons center their SVG inside the wrapper span.'
        );
    }
}
