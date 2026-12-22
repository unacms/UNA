<?php

/**
 * Wording found in RC5 testing:
 * - context archiving (#6035): the status page and the archive menu item are in sentence case ("Edit status", "Archive group");
 * - the banner after sign-up says "6-digit confirmation code" and "spam folder".
 * Each change comes with a string_upd migration for installed sites.
 */
class ArchiveAndConfirmationWordingTest extends BxDolTestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private const CONTEXTS = [
        'channels' => 'channel',
        'courses' => 'course',
        'events' => 'event',
        'groups' => 'group',
        'jobs' => 'job',
        'spaces' => 'space',
    ];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    private static function string(string $sXml, string $sKey): string
    {
        if (!preg_match('#<string(?:_upd)? name="' . preg_quote($sKey, '#') . '"[^>]*><!\[CDATA\[(.*?)\]\]>#s', $sXml, $m))
            self::fail($sKey . ' is missing.');

        return $m[1];
    }

    public function testArchiveStringsAreInSentenceCase(): void
    {
        foreach (self::CONTEXTS as $sModule => $sType) {
            $sLang = self::read('modules/boonex/' . $sModule . '/install/langs/en.xml');
            $sMigration = self::read('tests/fixtures/rc5/modules/boonex/' . $sModule . '/migrations/2026121160_install_archive_sentence_case_en.xml');

            foreach (['form_profile_display_edit_status', 'page_title_sys_edit_profile_status', 'page_title_edit_profile_status', 'page_block_title_edit_profile_status'] as $sKey) {
                $this->assertSame('Edit status', self::string($sLang, '_bx_' . $sModule . '_' . $sKey), $sModule);
                $this->assertSame('Edit status', self::string($sMigration, '_bx_' . $sModule . '_' . $sKey), $sModule . ' migration');
            }

            foreach (['menu_item_title_system_edit_profile_status', 'menu_item_title_edit_profile_status'] as $sKey) {
                $this->assertSame('Archive ' . $sType, self::string($sLang, '_bx_' . $sModule . '_' . $sKey), $sModule);
                $this->assertSame('Archive ' . $sType, self::string($sMigration, '_bx_' . $sModule . '_' . $sKey), $sModule . ' migration');
                $this->assertStringContainsString('old="Archive ' . ucfirst($sType) . '"', $sMigration, 'An admin\'s own wording stays.');
            }
        }
    }

    public function testConfirmationBannerWording(): void
    {
        $sKey = '_sys_txt_account_unconfirmed_email';
        $sEn = self::string(self::read('modules/boonex/english/data/langs/system/en.xml'), $sKey);

        $this->assertStringContainsString('6-digit confirmation code', $sEn);
        $this->assertStringContainsString('Check your spam folder', $sEn);
        $this->assertStringNotContainsString('(6 digit)', $sEn);
        $this->assertStringNotContainsString('SPAM', $sEn);
        foreach (['{0}', '{1}', '{2}'] as $sMarker)
            $this->assertStringContainsString($sMarker, $sEn, 'BxDolAccount passes the resend URL, the email and the confirmation URL.');

        $this->assertSame($sEn, self::string(self::read('tests/fixtures/rc5/migrations/2026121161_install_unconfirmed_email_banner_en.xml'), $sKey));

        $sRu = self::string(self::read('modules/boonex/russian/data/langs/system/ru.xml'), $sKey);
        $sRuMigration = self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026121161_install_unconfirmed_email_banner_ru.xml');
        $this->assertSame($sRu, self::string($sRuMigration, $sKey));
        $this->assertStringContainsString('category="System"', $sRuMigration);
        foreach (['{0}', '{1}', '{2}'] as $sMarker)
            $this->assertStringContainsString($sMarker, $sRu);
    }
}
