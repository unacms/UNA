<?php

/**
 * The redirect confirmation page (sys_redirect, page.php?i=redirect) without a url, or with one that is not a web address,
 * answers "Page not found" (404), not a server error (500). Read from the source: the service ends the request.
 */
class BxBaseServicesRedirectTest extends \PHPUnit\Framework\TestCase
{
    private static function method(): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../template/scripts/BxBaseServices.php');
        if ($s === false)
            self::fail('template/scripts/BxBaseServices.php is not readable.');

        $s = str_replace("\r\n", "\n", $s);
        if (!preg_match('/public function serviceRedirect\(.*?\n    \}\n/s', $s, $m))
            self::fail('serviceRedirect is not found.');

        return $m[0];
    }

    public function testAMissingOrInvalidUrlIsNotFound(): void
    {
        $this->assertMatchesRegularExpression(
            '/if \(!\$sUrl \|\| !is_string\(\$sUrl\) \|\| !preg_match\(\'@\^https\?:\/\/@\', \$sUrl\)\) \{\s*BxDolTemplate::getInstance\(\)->displayPageNotFound\(\);\s*exit;\s*\}/',
            self::method()
        );
    }

    public function testItNeverAnswersAServerError(): void
    {
        $this->assertStringNotContainsString('http_response_code(500)', self::method());
    }

    public function testAValidUrlStillShowsTheConfirmation(): void
    {
        $this->assertStringContainsString("parseHtmlByName('redirect.html'", self::method());
    }
}
