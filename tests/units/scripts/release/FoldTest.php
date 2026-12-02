<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../../scripts/release/fold.lib.php';

/**
 * The parts of scripts/release/fold.php that need no database.
 */
class FoldTest extends TestCase
{
    private string $_sDir = '';

    protected function setUp(): void
    {
        $this->_sDir = sys_get_temp_dir() . '/fold_test_' . getmypid() . '_' . mt_rand();
        mkdir($this->_sDir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->_sDir . '/*'));
        rmdir($this->_sDir);
    }

    private function _xml(string $sName, string $sLanguage, string $sBody, string $sCategory = ''): string
    {
        $sPath = "$this->_sDir/$sName";
        file_put_contents($sPath, "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<resources name=\"$sLanguage\" flag=\"$sLanguage\" title=\"$sLanguage\"" . ($sCategory !== '' ? " category=\"$sCategory\"" : '') . ">$sBody</resources>");
        return $sPath;
    }

    /**
     * The last operation on a key wins; added then deleted is only deleted, deleted then added
     * only added; deletions of any language go to English.
     */
    public function testStringsAreNetted(): void
    {
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_add name="_k1">A</string_add><string_add name="_k2">B</string_add><string_del name="_k3"/>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_k1">A2</string_upd><string_del name="_k2"/><string_add name="_k3">C</string_add><string_upd name="_k5">E</string_upd>'),
            $this->_xml('2026110300_c_ru.xml', 'ru', '<string_add name="_k1">Ru</string_add><string_del name="_k4"/>'),
            $this->_xml('2026110400_d_ru.xml', 'ru', '<string_add name="_k6">Six</string_add>', 'Posts'),
        ]);

        $this->assertSame(['en|', 'ru|', 'ru|Posts'], array_keys($aGroups));
        $this->assertSame(['_k1' => 'A2', '_k3' => 'C'], $aGroups['en|']['add']);
        $this->assertSame(['_k5' => 'E'], $aGroups['en|']['upd']);
        $this->assertSame(['_k2', '_k4'], array_keys($aGroups['en|']['del']));
        $this->assertSame(['_k1' => 'Ru'], $aGroups['ru|']['add']);
        $this->assertSame([], $aGroups['ru|']['del']);
        $this->assertSame('Posts', $aGroups['ru|Posts']['category']);

        // What it writes reads back as the same strings.
        $aRead = BxDolMigrations::readLanguageFile(foldXml($aGroups['en|']));
        $this->assertSame(['_k1' => 'A2', '_k3' => 'C'], $aRead['add']);
        $this->assertSame(['_k2', '_k4'], $aRead['del']);
    }

    public function testDeletionsWithoutEnglishGetAnEnglishGroup(): void
    {
        $aGroups = foldStrings([$this->_xml('2026110100_a_ru.xml', 'ru', '<string_del name="_gone"/>', 'Posts')]);
        $this->assertSame(['en|'], array_keys($aGroups));
        $this->assertSame(['_gone'], array_keys($aGroups['en|']['del']));
    }

    public function testRowsAreWrittenAfterWhatTheyReferTo(): void
    {
        $this->assertSame(['sys_options_types', 'sys_options_categories', 'sys_options', 'sys_menu_items'],
            Fold::refOrder(['sys_options', 'sys_menu_items', 'sys_options_categories', 'sys_options_types']));
    }

    public function testMenuTemplatesAreMatchedByNameNotByRandomId(): void
    {
        $this->assertSame(['template', 'title'], Fold::KEYS['sys_menu_templates']);
        $this->assertSame('sys_menu_templates', Fold::REFS['sys_objects_menu.template_id']);
        $this->assertSame(['sys_menu_templates', 'sys_objects_menu'],
            Fold::refOrder(['sys_objects_menu', 'sys_menu_templates']));
    }

    public function testDefaultValue(): void
    {
        $this->assertNull(Fold::defaultValue(['COLUMN_DEFAULT' => 'NULL']));
        $this->assertNull(Fold::defaultValue(['COLUMN_DEFAULT' => null]));
        $this->assertSame("it's", Fold::defaultValue(['COLUMN_DEFAULT' => "'it''s'"]));
        $this->assertSame('0', Fold::defaultValue(['COLUMN_DEFAULT' => '0']));
    }

    public function testPhpCodeRunsAndFailsLikeAMigration(): void
    {
        file_put_contents("$this->_sDir/2026110100_returns_false.php", "<?php defined('BX_DOL') or die('hack attempt');\n/*\n * UNA-Migration-Min-System-Version: 15.0.0\n */\n\n\$a = 1;\nreturn function () use (\$a) { return \$a === 2; };\n");
        $sCode = foldPhpCode("$this->_sDir/2026110100_returns_false.php");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('2026110100_returns_false returned false');
        eval($sCode); // NOSONAR: the code fold.php writes into a baseline
    }
}
