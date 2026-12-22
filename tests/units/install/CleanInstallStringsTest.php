<?php

/**
 * Found by crawling the pages of a clean install:
 * - keys that pages show untranslated (the followed lists of events, groups and jobs, the Marketplace category list,
 *   /payment-join, the Feedback module's actions in Studio > Timeline > Settings);
 * - wording: the Guest follow button, the API module's tile and help, the album name field, the archived filter in
 *   Manage, the payment settings link, the create profile titles;
 * - Create event: no member is preselected for invitation and the page has one heading.
 * Each language change comes with a migration for installed sites, the Russian one in the language module.
 */
class CleanInstallStringsTest extends BxDolTestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private const MIGRATION = '2026121145';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    private static function string(string $sXml, string $sKey): string
    {
        if (!preg_match('#<string(?:_add|_upd)? name="' . preg_quote($sKey, '#') . '"[^>]*><!\[CDATA\[(.*?)\]\]>#s', $sXml, $m))
            self::fail($sKey . ' is missing.');

        return $m[1];
    }

    private static function ruMigration(string $sName): string
    {
        $aFiles = glob(self::ROOT . 'tests/fixtures/rc5/modules/boonex/russian/migrations/20261211??_install_' . $sName . '_ru.xml');
        if (count($aFiles) != 1)
            self::fail('The Russian migration ' . $sName . ' is missing.');

        return str_replace("\r\n", "\n", file_get_contents($aFiles[0]));
    }

    private function assertString(string $sExpected, string $sPath, string $sKey): void
    {
        $this->assertSame($sExpected, self::string(self::read($sPath), $sKey), $sPath);
    }

    /**
     * The keys of the lists the crawl found untranslated are in the module's language file.
     */
    public function testKeysUsedByClassesExist(): void
    {
        $aKeys = [
            'events' => ['BxEventsSearchResult', '_bx_events_page_title_followed_entries'],
            'groups' => ['BxGroupsSearchResult', '_bx_groups_page_title_followed_entries'],
            'jobs' => ['BxJobsSearchResult', '_bx_jobs_page_title_followed_entries'],
            'market' => ['BxMarketSearchResult', '_bx_market_page_title_browse_category'],
            'spaces' => ['BxSpacesSearchResult', '_bx_spaces_page_title_browse_category'],
        ];

        foreach ($aKeys as $sModule => [$sClass, $sKey]) {
            $this->assertStringContainsString("_t('" . $sKey . "'", self::read('modules/boonex/' . $sModule . '/classes/' . $sClass . '.php'), $sClass);
            $this->assertStringContainsString('name="' . $sKey . '"', self::read('modules/boonex/' . $sModule . '/install/langs/en.xml'), $sModule);
        }
        $this->assertStringNotContainsString('_bx_market_page_title_browse_by_category', self::read('modules/boonex/market/classes/BxMarketSearchResult.php'));

        foreach (['market' => 'BxMarketSearchResult', 'spaces' => 'BxSpacesSearchResult'] as $sModule => $sClass) {
            $sCode = self::read('modules/boonex/' . $sModule . '/classes/' . $sClass . '.php');
            $this->assertDoesNotMatchRegularExpression("#_t\('_bx_[a-z]+_page_title_browse_category'\)#", $sCode, 'The title gets the category for its {0}.');
        }
    }

    public function testFollowedListTitles(): void
    {
        foreach (['events' => ['Events', 'Followed events', 'Отслеживаемые события'], 'groups' => ['Groups', 'Followed groups', 'Отслеживаемые группы'], 'jobs' => ['Jobs', 'Followed jobs', 'Отслеживаемые задания']] as $sModule => [$sCategory, $sEn, $sRu]) {
            $sKey = '_bx_' . $sModule . '_page_title_followed_entries';
            $this->assertString($sEn, 'modules/boonex/' . $sModule . '/install/langs/en.xml', $sKey);
            $this->assertString($sEn, 'tests/fixtures/rc5/modules/boonex/' . $sModule . '/migrations/' . self::MIGRATION . '_install_followed_title_archived_filter_en.xml', $sKey);
            $this->assertString($sRu, 'modules/boonex/russian/data/langs/bx_' . $sModule . '/ru.xml', $sKey);

            $sRuMigration = self::ruMigration($sModule . '_followed_title_archived_filter');
            $this->assertSame($sRu, self::string($sRuMigration, $sKey));
            $this->assertStringContainsString('category="' . $sCategory . '"', $sRuMigration);
        }
    }

    public function testPaymentJoinErrors(): void
    {
        $sCode = self::read('modules/boonex/payment/classes/BxPaymentJoin.php');
        preg_match_all("#_sLangsPrefix \. '([a-z_]+)'#", $sCode, $m);
        $this->assertNotEmpty($m[1]);

        $sEn = self::read('modules/boonex/payment/install/langs/en.xml');
        $sRu = self::read('modules/boonex/russian/data/langs/bx_payment/ru.xml');
        foreach (array_unique($m[1]) as $sSuffix) {
            $this->assertStringContainsString('name="_bx_payment_' . $sSuffix . '"', $sEn, $sSuffix);
            $this->assertStringContainsString('name="_bx_payment_' . $sSuffix . '"', $sRu, $sSuffix);
        }

        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/payment/migrations/' . self::MIGRATION . '_install_join_errors_en.xml');
        $sRuMigration = self::ruMigration('payment_join_errors');
        foreach (['_bx_payment_err_not_allowed', '_bx_payment_err_not_processed'] as $sKey) {
            $this->assertSame(self::string($sEn, $sKey), self::string($sMigration, $sKey));
            $this->assertSame(self::string($sRu, $sKey), self::string($sRuMigration, $sKey));
        }
        $this->assertStringContainsString('category="Payment"', $sRuMigration);
    }

    /**
     * Studio > Timeline > Settings names an action by _<unit>_alert_action_<action>, else _bx_timeline_alert_action_<action>.
     */
    public function testFeedbackActionsHaveTimelineTitles(): void
    {
        $sCode = self::read('modules/boonex/feedback/classes/BxFdbModule.php');
        $this->assertSame(1, preg_match('#function serviceGetTimelineData\(\)(.*?)\n    }#s', $sCode, $m));
        preg_match_all("#'type' => 'insert', 'alert_unit' => \\\$sModule, 'alert_action' => '([a-z_]+)'#", $m[1], $a);
        $this->assertSame(['added_question', 'added_answer'], $a[1]);

        $sFeedback = self::read('modules/boonex/feedback/install/langs/en.xml');
        $sTimeline = self::read('modules/boonex/timeline/install/langs/en.xml');
        $sTimelineRu = self::read('modules/boonex/russian/data/langs/bx_timeline/ru.xml');
        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/timeline/migrations/' . self::MIGRATION . '_install_feedback_actions_en.xml');
        $sRuMigration = self::ruMigration('timeline_feedback_actions');
        foreach ($a[1] as $sAction) {
            if (strpos($sFeedback, 'name="_bx_feedback_alert_action_' . $sAction . '"') !== false)
                continue;

            $sKey = '_bx_timeline_alert_action_' . $sAction;
            $this->assertSame(self::string($sTimeline, $sKey), self::string($sMigration, $sKey));
            $this->assertSame(self::string($sTimelineRu, $sKey), self::string($sRuMigration, $sKey));
        }
        $this->assertStringContainsString('category="Timeline"', $sRuMigration);
    }

    public function testGuestFollowButton(): void
    {
        $sKey = '_bx_anon_follow_txt_button';
        $this->assertString('Follow anonymously', 'modules/boonex/anon_follow/install/langs/en.xml', $sKey);
        $this->assertString('Follow anonymously', 'tests/fixtures/rc5/modules/boonex/anon_follow/migrations/' . self::MIGRATION . '_install_follow_button_en.xml', $sKey);
    }

    public function testApiModuleTileAndHelp(): void
    {
        $sLang = self::read('modules/boonex/api/install/langs/en.xml');
        $sSystem = self::read('modules/boonex/english/data/langs/system/en.xml');
        $this->assertNotSame(self::string($sSystem, '_adm_wgt_cpt_api'), self::string($sLang, '_bx_api'), 'Two Studio tiles with the same name.');
        $this->assertStringNotContainsString(' oly ', self::string($sLang, '_bx_api_help'));

        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/api/migrations/' . self::MIGRATION . '_install_tile_help_en.xml');
        foreach (['_bx_api', '_bx_api_help'] as $sKey)
            $this->assertSame(self::string($sLang, $sKey), self::string($sMigration, $sKey));
    }

    public function testAlbumNameFieldIsTitle(): void
    {
        $sLang = self::read('modules/boonex/albums/install/langs/en.xml');
        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/albums/migrations/' . self::MIGRATION . '_install_title_field_en.xml');
        foreach (['_bx_albums_form_entry_input_sys_title', '_bx_albums_form_entry_input_title', '_bx_albums_form_entry_input_title_err'] as $sKey) {
            $this->assertStringStartsWith('Title', self::string($sLang, $sKey));
            $this->assertSame(self::string($sLang, $sKey), self::string($sMigration, $sKey));
        }
    }

    public function testArchivedFilter(): void
    {
        foreach (['channels' => 'Channels', 'courses' => 'Courses', 'events' => 'Events', 'groups' => 'Groups', 'jobs' => 'Jobs', 'spaces' => 'Spaces'] as $sModule => $sCategory) {
            $sKey = '_bx_' . $sModule . '_grid_filter_item_title_adm_hidden';
            $this->assertString('Archived', 'modules/boonex/' . $sModule . '/install/langs/en.xml', $sKey);
            $this->assertString('Архивные', 'modules/boonex/russian/data/langs/bx_' . $sModule . '/ru.xml', $sKey);

            $aFiles = glob(self::ROOT . 'tests/fixtures/rc5/modules/boonex/' . $sModule . '/migrations/' . self::MIGRATION . '_install_*_en.xml');
            $this->assertCount(1, $aFiles, $sModule);
            $sMigration = str_replace("\r\n", "\n", file_get_contents($aFiles[0]));
            $this->assertSame('Archived', self::string($sMigration, $sKey));
            $this->assertStringContainsString('old="Hidden"', $sMigration, 'An admin\'s own wording stays.');

            $aFiles = glob(self::ROOT . 'tests/fixtures/rc5/modules/boonex/russian/migrations/20261211??_install_' . $sModule . '_*_ru.xml');
            $sRuMigration = '';
            foreach ($aFiles as $sFile)
                if (strpos($s = file_get_contents($sFile), $sKey) !== false)
                    $sRuMigration = str_replace("\r\n", "\n", $s);
            $this->assertSame('Архивные', self::string($sRuMigration, $sKey), $sModule);
            $this->assertStringContainsString('category="' . $sCategory . '"', $sRuMigration);
        }
    }

    public function testPaymentSettingsLink(): void
    {
        $aStrings = [
            ['modules/boonex/market/install/langs/en.xml', 'tests/fixtures/rc5/modules/boonex/market/migrations/' . self::MIGRATION . '_install_payment_settings_link_en.xml', '_bx_market_err_not_accept_payments'],
            ['modules/boonex/english/data/langs/system/en.xml', 'tests/fixtures/rc5/migrations/2026121151_install_payment_settings_link_en.xml', '_sys_payments_err_not_accept_payments'],
            ['modules/boonex/russian/data/langs/bx_market/ru.xml', 'MARKET_RU', '_bx_market_err_not_accept_payments'],
            ['modules/boonex/russian/data/langs/system/ru.xml', 'SYSTEM_RU', '_sys_payments_err_not_accept_payments'],
        ];

        foreach ($aStrings as [$sLangFile, $sMigrationFile, $sKey]) {
            $s = self::string(self::read($sLangFile), $sKey);
            $this->assertStringNotContainsString('->', $s, $sLangFile);
            $this->assertStringContainsString('<a href="{0}">', $s, 'BxDolPayments::getDetailsUrl() is the link.');

            $sMigration = $sMigrationFile == 'MARKET_RU' ? self::ruMigration('market_payment_settings_link') : ($sMigrationFile == 'SYSTEM_RU' ? self::ruMigration('system_payment_settings_link') : self::read($sMigrationFile));
            $this->assertSame($s, self::string($sMigration, $sKey), $sMigrationFile);
            $this->assertStringContainsString('old_md5="', $sMigration, 'An admin\'s own wording stays.');
        }
    }

    public function testCreateProfileTitles(): void
    {
        foreach (['persons' => ['_bx_persons_', 'Create personal profile'], 'organizations' => ['_bx_orgs_', 'Create organization profile']] as $sModule => [$sPrefix, $sTitle]) {
            $sLang = self::read('modules/boonex/' . $sModule . '/install/langs/en.xml');
            $sMigration = self::read('tests/fixtures/rc5/modules/boonex/' . $sModule . '/migrations/' . self::MIGRATION . '_install_create_profile_title_en.xml');
            foreach (['page_title_sys_create_profile', 'page_title_create_profile', 'page_block_title_create_profile'] as $sKey) {
                $this->assertSame($sTitle, self::string($sLang, $sPrefix . $sKey));
                $this->assertSame($sTitle, self::string($sMigration, $sPrefix . $sKey));
            }
        }
    }

    public function testCreateEventPage(): void
    {
        $sForm = self::read('modules/base/groups/classes/BxBaseModGroupsFormEntry.php');
        $this->assertStringNotContainsString("['initial_members']['value'] = \$this->_bDisplayInvite ? [] : [bx_get_logged_profile_id()]", $sForm, 'The author is not preselected for invitation.');
        $this->assertStringContainsString('function makeAuthorAdmin', self::read('modules/base/groups/classes/BxBaseModGroupsFormsEntryHelper.php'), 'The author still joins as an admin.');

        $sEnable = self::read('modules/boonex/events/install/sql/enable.sql');
        $this->assertSame(1, preg_match("#INSERT INTO `sys_objects_page`\(([^)]*)\) VALUES \n\('bx_events_create_profile', ([^\n]*)\);#", $sEnable, $m));
        $aColumns = array_map(fn($s) => trim($s, ' `'), explode(',', $m[1]));
        $aValues = array_map(fn($s) => trim($s, " '"), explode(',', "'bx_events_create_profile', " . $m[2]));
        $this->assertSame('0', $aValues[array_search('cover', $aColumns)], 'No cover: the block title is the one heading.');

        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/events/migrations/2026121146_enable_create_page_cover.sql');
        $this->assertStringContainsString('UNA-Migration-Scope: enable', $sMigration);
        $this->assertStringContainsString("SET `cover` = 0 WHERE `object` = 'bx_events_create_profile' AND `cover` IS NULL", $sMigration);
    }
}
