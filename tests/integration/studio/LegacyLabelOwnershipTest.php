<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class LegacyLabelOwnershipTest extends BxDolIntegrationTestCase
{
    public function testDuplicateSourcesLeaveCustomOwnershipAlone(): void
    {
        $oDb = new LegacyLabelFixtureQuery();
        try {
            $oDb->createFixture();
            $oDb->addDuplicate();
            $aBefore = $oDb->owners();
            include BX_DIRECTORY_PATH_ROOT . 'migrations/2026123062_install_restore_app_label_ownership.php';
            $this->assertSame($aBefore, $oDb->owners());
        } finally {
            $oDb->discardFixture();
        }
    }

    public function testOnlyUnmodifiedAppKeysMoveOutOfCustom(): void
    {
        $oDb = new LegacyLabelFixtureQuery();
        try {
            $oDb->createFixture();
            $aStrings = $oDb->translations();
            $aExpected = [1 => 6, 2 => 2, 3 => 2, 4 => 2, 5 => 2];
            for ($i = 0; $i < 2; ++$i) {
                include BX_DIRECTORY_PATH_ROOT . 'migrations/2026123062_install_restore_app_label_ownership.php';
                $this->assertEquals($aExpected, $oDb->owners());
                $this->assertSame($aStrings, $oDb->translations());
            }
        } finally {
            $oDb->discardFixture();
        }
    }
}

/** Temporary tables shadow only this connection's data. Never change the installed site's translations. */
class LegacyLabelFixtureQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }

    public function createFixture(): void
    {
        $this->query("CREATE TEMPORARY TABLE sys_localization_categories AS
            SELECT 2 AS ID, 'Custom' AS Name UNION ALL SELECT 6, 'Posts'");
        $this->query("CREATE TEMPORARY TABLE sys_localization_languages AS SELECT 1 AS ID, 'en' AS Name UNION ALL SELECT 2, 'ru'");
        $this->query("CREATE TEMPORARY TABLE sys_modules AS
            SELECT 'bx_en' AS name, 'language' AS type, 'en' AS uri, 'boonex/english/' AS path, 'English' AS lang_category
            UNION ALL SELECT 'bx_ru', 'language', 'ru', 'boonex/russian/', 'Russian'
            UNION ALL SELECT 'bx_posts', 'module', 'posts', 'boonex/posts/', 'Posts'");
        $this->query("CREATE TEMPORARY TABLE sys_localization_keys AS
            SELECT 1 AS ID, 2 AS IDCategory, '_bx_posts' AS `Key`
            UNION ALL SELECT 2, 2, '_bx_posts_menu_item_title_entries_home'
            UNION ALL SELECT 3, 2, '_bx_posts_page_title_home'
            UNION ALL SELECT 4, 2, '_sys_module_posts'
            UNION ALL SELECT 5, 2, '_bx_posts_1777777777'");
        $this->query("CREATE TEMPORARY TABLE sys_localization_strings AS
            SELECT 1 AS IDKey, 1 AS IDLanguage, :original AS String
            UNION ALL SELECT 1, 2, :translated
            UNION ALL SELECT 2, 1, :second
            UNION ALL SELECT 2, 2, 'Operator edit'
            UNION ALL SELECT 3, 1, :third
            UNION ALL SELECT 4, 1, 'Posts'
            UNION ALL SELECT 5, 1, 'Posts'", $this->sourceText());
    }

    private function sourceText(): array
    {
        $oParser = BxDolXmlParser::getInstance();
        $aEn = $oParser->getValues(file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/posts/install/langs/en.xml'), 'string');
        $aRu = $oParser->getValues(file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/russian/data/langs/bx_posts/ru.xml'), 'string');
        return [
            'original' => $aEn['_bx_posts'], 'translated' => $aRu['_bx_posts'],
            'second' => $aEn['_bx_posts_menu_item_title_entries_home'], 'third' => $aEn['_bx_posts_page_title_home'],
        ];
    }

    public function addDuplicate(): void
    {
        $this->query("INSERT INTO sys_modules VALUES ('bx_copy', 'module', 'copy', 'boonex/posts/', 'Posts')");
    }

    public function translations(): array
    {
        return $this->getAll('SELECT * FROM sys_localization_strings ORDER BY IDKey, IDLanguage');
    }

    public function owners(): array
    {
        return $this->getPairs('SELECT ID, IDCategory FROM sys_localization_keys ORDER BY ID', 'ID', 'IDCategory');
    }

    public function discardFixture(): void
    {
        $this->query('DROP TEMPORARY TABLE IF EXISTS sys_localization_strings, sys_localization_keys,
            sys_modules, sys_localization_languages, sys_localization_categories');
    }
}
