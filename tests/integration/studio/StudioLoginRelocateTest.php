<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A guest who opens a Studio page gets the Studio sign-in form, and signing in returns them to that page
 * (BxBaseStudioFunctions::getLoginRelocateUrl fills the form's `relocate`, member.php goes there), not to the launcher.
 * Only a Studio address of this site is taken, so the form is never an open redirect.
 * Studio settings.php with a page that doesn't exist opens the first page instead of an empty form.
 */
#[Group('integration')]
class StudioLoginRelocateTest extends BxDolIntegrationTestCase
{
    private array $_aGetBackup = [];
    private array $_aServerBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once(BX_DIRECTORY_PATH_ROOT . 'studio/inc/utils.inc.php');

        $this->_aGetBackup = $_GET;
        $this->_aServerBackup = $_SERVER;
        unset($_GET['relocate']);
    }

    protected function tearDown(): void
    {
        $_GET = $this->_aGetBackup;
        $_SERVER = $this->_aServerBackup;

        parent::tearDown();
    }

    private function requestUri(): string
    {
        $sPath = (string)parse_url(BX_DOL_URL_STUDIO, PHP_URL_PATH);

        return $sPath . 'module.php?name=bx_persons&page=settings';
    }

    public function testReturnsToTheRequestedStudioPage(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = $this->requestUri();

        $this->assertSame(BX_DOL_URL_STUDIO . 'module.php?name=bx_persons&page=settings', BxTemplStudioFunctions::getInstance()->getLoginRelocateUrl());
    }

    public function testTakesAStudioRelocateParameter(): void
    {
        $_GET['relocate'] = BX_DOL_URL_STUDIO . 'settings.php?page=system';

        $this->assertSame(BX_DOL_URL_STUDIO . 'settings.php?page=system', BxTemplStudioFunctions::getInstance()->getLoginRelocateUrl());
    }

    public function testRefusesOtherAddresses(): void
    {
        $o = BxTemplStudioFunctions::getInstance();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';

        foreach ([
            'https://evil.example.com/studio/module.php',
            '//evil.example.com/',
            BX_DOL_URL_ROOT . 'member.php',
            rtrim(BX_DOL_URL_STUDIO, '/') . '.evil.example.com/x.php',
            BX_DOL_URL_STUDIO . "settings.php\r\nLocation: https://evil.example.com/",
            BX_DOL_URL_STUDIO . 'launcher.php',
            BX_DOL_URL_STUDIO . 'ajax.php?action=x',
            'javascript:alert(1)',
        ] as $sUrl) {
            $_GET['relocate'] = $sUrl;
            $this->assertSame('', $o->getLoginRelocateUrl(), $sUrl);
        }
    }

    public function testIgnoresAPostedRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = $this->requestUri();

        $this->assertSame('', BxTemplStudioFunctions::getInstance()->getLoginRelocateUrl());
    }

    public function testUnknownSettingsPageOpensTheFirstPage(): void
    {
        $this->bxLoginAsAdmin();

        $oProp = new ReflectionProperty(BxDolStudioSettings::class, 'oOptions');

        $oOptions = $oProp->getValue(new BxTemplStudioSettings('account'));
        $this->assertSame(BX_DOL_STUDIO_STG_TYPE_DEFAULT, $oOptions->getType(), 'settings.php?page=account has no page of its own.');

        $oOptions = $oProp->getValue(new BxTemplStudioSettings('system'));
        $this->assertSame('system', $oOptions->getType(), 'A known page stays.');

        $sPage = (new BxTemplStudioSettings('account'))->getPageCode();
        $this->assertStringContainsString('name="adm-settings-form"', $sPage, 'The first page has its settings, not an empty form.');
    }
}
