<?php

/**
 * A page's rule for search engines (Studio > Pages > page > Robots meta) reaches the apps: the page API sends it as
 * `meta.robots`, which NEO prints as its robots meta (apps/next/lib/search-indexing.ts). Sign in, sign up and forgot
 * password say `noindex` as installed, on the site and in the apps.
 */
class BxBasePageMetaRobotsTest extends BxDolTestCase
{
    /** A page object with these fields, without running the page's constructor. */
    private static function page(array $aObject): BxBasePage
    {
        $oPage = (new ReflectionClass('BxTemplPage'))->newInstanceWithoutConstructor();
        $oProp = new ReflectionProperty('BxDolPage', '_aObject');
        $oProp->setValue($oPage, $aObject);

        return $oPage;
    }

    private static function metaRobots(BxBasePage $oPage): string
    {
        return (string)(new ReflectionMethod($oPage, '_getPageMetaRobots'))->invoke($oPage);
    }

    public function testThePageRuleIsReadAsSet(): void
    {
        $this->assertSame('noindex', self::metaRobots(self::page(['meta_robots' => 'noindex'])));
        $this->assertSame('noindex, nofollow', self::metaRobots(self::page(['meta_robots' => 'noindex, nofollow'])));
        $this->assertSame('', self::metaRobots(self::page(['meta_robots' => ''])));
    }

    public function testThePageApiSendsIt(): void
    {
        $sCode = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/scripts/BxBasePage.php');
        $iMeta = strpos($sCode, "'meta' => [");
        $this->assertNotFalse($iMeta, 'getPageAPI has a meta array.');
        $this->assertStringContainsString("'robots' => \$this->_getPageMetaRobots()", substr($sCode, $iMeta, 1500), 'getPageAPI sends the rule in meta.robots.');
    }

    public function testSignInPagesAreNoindexAsInstalled(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'install/sql/system.sql');
        foreach (['sys_login', 'sys_create_account', 'sys_forgot_password'] as $sObject)
            $this->assertMatchesRegularExpression("/\\('" . $sObject . "',[^\\n]*'noindex'/", $sSql, $sObject);
    }
}
