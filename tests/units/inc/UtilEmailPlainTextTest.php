<?php

/**
 * Plain-text conversion for HTML emails (bx_html_to_plain_text) and confirmation email
 * HTML templates + guarded XML migrations.
 */
class UtilEmailPlainTextTest extends BxDolTestCase
{
    public function testEmptyAndNonStringInputs(): void
    {
        $this->assertSame('', bx_html_to_plain_text(''));
        $this->assertSame('', bx_html_to_plain_text(null));
        $this->assertSame('', bx_html_to_plain_text(123));
    }

    public function testStripsStyleScriptHeadAndCommentsWithoutLeakingContent(): void
    {
        $sHtml = <<<'HTML'
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Confirmation</title>
<style type="text/css">
:root { color-scheme: light dark; }
@media (max-width:600px) {
    .bx-email-btn { padding: 12px 20px !important; }
}
</style>
<script>window.alert('should not appear');</script>
</head>
<body>
<!--[if mso]><table width="640"><tr><td><![endif]-->
<style>.inline-css { color: #ff0000; }</style>
<noscript>Enable JavaScript</noscript>
<p>Hello world!</p>
<!--[if mso]></td></tr></table><![endif]-->
</body>
</html>
HTML;

        $sPlain = bx_html_to_plain_text($sHtml);

        $this->assertSame('Hello world!', $sPlain);
        $this->assertStringNotContainsString('color-scheme', $sPlain);
        $this->assertStringNotContainsString('@media', $sPlain);
        $this->assertStringNotContainsString('bx-email-btn', $sPlain);
        $this->assertStringNotContainsString('inline-css', $sPlain);
        $this->assertStringNotContainsString('alert', $sPlain);
        $this->assertStringNotContainsString('Enable JavaScript', $sPlain);
        $this->assertStringNotContainsString('Confirmation', $sPlain);
        $this->assertStringNotContainsString('mso', $sPlain);
    }

    public function testDecodesEntitiesAndNormalizesNonBreakingSpaces(): void
    {
        $sHtml = '<p>Tom &amp; Jerry &mdash; &quot;Hello&quot; &#039;world&#039;</p>'
            . '<p>About us&nbsp;&nbsp;&nbsp;Unsubscribe</p>'
            . "<p>A\xC2\xA0\xC2\xA0B</p>";

        $sPlain = bx_html_to_plain_text($sHtml);

        $this->assertStringContainsString("Tom & Jerry \u{2014} \"Hello\" 'world'", $sPlain);
        $this->assertStringContainsString('About us Unsubscribe', $sPlain);
        $this->assertStringContainsString('A B', $sPlain);
        $this->assertStringNotContainsString('&nbsp;', $sPlain);
        $this->assertStringNotContainsString('&amp;', $sPlain);
        $this->assertStringNotContainsString("\xC2\xA0", $sPlain);
    }

    public function testFormatsLinksAndAvoidsDuplicatingRawUrls(): void
    {
        $sHtml = '<p><a href="https://example.com/confirm?a=1&amp;b=2" class="bx-email-btn">Confirm email</a></p>'
            . '<p><a href="https://example.com/raw">https://example.com/raw</a></p>'
            . '<p><a href="mailto:help@example.com">help@example.com</a></p>'
            . '<p><a href="mailto:support@example.com">Contact support</a></p>'
            . '<p><a href="javascript:alert(1)">Unsafe</a></p>'
            . '<p><a href="#section">Jump</a></p>'
            . '<p><a href="https://example.com/"><img src="https://example.com/logo.png" alt="Logo" /></a></p>';

        $sPlain = bx_html_to_plain_text($sHtml);

        $this->assertStringContainsString('Confirm email (https://example.com/confirm?a=1&b=2)', $sPlain);
        $this->assertStringContainsString('https://example.com/raw', $sPlain);
        $this->assertStringNotContainsString('https://example.com/raw (https://example.com/raw)', $sPlain);
        $this->assertStringContainsString('help@example.com', $sPlain);
        $this->assertStringNotContainsString('mailto:help@example.com', $sPlain);
        $this->assertStringContainsString('Contact support (mailto:support@example.com)', $sPlain);
        $this->assertStringContainsString('Unsafe', $sPlain);
        $this->assertStringNotContainsString('javascript:', $sPlain);
        $this->assertStringContainsString('Jump', $sPlain);
        $this->assertStringNotContainsString('#section', $sPlain);
        $this->assertStringNotContainsString('https://example.com/)', $sPlain);
    }

    public function testConvertsStructuralTagsAndCollapsesExcessBlankLines(): void
    {
        $sHtml = '<h1>Heading</h1>'
            . '<p>Line 1<br />Line 2<br>Line 3</p>'
            . '<div>   </div><div><p></p></div>'
            . "<ul><li>First item</li>\n<li>Second item</li></ul>"
            . '<table><tr><td>Col A</td><td>Col B</td></tr><tr><td>Row 2</td></tr></table>';

        $sPlain = bx_html_to_plain_text($sHtml);

        $this->assertStringContainsString("Heading\n\nLine 1\nLine 2\nLine 3", $sPlain);
        $this->assertStringContainsString("- First item\n- Second item", $sPlain);
        $this->assertStringContainsString('Col A Col B', $sPlain);
        $this->assertStringContainsString('Row 2', $sPlain);
        $this->assertDoesNotMatchRegularExpression("/\n{3,}/", $sPlain);
    }

    public function testPreservesMultibyteUtf8Text(): void
    {
        $sUnicodeGreeting = "\u{041F}\u{0440}\u{0438}\u{0432}\u{0435}\u{0442}";
        $sHtml = '<p>Caf&eacute; &amp; na&iuml;ve &mdash; ' . $sUnicodeGreeting . ' &amp; ' . "\u{65E5}\u{672C}\u{8A9E}" . '</p>';

        $sPlain = bx_html_to_plain_text($sHtml);

        $this->assertSame("Caf\u{00E9} & na\u{00EF}ve \u{2014} " . $sUnicodeGreeting . ' & ' . "\u{65E5}\u{672C}\u{8A9E}", $sPlain);
    }

    public function testFullConfirmationEmailTemplateAndPlainTextConversion(): void
    {
        $aEn = $this->_loadLangStrings(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/english/data/langs/system/en.xml');
        $aRu = $this->_loadLangStrings(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/russian/data/langs/system/ru.xml');

        foreach (['en' => $aEn, 'ru' => $aRu] as $sLang => $aStrings) {
            foreach (['_sys_et_txt_body_confirmation', '_sys_et_txt_body_confirm_email_change'] as $sKey) {
                $this->assertArrayHasKey($sKey, $aStrings, "$sLang missing $sKey");
                $sBody = $aStrings[$sKey];

                $this->assertStringContainsString('{email_header}', $sBody, "$sLang $sKey missing {email_header}");
                $this->assertStringContainsString('{email_footer}', $sBody, "$sLang $sKey missing {email_footer}");
                $this->assertStringContainsString('class="bx-email-btn"', $sBody, "$sLang $sKey missing .bx-email-btn CTA");
                $this->assertStringContainsString('href="{conf_link}"', $sBody, "$sLang $sKey missing {conf_link} href");
                $this->assertStringContainsString('class="bx-email-card"', $sBody, "$sLang $sKey missing styled code card");
                $this->assertStringContainsString('{conf_code}', $sBody, "$sLang $sKey missing {conf_code}");
                $this->assertStringNotContainsString('class="h3"', $sBody, "$sLang $sKey should not use undefined .h3 class");
                $this->assertStringNotContainsString('<p> </p>', $sBody, "$sLang $sKey should not have empty <p> </p> spacers");
                $this->assertStringNotContainsString('<a href="{conf_link}">{conf_link}</a>', $sBody, "$sLang $sKey should use CTA button instead of bare URL");
            }
        }

        // Simulate a complete rendered confirmation email including UNA's header/footer CSS and &nbsp; entities
        $sHeader = (string)getParam('site_email_html_template_header');
        $sFooter = (string)getParam('site_email_html_template_footer');
        $sConfLink = 'https://example.com/page/confirm-email?code=654321';
        $sWithChrome = strtr($aEn['_sys_et_txt_body_confirmation'], [
            '{email_header}' => $sHeader,
            '{email_footer}' => $sFooter,
        ]);
        $sRendered = strtr($sWithChrome, [
            '{site_logo}' => 'UNA',
            '{site_name}' => 'UNA Test',
            '{name}' => 'Jane &amp; Doe',
            '{email}' => 'jane@example.com',
            '{conf_link}' => $sConfLink,
            '{conf_code}' => '654321',
            '{about_us}' => '<a href="https://example.com/about">About us</a>',
            '{unsubscribe}' => '<a href="https://example.com/unsubscribe">Unsubscribe</a>',
        ]);

        $sPlain = bx_html_to_plain_text($sRendered);

        $this->assertStringNotContainsString('color-scheme', $sPlain);
        $this->assertStringNotContainsString('@media', $sPlain);
        $this->assertStringNotContainsString('.bx-email-', $sPlain);
        $this->assertStringNotContainsString('&nbsp;', $sPlain);
        $this->assertStringNotContainsString('&amp;', $sPlain);
        $this->assertStringNotContainsString("\xC2\xA0", $sPlain);
        $this->assertStringContainsString('Hello Jane & Doe (jane@example.com)', $sPlain);
        $this->assertStringContainsString('Confirm email (' . $sConfLink . ')', $sPlain);
        $this->assertStringContainsString('654321', $sPlain);
        $this->assertStringContainsString('About us (https://example.com/about) Unsubscribe (https://example.com/unsubscribe)', $sPlain);
    }

    public function testConfirmationEmailMigrationsMatchInstallLanguageFiles(): void
    {
        $aEnInstall = $this->_loadLangStrings(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/english/data/langs/system/en.xml');
        $aRuInstall = $this->_loadLangStrings(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/russian/data/langs/system/ru.xml');

        $sEnMigrationPath = BX_DIRECTORY_PATH_ROOT . 'tests/fixtures/rc5/migrations/2026120596_install_confirmation_email_template_en.xml';
        $sRuMigrationPath = BX_DIRECTORY_PATH_ROOT . 'tests/fixtures/rc5/modules/boonex/russian/migrations/2026120596_install_confirmation_email_template_ru.xml';

        $this->assertFileExists($sEnMigrationPath);
        $this->assertFileExists($sRuMigrationPath);

        $aEnMigration = BxDolMigrations::readLanguageFile((string)file_get_contents($sEnMigrationPath));
        $aRuMigration = BxDolMigrations::readLanguageFile((string)file_get_contents($sRuMigrationPath));

        $this->assertSame('en', $aEnMigration['name']);
        $this->assertSame('ru', $aRuMigration['name']);
        $this->assertSame('System', $aRuMigration['category']);

        foreach (['_sys_et_txt_body_confirmation', '_sys_et_txt_body_confirm_email_change'] as $sKey) {
            $this->assertSame($aEnInstall[$sKey], $aEnMigration['upd'][$sKey]);
            $this->assertNotEmpty($aEnMigration['old'][$sKey], "EN migration for $sKey must be guarded with old_md5");

            $this->assertSame($aRuInstall[$sKey], $aRuMigration['upd'][$sKey]);
            $this->assertNotEmpty($aRuMigration['old'][$sKey], "RU migration for $sKey must be guarded with old_md5");
        }
    }

    public function testSmtpMailerUsesHtmlToPlainTextHelper(): void
    {
        $sSource = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/smtpmailer/classes/BxSMTPModule.php');
        $this->assertStringContainsString('$mail->AltBody = bx_html_to_plain_text($sMailBody);', $sSource);
        $this->assertStringNotContainsString('strip_tags($sMailBody)', $sSource);
    }

    /**
     * @return array<string, string>
     */
    private function _loadLangStrings(string $sPath): array
    {
        $oXml = simplexml_load_file($sPath, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        $this->assertNotFalse($oXml, "Failed to parse XML: $sPath");

        $aStrings = [];
        foreach ($oXml->string as $oString) {
            $aStrings[(string)$oString['name']] = (string)$oString;
        }

        return $aStrings;
    }
}
