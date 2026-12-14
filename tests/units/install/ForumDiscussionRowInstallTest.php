<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Compact discussion rows: verifies EN/RU language strings and migrations, search-result fields,
 * and shared template wiring between BxForumGrid (entry-preview.html) and BxForumSearchResult (unit.html).
 */
#[Group('units')]
class ForumDiscussionRowInstallTest extends PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private const KEYS = [
        '_bx_forum_txt_replied_ago' => '{0} replied {1}',
        '_bx_forum_txt_posted_ago' => '{0} posted {1}',
        '_bx_forum_txt_copy_link' => 'Copy link',
    ];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    private static function strings(string $sPath): array
    {
        preg_match_all('/<string name="([^"]+)"><!\[CDATA\[(.*?)\]\]><\/string>/s', self::read($sPath), $aMatches);
        return array_combine($aMatches[1], $aMatches[2]);
    }

    public function testLanguageFilesAndMigrationsMatch(): void
    {
        $aEn = self::strings('modules/boonex/forum/install/langs/en.xml');
        $aRu = self::strings('modules/boonex/russian/data/langs/bx_forum/ru.xml');
        $aMigEn = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/forum/migrations/2026120610_install_discussion_row_en.xml'));
        $aMigRu = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026120610_install_discussion_row_ru.xml'));

        $this->assertSame('en', $aMigEn['name']);
        $this->assertSame('ru', $aMigRu['name']);
        $this->assertSame('Discussions', $aMigRu['category']);
        $this->assertSame(array_keys(self::KEYS), array_keys($aMigEn['add']));
        $this->assertSame(array_keys(self::KEYS), array_keys($aMigRu['add']));

        foreach (self::KEYS as $sKey => $sExpectedEn) {
            $this->assertSame($sExpectedEn, $aEn[$sKey] ?? null, 'EN install lang: ' . $sKey);
            $this->assertSame($sExpectedEn, $aMigEn['add'][$sKey] ?? null, 'EN migration: ' . $sKey);
            $this->assertNotEmpty($aRu[$sKey] ?? '', 'RU install lang: ' . $sKey);
            $this->assertSame($aRu[$sKey], $aMigRu['add'][$sKey] ?? null, 'RU migration matches install lang: ' . $sKey);
        }
    }

    public function testSearchResultSelectsLastReplyStatusAndVoteFields(): void
    {
        $sSource = self::read('modules/boonex/forum/classes/BxForumSearchResult.php');
        foreach (['lr_timestamp', 'lr_profile_id', 'lr_comment_id', 'stick', 'lock', 'resolved', 'resolvable', 'votes', 'rvotes', 'score', 'allow_view_to'] as $sField)
            $this->assertStringContainsString("'" . $sField . "'", $sSource, 'BxForumSearchResult ownFields includes ' . $sField);
    }

    public function testGridAndUnitTemplatesShareCompactDiscussionRow(): void
    {
        $this->assertStringContainsString('__discussion_row__', self::read('modules/boonex/forum/template/entry-preview.html'));
        $this->assertStringContainsString('__discussion_row__', self::read('modules/boonex/forum/template/unit.html'));
        $this->assertStringContainsString('__discussion_row__', self::read('modules/boonex/artificer/data/template/bx_forum/unit.html'));

        $sRow = self::read('modules/boonex/forum/template/discussion-row.html');
        $this->assertStringContainsString('bx-forum-row', $sRow);
        $this->assertStringContainsString('bx-forum-row-main bx-lnk-cnt', $sRow);
        $this->assertStringContainsString('sys-icon corner-down-right', $sRow);
        $this->assertStringContainsString('sys-icon message-circle', $sRow);
        $this->assertStringContainsString('sys-icon ellipsis', $sRow);
        $this->assertDoesNotMatchRegularExpression('/<div[^>]+onclick=/i', $sRow, 'No onclick handler on non-interactive div.');

        $sMore = self::read('modules/boonex/forum/template/discussion-row-more.html');
        $this->assertStringContainsString('_bx_forum_txt_copy_link', $sMore);
        $this->assertStringContainsString('_bx_forum_menu_item_title_edit_entry', $sMore);
        $this->assertStringContainsString('_bx_forum_menu_item_title_delete_entry', $sMore);
    }
}
