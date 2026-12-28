<?php

/**
 * The redirect confirmation page (sys_redirect, page.php?i=redirect) without a url, or with one that is not a web address,
 * answers "Page not found" (404), not a server error (500). The site gets the 404 page; the apps (api.php, where the
 * block is on) get an API message, because ending the request would leave api.php with an empty body. Read from the source.
 */
class BxBaseServicesRedirectTest extends \PHPUnit\Framework\TestCase
{
    private static function source(): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../template/scripts/BxBaseServices.php');
        if ($s === false)
            self::fail('template/scripts/BxBaseServices.php is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    private static function method(string $sName): string
    {
        if (!preg_match('/ function ' . $sName . '\(.*?\n    \}\n/s', self::source(), $m))
            self::fail($sName . ' is not found.');

        return $m[0];
    }

    public function testAMissingOrInvalidUrlIsNotFound(): void
    {
        $this->assertMatchesRegularExpression(
            '/if \(!\$sUrl \|\| !is_string\(\$sUrl\) \|\| !preg_match\(\'@\^https\?:\/\/@\', \$sUrl\)\) \{\s*return \$this->_getRedirectNotFound\(\);\s*\}/',
            self::method('serviceRedirect')
        );
    }

    public function testTheRedirectPageTurnedOffIsNotFoundToo(): void
    {
        $this->assertMatchesRegularExpression(
            "/if \(!getParam\('sys_confirmation_before_redirect'\)\)\s*return \\\$this->_getRedirectNotFound\(\);/",
            self::method('serviceRedirect')
        );
    }

    public function testTheAppsGetAnApiMessageAndTheSiteThe404Page(): void
    {
        $sHelper = self::method('_getRedirectNotFound');

        $iApi = strpos($sHelper, "if (bx_is_api())\n            return [bx_api_get_msg('_sys_request_page_not_found_cpt')];");
        $iPage = strpos($sHelper, 'BxDolTemplate::getInstance()->displayPageNotFound();');
        $iExit = strpos($sHelper, 'exit;');

        $this->assertNotFalse($iApi, 'The apps must get "Page not found" as an API message.');
        $this->assertNotFalse($iPage, 'The site must get the 404 page.');
        $this->assertNotFalse($iExit);
        $this->assertLessThan($iPage, $iApi, 'The API answer must come before the request ends.');
        $this->assertLessThan($iExit, $iApi);
    }

    public function testItNeverAnswersAServerError(): void
    {
        $this->assertStringNotContainsString('http_response_code(500)', self::method('serviceRedirect'));
    }

    public function testAValidUrlStillShowsTheConfirmation(): void
    {
        $this->assertStringContainsString('return $this->_getRedirectConfirmation($sUrl, $bSpam);', self::method('serviceRedirect'));
        $this->assertStringContainsString("parseHtmlByName('redirect.html'", self::method('_getRedirectConfirmation'));
    }
}
