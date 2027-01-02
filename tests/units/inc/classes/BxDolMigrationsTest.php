<?php

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * BxDolMigrations without a database: file names, metadata, language files, order across
 * folders, splitting SQL into statements, and the check CI runs on the source tree.
 */
class BxDolMigrationsTest extends BxDolTestCase
{
    private const SQL_META = "-- UNA-Migration-Min-System-Version: 15.0.0\n";
    private const PHP_HEAD = "<?php defined('BX_DOL') or die('hack attempt');\n// UNA-Migration-Min-System-Version: 15.0.0\n";
    private const XML_HEAD = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<!-- UNA-Migration-Min-System-Version: 15.0.0 -->\n";

    private string $_sDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->_sDir = sys_get_temp_dir() . '/una-migrations-' . bin2hex(random_bytes(4));
        mkdir($this->_sDir);
    }

    protected function tearDown(): void
    {
        $this->_remove($this->_sDir);

        parent::tearDown();
    }

    public static function providerSplitSql(): array
    {
        return [
            'two statements' => ["SELECT 1;\nSELECT 2;", ['SELECT 1', 'SELECT 2']],
            'last without semicolon' => ["SELECT 1;\nSELECT 2", ['SELECT 1', 'SELECT 2']],
            'line breaks kept' => ["UPDATE `t` SET `a` = 0\nWHERE `b` = 1;", ["UPDATE `t` SET `a` = 0\nWHERE `b` = 1"]],
            'semicolon in a string' => ["INSERT INTO `t` VALUES ('a;b');", ["INSERT INTO `t` VALUES ('a;b')"]],
            'escaped quote' => ["INSERT INTO `t` VALUES ('it\\'s; ok');SELECT 2;", ["INSERT INTO `t` VALUES ('it\\'s; ok')", 'SELECT 2']],
            'doubled quote' => ["INSERT INTO `t` VALUES ('it''s; ok');", ["INSERT INTO `t` VALUES ('it''s; ok')"]],
            'serialized value' => ["INSERT INTO `t` VALUES ('a:1:{s:1:\"h\";s:3:\"720\";}');", ["INSERT INTO `t` VALUES ('a:1:{s:1:\"h\";s:3:\"720\";}')"]],
            'semicolon in an identifier' => ["SELECT `a;b` FROM `t`;", ['SELECT `a;b` FROM `t`']],
            'line comments' => ["-- first\nSELECT 1; -- after\n# hash\nSELECT 2;", ['SELECT 1', 'SELECT 2']],
            'comment marker in a string' => ["SELECT '-- no', '# no';", ["SELECT '-- no', '# no'"]],
            'minus minus without space' => ["SELECT 1--1;", ['SELECT 1--1']],
            'block comment' => ["/* note; with semicolon */SELECT 1;", ['SELECT 1']],
            'block comment between tokens' => ["SELECT/**/1;", ['SELECT 1']],
            'executable comment kept' => ["/*!40101 SET NAMES utf8mb4 */;", ['/*!40101 SET NAMES utf8mb4 */']],
            'only comments' => ["-- nothing\n\n", []],
            'delimiter' => [
                "DELIMITER //\nCREATE PROCEDURE p() BEGIN SELECT 1; SELECT 2; END//\nDELIMITER ;\nSELECT 3;",
                ['CREATE PROCEDURE p() BEGIN SELECT 1; SELECT 2; END', 'SELECT 3'],
            ],
            'crlf' => ["SELECT 1;\r\n-- c\r\nSELECT 2;\r\n", ['SELECT 1', 'SELECT 2']],
            'multibyte text' => ["UPDATE `t` SET `s` = 'Grüße; 日本';", ["UPDATE `t` SET `s` = 'Grüße; 日本'"]],
            'multibyte in comments and identifiers' => ["-- Grüße; 日本\nSELECT `名前` /* ü; */ FROM `t`;\n/*!40101 SET @x = 'é' */;", ["SELECT `名前`   FROM `t`", "/*!40101 SET @x = 'é' */"]],
            'multibyte delimiter' => ["DELIMITER §\nSELECT 1; SELECT 'ü'§\nDELIMITER ;\nSELECT 2;", ["SELECT 1; SELECT 'ü'", 'SELECT 2']],
        ];
    }

    #[DataProvider('providerSplitSql')]
    public function testSplitSql(string $sSql, array $aExpected): void
    {
        $this->assertSame($aExpected, BxDolMigrations::splitSql($sSql));
    }

    public function testSplitSqlRejectsInvalidUtf8(): void
    {
        $this->expectException(UnexpectedValueException::class);
        BxDolMigrations::splitSql("SELECT 'Gr\xfc\xdfe';");
    }

    public function testParseMeta(): void
    {
        $sKey = BxDolMigrations::META_MIN_VERSION;
        $this->assertSame('15.0.0', BxDolMigrations::parseMeta("-- $sKey: 15.0.0\nSELECT 1;", $sKey));
        $this->assertSame('15.0.0-RC3', BxDolMigrations::parseMeta("/*\n * $sKey:   15.0.0-RC3  \r\n */", $sKey));
        $this->assertSame('15.0.0', BxDolMigrations::parseMeta("<!-- $sKey: 15.0.0 -->", $sKey));
        $this->assertSame('15.0.0', BxDolMigrations::parseMeta("/* $sKey: 15.0.0 */", $sKey));
        $this->assertNull(BxDolMigrations::parseMeta('SELECT 1;', $sKey));
    }

    public static function providerBadFiles(): array
    {
        $sVersion = BxDolMigrations::META_MIN_VERSION;
        $sCovers = BxDolMigrations::META_COVERS;
        $sScope = BxDolMigrations::META_SCOPE;
        return [
            'dashes' => ['2026-11-01_first.sql', self::SQL_META . 'SELECT 1;', 'file names are'],
            'no serial' => ['20261101_first.sql', self::SQL_META . 'SELECT 1;', 'file names are'],
            'not a date' => ['2026133100_first.sql', self::SQL_META . 'SELECT 1;', 'file names are'],
            'uppercase' => ['2026110100_First.sql', self::SQL_META . 'SELECT 1;', 'file names are'],
            'hyphen' => ['2026110100_first-one.sql', self::SQL_META . 'SELECT 1;', 'file names are'],
            'uppercase extension' => ['2026110100_first.SQL', self::SQL_META . 'SELECT 1;', 'file names are'],
            'unknown type' => ['2026110100_first.txt', 'x', 'unknown migration type'],
            'no version' => ['2026110100_first.sql', 'SELECT 1;', "no $sVersion"],
            'bad version' => ['2026110100_first.sql', "-- $sVersion: latest\nSELECT 1;", 'not a version'],
            'sql not utf-8' => ['2026110100_first.sql', self::SQL_META . "UPDATE `t` SET `s` = 'Gr\xfc\xdfe';", 'not valid UTF-8'],
            'php without guard' => ['2026110100_first.php', "<?php\n// $sVersion: 15.0.0\nreturn 1;", "defined('BX_DOL')"],
            'covers a file name' => ['2026110100_first.sql', self::SQL_META . "-- $sCovers: 2026100100_old.sql\nSELECT 1;", 'not a migration id'],
            'covers nothing' => ['2026110100_first.sql', self::SQL_META . "-- $sCovers:\nSELECT 1;", 'lists no migrations'],
            'xml syntax' => ['2026110100_first.xml', self::XML_HEAD . '<resources name="en" flag="gb" title="English"><string_add name="_a">x</string_upd></resources>', 'not valid XML'],
            'xml root' => ['2026110100_first.xml', self::XML_HEAD . '<strings name="en" flag="gb" title="English"/>', '<resources>'],
            'xml no flag' => ['2026110100_first.xml', self::XML_HEAD . '<resources name="en" title="English"/>', 'no flag attribute'],
            'xml operation' => ['2026110100_first.xml', self::XML_HEAD . '<resources name="en" flag="gb" title="English"><string name="_a">x</string></resources>', '<string> is not one of'],
            'xml no key' => ['2026110100_first.xml', self::XML_HEAD . '<resources name="en" flag="gb" title="English"><string_upd>x</string_upd></resources>', 'no name attribute'],
            // After SCOPE_REQUIRED_AFTER every file declares its scope, and its name says it.
            'no scope' => ['2026120200_install_first.sql', self::SQL_META . 'SELECT 1;', 'no UNA-Migration-Scope line'],
            'unknown scope' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: setup\nSELECT 1;", "is 'setup', not one of install, enable, app"],
            'name without scope' => ['2026120200_first.sql', self::SQL_META . "-- $sScope: install\nSELECT 1;", 'is named YYYYMMDDNN_install_short_desc.sql'],
            'name with other scope' => ['2026120200_enable_first.sql', self::SQL_META . "-- $sScope: install\nSELECT 1;", 'is named YYYYMMDDNN_install_short_desc.sql'],
            'old file with a wrong name' => ['2026110100_first.sql', self::SQL_META . "-- $sScope: app\nSELECT 1;", 'is named YYYYMMDDNN_app_short_desc.sql'],
            'xml enable' => ['2026120200_enable_strings_en.xml', self::XML_HEAD . "<!-- $sScope: enable -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"/>", 'language strings are install'],
            'xml without language' => ['2026120200_install_strings.xml', self::XML_HEAD . "<!-- $sScope: install -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"/>", 'the name ends with _en'],
            'xml other language' => ['2026120200_install_strings_ru.xml', self::XML_HEAD . "<!-- $sScope: install -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"/>", 'the name ends with _en'],
            'enable alters a table' => ['2026120200_enable_first.sql', self::SQL_META . "-- $sScope: enable\nALTER TABLE `t` ADD `c` int;", 'an enable migration changes no tables'],
            'app creates an index' => ['2026120200_app_first.sql', self::SQL_META . "-- $sScope: app\ncreate unique index `i` ON `t` (`c`);", 'an app migration changes no tables'],
            'enable drops a table' => ['2026120200_enable_first.sql', self::SQL_META . "-- $sScope: enable\nDROP TABLE IF EXISTS `t`;", 'an enable migration changes no tables'],
            'app drops an index' => ['2026120200_app_first.sql', self::SQL_META . "-- $sScope: app\nDROP INDEX `i` ON `t`;", 'an app migration changes no tables'],
            'enable renames a table' => ['2026120200_enable_first.sql', self::SQL_META . "-- $sScope: enable\nRENAME TABLE `a` TO `b`;", 'an enable migration changes no tables'],
            'app adds an index in php, spaced' => ['2026120200_app_first.php', self::PHP_HEAD . "// $sScope: app\nreturn BxDolMigrationsHelper ::\n    addIndex('t', 'i', ['c']);", 'changes no tables'],
            'enable adds a column in php' => ['2026120200_enable_first.php', self::PHP_HEAD . "// $sScope: enable\nreturn BxDolMigrationsHelper::addColumn('t', 'c', 'int');", 'changes no tables'],
            'app drops an index in php' => ['2026120200_app_first.php', self::PHP_HEAD . "// $sScope: app\nreturn BxDolMigrationsHelper::dropIndex('t', 'i');", 'changes no tables'],
            // The site decides the engine and the collation.
            'table options' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\nCREATE TABLE IF NOT EXISTS `t` (`id` int(11) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;", 'ENGINE=InnoDB, DEFAULT CHARSET=utf8mb4, COLLATE=utf8mb4_unicode_ci: the site decides'],
            'myisam' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\nCREATE TABLE IF NOT EXISTS `t` (`id` int(11) NOT NULL) engine = myisam;", 'ENGINE=MyISAM'],
            'myisam with the innodb line' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\n-- " . BxDolMigrations::META_INNODB . ": transactions\nALTER TABLE `t` ENGINE=MyISAM;", 'ENGINE=MyISAM'],
            'innodb without its line' => ['2026120200_install_first.php', self::PHP_HEAD . "// $sScope: install\nBxDolMigrationsHelper::sql('ALTER TABLE `t` ENGINE=InnoDB');", 'ENGINE=InnoDB needs a ' . BxDolMigrations::META_INNODB . ' line'],
            'column charset' => ['2026120200_install_first.php', self::PHP_HEAD . "// $sScope: install\nBxDolMigrationsHelper::addColumn('t', 'c', 'text CHARACTER SET utf8mb4 NOT NULL');", 'CHARACTER SET utf8mb4'],
            'column collation' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\nALTER TABLE `t` MODIFY `c` varchar(10) COLLATE utf8mb4_general_ci NOT NULL;", 'COLLATE utf8mb4_general_ci'],
            'table collation that is binary' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\nCREATE TABLE IF NOT EXISTS `t` (`c` varchar(10)) DEFAULT CHARSET=ascii COLLATE=ascii_bin;", 'DEFAULT CHARSET=ascii, COLLATE=ascii_bin'],
        ];
    }

    public function testReadFileTakesWhatEverySiteCompares(): void
    {
        $sScope = BxDolMigrations::META_SCOPE;
        $aFiles = [
            '2026120200_install_binary_column.sql' => self::SQL_META . "-- $sScope: install\nCREATE TABLE IF NOT EXISTS `t` (\n  `key` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,\n  `k` varchar(16) character set utf8 collate utf8_bin NOT NULL\n);",
            '2026120201_install_binary_compare.sql' => self::SQL_META . "-- $sScope: install\nDELETE FROM `t` WHERE `a` COLLATE utf8mb4_bin = 'A';",
            '2026120202_install_html.sql' => self::SQL_META . "-- $sScope: install\nUPDATE `sys_options` SET `value` = '<meta content=\"text/html; charset=UTF-8\" http-equiv=\"Content-Type\" />' WHERE `name` = 'x';",
            '2026120203_install_grid_engine.sql' => self::SQL_META . "-- $sScope: install\nUPDATE `sys_objects_grid` SET engine = 'ag' WHERE engine = '';",
            '2026120204_install_transactions.php' => self::PHP_HEAD . "// $sScope: install\n// " . BxDolMigrations::META_INNODB . ": bx_t, changed in a transaction\nBxDolMigrationsHelper::sql('ALTER TABLE `bx_t` ENGINE=InnoDB');",
            '2026120205_install_strings_en.xml' => self::XML_HEAD . "<!-- $sScope: install -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"><string_add name=\"_a\">DEFAULT CHARSET=utf8mb4</string_add></resources>",
        ];
        foreach ($aFiles as $sName => $sContent) {
            file_put_contents($this->_sDir . '/' . $sName, $sContent);
            $this->assertSame('install', BxDolMigrations::readFile($this->_sDir . '/' . $sName)['kind'], $sName);
        }
    }

    #[DataProvider('providerBadFiles')]
    public function testReadFileRejects(string $sName, string $sContent, string $sMessage): void
    {
        file_put_contents($this->_sDir . '/' . $sName, $sContent);

        try {
            BxDolMigrations::readFile($this->_sDir . '/' . $sName);
        }
        catch (UnexpectedValueException $e) {
            $this->assertStringStartsWith($sName . ': ', $e->getMessage(), 'the error names the file');
            $this->assertStringContainsString($sMessage, $e->getMessage());
            return;
        }
        $this->fail("$sName was accepted");
    }

    public function testReadFile(): void
    {
        $sCovers = BxDolMigrations::META_COVERS;
        $sContent = self::PHP_HEAD . "// $sCovers: 2026100100_old, 2026100200_older\nreturn true;";
        file_put_contents($this->_sDir . '/2026110100_baseline_one.php', $sContent);

        $this->assertSame([
            'name' => '2026110100_baseline_one.php',
            'id' => '2026110100_baseline_one',
            'path' => $this->_sDir . '/2026110100_baseline_one.php',
            'type' => 'php',
            'checksum' => hash('sha256', $sContent),
            'min_version' => '15.0.0',
            'covers' => ['2026100100_old', '2026100200_older'],
            'kind' => '',
        ], BxDolMigrations::readFile($this->_sDir . '/2026110100_baseline_one.php'));
    }

    public static function providerScopes(): array
    {
        $sScope = BxDolMigrations::META_SCOPE;
        return [
            'old file without scope' => ['2026120199_first.sql', self::SQL_META . 'ALTER TABLE `t` ADD `c` int;', ''],
            'install changes a table' => ['2026120200_install_first.sql', self::SQL_META . "-- $sScope: install\nALTER TABLE `t` ADD `c` int;", 'install'],
            'enable mentions a table in a comment' => ['2026120200_enable_first.sql', self::SQL_META . "-- $sScope: enable\n-- no CREATE TABLE here\nUPDATE `t` SET `c` = 'alter table';", 'enable'],
            'app' => ['2026120200_app_menu_icons.sql', self::SQL_META . "-- $sScope: app\nUPDATE `sys_menu_items` SET `active_api` = 1 WHERE `module` = 'bx_test';", 'app'],
            'strings' => ['2026120200_install_vocabulary_en.xml', self::XML_HEAD . "<!-- $sScope: install -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"/>", 'install'],
            'baseline' => ['2026120200_install_baseline_15_0_0_rc5.php', self::PHP_HEAD . "// $sScope: install\n// " . BxDolMigrations::META_COVERS . ": 2026100100_old\nreturn true;", 'install'],
        ];
    }

    #[DataProvider('providerScopes')]
    public function testReadFileScope(string $sName, string $sContent, string $sKind): void
    {
        file_put_contents($this->_sDir . '/' . $sName, $sContent);

        $this->assertSame($sKind, BxDolMigrations::readFile($this->_sDir . '/' . $sName)['kind']);
    }

    public function testReadLanguageFile(): void
    {
        $this->assertSame([
            'name' => 'en',
            'category' => 'bx_posts',
            'add' => ['_a' => 'A & <b>b</b>'],
            'upd' => ['_b' => 'B'],
            'old' => [],
            'del' => ['_c'],
        ], BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English" category="bx_posts">
            <string_add name="_a"><![CDATA[A & <b>b</b>]]></string_add>
            <string_upd name="_b">B</string_upd>
            <string_del name="_c"></string_del>
        </resources>'));
    }

    public function testReadLanguageFileKeyWithSpaces(): void
    {
        $aResult = BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English">
            <string_upd name="_Member Login">Log in</string_upd>
            <string_del name="_Old  key"></string_del>
        </resources>');

        $this->assertSame(['_Member Login' => 'Log in'], $aResult['upd']);
        $this->assertSame(['_Old  key'], $aResult['del']);
    }

    public function testReadLanguageFileOldText(): void
    {
        $sLong = str_repeat("A long text\nwith line breaks. ", 20);
        $aResult = BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English">
            <string_upd name="_text" old="Comments Text"><![CDATA[Comments text]]></string_upd>
            <string_upd name="_hash" old_md5="' . md5($sLong) . '"><![CDATA[Short]]></string_upd>
            <string_upd name="_both" old="One" old_md5="' . md5('Two') . '  ' . md5('One') . '">Three</string_upd>
            <string_upd name="_empty" old="">Not empty</string_upd>
            <string_upd name="_force" force="1">Forced</string_upd>
            <string_upd name="_always">Always</string_upd>
        </resources>');

        $this->assertSame(['_text' => 'Comments text', '_hash' => 'Short', '_both' => 'Three', '_empty' => 'Not empty', '_force' => 'Forced', '_always' => 'Always'], $aResult['upd']);
        $this->assertSame([
            '_text' => [md5('Comments Text')],
            '_hash' => [md5($sLong)],
            '_both' => [md5('One'), md5('Two')],
            '_empty' => [md5('')],
        ], $aResult['old'], 'no guard for force or for a string without old text');
    }

    public function testReadLanguageFileLastOperationOnAKeyDecidesItsGuard(): void
    {
        $aResult = BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English">
            <string_upd name="_a" old="One">Two</string_upd>
            <string_upd name="_a">Three</string_upd>
            <string_upd name="_b">Two</string_upd>
            <string_upd name="_b" old="Two">Three</string_upd>
        </resources>');

        $this->assertSame(['_a' => 'Three', '_b' => 'Three'], $aResult['upd']);
        $this->assertSame(['_b' => [md5('Two')]], $aResult['old']);
    }

    #[DataProvider('providerBadStringGuard')]
    public function testReadLanguageFileRejectsBadGuard(string $sElement, string $sMessage): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($sMessage);
        BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English">' . $sElement . '</resources>');
    }

    public static function providerBadStringGuard(): array
    {
        return [
            'old on add' => ['<string_add name="_a" old="x">A</string_add>', 'takes no old attribute'],
            'old_md5 on add' => ['<string_add name="_a" old_md5="' . md5('x') . '">A</string_add>', 'takes no old_md5 attribute'],
            'force on delete' => ['<string_del name="_a" force="1"></string_del>', 'takes no force attribute'],
            'force is not 1' => ['<string_upd name="_a" force="yes">A</string_upd>', 'it is force="1"'],
            'force with old' => ['<string_upd name="_a" force="1" old="x">A</string_upd>', 'cannot also name the old text'],
            'force with old_md5' => ['<string_upd name="_a" force="1" old_md5="' . md5('x') . '">A</string_upd>', 'cannot also name the old text'],
            'empty old_md5' => ['<string_upd name="_a" old_md5="  ">A</string_upd>', 'empty old_md5'],
            'short old_md5' => ['<string_upd name="_a" old_md5="abc">A</string_upd>', '32 lowercase hex digits'],
            'uppercase old_md5' => ['<string_upd name="_a" old_md5="' . strtoupper(md5('x')) . '">A</string_upd>', '32 lowercase hex digits'],
            'one bad old_md5 of two' => ['<string_upd name="_a" old_md5="' . md5('x') . ' zz">A</string_upd>', '"zz"'],
        ];
    }

    #[DataProvider('providerBadLanguageKey')]
    public function testReadLanguageFileRejectsBadKey(string $sName): void
    {
        $this->expectException(UnexpectedValueException::class);
        BxDolMigrations::readLanguageFile(self::XML_HEAD . '<resources name="en" flag="gb" title="English"><string_add name="' . $sName . '">A</string_add></resources>');
    }

    public static function providerBadLanguageKey(): array
    {
        return [
            'empty' => [''],
            'only spaces' => ['   '],
            'leading space' => [' _a'],
            'trailing space' => ['_a '],
            'line break' => ['_a&#10;b'],
        ];
    }

    public function testFolderRejectsSameSerialTwice(): void
    {
        $this->_files('common', [
            '2026110100_first.sql' => self::SQL_META . 'SELECT 1;',
            '2026110100_first_strings.xml' => self::XML_HEAD . '<resources name="en" flag="gb" title="English"/>',
        ]);

        $this->expectExceptionMessage('same YYYYMMDDNN');
        BxDolMigrations::readFolder($this->_sDir . '/common');
    }

    public function testFolderRejectsCoveringLaterMigration(): void
    {
        $this->_files('common', [
            '2026110100_baseline.sql' => self::SQL_META . '-- ' . BxDolMigrations::META_COVERS . ": 2026110200_later\nSELECT 1;",
        ]);

        $this->expectExceptionMessage('not earlier than the baseline');
        BxDolMigrations::readFolder($this->_sDir . '/common');
    }

    public function testMissingFolderHasNone(): void
    {
        $this->assertSame([], BxDolMigrations::readFolder($this->_sDir . '/nonexistent'));
        $this->assertSame([], BxDolMigrations::coveredFiles($this->_sDir . '/nonexistent'));
    }

    public function testCoveredFilesAreWhatAFoldDeleted(): void
    {
        $sCovers = '-- ' . BxDolMigrations::META_COVERS . ': 2026110100_install_old 2026110200_install_never_here 2026110300_install_old_en';
        $this->_files('googlecon', [
            '2026110100_install_old.sql' => self::SQL_META . 'SELECT 1;',
            '2026110300_install_old_en.xml' => self::XML_HEAD . '<resources name="en" flag="gb" title="English"/>',
            '2026121400_install_baseline_15_0_0_rc5.sql' => self::SQL_META . "-- UNA-Migration-Scope: install\n" . $sCovers . "\nSELECT 2;",
            '2026122000_install_after_fold.sql' => self::SQL_META . "-- UNA-Migration-Scope: install\nSELECT 3;",
            'README.md' => '2026110100_install_old',
        ]);

        $this->assertSame(['2026110100_install_old.sql', '2026110300_install_old_en.xml'], BxDolMigrations::coveredFiles($this->_sDir . '/googlecon'));

        foreach (BxDolMigrations::coveredFiles($this->_sDir . '/googlecon') as $sName)
            unlink($this->_sDir . '/googlecon/' . $sName);
        $this->assertSame(['2026121400_install_baseline_15_0_0_rc5', '2026122000_install_after_fold'], array_keys(BxDolMigrations::readFolder($this->_sDir . '/googlecon')));
    }

    public function testCoveredFilesKeepBaselinesAndLaterFiles(): void
    {
        $this->_files('common', [
            '2026110100_install_baseline_15_0_0_rc4.sql' => self::SQL_META . '-- ' . BxDolMigrations::META_COVERS . ": 2026100100_gone\nSELECT 1;",
            '2026110200_install_later.sql' => self::SQL_META . 'SELECT 2;',
            '2026110150_install_baseline_15_0_0_rc5.sql' => self::SQL_META . '-- ' . BxDolMigrations::META_COVERS . ": 2026110100_install_baseline_15_0_0_rc4 2026110200_install_later\nSELECT 3;",
        ]);

        $this->assertSame([], BxDolMigrations::coveredFiles($this->_sDir . '/common'));
    }

    public function testOrderAcrossFolders(): void
    {
        $this->_files('common', [
            '2026110200_common.sql' => self::SQL_META . 'SELECT 2;',
            '2026110100_common_first.php' => self::PHP_HEAD . 'return true;',
            'README.md' => 'not a migration',
            '.htaccess' => 'Deny from all',
        ]);
        $this->_files('posts', [
            '2026110200_posts.sql' => self::SQL_META . 'SELECT 2;',
            '2026103100_posts_first.xml' => self::XML_HEAD . '<resources name="en" flag="gb" title="English"/>',
        ]);
        $this->_files('albums', ['2026110200_albums.sql' => self::SQL_META . 'SELECT 2;']);

        $oMigrations = new BxDolMigrations($this->createStub(BxDolMigrationsQuery::class), [
            $this->_source('module', 'bx_posts', 'posts'),
            $this->_source('module', 'bx_albums', 'albums'),
            $this->_source('common', '', 'common'),
        ]);

        $this->assertSame([
            'bx_posts: 2026103100_posts_first.xml',
            'common: 2026110100_common_first.php',
            'common: 2026110200_common.sql',
            'bx_albums: 2026110200_albums.sql',
            'bx_posts: 2026110200_posts.sql',
        ], array_column($oMigrations->listMigrations(), 'label'));
    }

    /**
     * A module migration that used a column from a covered common migration still runs after
     * the baseline that replaced it.
     */
    public function testBaselineTakesPlaceOfFirstCovered(): void
    {
        $this->_files('common', [
            '2026110300_baseline.sql' => self::SQL_META . '-- ' . BxDolMigrations::META_COVERS . ": 2026110100_add_column 2026110250_more\nSELECT 1;",
            '2026110400_later.sql' => self::SQL_META . 'SELECT 4;',
        ]);
        $this->_files('posts', ['2026110200_uses_column.sql' => self::SQL_META . 'SELECT 2;']);

        $oMigrations = new BxDolMigrations($this->createStub(BxDolMigrationsQuery::class), [
            $this->_source('common', '', 'common'),
            $this->_source('module', 'bx_posts', 'posts'),
        ]);

        $this->assertSame([
            'common: 2026110300_baseline.sql',
            'bx_posts: 2026110200_uses_column.sql',
            'common: 2026110400_later.sql',
        ], array_column($oMigrations->listMigrations(), 'label'));
    }

    public function testOrderModules(): void
    {
        $aResult = BxDolMigrations::orderModules([
            ['name' => 'bx_api', 'uri' => 'api', 'dependencies' => 'oauth2'],
            ['name' => 'bx_ai_proxy', 'uri' => 'ai_proxy', 'dependencies' => 'oauth2, bx_api'],
            ['name' => 'bx_albums', 'uri' => 'albums', 'dependencies' => ''],
            ['name' => 'bx_oauth', 'uri' => 'oauth2', 'dependencies' => ''],
            ['name' => 'system', 'uri' => 'system', 'dependencies' => ''],
        ]);

        // By URI or name; otherwise by name.
        $aRank = $aResult['rank'];
        asort($aRank);
        $this->assertSame(['bx_albums', 'bx_oauth', 'bx_api', 'bx_ai_proxy', 'system'], array_keys($aRank));
        $this->assertSame([], $aResult['errors']);
    }

    public function testOrderModulesDisabledDependency(): void
    {
        $aResult = BxDolMigrations::orderModules([
            ['name' => 'bx_api', 'uri' => 'api', 'dependencies' => 'oauth2', 'enabled' => 1],
            ['name' => 'bx_ai_proxy', 'uri' => 'ai_proxy', 'dependencies' => 'oauth2', 'enabled' => 0],
            ['name' => 'bx_oauth', 'uri' => 'oauth2', 'dependencies' => '', 'enabled' => 0],
        ]);

        // An enabled module needs its dependencies enabled; a disabled one, installed.
        $this->assertSame(['bx_api' => 'needs the oauth2 module, which is not installed and enabled'], $aResult['errors']);
        $this->assertLessThan($aResult['rank']['bx_ai_proxy'], $aResult['rank']['bx_oauth']);
    }

    public function testOrderModulesReportsMissingAndCycles(): void
    {
        $aResult = BxDolMigrations::orderModules([
            ['name' => 'bx_a', 'uri' => 'a', 'dependencies' => 'b'],
            ['name' => 'bx_b', 'uri' => 'b', 'dependencies' => 'bx_a'],
            ['name' => 'bx_c', 'uri' => 'c', 'dependencies' => 'bx_gone,c'],
            ['name' => 'bx_d', 'uri' => 'd', 'dependencies' => ''],
        ]);

        $this->assertSame([
            'bx_c' => 'needs the bx_gone module, which is not installed and enabled',
            'bx_a' => 'depends on modules that depend on it: bx_b',
            'bx_b' => 'depends on modules that depend on it: bx_a',
        ], $aResult['errors']);
        // The rest first; a module's dependency on itself is ignored.
        $this->assertSame(['bx_c' => 0, 'bx_d' => 1, 'bx_a' => 2, 'bx_b' => 3], $aResult['rank']);
    }

    public function testDependencyOrderOnSameId(): void
    {
        $this->_files('posts', ['2026110100_posts.sql' => self::SQL_META . 'SELECT 1;']);
        $this->_files('albums', ['2026110100_albums.sql' => self::SQL_META . 'SELECT 1;', '2026110200_albums.sql' => self::SQL_META . 'SELECT 2;']);

        // bx_albums depends on bx_posts, so on the same id it comes after; ids still come first.
        $oMigrations = new BxDolMigrations($this->createStub(BxDolMigrationsQuery::class), [
            $this->_source('module', 'bx_albums', 'albums') + ['rank' => 1],
            $this->_source('module', 'bx_posts', 'posts') + ['rank' => 0],
        ]);

        $this->assertSame([
            'bx_posts: 2026110100_posts.sql',
            'bx_albums: 2026110100_albums.sql',
            'bx_albums: 2026110200_albums.sql',
        ], array_column($oMigrations->listMigrations(), 'label'));
    }

    public function testSourceCheckRequiresScopeEvenOnLegacyNames(): void
    {
        $this->_files('migrations', ['2026110100_old.sql' => self::SQL_META . 'SELECT 1;']);
        $this->_files('modules/vendor/example/migrations', ['2026120199_old.php' => self::PHP_HEAD . 'return true;']);

        $aErrors = BxDolMigrations::validateTree($this->_sDir);
        $this->assertCount(2, $aErrors);
        $this->assertStringContainsString('migrations/2026110100_old.sql: no UNA-Migration-Scope', $aErrors[0]);
        $this->assertStringContainsString('modules/vendor/example/migrations/2026120199_old.php: no UNA-Migration-Scope', $aErrors[1]);
        // An installed extension can still read the old file and wait while disabled.
        $aFiles = BxDolMigrations::readFolder($this->_sDir . '/modules/vendor/example/migrations');
        $this->assertSame('', $aFiles['2026120199_old']['kind']);
    }

    public function testValidateTree(): void
    {
        $this->_files('migrations', ['2026110100_install_ok.sql' => self::SQL_META . "-- UNA-Migration-Scope: install\nSELECT 1;"]);
        $this->_files('modules/boonex/posts/migrations', ['2026110100_bad.sql' => 'SELECT 1;']);

        $this->assertSame(
            ['modules/boonex/posts/migrations/2026110100_bad.sql: no ' . BxDolMigrations::META_MIN_VERSION . ' line'],
            BxDolMigrations::validateTree($this->_sDir)
        );
    }

    /**
     * Every migration in this source tree passes the check CI runs.
     */
    public function testShippedMigrationsAreValid(): void
    {
        $this->assertSame([], BxDolMigrations::validateTree(__DIR__ . '/../../../..'));
    }

    public function testBadLedgerName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BxDolMigrationsQuery('sys_x`; DROP TABLE `sys_options');
    }

    private function _files(string $sFolder, array $aFiles): void
    {
        $sDir = $this->_sDir . '/' . $sFolder;
        mkdir($sDir, 0777, true);
        foreach ($aFiles as $sName => $sContent)
            file_put_contents($sDir . '/' . $sName, $sContent);
    }

    private function _source(string $sScope, string $sModule, string $sFolder): array
    {
        return ['scope' => $sScope, 'module' => $sModule, 'dir' => $this->_sDir . '/' . $sFolder, 'lang_category' => ''];
    }

    private function _remove(string $sPath): void
    {
        if (is_dir($sPath) && !is_link($sPath)) {
            foreach (array_diff(scandir($sPath), ['.', '..']) as $sName)
                $this->_remove($sPath . '/' . $sName);
            rmdir($sPath);
        }
        else if (file_exists($sPath)) {
            unlink($sPath);
        }
    }
}
