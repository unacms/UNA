<?php

use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * An update that applies whatever the text is adds the string when it is not there, and a later add
     * leaves a string that exists, so the update's text is what the folded add must carry.
     * A guarded update does nothing on a missing string, so the add after it wins.
     */
    public function testAddAfterAnUnguardedUpdateKeepsTheUpdatesText(): void
    {
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_k1">Operator</string_upd><string_upd name="_k2" old="X">Guarded</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_add name="_k1">Admin</string_add><string_add name="_k2">Added</string_add><string_add name="_k3">Three</string_add>'),
            $this->_xml('2026110300_c_en.xml', 'en', '<string_add name="_k1">Owner</string_add><string_add name="_k3">Third</string_add>'),
        ]);

        // Later adds do not replace the text either: the string exists.
        $this->assertSame(['_k1' => 'Operator', '_k2' => 'Added', '_k3' => 'Three'], $aGroups['en|']['add']);
        $this->assertSame([], $aGroups['en|']['upd']);
        $this->assertSame([], $aGroups['en|']['old']);
    }

    /**
     * A string changed only from the texts a file names is folded to the net change, which
     * expects the texts the first change did, and the later ones it leaves.
     */
    public function testGuardedUpdatesAreChained(): void
    {
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_chain" old="A">B</string_upd>'
                . '<string_upd name="_late_force" old="A">B</string_upd>'
                . '<string_upd name="_early_force" force="1">B</string_upd>'
                . '<string_upd name="_early_force_miss" force="1">B</string_upd>'
                . '<string_upd name="_deleted" old="A">B</string_upd>'
                . '<string_upd name="_added" old="A">B</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_chain" old="B">C</string_upd>'
                . '<string_upd name="_late_force">C</string_upd>'
                . '<string_upd name="_early_force" old="B">C</string_upd>'
                . '<string_upd name="_early_force_miss" old="Other">C</string_upd>'
                . '<string_del name="_deleted"/>'
                . '<string_add name="_added">New</string_add>'),
            $this->_xml('2026110300_c_en.xml', 'en', '<string_upd name="_chain" old_md5="' . md5('C') . '">D</string_upd>'),
        ]);
        $g = $aGroups['en|'];

        $this->assertSame(['_chain' => 'D', '_late_force' => 'C', '_early_force' => 'C', '_early_force_miss' => 'B'], $g['upd']);
        $this->assertSame(['_chain' => [md5('A'), md5('B'), md5('C')]], $g['old'], 'a later change that always applies, or follows one that did, has no guard of its own');
        $this->assertSame(['_deleted' => true], $g['del']);
        $this->assertSame(['_added' => 'New'], $g['add']);

        // What it writes reads back as the same guards.
        $aRead = BxDolMigrations::readLanguageFile(foldXml($g));
        $this->assertSame($g['upd'], $aRead['upd']);
        $this->assertSame($g['old'], $aRead['old']);
    }

    /**
     * Two guarded updates of a key that do not chain (the second does not accept what the first
     * leaves) give a different text by where a site starts: A -> B but C -> D. One update cannot
     * do both, so the fold is refused rather than writing D for a site that ends with B.
     */
    public function testGuardedUpdatesThatDoNotChainAreRefused(): void
    {
        $aPaths = [
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_k" old="A">B</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_k" old="C">D</string_upd>'),
        ];
        try {
            foldStrings($aPaths);
            $this->fail('the fold of updates that do not chain must be refused');
        }
        catch (RuntimeException $e) {
            $this->assertStringContainsString('_k', $e->getMessage());
        }

        // A third update that accepts the result of the combined two is a chain again.
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_k" old="A">B</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_k" old="B">D</string_upd>'),
            $this->_xml('2026110300_c_en.xml', 'en', '<string_upd name="_k" old="D">E</string_upd>'),
        ]);
        $this->assertSame(['_k' => 'E'], $aGroups['en|']['upd']);
        $this->assertSame(['_k' => [md5('A'), md5('B'), md5('D')]], $aGroups['en|']['old']);
    }

    /** Guarded updates that fold to the same result for every starting text. */
    public function testGuardedUpdatesWithTheSameResultAreFolded(): void
    {
        // The second never applies after the first: the first alone decides.
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_dead" old="A">B</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_dead" old="A">D</string_upd>'),
        ]);
        $this->assertSame(['_dead' => 'B'], $aGroups['en|']['upd']);
        $this->assertSame(['_dead' => [md5('A')]], $aGroups['en|']['old']);

        // Both leave the same text.
        $aGroups = foldStrings([
            $this->_xml('2026110100_a_en.xml', 'en', '<string_upd name="_same" old="A">B</string_upd>'),
            $this->_xml('2026110200_b_en.xml', 'en', '<string_upd name="_same" old="C">B</string_upd>'),
        ]);
        $this->assertSame(['_same' => 'B'], $aGroups['en|']['upd']);
        $this->assertSame(['_same' => [md5('A'), md5('C')]], $aGroups['en|']['old']);
    }

    /**
     * Deleting a key removes it in every language, so a Russian add of a key that an English file of another folder
     * deletes later is not carried; one after the deletion is. Folding a folder alone does not see that file.
     */
    public function testAddsBeforeADeletionOfAnotherFolderAreDropped(): void
    {
        $sDeleting = $this->_xml('2026110300_c_en.xml', 'en', '<string_del name="_gone"/><string_del name="_readded"/><string_del name="_upd"/>');
        $aRu = [
            $this->_xml('2026110100_a_ru.xml', 'ru', '<string_add name="_gone">Ru</string_add><string_add name="_readded">Ru1</string_add><string_add name="_kept">Ru</string_add><string_upd name="_upd" old="A">B</string_upd>'),
            $this->_xml('2026110400_d_ru.xml', 'ru', '<string_add name="_readded">Ru2</string_add>'),
        ];

        $aGroups = foldStrings($aRu);
        $this->assertSame(['_gone', '_readded', '_kept'], array_keys($aGroups['ru|']['add']), 'alone, nothing deletes them');

        $aGroups = foldStrings($aRu, foldDeletions(array_merge($aRu, [$sDeleting])));
        $this->assertSame(['_kept' => 'Ru', '_readded' => 'Ru2'], $aGroups['ru|']['add']);
        $this->assertSame([], $aGroups['ru|']['upd']);
        $this->assertSame([], $aGroups['ru|']['old']);

        // A deletion in the same folder or by a Russian file counts the same, and goes to English.
        $aGroups = foldStrings([
            $this->_xml('2026110500_e_en.xml', 'en', '<string_add name="_en">En</string_add>'),
            $this->_xml('2026110600_f_ru.xml', 'ru', '<string_del name="_en"/>'),
        ]);
        $this->assertSame([], $aGroups['en|']['add']);
        $this->assertSame(['_en'], array_keys($aGroups['en|']['del']));

        // The same id is not later.
        $aGroups = foldStrings([$this->_xml('2026110700_g_ru.xml', 'ru', '<string_add name="_same">Ru</string_add>')], foldDeletions([
            $this->_xml('2026110700_h_en.xml', 'en', '<string_del name="_same"/>'),
        ]));
        $this->assertSame(['_same' => 'Ru'], $aGroups['ru|']['add']);
    }

    /**
     * A deletion stays in the folder that made it, with that folder's conditions and covered files, in a group that
     * sorts first.
     */
    public function testDeletionsStayInTheirFolderAheadOfTheAdds(): void
    {
        $aCommon = [$this->_xml('2026110100_a_en.xml', 'en', '<string_add name="_gone">G</string_add><string_add name="_kept">K</string_add>')];
        $aModule = [
            $this->_xml('2026110200_b_ru.xml', 'ru', '<string_del name="_gone"/><string_del name="_other"/>'),
            $this->_xml('2026110300_c_en.xml', 'en', '<string_add name="_other">O</string_add>'),
        ];

        $aGroups = foldAllStrings(['migrations' => $aCommon, 'modules/boonex/ru/migrations' => $aModule]);

        $this->assertSame(['en|'], array_keys($aGroups['migrations']), 'no deletions in the common folder');
        $this->assertSame(['_kept' => 'K'], $aGroups['migrations']['en|']['add'], 'what the module deletes is not added');
        $this->assertSame([' del', 'en|'], array_keys($aGroups['modules/boonex/ru/migrations']));
        $this->assertSame(['_gone', '_other'], array_keys($aGroups['modules/boonex/ru/migrations'][' del']['del']));
        $this->assertSame([], $aGroups['modules/boonex/ru/migrations'][' del']['add']);
        $this->assertSame(['_other' => 'O'], $aGroups['modules/boonex/ru/migrations']['en|']['add'], 'added again by the folder itself, after the deletion');

        // The common folder runs before every other: what a later file of a module adds comes after its deletion.
        $aGroups = foldAllStrings(['migrations' => [$this->_xml('2026110400_d_en.xml', 'en', '<string_del name="_kept"/>')], 'modules/boonex/ru/migrations' => [$this->_xml('2026110500_e_en.xml', 'en', '<string_add name="_kept">Again</string_add>')]]);
        $this->assertSame([' del'], array_keys($aGroups['migrations']));
        $this->assertSame(['_kept' => 'Again'], $aGroups['modules/boonex/ru/migrations']['en|']['add']);

        $this->assertSame([], foldAllStrings([]));
    }

    /**
     * Baselines run common first, and the order of modules is not known here: a string a module deletes and
     * another folder adds, or sets whatever its text is, after that would be deleted by the module's baseline.
     */
    #[DataProvider('providerDeletedInAModuleAndSetElsewhere')]
    public function testDeletionOfAModuleBeforeASetOfAnotherFolderIsRefused(string $sOther, string $sBody): void
    {
        $aModule = [$this->_xml('2026110200_b_ru.xml', 'ru', '<string_del name="_k"/>')];
        $aOther = [$this->_xml('2026110300_c_en.xml', 'en', $sBody)];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('string _k is deleted in modules/boonex/ru/migrations and added or set again in ' . $sOther);
        foldAllStrings(['modules/boonex/ru/migrations' => $aModule, $sOther => $aOther]);
    }

    public static function providerDeletedInAModuleAndSetElsewhere(): array
    {
        return [
            'added in common' => ['migrations', '<string_add name="_k">K</string_add>'],
            'set in common' => ['migrations', '<string_upd name="_k">K</string_upd>'],
            'added in another module' => ['modules/boonex/other/migrations', '<string_add name="_k">K</string_add>'],
        ];
    }

    public function testDeletionOfAModuleWithNothingSetAfterItIsNotRefused(): void
    {
        $aModule = [$this->_xml('2026110200_b_ru.xml', 'ru', '<string_del name="_k"/>')];
        $aOther = [
            $this->_xml('2026110100_a_en.xml', 'en', '<string_add name="_k">K</string_add>'),
            // Guarded by an old text, it does nothing to a string that is gone.
            $this->_xml('2026110300_c_en.xml', 'en', '<string_upd name="_k" old="K">L</string_upd>'),
        ];

        $aGroups = foldAllStrings(['migrations' => $aOther, 'modules/boonex/ru/migrations' => $aModule]);
        $this->assertSame([], $aGroups['migrations']['en|']['add'], 'the add is before the deletion');
        $this->assertSame([' del'], array_keys($aGroups['modules/boonex/ru/migrations']));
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

    /** A Fold that knows sys_options by the schema a database gives it: the name is its unique key. */
    private function _foldWithOptions(): Fold
    {
        $o = new Fold($this->createStub(PDO::class), []);
        $oProperty = new ReflectionProperty(Fold::class, '_aSchema');
        $oProperty->setValue($o, ['new' => ['sys_options' => ['auto' => 'id', 'columns' => [], 'indexes' => ['PRIMARY' => ['NON_UNIQUE' => '0', 'cols' => 'id'], 'name' => ['NON_UNIQUE' => '0', 'cols' => 'name']]]]]);
        return $o;
    }

    /** The ids below the limit are fixed: the code and the install SQL name them (BX_MENU_TEMPLATE_TILES is 37). */
    public function testFixedIdsStayAsNumbers(): void
    {
        foreach ([35, 36, 37, 999] as $iId)
            $this->assertTrue(Fold::isFixedId('sys_menu_templates', $iId), (string)$iId);
        foreach ([0, 1000, 1234, null] as $iId)
            $this->assertFalse(Fold::isFixedId('sys_menu_templates', $iId), (string)$iId);
        $this->assertFalse(Fold::isFixedId('sys_menu_items', 37));
        $this->assertFalse(Fold::isFixedId('sys_objects_menu', 5));
    }

    /** A new option row comes with the value an updated site got from the migrations, not the new install default. */
    public function testNewRowsGetTheirUpgradeValues(): void
    {
        $o = $this->_foldWithOptions();
        $aRow = ['name' => 'sys_header_align_standard_visitor', 'value' => 'start', 'order' => 5];
        $this->assertSame(['name' => 'sys_header_align_standard_visitor', 'value' => 'center', 'order' => 5], $o->upgraded('sys_options', $aRow));
        $this->assertSame(['sys_options'], array_keys(Fold::UPGRADE_VALUES));
        foreach (['sys_header_menu_standard_visitor' => 'main', 'sys_header_toolbar_standard_visitor' => 'member', 'sys_header_toolbar_application_visitor' => 'member'] as $sName => $sValue)
            $this->assertSame($sValue, $o->upgraded('sys_options', ['name' => $sName, 'value' => 'x'])['value'], $sName);

        // Another row, another table, a column the row has not: untouched.
        $aOther = ['name' => 'sys_other', 'value' => 'start'];
        $this->assertSame($aOther, $o->upgraded('sys_options', $aOther));
        $this->assertSame($aRow, $o->upgraded('sys_menu_items', $aRow));
        $this->assertSame(['name' => 'sys_header_align_standard_visitor'], $o->upgraded('sys_options', ['name' => 'sys_header_align_standard_visitor']));
    }

    /** A value the database works out (UNIX_TIMESTAMP() for files that were there before the update) is written as it is, not quoted. */
    public function testUpgradeValueCanBeAnSqlExpression(): void
    {
        $o = $this->_foldWithOptions();
        $aRow = $o->upgraded('sys_options', ['name' => 'sys_transcoder_unsigned_before', 'value' => '0']);
        $this->assertSame(['sql' => 'UNIX_TIMESTAMP()'], $aRow['value']);
        $oMethod = new ReflectionMethod(Fold::class, '_value');
        $this->assertSame('UNIX_TIMESTAMP()', $oMethod->invoke($o, $aRow['value']));
    }

    /** The operator's choices are never overwritten by a changed install default; the other options follow the migrations. */
    public function testChosenValuesAreListed(): void
    {
        $this->assertSame(['sys_upgrade_channel', 'sys_site_splash_enabled', 'sys_account_require_profile', 'sys_iconset_default', 'bx_artificer_use_htmx', 'bx_messenger_jitsi_server'], array_keys(Fold::KEEP_VALUES['sys_options']));
        foreach (Fold::KEEP_VALUES['sys_options'] as $aColumns)
            $this->assertSame(['value'], $aColumns);
        // Options whose default a migration changed on updated sites (UPDATE ... WHERE the old value) are not kept.
        $this->assertArrayNotHasKey('bx_events_time_format', Fold::KEEP_VALUES['sys_options']);
        // What the check against the migrations compares.
        $this->assertSame(['sys_options', 'sys_menu_templates'], Fold::SITE_TABLES);
    }

    /** diffFinal() compares indexes by this: the same columns with another uniqueness or type are another index. */
    public function testIndexSignatureTellsUniquenessAndTypeApart(): void
    {
        $r = ['parts' => 'title(32),id', 'cols' => 'title,id', 'NON_UNIQUE' => '1', 'INDEX_TYPE' => 'BTREE'];
        $this->assertSame('title(32),id non-unique BTREE', Fold::indexSignature($r));
        $this->assertNotSame(Fold::indexSignature($r), Fold::indexSignature(['NON_UNIQUE' => '0'] + $r));
        $this->assertNotSame(Fold::indexSignature($r), Fold::indexSignature(['INDEX_TYPE' => 'FULLTEXT'] + $r));
        $this->assertNotSame(Fold::indexSignature($r), Fold::indexSignature(['parts' => 'title,id'] + $r));
    }

    /** A changed `order` is noise, except in the tables whose order a baseline carries. */
    public function testOrderIsCarriedOnlyForListedTables(): void
    {
        $this->assertTrue(Fold::isNoise('sys_options_categories', 'order', 1, 2));
        $this->assertCount(19, Fold::ORDER_TABLES);
        foreach (Fold::ORDER_TABLES as $sTable)
            $this->assertFalse(Fold::isNoise($sTable, 'order', 1, 2), $sTable);

        // The other rules do not depend on the table.
        $this->assertTrue(Fold::isNoise('sys_menu_items', 'title', null, ''));
        $this->assertTrue(Fold::isNoise('sys_menu_items', 'added', '1700000000', '1700000100'));
        $this->assertFalse(Fold::isNoise('sys_menu_items', 'title', 'A', 'B'));
        $this->assertFalse(Fold::isNoise('sys_options_categories', 'title', 'A', 'B'));
    }

    /** The wiki text of the blocks and the time a block's text was saved differ on every site: nothing of them goes into a baseline. */
    public function testWikiTextAndItsTimeAreNotCarried(): void
    {
        $this->assertContains('sys_pages_wiki_blocks', Fold::SKIPPED_ROWS);
        $this->assertTrue(Fold::isNoise('sys_pages_blocks', 'text_updated', '1796716945', '1796716957'));
        $this->assertTrue(Fold::isNoise('sys_pages_blocks', 'text_updated', '1700000000', '1796716957'), 'whatever the distance');
        $this->assertFalse(Fold::isNoise('sys_pages_blocks', 'title', 'A', 'B'));
        $this->assertTrue(Fold::onlyNoise('sys_pages_blocks', [['title' => 'a', 'text_updated' => '1']], [['title' => 'a', 'text_updated' => '2000000000']]));
        $this->assertFalse(Fold::onlyNoise('sys_pages_blocks', [['title' => 'a', 'text_updated' => '1']], [['title' => 'b', 'text_updated' => '2']]));
    }

    public function testRowsDifferingOnlyInOrderAreNoiseForUnlistedTables(): void
    {
        $aOld = [['name' => 'a', 'order' => 1]];
        $aNew = [['name' => 'a', 'order' => 2]];
        $this->assertTrue(Fold::onlyNoise('sys_options_categories', $aOld, $aNew));
        $this->assertFalse(Fold::onlyNoise('sys_options', $aOld, $aNew));
    }

    public function testDefaultValue(): void
    {
        $this->assertNull(Fold::defaultValue(['COLUMN_DEFAULT' => 'NULL']));
        $this->assertNull(Fold::defaultValue(['COLUMN_DEFAULT' => null]));
        $this->assertSame("it's", Fold::defaultValue(['COLUMN_DEFAULT' => "'it''s'"]));
        $this->assertSame('0', Fold::defaultValue(['COLUMN_DEFAULT' => '0']));
    }

    private function _col(string $sType, bool $bNull = false): array
    {
        return ['COLUMN_TYPE' => $sType, 'IS_NULLABLE' => $bNull ? 'YES' : 'NO', 'COLUMN_DEFAULT' => null, 'EXTRA' => ''];
    }

    private function _index(string $sCols, bool $bUnique): array
    {
        return ['parts' => $sCols, 'cols' => $sCols, 'NON_UNIQUE' => $bUnique ? '0' : '1', 'INDEX_TYPE' => 'BTREE'];
    }

    private function _table(array $aColumns, array $aIndexes = []): array
    {
        return ['columns' => $aColumns, 'indexes' => $aIndexes, 'create' => 'CREATE TABLE `t` ()', 'auto' => ''];
    }

    /** A Fold that has the two releases' schemas without a database. */
    private function _fold(array $aOld, array $aNew): Fold
    {
        $o = new Fold($this->createStub(PDO::class), []);
        $this->_set($o, '_aSchema', ['old' => $aOld, 'new' => $aNew]);
        return $o;
    }

    private function _set(Fold $o, string $sProperty, $mixed): void
    {
        $r = new ReflectionProperty(Fold::class, $sProperty);
        $r->setAccessible(true);
        $r->setValue($o, $mixed);
    }

    public static function narrowingProvider(): array
    {
        $c = function (string $s, bool $bNull = false) { return ['COLUMN_TYPE' => $s, 'IS_NULLABLE' => $bNull ? 'YES' : 'NO']; };
        return [
            'wider int' => [$c('int(11)'), $c('bigint(20)'), false],
            'same' => [$c('varchar(255)'), $c('varchar(255)'), false],
            'smaller int' => [$c('int(11)'), $c('smallint(6)'), true],
            'unsigned to signed, same size' => [$c('int(10) unsigned'), $c('int(11)'), true],
            'signed to unsigned' => [$c('int(11)'), $c('int(10) unsigned'), true],
            'unsigned to a bigger signed' => [$c('int(10) unsigned'), $c('bigint(20)'), false],
            'shorter varchar' => [$c('varchar(255)'), $c('varchar(100)'), true],
            'longer varchar' => [$c('varchar(100)'), $c('varchar(255)'), false],
            'varchar to text' => [$c('varchar(255)'), $c('text'), false],
            'text to varchar' => [$c('text'), $c('varchar(255)'), true],
            'text to longtext' => [$c('text'), $c('longtext'), false],
            'null to not null' => [$c('int(11)', true), $c('int(11)'), true],
            'not null to null' => [$c('int(11)'), $c('int(11)', true), false],
            'decimal fewer digits' => [$c('decimal(10,2)'), $c('decimal(8,2)'), true],
            'decimal fewer decimals' => [$c('decimal(10,2)'), $c('decimal(10,1)'), true],
            'decimal wider' => [$c('decimal(10,2)'), $c('decimal(12,2)'), false],
            'double to float' => [$c('double'), $c('float'), true],
            'enum value added at the end' => [$c("enum('a','b')"), $c("enum('a','b','c')"), false],
            'enum value removed' => [$c("enum('a','b','c')"), $c("enum('a','b')"), true],
            'enum reordered' => [$c("enum('a','b')"), $c("enum('b','a')"), true],
            'set value inserted in the middle' => [$c("set('a','c')"), $c("set('a','b','c')"), true],
            'int to varchar' => [$c('int(11)'), $c('varchar(11)'), true],
            'datetime to timestamp' => [$c('datetime'), $c('timestamp'), true],
        ];
    }

    #[DataProvider('narrowingProvider')]
    public function testNarrowing(array $rOld, array $rNew, bool $bNarrow): void
    {
        $this->assertSame($bNarrow, Fold::narrowing($rOld, $rNew) !== null);
    }

    public function testSchemaWarnsWhereAMigrationFailsOrLosesData(): void
    {
        $o = $this->_fold(
            ['t' => $this->_table(['id' => $this->_col('int(11)'), 'title' => $this->_col('varchar(255)'), 'old_name' => $this->_col('varchar(64)')])],
            ['t' => $this->_table(
                ['id' => $this->_col('int(11)'), 'title' => $this->_col('varchar(100)'), 'new_name' => $this->_col('varchar(64)')],
                ['uniq' => $this->_index('title', true), 'plain' => $this->_index('id', false)]
            )]
        );
        $a = $o->schema('t');

        // The statements are still generated; the person is told what they do to the rows.
        $this->assertContains("BxDolMigrationsHelper::sql('ALTER TABLE `t` MODIFY `title` varchar(100) NOT NULL;');", $a['add']);
        $sWarnings = implode("\n", array_keys($o->aWarnings));
        $this->assertStringContainsString('t.title: varchar(255) NOT NULL -> varchar(100) NOT NULL narrows the column', $sWarnings);
        $this->assertStringContainsString('t index uniq: UNIQUE (title) is new', $sWarnings);
        $this->assertStringContainsString('`old_name` is dropped and `new_name` is added with the same type (varchar(64))', $sWarnings);
        $this->assertStringNotContainsString('index plain', $sWarnings);
        $this->assertCount(3, $o->aWarnings);
    }

    public function testNothingToWarnAboutForWideningAndLooserKeys(): void
    {
        $o = $this->_fold(
            ['t' => $this->_table(['a' => $this->_col('int(11)'), 'b' => $this->_col('int(11)')], ['u' => $this->_index('a', true)])],
            ['t' => $this->_table(['a' => $this->_col('bigint(20)'), 'b' => $this->_col('int(11)', true)], ['u' => ['parts' => 'a,b', 'cols' => 'a,b', 'NON_UNIQUE' => '0', 'INDEX_TYPE' => 'BTREE']])]
        );
        $o->schema('t');
        $this->assertSame([], $o->aWarnings);
    }

    public function testNameInATextIsNoTableToDrop(): void
    {
        // "UPDATE existing content" in a description is read as a statement on a table named `existing`.
        $o = $this->_fold(['bx_gone' => $this->_table(['id' => $this->_col('int(11)')])], []);
        $this->assertSame(['add' => [], 'drop' => []], $o->schema('existing'));
        $this->assertSame(["BxDolMigrationsHelper::sql('DROP TABLE IF EXISTS `bx_gone`;');"], $o->schema('bx_gone')['drop']);
    }

    public function testListedMigrationsRunAfterTheRows(): void
    {
        $this->assertTrue(Fold::runsAfterRows('/x/migrations/2026112382_splash_site_description.php'));
        $this->assertFalse(Fold::runsAfterRows('/x/migrations/2026112381_default_terms_privacy_complete.php'));
        $this->assertFalse(Fold::runsAfterRows('/x/migrations/2026112382_splash_site_description_more.php'));
    }

    public function testTablesAreNotTakenFromQuotedTextOrComments(): void
    {
        $this->assertSame(['t'], Fold::tables("INSERT INTO `t` (`d`) VALUES ('UPDATE existing content')"));
        $this->assertSame(['t'], Fold::tables('INSERT INTO t (d) VALUES ("DELETE FROM one")'));
        // '' and \' do not end the string
        $this->assertSame(['t'], Fold::tables("INSERT INTO t (d) VALUES ('it''s UPDATE a and \\' UPDATE b')"));
        // an apostrophe in a comment does not open a string, a comment mark in a string does not open a comment
        $this->assertSame(['t', 'u'], Fold::tables("-- don't UPDATE x\nINSERT INTO t (d) VALUES ('-- UPDATE y'); /* UPDATE z */ UPDATE u SET a = 1"));
        // quoted identifiers stay
        $this->assertSame("UPDATE `it's` SET x = 1", Fold::withoutLiterals("UPDATE `it's` SET x = 1"));
        $this->assertSame(['t'], Fold::tables('UPDATE `t` SET `x` = 1'));
        $this->assertSame(['t'], Fold::writes("UPDATE t SET d = 'INSERT INTO actions'"));
        $this->assertNull(Fold::unsupported("INSERT INTO `a` VALUES ('PREPARE x')"));
        $this->assertSame('a statement of a kind it does not read', Fold::unsupported("CREATE INDEX i ON a (b) COMMENT 'UPDATE existing content'"));
    }

    public function testRenamedTableIsReported(): void
    {
        $aColumns = ['id' => $this->_col('int(11)'), 'title' => $this->_col('varchar(64)')];
        $o = $this->_fold(
            ['bx_old' => $this->_table($aColumns), 'bx_kept' => $this->_table(['id' => $this->_col('int(11)')])],
            ['bx_new' => $this->_table($aColumns), 'bx_kept' => $this->_table(['id' => $this->_col('int(11)')]), 'bx_other' => $this->_table(['x' => $this->_col('int(11)')])]
        );
        $o->compare();
        $this->assertSame(['bx_old: the table is gone and bx_new has the same columns; if it is a rename, the migration drops the data, so write it by hand (RENAME TABLE `bx_old` TO `bx_new`)'], array_keys($o->aWarnings));
    }

    public function testStatementsFoldCannotReadAreRecognised(): void
    {
        $this->assertSame('VIEW', Fold::unsupported('CREATE OR REPLACE VIEW `v` AS SELECT 1'));
        $this->assertSame('VIEW', Fold::unsupported('CREATE ALGORITHM=MERGE VIEW `v` AS SELECT 1'));
        $this->assertSame('TRIGGER', Fold::unsupported('CREATE TRIGGER `t` BEFORE INSERT ON `a` FOR EACH ROW INSERT INTO `b` VALUES (1)'));
        $this->assertSame('PROCEDURE', Fold::unsupported('DROP PROCEDURE IF EXISTS `p`'));
        $this->assertSame('RENAME TABLE', Fold::unsupported('RENAME TABLE `a` TO `b`'));
        $this->assertSame('PREPARE', Fold::unsupported('PREPARE s FROM @q'));
        $this->assertSame('a statement of a kind it does not read', Fold::unsupported('CREATE INDEX `i` ON `a` (`b`)'));
        $this->assertNull(Fold::unsupported('INSERT INTO `a` VALUES (1)'));
        $this->assertNull(Fold::unsupported('CREATE TABLE IF NOT EXISTS `a` (`id` int)'));
        $this->assertNull(Fold::unsupported('ALTER TABLE `a` ADD `b` int'));
        $this->assertNull(Fold::unsupported('SET @a = 1'));
    }

    public function testUnsupportedStatementsWarnOnlyWhenTheReleasesDiffer(): void
    {
        $o = new Fold($this->createStub(PDO::class), []);
        $this->_set($o, '_aUnsupported', [
            'old' => ['a/install.sql' => ['CREATE VIEW `same` AS SELECT 1'], 'b/install.sql' => ['CREATE VIEW `v` AS SELECT 1']],
            'new' => ['a/install.sql' => ['CREATE VIEW `same` AS SELECT 1'], 'b/install.sql' => ['CREATE VIEW `v` AS SELECT 2']],
        ]);
        $o->compare();
        $this->assertCount(2, $o->aWarnings); // the old statement went and the new one came
        foreach (array_keys($o->aWarnings) as $s) {
            $this->assertStringStartsWith('b/install.sql: VIEW is added, changed or removed', $s);
            $this->assertStringNotContainsString('same', $s);
        }
    }

    public function testFailingStatementIsAWarningOnlyWhenOneReleaseHasIt(): void
    {
        $o = new Fold($this->createStub(PDO::class), []);
        $this->_set($o, '_aErrors', ['old' => ['a.sql: dup' => true, 'b.sql: gone' => true], 'new' => ['a.sql: dup' => true, 'c.sql: new' => true]]);
        $o->compare();
        $this->assertSame(['a.sql: dup'], array_keys($o->aNotes));
        $this->assertSame(['b.sql: gone (in the old release only)', 'c.sql: new (in the new release only)'], array_keys($o->aWarnings));
    }

    public function testAddonSqlRunsAfterSystemSqlLikeInTheInstaller(): void
    {
        $sTree = "$this->_sDir/tree";
        mkdir("$sTree/install/sql", 0777, true);
        foreach (['sys-alerts-desc.sql', 'addon.sql', 'system.sql'] as $s)
            file_put_contents("$sTree/install/sql/$s", '');
        $a = Fold::files($sTree);
        $this->assertSame(['system/system.sql', 'system/addon.sql', 'system/sys-alerts-desc.sql'], array_keys($a));
        $this->assertSame(["$sTree/install/sql/addon.sql", 'migrations', 'install'], $a['system/addon.sql']);
        array_map('unlink', glob("$sTree/install/sql/*"));
        rmdir("$sTree/install/sql");
        rmdir("$sTree/install");
        rmdir($sTree);
    }

    public function testSplitSystemKeepsTheLegacyLabelAndInstallerOrder(): void
    {
        $sDir = "$this->_sDir/install/sql";
        mkdir("$sDir/system", 0777, true);
        try {
            file_put_contents("$sDir/addon.sql", '');
            file_put_contents("$sDir/system/020-options.sql", "INSERT INTO t VALUES (1);");
            file_put_contents("$sDir/system/010-init.sql", "CREATE TABLE t (id int);");
            $aFiles = Fold::files($this->_sDir);
            $this->assertSame(['system/system.sql', 'system/addon.sql'], array_keys($aFiles));
            $this->assertSame(["$sDir/system", 'migrations', 'install'], $aFiles['system/system.sql']);
            $this->assertSame(['CREATE TABLE t (id int);', 'INSERT INTO t VALUES (1);'], Fold::statements("$sDir/system"));

            file_put_contents("$sDir/system.sql", '');
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Two system SQL sources');
            Fold::files($this->_sDir);
        } finally {
            array_map('unlink', glob("$sDir/system/*.sql"));
            array_map('unlink', glob("$sDir/*.sql"));
            rmdir("$sDir/system");
            rmdir($sDir);
            rmdir("$this->_sDir/install");
        }
    }

    public function testEachSystemTableAndItsRowsBelongToOneFile(): void
    {
        $aTables = $aPrefixes = [];
        foreach (BxTestSystemSql::files() as $sPath) {
            $sName = basename($sPath);
            $this->assertMatchesRegularExpression('/^[0-9]{3}-[a-z0-9-]+\.sql$/D', $sName);
            $sPrefix = explode('-', $sName)[0];
            $this->assertArrayNotHasKey($sPrefix, $aPrefixes, $sName);
            $aPrefixes[$sPrefix] = true;
            $aStatements = Fold::statements($sPath);
            $this->assertNotEmpty($aStatements, $sName);
            foreach ($aStatements as $sStatement) {
                if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)/i', $sStatement, $aMatch)) {
                    $this->assertArrayNotHasKey($aMatch[1], $aTables, $sName);
                    $aTables[$aMatch[1]] = $sName;
                    // ON UPDATE in a column definition does not write rows.
                    continue;
                }
                foreach (Fold::writes($sStatement) as $sTable)
                    $this->assertSame($sName, $aTables[$sTable] ?? null, "Write to $sTable in $sName");
            }
        }
        $this->assertNotEmpty($aTables);
    }

    public function testRowsWithASitesOwnValueAreLeftOut(): void
    {
        $this->assertTrue(Fold::hasPlaceholder([['name' => 'x', 'email' => Fold::PLACEHOLDER]]));
        $this->assertTrue(Fold::hasPlaceholder([['a' => 1], ['b' => 'x' . Fold::PLACEHOLDER]]));
        $this->assertFalse(Fold::hasPlaceholder([['name' => 'x', 'ref' => ['ref' => 't', 'key' => ['n' => 'y']], 'n' => null]]));
        $this->assertFalse(Fold::hasPlaceholder([]));
    }

    public function testWritesIgnoreOnDuplicateKeyUpdate(): void
    {
        $this->assertSame(['a'], Fold::writes('INSERT INTO `a` (`x`) VALUES (1) ON DUPLICATE KEY UPDATE `x` = 2'));
        $this->assertSame(['a', 'b'], Fold::writes("UPDATE `a` SET x = 1;\nDELETE FROM `b` WHERE y = 2"));
        $this->assertSame([], Fold::writes('ALTER TABLE `a` ADD `b` int'));
    }

    public function testSqlMigrationOnRowsTheInstallSqlDoesNotFillIsReported(): void
    {
        $o = new Fold($this->createStub(PDO::class), []);
        $this->_set($o, '_aEffects', ['new' => ['system/system.sql' => ['sys_options' => [[], [['id' => 1]]], 'bx_posts_data' => [[], []]]]]);
        $sPath = "$this->_sDir/2026110100_data.sql";
        file_put_contents($sPath, "-- UNA-Migration-Min-System-Version: 15.0.0\nUPDATE `sys_options` SET `value` = 1;\nUPDATE `bx_posts_data` SET `title` = 'x' WHERE 1;\nALTER TABLE `bx_posts_data` ADD `z` int;\n");
        $o->checkSqlMigration($sPath);
        $this->assertCount(1, $o->aWarnings);
        $this->assertStringContainsString('2026110100_data.sql: it changes rows of bx_posts_data', array_key_first($o->aWarnings));

        // A file that writes strings is carried whole into the strings baseline, so nothing is lost.
        $o->aWarnings = [];
        file_put_contents($sPath, "-- UNA-Migration-Min-System-Version: 15.0.0\nUPDATE `bx_posts_data` SET `title` = 'x' WHERE 1;\nUPDATE `sys_localization_strings` SET `string` = 'x';\n");
        $o->checkSqlMigration($sPath);
        $this->assertSame([], $o->aWarnings);
    }

    public function testRecommendationCriteriaFollowTheNamedObjectAcrossInstallOrders(): void
    {
        $sTable = 'sys_recommendation_criteria';
        $aSchema = [$sTable => $this->_table(['object_id' => $this->_col('int(11)'), 'name' => $this->_col('varchar(64)')])];
        $o = $this->_fold($aSchema, $aSchema);
        $aKey = ['name' => 'bx_jobs_fans'];
        $this->_set($o, '_aIds', [
            'old' => ['sys_objects_recommendation' => [5 => $aKey]],
            'new' => ['sys_objects_recommendation' => [4 => $aKey]],
        ]);

        $r = new ReflectionMethod(Fold::class, '_normal');
        foreach (['old' => '5', 'new' => '4'] as $sVersion => $sId) {
            $aRow = $r->invoke($o, $sVersion, $sTable, ['object_id' => $sId, 'name' => 'by_friends']);
            $this->assertSame(['ref' => 'sys_objects_recommendation', 'key' => $aKey], $aRow['object_id']);
        }
        $this->assertSame([], $o->aWarnings);
    }

    public function testReferenceToAnUnknownIdIsReported(): void
    {
        $o = $this->_fold(
            [],
            ['sys_options' => $this->_table(['id' => $this->_col('int(11)'), 'category_id' => $this->_col('int(11)')])]
        );
        $this->_set($o, '_aIds', ['new' => ['sys_options_categories' => [3 => ['name' => 'general']]]]);
        $r = new ReflectionMethod(Fold::class, '_normal');
        $r->setAccessible(true);

        $this->assertSame(['id' => '1', 'category_id' => ['ref' => 'sys_options_categories', 'key' => ['name' => 'general']]], $r->invoke($o, 'new', 'sys_options', ['id' => '1', 'category_id' => '3']));
        $this->assertSame([], $o->aWarnings);

        $this->assertSame('99', $r->invoke($o, 'new', 'sys_options', ['id' => '2', 'category_id' => '99'])['category_id']);
        $this->assertCount(1, $o->aWarnings);
        $this->assertStringStartsWith('sys_options.category_id = 99: no row of sys_options_categories has this id', array_key_first($o->aWarnings));
    }

    public function testPhpCodeRunsAndFailsLikeAMigration(): void
    {
        file_put_contents("$this->_sDir/2026110100_returns_false.php", "<?php defined('BX_DOL') or die('hack attempt');\n/*\n * UNA-Migration-Min-System-Version: 15.0.0\n */\n\n\$a = 1;\nreturn function () use (\$a) { return \$a === 2; };\n");
        $sCode = foldPhpCode("$this->_sDir/2026110100_returns_false.php");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('2026110100_returns_false returned false');
        eval($sCode); // NOSONAR: the code fold.php writes into a baseline
    }

    /**
     * .sql migrations that write strings or modules are carried into a baseline: install SQL has
     * neither, so the comparison cannot show them.
     */
    public function testStringAndModuleSqlIsCarried(): void
    {
        $this->assertTrue(foldCarriesSql("UPDATE `sys_localization_strings` s JOIN `sys_localization_keys` k ON k.`ID` = s.`IDKey` SET s.`String` = 'New' WHERE k.`Key` = '_k' AND BINARY s.`String` = 'Old';"));
        $this->assertTrue(foldCarriesSql("UPDATE `sys_modules` SET `title` = 'Posts' WHERE `name` = 'bx_posts' AND `title` = 'Blog';"));
        $this->assertFalse(foldCarriesSql("UPDATE `sys_options` SET `value` = '1' WHERE `name` = 'x' AND `value` = '0';"));

        $sPath = "$this->_sDir/2026120230_install_sentence_case.sql";
        file_put_contents($sPath, "-- UNA-Migration-Min-System-Version: 15.0.0-RC4\n-- UNA-Migration-Scope: install\n-- why\nUPDATE `sys_modules` SET `title` = 'Posts' WHERE `title` = 'Blog';\n");
        $sCarried = foldCarriedSql([$sPath]);
        $this->assertStringStartsWith("-- 2026120230_install_sentence_case\n", $sCarried);
        $this->assertStringNotContainsString('UNA-Migration-', $sCarried, 'the baseline declares its own scope and version');
        $this->assertSame(["UPDATE `sys_modules` SET `title` = 'Posts' WHERE `title` = 'Blog'"], BxDolMigrations::splitSql($sCarried));

        $this->assertSame('15_0_0_rc5', BxDolMigrations::baselineRelease('2026120305_install_baseline_15_0_0_rc5_strings'), 'one release with the other baselines');

        // A file without its last semicolon, and one with a routine written with DELIMITER: every
        // statement stays apart.
        $sNoEnd = "$this->_sDir/2026120231_install_no_end.sql";
        file_put_contents($sNoEnd, "-- UNA-Migration-Min-System-Version: 15.0.0-RC4\nUPDATE `sys_modules` SET `title` = 'A' WHERE `title` = 'B'");
        $sRoutine = "$this->_sDir/2026120232_install_routine.sql";
        file_put_contents($sRoutine, "-- UNA-Migration-Min-System-Version: 15.0.0-RC4\nDELIMITER //\nCREATE PROCEDURE `p`() BEGIN SELECT 1; SELECT 2; END //\nDELIMITER ;\nUPDATE `sys_modules` SET `title` = 'C' WHERE `title` = 'D';\n");
        $this->assertSame([
            "UPDATE `sys_modules` SET `title` = 'A' WHERE `title` = 'B'",
            'CREATE PROCEDURE `p`() BEGIN SELECT 1; SELECT 2; END',
            "UPDATE `sys_modules` SET `title` = 'C' WHERE `title` = 'D'",
        ], BxDolMigrations::splitSql(foldCarriedSql([$sNoEnd, $sRoutine])));
    }

    private function _block(array $a = []): array
    {
        return $a + ['id' => '1', 'object' => 'sys_home', 'module' => 'system', 'title_system' => '', 'title' => '_t', 'type' => 'lang', 'content' => '', 'cell_id' => '1', 'order' => '1', 'active' => '1', 'active_api' => '0', 'config_api' => ''];
    }

    /**
     * A Fold whose releases changed the blocks of the install file $sLabel (a scope $sScope file): $aOldRows and $aNewRows
     * are the blocks the previous release and the new one have after it, $aNewBefore what the new one has before it.
     * Also the pages (sys_objects_page rows by [old, new]) when $aPages is given.
     */
    private function _foldBlocks(string $sLabel, array $aOldRows, array $aNewRows, array $aNewBefore = [], array $aPages = []): Fold
    {
        $oPdo = $this->createStub(PDO::class);
        $oPdo->method('quote')->willReturnCallback(function ($s) { return "'$s'"; });
        $o = new Fold($oPdo, []);
        $aColumns = [];
        foreach (array_keys($this->_block()) as $c)
            $aColumns[$c] = ['COLUMN_TYPE' => 'varchar(255)', 'IS_NULLABLE' => 'NO', 'COLUMN_DEFAULT' => null, 'EXTRA' => $c === 'id' ? 'auto_increment' : ''];
        $aTables = ['sys_pages_blocks' => ['columns' => $aColumns, 'indexes' => [], 'create' => '', 'auto' => 'id']];
        $aEffectsOld = ['sys_pages_blocks' => [$aOldRows, $aOldRows]];
        $aEffectsNew = ['sys_pages_blocks' => [$aNewBefore, $aNewRows]];
        if ($aPages) {
            $aPageColumns = ['id' => $aColumns['id'], 'object' => $aColumns['object'], 'layout_id' => $aColumns['cell_id'], 'title' => $aColumns['title']];
            $aTables['sys_objects_page'] = ['columns' => $aPageColumns, 'indexes' => ['object' => ['NON_UNIQUE' => '0', 'cols' => 'object']], 'create' => '', 'auto' => 'id'];
            $aEffectsOld['sys_objects_page'] = [$aPages[0], $aPages[0]];
            $aEffectsNew['sys_objects_page'] = [$aPages[0], $aPages[1]];
        }
        $this->_set($o, '_aSchema', ['old' => $aTables, 'new' => $aTables]);
        $this->_set($o, '_aEffects', ['old' => [$sLabel => $aEffectsOld], 'new' => [$sLabel => $aEffectsNew]]);
        $this->_set($o, '_aOrder', ['old' => [$sLabel => array_keys($aEffectsOld)], 'new' => [$sLabel => array_keys($aEffectsNew)]]);
        return $o;
    }

    public function testReferenceKeyResolvesAcrossDifferentSiteIds(): void
    {
        $sLabel = 'system/system.sql';
        $sTable = 'sys_recommendation_criteria';
        $aSchema = [$sTable => $this->_table([
            'object_id' => $this->_col('int'),
            'name' => $this->_col('varchar(64)'),
            'weight' => $this->_col('float'),
        ], ['criterion' => ['NON_UNIQUE' => '0', 'cols' => 'object_id,name']])];
        $o = $this->_fold($aSchema, $aSchema);
        $oPdo = $this->createStub(PDO::class);
        $oPdo->method('quote')->willReturnCallback(static fn($s) => "'$s'");
        $this->_set($o, '_oPdo', $oPdo);
        $aKey = ['name' => 'sys_friends'];
        $this->_set($o, '_aIds', [
            'old' => ['sys_objects_recommendation' => [3 => $aKey]],
            'new' => ['sys_objects_recommendation' => [8 => $aKey]],
        ]);
        $this->_set($o, '_aOrder', ['old' => [$sLabel => [$sTable]], 'new' => [$sLabel => [$sTable]]]);
        $this->_set($o, '_aEffects', [
            'old' => [$sLabel => [$sTable => [[], [['object_id' => '3', 'name' => 'shared', 'weight' => '1']]]]],
            'new' => [$sLabel => [$sTable => [[], [['object_id' => '8', 'name' => 'shared', 'weight' => '2']]]]],
        ]);

        $aSql = self::_statements($o->rows($sLabel, 'install'), 'install');
        $this->assertCount(1, $aSql);
        $this->assertStringContainsString("UPDATE `sys_recommendation_criteria` SET `weight` = '2'", $aSql[0]);
        $this->assertStringContainsString("FROM `sys_objects_recommendation` WHERE `name` = 'sys_friends'", $aSql[0]);
    }

    public function testIconNamesChangeOnEverySiteWhateverItsIconSet(): void
    {
        $sLabel = 'persons/enable.sql';
        $sTable = 'sys_menu_items';
        $aRow = ['set_name' => 'sys_homepage', 'module' => 'bx_persons', 'name' => 'persons-home', 'icon' => 'user', 'title' => 'old'];
        $aNew = array_replace($aRow, ['icon' => 'user-round', 'title' => 'new']);
        $aSchema = [$sTable => $this->_table(array_fill_keys(array_keys($aRow), $this->_col('varchar(255)')))];
        $o = $this->_fold($aSchema, $aSchema);
        $this->_set($o, '_aOrder', ['old' => [$sLabel => [$sTable]], 'new' => [$sLabel => [$sTable]]]);
        $this->_set($o, '_aEffects', [
            'old' => [$sLabel => [$sTable => [[], [$aRow]]]],
            'new' => [$sLabel => [$sTable => [[], [$aNew]]]],
        ]);

        $oPdo = $this->createStub(PDO::class);
        $oPdo->method('quote')->willReturnCallback(static fn($s) => "'$s'");
        $this->_set($o, '_oPdo', $oPdo);
        $this->_set($o, '_aOpt', ['release' => '15.0.0-RC5']);
        $aSql = self::_statements($o->rows($sLabel, 'enable'), 'enable');
        $this->assertCount(2, $aSql);
        $this->assertStringContainsString("SET `icon` = 'user-round'", $aSql[0]);
        $this->assertStringEndsWith("AND `icon` = 'user';", $aSql[0]);
        $this->assertStringNotContainsString('sys_iconset_default', implode("\n", $aSql));
    }

    public function testSearchSectionsKeepSiteOrderAndStillReceiveTitleChanges(): void
    {
        $sLabel = 'bx_example/enable.sql';
        $sTable = 'sys_objects_search';
        $aRow = ['ObjectName' => 'bx_example', 'Order' => '6', 'Title' => '_bx_example', 'GlobalSearch' => '1'];
        $aSchema = [$sTable => $this->_table(array_fill_keys(array_keys($aRow), $this->_col('varchar(64)')))];
        $o = $this->_fold($aSchema, $aSchema);
        $oPdo = $this->createStub(PDO::class);
        $oPdo->method('quote')->willReturnCallback(static fn($s) => "'$s'");
        $this->_set($o, '_oPdo', $oPdo);
        $this->_set($o, '_aOrder', ['old' => [$sLabel => [$sTable]], 'new' => [$sLabel => [$sTable]]]);
        $aNew = array_replace($aRow, ['Order' => '54']);
        $aEffects = [
            'old' => [$sLabel => [$sTable => [[], [$aRow]]]],
            'new' => [$sLabel => [$sTable => [[], [$aNew]]]],
        ];
        $this->_set($o, '_aEffects', $aEffects);
        $this->assertSame([], self::_statements($o->rows($sLabel, 'enable'), 'enable'));

        $aEffects['new'][$sLabel][$sTable][1][0]['Title'] = '_bx_example_new';
        $this->_set($o, '_aEffects', $aEffects);
        $this->assertSame([
            "UPDATE `sys_objects_search` SET `Title` = '_bx_example_new' WHERE `ObjectName` = 'bx_example' AND `Title` = '_bx_example';",
        ], self::_statements($o->rows($sLabel, 'enable'), 'enable'));
    }

    public function testMessengerHomepageKeepsItsInstallationTime(): void
    {
        $sLabel = 'bx_messenger/install.sql';
        $sTable = 'bx_messenger_groups';
        $aRow = ['module' => 'bx_messenger_pages', 'url' => 'i=index', 'added' => '1797191681'];
        $aNew = array_replace($aRow, ['added' => '1797191699']);
        $aSchema = [$sTable => $this->_table(array_fill_keys(array_keys($aRow), $this->_col('varchar(255)')))];
        $o = $this->_fold($aSchema, $aSchema);
        $this->_set($o, '_aOrder', ['old' => [$sLabel => [$sTable]], 'new' => [$sLabel => [$sTable]]]);
        $this->_set($o, '_aEffects', [
            'old' => [$sLabel => [$sTable => [[], [$aRow]]]],
            'new' => [$sLabel => [$sTable => [[], [$aNew]]]],
        ]);

        $this->assertSame([], self::_statements($o->rows($sLabel, 'install'), 'install'));
    }

    /** The statements of a scope, rows then deletions. */
    private static function _statements(array $aRows, string $sScope): array
    {
        return array_merge($aRows[$sScope]['rows'] ?? [], $aRows[$sScope]['delete'] ?? []);
    }

    /** A block the release adds to the home page or the dashboard comes off, on the site and in the apps. */
    public function testNewBlockOfKeptPageIsInsertedInactive(): void
    {
        foreach (['sys_home', 'sys_dashboard'] as $sPage) {
            $o = $this->_foldBlocks('system/system.sql', [], [$this->_block(['object' => $sPage, 'active' => '1', 'active_api' => '1'])]);
            $a = $o->rows('system/system.sql', 'install');
            $this->assertCount(1, self::_statements($a, 'install'), $sPage);
            $this->assertSame(
                "INSERT INTO `sys_pages_blocks` (`object`, `module`, `title_system`, `title`, `type`, `content`, `cell_id`, `order`, `active`, `active_api`, `config_api`) SELECT '$sPage', 'system', '', '_t', 'lang', '', '1', '1', '0', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '$sPage' AND `module` = 'system' AND `title_system` = '' AND `title` = '_t' AND `type` = 'lang' AND `content` = '');",
                $a['install']['rows'][0], $sPage);
            // Not on in the apps either: the admin switches it on, and no app statement turns it on.
            $this->assertSame([], self::_statements($a, 'app'), $sPage);
        }
    }

    /** The app baseline never switches a block of a kept page on in the apps; it carries its config_api. */
    public function testAppBaselineDoesNotActivateKeptBlocks(): void
    {
        $aNew = $this->_block(['title' => '_new', 'active' => '0']);
        $aSite = $this->_block(['title' => '_site']);
        $o = $this->_foldBlocks('system/enable-app-pages.sql', [$aSite],
            [array_replace($aNew, ['active_api' => '1', 'config_api' => '{}']), array_replace($aSite, ['active_api' => '1', 'config_api' => '{}'])],
            [$aNew, $aSite]);
        $a = $o->rows('system/enable-app-pages.sql', 'app');
        $this->assertSame(["UPDATE `sys_pages_blocks` SET `config_api` = '{}' WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '' AND `title` = '_new' AND `type` = 'lang' AND `content` = '' AND `config_api` = '';"], self::_statements($a, 'app'));
        $this->assertSame([], self::_statements($a, 'install'));
        $this->assertSame([], self::_statements($a, 'enable'));

        // A block that an app file itself adds comes off as well.
        $a = $this->_foldBlocks('system/enable-app-pages.sql', [], [array_replace($aNew, ['active_api' => '1'])])->rows('system/enable-app-pages.sql', 'app');
        $this->assertStringContainsString("'0', '0', '' FROM DUAL", $a['app']['rows'][0]);
    }

    /** A block that the previous release has is the site's: no UPDATE, no DELETE, whatever changed. */
    public function testExistingBlocksOfKeptPagesAreNotChanged(): void
    {
        $aMoved = $this->_block(['title' => '_moved']);
        $aGone = $this->_block(['title' => '_gone', 'object' => 'sys_dashboard']);
        $aDup = [$this->_block(['title' => '_dup', 'cell_id' => '1']), $this->_block(['title' => '_dup', 'cell_id' => '2'])];
        $o = $this->_foldBlocks('system/system.sql',
            [$aMoved, $aGone, $aDup[0], $aDup[1]],
            [array_replace($aMoved, ['cell_id' => '3', 'active' => '0', 'active_api' => '1']), array_replace($aDup[0], ['cell_id' => '5'])],
            [$aMoved, $aGone, $aDup[0], $aDup[1]]);
        $a = $o->rows('system/system.sql', 'install');
        $this->assertSame([], $a, 'nothing is written for the blocks an updated site has');
        $this->assertSame([], self::_statements($a, 'app'));
        $aNotes = implode("\n", array_keys($o->aNotes));
        $this->assertStringContainsString('sys_pages_blocks sys_home _moved: the new release changes cell_id, active, active_api; an updated site keeps the block as it is', $aNotes);
        $this->assertStringContainsString('sys_pages_blocks sys_dashboard _gone: the new release drops it', $aNotes);
    }

    /** A block of a kept page whose content or title changed keeps its place on the site: its key is updated, no second copy is added. */
    public function testChangedKeyOfKeptBlockIsAnUpdateOfTheSitesBlock(): void
    {
        $aOld = $this->_block(['title' => '_svc', 'type' => 'service', 'content' => 'old_method', 'cell_id' => '2']);
        $o = $this->_foldBlocks('system/system.sql', [$aOld], [array_replace($aOld, ['content' => 'new_method', 'cell_id' => '3', 'active' => '0'])], [$aOld]);
        $a = $o->rows('system/system.sql', 'install');
        $this->assertSame(["UPDATE `sys_pages_blocks` SET `content` = 'new_method' WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '' AND `title` = '_svc' AND `type` = 'service' AND `content` = 'old_method';"], self::_statements($a, 'install'), 'cell_id and active stay as the site has them');
        $this->assertSame([], $o->aWarnings);

        // Another title, the same content.
        $aOld = $this->_block(['title' => '_old_title', 'title_system' => '_sys', 'type' => 'service', 'content' => 'm', 'object' => 'sys_dashboard']);
        $o = $this->_foldBlocks('system/system.sql', [$aOld], [array_replace($aOld, ['title' => '_new_title'])], [$aOld]);
        $this->assertSame(["UPDATE `sys_pages_blocks` SET `title` = '_new_title' WHERE `object` = 'sys_dashboard' AND `module` = 'system' AND `title_system` = '_sys' AND `title` = '_old_title' AND `type` = 'service' AND `content` = 'm';"], self::_statements($o->rows('system/system.sql', 'install'), 'install'));

        // The block next to it that the release really adds is still inserted off.
        $aOther = $this->_block(['title' => '_other']);
        $o = $this->_foldBlocks('system/system.sql', [$aOld], [array_replace($aOld, ['content' => 'm2']), $aOther], [$aOld]);
        $aRows = self::_statements($o->rows('system/system.sql', 'install'), 'install');
        $this->assertCount(2, $aRows);
        $this->assertStringStartsWith('UPDATE `sys_pages_blocks` SET `content` = \'m2\'', $aRows[0]);
        $this->assertStringContainsString("'0', '0', '' FROM DUAL", $aRows[1]);
    }

    /** A dropped block that fold cannot pair with a new one on its page is a warning, one with nothing beside it a note. */
    public function testUnpairedDroppedKeptBlockWarnsOnlyWithANewOneBeside(): void
    {
        $aOld = $this->_block(['title' => '_a', 'type' => 'service', 'content' => 'x']);
        $aNew = $this->_block(['title' => '_b', 'type' => 'service', 'content' => 'y']);
        $o = $this->_foldBlocks('system/system.sql', [$aOld], [$aNew], [$aOld]);
        $a = $o->rows('system/system.sql', 'install');
        $this->assertCount(1, $o->aWarnings);
        $this->assertStringContainsString('sys_pages_blocks sys_home _a: the new release drops this block of system and adds another one to the page (_b)', array_key_first($o->aWarnings));
        $this->assertCount(1, self::_statements($a, 'install'));
        $this->assertStringContainsString("'0', '0', '' FROM DUAL", $a['install']['rows'][0]);

        $o = $this->_foldBlocks('system/system.sql', [$aOld], [], [$aOld]);
        $o->rows('system/system.sql', 'install');
        $this->assertSame([], $o->aWarnings);
        $this->assertCount(1, $o->aNotes);

        // Another page, module or type is not the same block.
        foreach ([['object' => 'sys_dashboard'], ['module' => 'bx_x'], ['type' => 'lang']] as $aDiff) {
            $o = $this->_foldBlocks('system/system.sql', [$aOld], [array_replace($aOld, $aDiff + ['content' => 'z'])], [$aOld]);
            $o->rows('system/system.sql', 'install');
            $this->assertCount(array_key_exists('module', $aDiff) || array_key_exists('object', $aDiff) ? 0 : 1, $o->aWarnings, json_encode($aDiff));
        }
    }

    /** A block that took the place of the site's follows later files in its columns for the apps only. */
    public function testBlockThatTookTheSitesPlaceFollowsOnlyAppColumns(): void
    {
        $aOld = $this->_block(['title' => '_svc', 'type' => 'service', 'content' => 'old']);
        $aKept = array_replace($aOld, ['content' => 'new']);
        $o = $this->_foldBlocks('system/system.sql', [$aOld], [$aKept], [$aOld]);
        $o->rows('system/system.sql', 'install');

        // enable-app: the new key, before and after; the previous release does not have it.
        $aEffects = new ReflectionProperty(Fold::class, '_aEffects');
        $aOrder = new ReflectionProperty(Fold::class, '_aOrder');
        $aFolders = ['sys_pages_blocks' => [[$aKept], [array_replace($aKept, ['cell_id' => '4', 'config_api' => '{}', 'active_api' => '1'])]]];
        $aEffects->setValue($o, ['old' => [], 'new' => ['system/app.sql' => $aFolders]]);
        $aOrder->setValue($o, ['old' => [], 'new' => ['system/app.sql' => ['sys_pages_blocks']]]);
        $a = $o->rows('system/app.sql', 'app');
        $this->assertSame(["UPDATE `sys_pages_blocks` SET `config_api` = '{}' WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '' AND `title` = '_svc' AND `type` = 'service' AND `content` = 'new' AND `config_api` = '';"], self::_statements($a, 'app'));
    }

    /** The template blocks of the Studio catalog and the blocks of other pages follow the common rules. */
    public function testOtherBlocksFollowTheCommonRules(): void
    {
        foreach (['' => 'template', 'sys_join' => 'page'] as $sObject => $sWhat) {
            $aBlock = $this->_block(['object' => $sObject, 'cell_id' => '1']);
            $a = $this->_foldBlocks('system/system.sql', [$aBlock], [array_replace($aBlock, ['cell_id' => '2', 'active' => '0'])])->rows('system/system.sql', 'install');
            $this->assertCount(2, $a['install']['rows'], $sWhat);
            $this->assertStringContainsString("SET `cell_id` = '2' WHERE", $a['install']['rows'][0], $sWhat);
            $this->assertStringContainsString("SET `active` = '0' WHERE", $a['install']['rows'][1], $sWhat);
            $a = $this->_foldBlocks('system/system.sql', [$aBlock], [], [$aBlock])->rows('system/system.sql', 'install');
            $this->assertCount(1, $a['install']['delete'], $sWhat);
            $a = $this->_foldBlocks('system/system.sql', [], [$aBlock])->rows('system/system.sql', 'install');
            $this->assertStringContainsString("'1', '1', '1', '0', '' FROM DUAL", $a['install']['rows'][0], $sWhat);
        }
    }

    /** The rows a key several rows share are not deleted and inserted again on the home page; a new key comes with every row, off. */
    public function testRowsOfOneKeyOnKeptPages(): void
    {
        $aOld = [$this->_block(['title' => '_dup', 'cell_id' => '1', 'hidden_on' => '1']), $this->_block(['title' => '_dup', 'cell_id' => '2'])];
        $aOld = array_map(function ($r) { unset($r['hidden_on']); return $r; }, $aOld);
        $o = $this->_foldBlocks('system/system.sql', $aOld, [$aOld[0]]);
        $this->assertSame([], $o->rows('system/system.sql', 'install'));

        $o = $this->_foldBlocks('system/system.sql', [], $aOld);
        $a = $o->rows('system/system.sql', 'install');
        $this->assertCount(2, $a['install']['rows']);
        foreach ($a['install']['rows'] as $i => $s) {
            $this->assertStringContainsString("'0', '0', '' FROM DUAL WHERE NOT EXISTS", $s);
            $this->assertStringContainsString("`cell_id` = '" . ($i + 1) . "'", $s, 'the rows are told apart by their other columns');
            $this->assertStringNotContainsString('`active`', substr($s, strpos($s, 'WHERE NOT EXISTS')));
        }
        $this->assertArrayNotHasKey('delete', $a['install']);
    }

    /** A new block of the release that a later file changes follows it, except that it stays off; a dropped one is not inserted. */
    public function testNewKeptBlockFollowsLaterFilesButStaysOff(): void
    {
        $aBefore = $this->_block(['active' => '0']);
        $o = $this->_foldBlocks('system/addon.sql', [], [array_replace($aBefore, ['cell_id' => '4', 'active' => '1'])], [$aBefore]);
        $a = $o->rows('system/addon.sql', 'install');
        $this->assertSame(["UPDATE `sys_pages_blocks` SET `cell_id` = '4' WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '' AND `title` = '_t' AND `type` = 'lang' AND `content` = '' AND `cell_id` = '1';"], self::_statements($a, 'install'));

        $o = $this->_foldBlocks('system/addon.sql', [], [], [$aBefore]);
        $this->assertSame(["DELETE FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '' AND `title` = '_t' AND `type` = 'lang' AND `content` = '';"], self::_statements($o->rows('system/addon.sql', 'install'), 'install'));
    }

    /** The home page and the dashboard keep their layout; another page follows the release. */
    public function testKeptPagesKeepTheirLayout(): void
    {
        foreach (['sys_home', 'sys_dashboard', 'sys_join'] as $sPage) {
            $aOld = [['id' => '1', 'object' => $sPage, 'layout_id' => '2', 'title' => 't']];
            $aNew = [['id' => '1', 'object' => $sPage, 'layout_id' => '3', 'title' => 'u']];
            $o = $this->_foldBlocks('system/system.sql', [], [], [], [$aOld, $aNew]);
            $this->_set($o, '_aIds', ['old' => ['sys_pages_layouts' => [2 => ['name' => 'a']]], 'new' => ['sys_pages_layouts' => [3 => ['name' => 'b']]]]);
            $a = $o->rows('system/system.sql', 'install');
            $aRows = self::_statements($a, 'install');
            if ($sPage === 'sys_join') {
                $this->assertCount(2, $aRows, $sPage);
                $this->assertStringContainsString('SET `layout_id` =', implode(' ', $aRows));
            }
            else {
                $this->assertCount(1, $aRows, $sPage);
                $this->assertStringContainsString('SET `title` = \'u\'', $aRows[0], 'only the layout is kept');
                $this->assertStringNotContainsString('layout_id', $aRows[0]);
            }
        }
    }

    /** A new table is created with the site's engine and collation, as the install SQL does. */
    public function testCreateTableLeavesOutWhatTheSiteDecides(): void
    {
        $sColumns = "CREATE TABLE `t` (\n  `id` int(11) NOT NULL AUTO_INCREMENT,\n  `key` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,\n  PRIMARY KEY (`id`)\n)";

        $this->assertSame($sColumns, Fold::createTable("$sColumns ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"));
        $this->assertSame($sColumns, Fold::createTable("$sColumns ENGINE=Aria DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci PAGE_CHECKSUM=1 TRANSACTIONAL=1"));
        $this->assertSame("$sColumns ENGINE=InnoDB", Fold::createTable("$sColumns ENGINE=MyISAM DEFAULT CHARSET=utf8mb4", 'InnoDB'), 'the engine the install SQL names');
        $this->assertSame("$sColumns COMMENT='a (b)'", Fold::createTable("$sColumns ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='a (b)'"));
        $this->assertSame([], BxDolMigrations::findTableOptions(Fold::createTable("$sColumns ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")));
    }

    public function testDeclaredEngineIsTheOneTheCreateTableNames(): void
    {
        $this->assertSame(['bx_t', 'InnoDB'], Fold::declaredEngine("CREATE TABLE IF NOT EXISTS `bx_t` (\n  `id` int(11) NOT NULL\n) ENGINE=InnoDB;"));
        $this->assertSame(['bx_t', 'MyISAM'], Fold::declaredEngine("CREATE TABLE bx_t (`id` int(11)) ENGINE = MyISAM"));
        $this->assertNull(Fold::declaredEngine("CREATE TABLE `bx_t` (\n  `engine` varchar(16) NOT NULL DEFAULT 'ag'\n);"));
        $this->assertNull(Fold::declaredEngine("UPDATE `sys_objects_grid` SET `engine` = 'ag'"));
        $this->assertNull(Fold::declaredEngine("CREATE TABLE `bx_t` (`c` text COMMENT 'ENGINE=InnoDB')"), 'not in a string');
    }

    public function testBaselineWithInnoDbSaysSo(): void
    {
        $sPhp = "<?php defined('BX_DOL') or die('hack attempt');\n/*\n * UNA-Migration-Min-System-Version: 15.0.0-RC4\n * UNA-Migration-Scope: install\n *\n */\n\n";
        $sMeta = ' * ' . BxDolMigrations::META_INNODB . ": 15.0.0-RC4 to 15.0.0-RC5: as the install SQL or the covered migrations have it\n";

        $sWith = foldInnoDbMeta($sPhp . "BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `t` (`id` int(11)) ENGINE=InnoDB;');\n", '15.0.0-RC4', '15.0.0-RC5');
        $this->assertStringContainsString(" * UNA-Migration-Scope: install\n$sMeta", $sWith);
        $this->assertSame($sWith, foldInnoDbMeta($sWith, '15.0.0-RC4', '15.0.0-RC5'), 'once');

        $sSql = "-- UNA-Migration-Min-System-Version: 15.0.0-RC4\n-- UNA-Migration-Scope: install\n\nALTER TABLE `t` ENGINE=InnoDB;\n";
        $this->assertStringContainsString("-- UNA-Migration-Scope: install\n-- " . BxDolMigrations::META_INNODB . ':', foldInnoDbMeta($sSql, '15.0.0-RC4', '15.0.0-RC5'));

        $sWithout = $sPhp . "BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `t` (`id` int(11));');\n";
        $this->assertSame($sWithout, foldInnoDbMeta($sWithout, '15.0.0-RC4', '15.0.0-RC5'));
    }
}
