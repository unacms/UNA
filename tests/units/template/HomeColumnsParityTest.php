<?php

/**
 * Members' home on the site and in NEO: equal side columns (top area, then 1/4 : 1/2 : 1/4), the feed before the side
 * column on phones, and a shared left menu, Profile stats, which NEO draws from UNA's data with its own profile
 * row only for an older UNA.
 */
class HomeColumnsParityTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testNewSitesGetTheEqualColumnsLayout(): void
    {
        $s = self::read('install/sql/system.sql');

        $this->assertMatchesRegularExpression("/\n\(15, 'top_area_bar_content_bar', [^\n]*, 4\),/", $s);
        $this->assertStringContainsString("(15, 1, 'top', '1'), (15, 2, 'left', '1/4'), (15, 3, 'center', '1/2'), (15, 4, 'right', '1/4')", $s);
        $this->assertMatchesRegularExpression("/\n\('sys_home', 'home', [^\n]*?'system', 2, 15, 'sys_homepage_submenu'/", $s);
        $this->assertDoesNotMatchRegularExpression("/\n\('sys_home', [5-9],/", $s, 'No home block in a cell the layout lacks.');
        $this->assertStringNotContainsString('_sys_page_block_title_system_profile_menu_apps', $s, 'No apps-only profile menu: the apps get the site\'s block.');
    }

    public function testTimelineOutlineComesUnplaced(): void
    {
        $s = self::read('modules/boonex/timeline/install/sql/enable.sql');
        $this->assertMatchesRegularExpression("/SET @iPBCellHome = 0;\nSET @iPBOrderHome = [^\n]*\nINSERT INTO `sys_pages_blocks`[^\n]*\n\('sys_home', @iPBCellHome, 'bx_timeline', '_bx_timeline_page_block_title_system_view_home_outline'/", $s);
        $this->assertStringNotContainsString('SET @iPBCellHome = 5;', $s);
    }

    public function testPhonesShowTheFeedBeforeTheSideColumn(): void
    {
        $s = self::read('template/layout_top_area_bar_content_bar.html');

        $this->assertMatchesRegularExpression('/bx-layout-bcb-bar1 [^"]*\bmd:w-1\/4\b[^"]*\border-2 md:order-1\b/', $s);
        $this->assertMatchesRegularExpression('/<div class="max-w-full md:w-3\/4 [^"]*\border-1"/', $s);
        $this->assertMatchesRegularExpression('/bx-layout-bcb-content [^"]*\blg:w-2\/3\b/', $s, 'The center is half the page: 2/3 of 3/4.');
        $this->assertMatchesRegularExpression('/bx-layout-bcb-bar2 [^"]*\blg:w-1\/3\b/', $s, 'The right column is a quarter: 1/3 of 3/4.');
    }

    public function testAppsGetTheSitesLeftBlock(): void
    {
        $s = self::read('modules/system/install/sql/enable-app-pages.sql');

        $this->assertStringContainsString("SET @iHomeProfileStats = (SELECT `id` FROM `sys_pages_blocks` WHERE `object`='sys_home' AND `module`='system' AND `cell_id`=2 AND `title`='_sys_page_block_title_profile_stats' ORDER BY `order` LIMIT 1);\nUPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `id`=@iHomeProfileStats;", $s);
        $this->assertStringContainsString("SET `active_api`=0 WHERE `object`='sys_home' AND `module`='system' AND `title_system`='_sys_page_block_title_system_profile_menu_apps' AND @iHomeProfileStats IS NOT NULL;", $s, 'A site that skipped the app migration (sync_app off) gets no second menu when it turns sync on.');
        $this->assertStringContainsString("UPDATE `sys_pages_blocks` SET `config_api`='{\"designbox\": {\"bg\": true, \"padding\": true, \"title\": false}}' WHERE `object`='sys_home' AND `module`='system' AND `cell_id`=2 AND `title`='_sys_page_block_title_profile_stats';", $s);
        $this->assertStringNotContainsString("AND `title`='_sys_page_block_title_profile_menu';", $s);
    }

    public function testHomeSidebarBlocksUseSiteVisibilityWhenAppsAreConfigured(): void
    {
        foreach ([
            ['system', '_sys_page_block_title_sys_recom_subscriptions', 'modules/system/install/sql/enable-app-pages.sql'],
            ['bx_reputation', '_bx_reputation_page_block_title_leaderboard', 'modules/boonex/reputation/install/sql/enable-app.sql'],
            ['bx_reputation', '_bx_reputation_page_block_title_system_summary', 'modules/boonex/reputation/install/sql/enable-app.sql'],
        ] as [$sModule, $sTitle, $sFile]) {
            $sWhere = "WHERE `object`='sys_home' AND `module`='$sModule' AND `title_system`='$sTitle'";
            $sSql = self::read($sFile);
            $this->assertStringContainsString("SET `active_api`=`active` $sWhere;", $sSql);
            $this->assertDoesNotMatchRegularExpression("/SET `active_api`=[01] $sWhere/", $sSql);
        }
    }

    public function testReputationHomeBlocksUseTheSamePositionsOnInstall(): void
    {
        $sSql = self::read('modules/boonex/reputation/install/sql/enable.sql');
        $this->assertStringContainsString('SET @iPBCellHome = 2;', $sSql);
        $this->assertStringContainsString("('sys_home', @iPBCellHome, @sName, '_bx_reputation_page_block_title_system_summary'", $sSql);
        $this->assertStringContainsString("SELECT 'sys_home', 4, 'bx_reputation', '_bx_reputation_page_block_title_leaderboard', '_bx_reputation_page_block_title_leaderboard', 11, 'compact', ''", $sSql);
        // The module installer joins trimmed lines without inserting spaces.
        $sJoined = implode('', array_map('trim', explode("\n", $sSql)));
        $this->assertStringContainsString("get_home_leaders\";}', 0, 0, 1, -1 FROM `sys_pages_blocks` s WHERE s.`object`='sys_home'", $sJoined);
        $this->assertStringContainsString('lg:pb-4 gap-4 fixed', self::read('neo/packages/app/components/page-layout/home.js'));
    }

    public function testProfileStatsAnswersTheAppsWithData(): void
    {
        $sCore = self::read('template/scripts/BxBaseServiceProfiles.php');
        $this->assertMatchesRegularExpression("/\\\$aMenu\['profile'\] = array_merge\(BxDolProfile::getData\(\\\$oProfile, \['with_online' => true\]\), \[/", $sCore);
        $this->assertStringContainsString("return [bx_api_get_block('profile_menu', \$aMenu)];", $sCore);
        $this->assertStringNotContainsString("bx_api_get_block ('profile_avatar', \$oProfile->getData(), ['id' => 1])", $sCore, 'No profile_avatar item: older apps have no element for it.');

        $sArtificer = self::read('modules/boonex/artificer/data/template/system/scripts/BxTemplServiceProfiles.php');
        $this->assertMatchesRegularExpression("/function serviceProfileStats \(\\\$iProfileId = 0\)\s*\{\s*\/\/[^\n]*\n\s*if \(bx_is_api\(\)\)\s*\{\s*return parent::serviceProfileStats\(\\\$iProfileId\);/", $sArtificer, 'Artificer\'s markup override leaves the apps\' data to the core.');
    }

    public function testNeoDrawsTheProfileFromUna(): void
    {
        $sMenu = self::read('neo/packages/app/components/elements/profile-menu.tsx');
        $this->assertStringContainsString('profile?: ProfileMenuProfile;', $sMenu);
        $this->assertStringContainsString('{data?.profile && hasMenuProfile(data) ? <ProfileMenuHeader profile={data.profile} /> : null}', $sMenu);
        $this->assertStringContainsString('{profile.online ? (', $sMenu, 'The online dot on the picture, as on the site.');

        $sHome = self::read('neo/packages/app/components/page-layout/home.js');
        $this->assertStringContainsString("item?.type === 'profile_menu' && hasMenuProfile(item?.data)", $sHome);
        $this->assertStringContainsString("{appSetting('layout', 'show_profile_info') && currentUser && !profileFromUna && (", $sHome, 'NEO\'s own profile row stays for an older UNA only.');
    }

    public function testTheProfileRowIsAMenuRowWithASubtitle(): void
    {
        // The site: a 44px row, the 32px picture 8px before the text, the name as the rows' labels over a 12px line.
        $sRow = self::read('modules/boonex/artificer/data/template/system/profile_stats.html');
        $this->assertStringContainsString('bx-profile-avatar-cnt bx-stl-mil-hover group relative flex items-center gap-2 px-2 py-1', $sRow);
        $this->assertStringContainsString('bx-pa-info-cnt flex flex-col justify-center h-9', $sRow, '20px and 16px lines in a 44px row.');
        $this->assertStringContainsString('bx-pai-line text-sm leading-5 font-semibold', $sRow, 'The name is as big as the labels under it.');
        $this->assertStringContainsString('bx-pai-line bx-pai-acl flex items-center gap-1 text-xs leading-4', $sRow);
        $this->assertStringNotContainsString('onclick=', $sRow, 'The row is reached by a link, not a script on a div.');
        $this->assertStringContainsString('<a class="bx-pa-link" href="__profile_url__">__profile_title__</a>', $sRow);
        $this->assertStringContainsString('<div class="bx-pa-img relative flex-none" inert>', $sRow, 'One tab stop: the picture\'s own link is inert.');
        $sTw = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('body:not(.bx-std) .bx-profile-stats .bx-profile-avatar-cnt:has(.bx-pa-link:focus-visible) {', $sTw, 'The row draws the focus ring.');

        $sCss = self::read('modules/boonex/artificer/data/template/system/css/general.css');
        $this->assertMatchesRegularExpression('/\.bx-profile-stats \.bx-pa-img p\.bx-base-pofile-unit-thumb\.bx-def-thumb-size \{\s*font-size: 0\.875rem;/', $sCss, 'The 32px picture\'s letter is 14px, as NEO\'s.');
        $this->assertMatchesRegularExpression('/\.bx-profile-stats \.bx-pa-img \.bx-base-pofile-unit-online \{\s*right: 0;\s*bottom: 0;/', $sCss, 'The online dot on the picture\'s rim.');

        // NEO: the same row, the membership through the badge's chipless `inline` size.
        $sMenu = self::read('neo/packages/app/components/elements/profile-menu.tsx');
        $this->assertStringContainsString('controlSize="regular"', $sMenu);
        $this->assertStringContainsString('text-sm leading-5 font-semibold truncate', $sMenu);
        $this->assertStringContainsString('size="inline"', $sMenu);
        $this->assertStringContainsString('variant="muted"', $sMenu);

        $sBadges = self::read('neo/packages/app/settings/theme/badges.js');
        $this->assertMatchesRegularExpression("/inline: \{\s*padding: ' ',\s*wide_padding: ' ',/", $sBadges, 'No chip padding: the text starts under the name.');
        $this->assertStringContainsString("text: ' text-xs leading-4 ',", $sBadges);
    }

    public function testMigrationsCarryItToInstalledSites(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120450_install_home_equal_columns.sql');
        $this->assertStringContainsString("WHERE `object` = 'sys_home' AND `layout_id` = @iHomeLayoutOld AND @iHomeLayoutNew IS NOT NULL", $s, 'Only a home on the old default layout.');
        $this->assertStringContainsString("`cell_id` > @iHomeCellsNew AND (`active` = 1 OR `active_api` = 1)", $s, 'Not where a block shows in the bottom area.');

        $s = self::read('tests/fixtures/rc5/migrations/2026120460_app_home_profile_stats.sql');
        $this->assertStringContainsString("AND `cell_id` = 2 AND `active` = 1 AND `title` = '_sys_page_block_title_profile_stats'", $s, 'Only where the site still shows Profile stats on the left.');
    }
}
