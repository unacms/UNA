<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Card Wave 2 (Browse Content & Profile Cards — UNA + NEO):
 * Verifies canvas-direct browse home pages (designbox_id = 0), 2-col Content Card
 * gallery view for Posts & Videos, idempotent SQL migrations, empty-state safety
 * on designbox_id = 0, unclipped card shadows, unified dark-frosted duration
 * capsules, photo/video snippet meta cleanup, Organizations Join + Follow ordering,
 * Profile/Group/Event/Space/Course/Job/Channel Showcase card parity, always-on
 * lightweight API connection counts, and NEO browse grid/empty-state parity.
 */
#[Group('units')]
class CardWave2BrowseConsolidationTest extends PHPUnit\Framework\TestCase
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

    public function testBrowseHomePagesUseCanvasDirectPrimaryBlocksAndGalleryForPostsAndVideos(): void
    {
        $aPosts = self::read('modules/boonex/posts/install/sql/enable.sql');
        $this->assertMatchesRegularExpression(
            "/'bx_posts_home',\s*1,\s*'bx_posts',\s*'',\s*'_bx_posts_page_block_title_recent_entries_view_extended',\s*0,.*browse_public.*s:7:\"gallery\"/",
            $aPosts
        );
        // Featured block remains in designbox_id = 11
        $this->assertMatchesRegularExpression(
            "/'bx_posts_home',\s*1,\s*'bx_posts',\s*'',\s*'_bx_posts_page_block_title_featured_entries_view_extended',\s*11,.*browse_featured/",
            $aPosts
        );

        $aVideos = self::read('modules/boonex/videos/install/sql/enable.sql');
        $this->assertMatchesRegularExpression(
            "/'bx_videos_home',\s*1,\s*'bx_videos',\s*'',\s*'_bx_videos_page_block_title_recent_entries_view_extended',\s*0,.*browse_public.*s:7:\"gallery\"/",
            $aVideos
        );
        $this->assertMatchesRegularExpression(
            "/'bx_videos_home',\s*1,\s*'bx_videos',\s*'',\s*'_bx_videos_page_block_title_featured_entries_view_extended',\s*11,.*browse_featured/",
            $aVideos
        );

        $aPersons = self::read('modules/boonex/persons/install/sql/enable.sql');
        $this->assertMatchesRegularExpression(
            "/'bx_persons_home',\s*1,\s*'bx_persons',\s*'_bx_persons_page_block_title_latest_profiles',\s*0,.*browse_recent_profiles/",
            $aPersons
        );
        $this->assertMatchesRegularExpression(
            "/'bx_persons_home',\s*1,\s*'bx_persons',\s*'_bx_persons_page_block_title_featured_profiles',\s*11,.*browse_featured/",
            $aPersons
        );

        $aOrgs = self::read('modules/boonex/organizations/install/sql/enable.sql');
        $this->assertMatchesRegularExpression(
            "/'bx_organizations_home',\s*1,\s*'bx_organizations',\s*'',\s*'_bx_orgs_page_block_title_latest_profiles',\s*0,.*browse_recent_profiles/",
            $aOrgs
        );
        $this->assertMatchesRegularExpression(
            "/'bx_organizations_home',\s*1,\s*'bx_organizations',\s*'',\s*'_bx_orgs_page_block_title_featured_profiles',\s*11,.*browse_featured/",
            $aOrgs
        );

        $aPhotos = self::read('modules/boonex/photos/install/sql/enable.sql');
        $this->assertMatchesRegularExpression(
            "/'bx_photos_home',\s*1,\s*'bx_photos',\s*'',\s*'_bx_photos_page_block_title_recent_entries',\s*0,.*browse_public.*s:7:\"gallery\"/",
            $aPhotos
        );
        $this->assertMatchesRegularExpression(
            "/'bx_photos_home',\s*1,\s*'bx_photos',\s*'',\s*'_bx_photos_page_block_title_featured_entries',\s*11,.*browse_featured/",
            $aPhotos
        );
    }

    public function testWave2SqlMigrationsExistWithValidHeadersAndIdempotentUpdates(): void
    {
        $aMigrations = [
            'tests/fixtures/rc5/modules/boonex/posts/migrations/2026120700_enable_browse_home_gallery_canvas.sql' => 'enable',
            'tests/fixtures/rc5/modules/boonex/persons/migrations/2026120700_enable_browse_home_canvas.sql' => 'enable',
            'tests/fixtures/rc5/modules/boonex/organizations/migrations/2026120700_enable_browse_home_and_card_actions.sql' => 'enable',
            'tests/fixtures/rc5/modules/boonex/photos/migrations/2026120700_enable_browse_home_and_card_meta.sql' => 'enable',
            'tests/fixtures/rc5/modules/boonex/photos/migrations/2026120701_app_card_meta.sql' => 'app',
            'tests/fixtures/rc5/modules/boonex/videos/migrations/2026120700_enable_browse_home_gallery_canvas.sql' => 'enable',
            'tests/fixtures/rc5/modules/boonex/videos/migrations/2026120701_app_card_meta.sql' => 'app',
        ];

        $sVersionFile = self::read('inc/version.inc.php');
        preg_match("/define\('BX_DOL_VERSION',\s*'([^']+)'\)/", $sVersionFile, $aMatch);
        $sCurrentVersion = $aMatch[1] ?? '';
        $this->assertNotEmpty($sCurrentVersion);

        foreach ($aMigrations as $sPath => $sScope) {
            $sSql = self::read($sPath);
            $this->assertStringContainsString('-- UNA-Migration-Min-System-Version: ' . $sCurrentVersion, $sSql, $sPath);
            $this->assertStringContainsString('-- UNA-Migration-Scope: ' . $sScope, $sSql, $sPath);
            $this->assertStringContainsString('UPDATE ', $sSql, $sPath);
            $this->assertStringNotContainsString('DELETE FROM', $sSql, $sPath . ' must never delete and reinsert rows.');
        }
    }

    public function testCanvasDirectEmptyStateAndCardShadowOverflowAreStyledCleanly(): void
    {
        $sCommon = self::read('modules/boonex/artificer/data/template/system/css/common.css');
        $this->assertStringContainsString('.bx-db-container.bx-dbc-nobg .bx-search-result-block-empty', $sCommon);
        $this->assertStringContainsString('border-radius: calc(1.25rem * var(--bx-radius-scale, 1));', $sCommon);
        $this->assertStringContainsString('.bx-db-container.bx-dbc-nobg .bx-base-text-unit-gallery-wrapper', $sCommon);

        $sArtificerText = self::read('modules/boonex/artificer/data/template/mod_text/css/main.css');
        $this->assertMatchesRegularExpression(
            '/\.bx-base-text-unit-gallery-wrapper\s+\.bx-base-text-unit-gallery\s*\{[^}]*overflow:\s*visible;/s',
            $sArtificerText
        );

        $sBaseText = self::read('modules/base/text/template/css/main.css');
        $this->assertMatchesRegularExpression(
            '/\.bx-base-text-unit-gallery-wrapper\s+\.bx-base-text-unit-gallery\s*\{[^}]*overflow:\s*visible;/s',
            $sBaseText
        );

        $sArtificerProfile = self::read('modules/boonex/artificer/data/template/mod_profile/css/main.css');
        $this->assertMatchesRegularExpression(
            '/\.bx-base-pofile-units-wrapper\s+\.bx-base-pofile-unit-with-cover\s*\{[^}]*overflow:\s*visible;/s',
            $sArtificerProfile
        );
    }

    public function testContentCardTemplatesDurationCapsulesAndPhotoVideoMetaAreHarmonized(): void
    {
        // Unified dark-frosted duration capsule across content cards, videos, and albums
        foreach ([
            'modules/base/general/template/css/unit_content_card.css',
            'modules/boonex/videos/template/css/main.css',
            'modules/boonex/albums/template/css/main.css',
        ] as $sCssPath) {
            $sCss = self::read($sCssPath);
            $this->assertStringContainsString('rgba(0, 0, 0, 0.70)', $sCss, $sCssPath);
            $this->assertStringContainsString('tabular-nums', $sCss, $sCssPath);
            $this->assertStringNotContainsString('rgba(255, 255, 255, 0.9)', $sCss, $sCssPath);
        }

        // Embed card moved off legacy ring-1 + red gradient onto 20px shadow-only Content Card
        $sEmbed = self::read('template/embed_card.html');
        $this->assertStringContainsString('bx-def-box bx-def-box-round-corners bx-def-color-bg-box', $sEmbed);
        $this->assertStringContainsString('aspect-video', $sEmbed);
        $this->assertStringContainsString('rounded-xl', $sEmbed);
        $this->assertStringNotContainsString('ring-1 ring-gray-200', $sEmbed);
        $this->assertStringNotContainsString('from-red-400', $sEmbed);

        // Album media cards use 8px outer pad + 12px concentric media radius
        foreach ([
            'modules/boonex/albums/template/unit_media.html',
            'modules/boonex/albums/template/unit_media_gallery.html',
        ] as $sPath) {
            $sHtml = self::read($sPath);
            $this->assertStringContainsString('bx-def-box bx-def-box-round-corners bx-def-color-bg-box p-2', $sHtml, $sPath);
            $this->assertStringContainsString('aspect-video rounded-xl overflow-hidden', $sHtml, $sPath);
            $this->assertStringNotContainsString('rounded-tl-md rounded-tr-md', $sHtml, $sPath);
        }

        // Video gallery card includes optional plain summary and extended card uses 12px 16:9 media
        $this->assertStringContainsString('bx-base-content-card-summary', self::read('modules/boonex/videos/template/unit_gallery.html'));
        $this->assertStringContainsString('aspect-video w-full rounded-xl object-cover', self::read('modules/boonex/videos/template/unit.html'));
        $this->assertStringContainsString('rounded-xl overflow-hidden', self::read('modules/base/text/template/unit.html'));

        // Photos & Videos retire 5-star ratings from snippet meta in favor of author + date
        $sPhotosEnable = self::read('modules/boonex/photos/install/sql/enable.sql');
        $this->assertMatchesRegularExpression("/'bx_photos_snippet_meta',\s*'bx_photos',\s*'author'.*2147483647,\s*1,\s*0,\s*1,\s*1\)/", $sPhotosEnable);
        $this->assertMatchesRegularExpression("/'bx_photos_snippet_meta',\s*'bx_photos',\s*'date'.*2147483647,\s*1,\s*0,\s*1,\s*2\)/", $sPhotosEnable);
        $this->assertMatchesRegularExpression("/'bx_photos_snippet_meta',\s*'bx_photos',\s*'rating'.*2147483647,\s*0,\s*0,\s*1,\s*3\)/", $sPhotosEnable);

        $sPhotosApp = self::read('modules/boonex/photos/install/sql/enable-app.sql');
        $this->assertStringContainsString("`set_name`='bx_photos_snippet_meta' AND `module`='bx_photos' AND `name`='author'", $sPhotosApp);
        $this->assertStringContainsString("`set_name`='bx_photos_snippet_meta' AND `module`='bx_photos' AND `name`='date'", $sPhotosApp);
        $this->assertStringNotContainsString("`set_name`='bx_photos_snippet_meta' AND `module`='bx_photos' AND `name`='rating'", $sPhotosApp);

        $sVideosEnable = self::read('modules/boonex/videos/install/sql/enable.sql');
        $this->assertMatchesRegularExpression("/'bx_videos_snippet_meta',\s*'bx_videos',\s*'author'.*2147483647,\s*1,\s*0,\s*1,\s*1\)/", $sVideosEnable);
        $this->assertMatchesRegularExpression("/'bx_videos_snippet_meta',\s*'bx_videos',\s*'date'.*2147483647,\s*1,\s*0,\s*1,\s*2\)/", $sVideosEnable);
        $this->assertMatchesRegularExpression("/'bx_videos_snippet_meta',\s*'bx_videos',\s*'rating'.*2147483647,\s*0,\s*0,\s*1,\s*3\)/", $sVideosEnable);

        // Organizations snippet meta places Follow (order 62) ahead of Add friend (order 65) after Join (55)
        $sOrgsEnable = self::read('modules/boonex/organizations/install/sql/enable.sql');
        $this->assertMatchesRegularExpression("/'bx_organizations_snippet_meta',\s*'bx_organizations',\s*'obj-subscriptions'.*,\s*62\)/", $sOrgsEnable);
        $this->assertMatchesRegularExpression("/'bx_organizations_snippet_meta',\s*'bx_organizations',\s*'obj-friends'.*,\s*65\)/", $sOrgsEnable);
    }

    public function testProfileAndContextShowcaseTemplatesUseCanonicalUnitCard(): void
    {
        $aTemplateFiles = [
            'modules/base/profile/classes/BxBaseModProfileTemplate.php',
            'modules/boonex/groups/classes/BxGroupsTemplate.php',
            'modules/boonex/events/classes/BxEventsTemplate.php',
            'modules/boonex/spaces/classes/BxSpacesTemplate.php',
            'modules/boonex/courses/classes/BxCoursesTemplate.php',
            'modules/boonex/jobs/classes/BxJobsTemplate.php',
            'modules/boonex/channels/classes/BxCnlTemplate.php',
        ];

        foreach ($aTemplateFiles as $sPath) {
            $sPhp = self::read($sPath);
            $this->assertMatchesRegularExpression(
                '/\$this->_aUnitCardTemplates\s*=\s*\[[^\]]*\'unit_with_cover_showcase\.html\'[^\]]*\]/',
                $sPhp,
                $sPath . ' must include unit_with_cover_showcase.html in $_aUnitCardTemplates.'
            );
        }

        // Base profile template preserves Flickity showcase classes when rendering showcase cards
        $sBaseProfile = self::read('modules/base/profile/classes/BxBaseModProfileTemplate.php');
        $this->assertStringContainsString("\$sTemplateName == 'unit_with_cover_showcase.html' ? \$this->_sUnitClassShowCase : \$this->_sUnitClassWithCover", $sBaseProfile);

        // Unit card CSS scopes non-showcase grid widths away from .bx-base-unit-showcase-wrapper
        $sUnitCardCss = self::read('modules/base/profile/template/css/unit_card.css');
        $this->assertStringContainsString('.bx-base-pofile-units-wrapper:not(.bx-base-unit-showcase-wrapper)', $sUnitCardCss);
        $this->assertStringContainsString('.bx-base-unit-showcase-wrapper .bx-base-pofile-unit-with-cover.bx-base-pofile-card', $sUnitCardCss);
    }

    public function testGuestCardCountersAndEmptyRowsReserveTheMiniControlHeight(): void
    {
        $sCss = self::read('modules/base/profile/template/css/unit_card.css');
        foreach (['a.bx-conn-counter', 'ul.bx-menu-custom.bx-menu-custom-hor::before'] as $sTarget) {
            $this->assertMatchesRegularExpression(
                '/\.bx-user-unauthorized [^{}]*\.bx-base-pofile-card [^{}]*' . preg_quote($sTarget, '/') . '\s*\{[^}]*min-height:\s*var\(--bx-control-mini\);/',
                $sCss
            );
        }
    }

    public function testUnaApiAlwaysPopulatesLightweightConnectionCountsWhileGatingAvatarLists(): void
    {
        $sProfileMod = self::read('modules/base/profile/classes/BxBaseModProfileModule.php');
        $this->assertStringNotContainsString(
            "if(getParam('sys_api_conn_in_prof_units') == 'on' && \$oProfile !== false)",
            $sProfileMod,
            'Lightweight friends_count / followers_count must not be gated behind sys_api_conn_in_prof_units.'
        );
        $this->assertStringContainsString("\$bIncludeConnLists = getParam('sys_api_conn_in_prof_units') == 'on';", $sProfileMod);
        $this->assertStringContainsString("if(\$bIncludeConnLists)\n                    \$aResult['friends_list']", $sProfileMod);
        $this->assertStringContainsString("if(\$bIncludeConnLists)\n                        \$aResult['mutual_friends_list']", $sProfileMod);
        $this->assertStringContainsString("if(\$bIncludeConnLists)\n                    \$aResult['followers_list']", $sProfileMod);

        $sGroupsMod = self::read('modules/base/groups/classes/BxBaseModGroupsModule.php');
        $this->assertStringNotContainsString(
            "if(getParam('sys_api_conn_in_prof_units') == 'on' && !empty(\$CNF['OBJECT_CONNECTIONS'])",
            $sGroupsMod,
            'Lightweight members_count must not be gated behind sys_api_conn_in_prof_units.'
        );
        $this->assertStringContainsString("if(getParam('sys_api_conn_in_prof_units') == 'on')\n                    \$aResult['members_list']", $sGroupsMod);
    }

    public function testNeoWave2ParityAndEmptyStateAndVirtuosoGridFixesAreWired(): void
    {
        $sPostsUnit = self::read('neo/packages/app/components/units/content-list/bx-posts.js');
        $this->assertStringContainsString('Units.Small = Units.Base;', $sPostsUnit);
        $this->assertStringNotContainsString('UnitAuthor', $sPostsUnit);

        $sFlush = self::read('neo/packages/app/components/units/flush-list.js');
        foreach (['bx_channels', 'bx_courses', 'bx_jobs'] as $sMod) {
            $this->assertStringContainsString("'" . $sMod . "'", $sFlush);
        }

        $sFunctions = self::read('neo/packages/app/default/functions.js');
        $this->assertStringContainsString('resolveLayoutForList(endpoint, unitMode)', $sFunctions);

        $sUniListWeb = self::read('neo/packages/app/ui/atoms/unilist/index.web.tsx');
        $this->assertStringContainsString('shouldTriggerGridRemeasure', $sUniListWeb);
        $this->assertStringContainsString('virtuosoComponents', $sUniListWeb);

        $sEmptyState = self::read('neo/packages/app/ui/molecules/misc/empty-state.tsx');
        $this->assertStringContainsString("if (!fromSkeletons) {\n            wordsOpacity.setValue(1);", $sEmptyState);

        $sReduceMotion = self::read('neo/packages/app/lib/hooks/use-reduce-motion.ts');
        $this->assertStringContainsString("window.matchMedia('(prefers-reduced-motion: reduce)')", $sReduceMotion);

        foreach ([
            'neo/packages/app/ui/molecules/sections/conductor/shared-ui.js',
            'neo/packages/app/components/elements/browse.js',
            'neo/packages/app/components/elements/browse-list.js',
        ] as $sPath) {
            $sJs = self::read($sPath);
            $this->assertStringContainsString('shouldShowEmptyState', $sJs, $sPath);
            $this->assertStringContainsString('resolveBrowseEmptyState', $sJs, $sPath);
        }
    }
}
