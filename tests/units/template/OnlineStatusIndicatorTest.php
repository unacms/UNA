<?php

/**
 * Verifies the unified online status indicator size ladder and presence rules across
 * UNA PHP/Artificer, Messenger, and NEO:
 * - Small / regular avatars (32px-40px): 12px total (0.75rem, 8px green core + 2px surface ring)
 * - Medium / large unit avatars (44px-56px, profile cards, Messenger convos): 14px total (0.875rem, 10px core + 2px ring)
 * - Cover avatars (80px+): 16px total (1rem, 12px core + 2px ring)
 * - Own-chrome avatars (Create Post collapsed trigger, active header, Timeline composer) hide the redundant dot.
 */
class OnlineStatusIndicatorTest extends BxDolTestCase
{
    private static function read(string $sPath, bool $bNormalizeEol = true): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return $bNormalizeEol ? str_replace("\r\n", "\n", $s) : $s;
    }

    public function testCompiledTailwindHasUnifiedOnlineIndicatorLadderAndHidesComposerChrome(): void
    {
        $sMaxCss = self::read('scripts/tailwind.max.css', false);

        // Base small/regular avatar dot: 12px (0.75rem) border-box with 2px solid cutout ring and no legacy inset box-shadow.
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-base-pofile-unit-online\{[^}]*box-sizing:border-box;height:\.75rem;width:\.75rem;[^}]*border-width:2px;border-style:solid;[^}]*background-color:rgb\(34 197 94/',
            $sMaxCss,
            'Compiled tailwind.max.css defines the unified 12px (0.75rem) border-2 online indicator.'
        );
        $this->assertStringContainsString(
            '.bx-artificer .bx-base-pofile-unit-online{box-shadow:none}',
            $sMaxCss,
            'Compiled tailwind.max.css clears base profile main.css inset box-shadow.'
        );
        $this->assertStringContainsString(
            '.bx-artificer .bx-base-pofile-unit-online:is(.dark *){--tw-border-opacity:1;border-color:rgb(39 39 42/var(--tw-border-opacity,1))}',
            $sMaxCss,
            'Compiled tailwind.max.css uses #27272a surface cutout in dark mode.'
        );

        // Medium/large unit avatars (44px-56px): 14px (0.875rem) total.
        $this->assertStringContainsString(
            '.bx-artificer .bx-base-pofile-unit-with-cover .bx-base-pofile-unit-online{height:.875rem;width:.875rem}',
            $sMaxCss,
            'Profile cards and units with cover use the 14px (0.875rem) medium online dot.'
        );
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-messenger-jots-snip \.bx-messenger-status\{[^}]*box-sizing:border-box;height:\.875rem;width:\.875rem;border-width:2px;border-style:solid;/',
            $sMaxCss,
            'Messenger conversation rows align to the 14px (0.875rem) border-2 online dot.'
        );
        $this->assertStringContainsString(
            '.bx-artificer .bx-messenger-jots-snip .bx-messenger-status.online{--tw-bg-opacity:1;background-color:rgb(34 197 94/var(--tw-bg-opacity,1))}',
            $sMaxCss,
            'Messenger online status uses the same green-500 fill as UNA and NEO.'
        );

        // Cover avatars (80px+): 16px (1rem) total.
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-base-pofile-cover-thumb \.bx-base-pofile-unit-online\{[^}]*height:1rem;width:1rem\}/',
            $sMaxCss,
            'Cover avatars use the 16px (1rem) large online dot.'
        );

        // Own-chrome Create Post and Timeline composer avatars hide the redundant online dot.
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.sys-create-post-form \.sys-cpf-user \.bx-base-pofile-unit-online[^{]*\{display:none\}/',
            $sMaxCss,
            'Collapsed Create Post trigger hides the author online dot.'
        );
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.sys-cpf-author \.bx-base-pofile-unit-online[^{]*\{display:none\}/',
            $sMaxCss,
            'Expanded Create Post header hides the author online dot.'
        );
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-tl-composer-author \.bx-base-pofile-unit-online[^{]*\{display:none\}/',
            $sMaxCss,
            'Standalone Timeline composer header hides the author online dot.'
        );
    }

    public function testArtificerProfileStatsDoesNotEnlargeOnlineDot(): void
    {
        $sGeneral = self::read('modules/boonex/artificer/data/template/system/css/general.css');

        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-profile-stats \.bx-pa-img \.bx-base-pofile-unit-online \{\s*right: 0;\s*bottom: 0;\s*border-color: #fafafa;/',
            $sGeneral,
            'Profile stats online dot only adjusts surface border-color and keeps base 12px border-box size.'
        );
        $this->assertMatchesRegularExpression(
            '/html\.dark \.bx-artificer \.bx-profile-stats \.bx-pa-img \.bx-base-pofile-unit-online \{\s*border-color: #18181b;\s*\}/',
            $sGeneral,
            'Dark mode profile stats online dot adjusts border-color to #18181b without adding an outer box-shadow.'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.bx-profile-stats \.bx-pa-img \.bx-base-pofile-unit-online \{[^}]*(?:box-shadow|width|height):/',
            $sGeneral,
            'Profile stats online dot does not override width, height, or add an outer box-shadow ring.'
        );
    }

    public function testCreatePostTimelineAndMessengerSourceCssStayAligned(): void
    {
        $sCreatePost = self::read('template/css/create_post.css');
        $this->assertStringContainsString('.sys-create-post-form .sys-cpf-user .bx-base-pofile-unit-online', $sCreatePost);
        $this->assertStringContainsString('.sys-cpf-author .bx-base-pofile-unit-online', $sCreatePost);

        $sTimelinePost = self::read('modules/boonex/timeline/template/css/post.css');
        $this->assertStringContainsString('.bx-tl-composer-author .bx-base-pofile-unit-online', $sTimelinePost);

        $sMessenger = self::read('modules/boonex/messenger/template/css/tailwind/components/lot-briefs.css');
        $this->assertStringContainsString('@apply bg-green-500;', $sMessenger);
        $this->assertStringContainsString('h-3.5 w-3.5 box-border rounded-full border-2 border-solid border-white dark:border-[#27272a]', $sMessenger);
    }

    public function testNeoOnlineIndicatorsMatchCanonicalSizeLadder(): void
    {
        $sProfileMenu = self::read('neo/packages/app/components/elements/profile-menu.tsx');
        $this->assertStringContainsString(
            'w-3 h-3 rounded-full bg-green border-2 border-card',
            $sProfileMenu,
            'NEO profile menu online dot uses 12px (w-3 h-3) with 2px border-card cutout.'
        );
        $this->assertStringNotContainsString(
            'w-2.5 h-2.5 rounded-full bg-green',
            $sProfileMenu,
            'NEO profile menu no longer uses the undersized 10px (w-2.5 h-2.5) online dot.'
        );

        $sConvosItem = self::read('neo/packages/app/components/elements/chat/parts/convos-list-item.tsx');
        $this->assertStringContainsString(
            'w-3.5 h-3.5 rounded-full bg-green border-2 border-card',
            $sConvosItem,
            'NEO Messenger conversation rows keep the 14px (w-3.5 h-3.5) border-2 online dot.'
        );
    }

    public function testNeoOnlineIndicatorsCoverPeopleCardsFeedAuthorsAndProfileCover(): void
    {
        $sProfile = self::read('neo/packages/app/ui/molecules/profile/profile.js');
        $this->assertStringContainsString("base: 'w-3 h-3'", $sProfile, 'Profile atom maps small/base avatars to the 12px online dot.');
        $this->assertStringContainsString("xl: 'w-3.5 h-3.5'", $sProfile, 'Profile atom maps medium/large avatars to the 14px online dot.');
        $this->assertStringContainsString("'3xl': 'w-4 h-4'", $sProfile, 'Profile atom maps cover avatars to the 16px online dot.');
        $this->assertStringContainsString(
            'const showOnlineDot = Boolean(oProps.showOnline && Number(oProps.online))',
            $sProfile,
            'Profile atom only draws the online dot when a caller explicitly opts in with showOnline.'
        );

        $sFeedParts = self::read('neo/packages/app/components/elements/feed-item-parts.js');
        $this->assertMatchesRegularExpression(
            '/<Profile\s+\{\.\.\.dataIcon\}\s+displayType="unit"\s+displaySize="base"\s+showOnline/',
            $sFeedParts,
            'NEO Feed Author opts in to the 12px online dot on its base avatar.'
        );

        $sHelpers = self::read('neo/packages/app/components/units/helpers.js');
        $this->assertStringContainsString(
            'absolute bottom-0 end-0 sm:bottom-2 sm:end-2 w-3.5 h-3.5 rounded-full bg-green border-2 border-card',
            $sHelpers,
            'NEO People cards render the 14px online dot at bottom-0 end-0 (mobile circle) and bottom-2 end-2 (sm+ square).'
        );

        $sCover = self::read('neo/packages/app/components/elements/covers/cover-elements.js');
        $this->assertStringContainsString(
            'showOnline',
            $sCover,
            'NEO Profile cover renders the online indicator on the cover avatar.'
        );
        $this->assertStringContainsString(
            "const expandedOnlineDotClassName = allowEdit\n            ? 'bottom-1.5 start-1.5 lg:bottom-4 lg:start-4'\n            : 'bottom-1.5 end-1.5 lg:bottom-4 lg:end-4'",
            $sCover,
            'NEO Profile cover avoids colliding with the bottom-end edit camera button on own profiles.'
        );
    }
}
