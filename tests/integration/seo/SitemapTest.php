<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The default /robots.txt names /sitemap.xml, and the sitemap lists only what a guest can open: the guests' menu
 * links without pages that ask not to be indexed, and public, active entries (BxDolSitemap).
 */
#[Group('integration')]
class SitemapTest extends BxDolIntegrationTestCase
{
    private array $_aPosts = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aPosts as $iId) {
            BxDolPage::deleteSeoLink('bx_posts', 'bx_posts', $iId);
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
        }

        parent::tearDown();
    }

    public function testRobotsTxtNamesTheSitemap(): void
    {
        $sRobots = BxDolSitemap::getInstance()->getRobotsTxt();

        $this->assertStringStartsWith("User-agent: *\n", $sRobots);
        $this->assertStringContainsString("\nSitemap: " . BX_DOL_URL_ROOT . "sitemap.xml\n", $sRobots);
        // A renamed Studio folder stays private.
        $sStudio = 'Disallow: ' . rtrim((string)parse_url(BX_DOL_URL_ROOT, PHP_URL_PATH), '/') . '/' . BX_DOL_STUDIO_FOLDER . '/';
        if (BX_DOL_STUDIO_FOLDER == 'studio')
            $this->assertStringContainsString($sStudio, $sRobots);
        else
            $this->assertStringNotContainsString(BX_DOL_STUDIO_FOLDER, $sRobots);
    }

    public function testRewriteRulesServeRobotsAndSitemap(): void
    {
        $aServices = [];
        foreach (BxDolRewriteRulesQuery::getActiveRules() as $a)
            foreach (['robots.txt', 'sitemap.xml'] as $sPath)
                if (preg_match('#' . $a['preg'] . '#i', $sPath))
                    $aServices[$sPath] = unserialize($a['service'])['method'] ?? '';

        $this->assertSame(['robots.txt' => 'robots_txt', 'sitemap.xml' => 'sitemap_xml'], $aServices);
        $this->assertFalse((bool)preg_match('#^robots\.txt$#i', 'robots-txt'), 'the dot is escaped');
    }

    public function testDiscoveryRoutesMatchOnlyTheirPublicPaths(): void
    {
        foreach (['llms.txt' => 'llms_txt', '.well-known/ard.json' => 'ard_json'] as $sPath => $sMethod) {
            $aRoutes = [];
            foreach (BxDolRewriteRulesQuery::getActiveRules() as $aRule)
                if (preg_match('#' . $aRule['preg'] . '#i', $sPath))
                    $aRoutes[] = $aRule;
            $this->assertCount(1, $aRoutes);
            $this->assertSame($sMethod, unserialize($aRoutes[0]['service'], ['allowed_classes' => false])['method']);
            $this->assertSame(0, preg_match('#' . $aRoutes[0]['preg'] . '#i', str_replace('.', '-', $sPath)));
            $this->assertSame(0, preg_match('#' . $aRoutes[0]['preg'] . '#i', $sPath . '/extra'));
        }
    }

    public function testGuestDiscoveryOnlyAdvertisesTheSitemap(): void
    {
        $oSitemap = BxDolSitemap::getInstance();
        $sGuide = $oSitemap->getSiteGuide();
        $this->assertStringStartsWith('# ' . parse_url(BX_DOL_URL_ROOT, PHP_URL_HOST) . "\n\n> ", $sGuide);
        $this->assertStringContainsString('](' . BX_DOL_URL_ROOT . 'sitemap.xml)', $sGuide);
        $this->assertStringContainsString('](' . BX_DOL_URL_ROOT . 'robots.txt)', $sGuide);
        $aEntries = $oSitemap->getResourceManifest()['entries'];
        $this->assertCount(1, $aEntries);
        $this->assertSame(BX_DOL_URL_ROOT . 'sitemap.xml', $aEntries[0]['url']);
        $this->assertSame('application/xml', $aEntries[0]['type']);
        $this->assertStringStartsWith('urn:air:', $aEntries[0]['identifier']);
        $this->assertNotEmpty($aEntries[0]['representativeQueries']);
    }

    public function testDiscoveryRespectsSiteLockAndPreviewPolicy(): void
    {
        $oSitemap = BxDolSitemap::getInstance();
        $sLock = getParam('sys_lock_from_unauthenticated');
        $aEnv = ['RAILWAY_ENVIRONMENT_NAME' => getenv('RAILWAY_ENVIRONMENT_NAME'), 'UNA_NOINDEX' => getenv('UNA_NOINDEX')];
        $sPath = rtrim((string)parse_url(BX_DOL_URL_ROOT, PHP_URL_PATH), '/');
        $sAllowForm = 'Allow: ' . $sPath . '/searchKeyword.php$';
        try {
            putenv('RAILWAY_ENVIRONMENT_NAME=preview');
            putenv('UNA_NOINDEX=0');
            $this->assertFalse($oSitemap->isDiscoveryAvailable());
            $this->assertStringNotContainsString($sAllowForm, $oSitemap->getRobotsTxt());
            putenv('RAILWAY_ENVIRONMENT_NAME=production');
            putenv('UNA_NOINDEX');
            $this->assertFalse($oSitemap->isDiscoveryAvailable());
            $this->assertStringNotContainsString($sAllowForm, $oSitemap->getRobotsTxt());
            putenv('UNA_NOINDEX=1');
            $this->assertFalse($oSitemap->isDiscoveryAvailable());
            $this->assertStringNotContainsString($sAllowForm, $oSitemap->getRobotsTxt());
            putenv('UNA_NOINDEX=0');
            setParam('sys_lock_from_unauthenticated', 'on');
            $this->assertFalse($oSitemap->isDiscoveryAvailable());
            $this->assertStringNotContainsString($sAllowForm, $oSitemap->getRobotsTxt());
            setParam('sys_lock_from_unauthenticated', '');
            $this->assertTrue($oSitemap->isDiscoveryAvailable());
            $aRules = explode("\n", $oSitemap->getRobotsTxt());
            $this->assertContains($sAllowForm, $aRules);
            $this->assertNotContains('Allow: ' . $sPath . '/searchKeyword.php', $aRules);
            foreach(['searchKeyword.php', 'searchKeywordContent.php', 'searchExtended.php'] as $sFile)
                $this->assertContains('Disallow: ' . $sPath . '/' . $sFile, $aRules);
        } finally {
            setParam('sys_lock_from_unauthenticated', $sLock);
            foreach ($aEnv as $sName => $sValue)
                putenv($sValue === false ? $sName : $sName . '=' . $sValue);
        }
    }

    public function testSitemapListsOnlyPublicContent(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $iPublic = $this->_addPost('SitemapTest public post', BX_DOL_PG_ALL);
        $iFriends = $this->_addPost('SitemapTest friends post', '5');
        $iHidden = $this->_addPost('SitemapTest hidden post', BX_DOL_PG_ALL, ['status' => 'hidden']);
        $iPending = $this->_addPost('SitemapTest pending post', BX_DOL_PG_ALL, ['status_admin' => 'pending']);

        $aLinks = array_column(BxDolSitemap::getInstance()->getUrls(), 'loc');
        $fUrl = fn(int $iId) => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=view-post&id=' . $iId));

        $this->assertContains(BX_DOL_URL_ROOT, $aLinks);
        $this->assertContains($fUrl($iPublic), $aLinks);
        foreach ([$iFriends, $iHidden, $iPending] as $iId)
            $this->assertNotContains($fUrl($iId), $aLinks);

        // Sign in and Sign up are in the guests' menus but ask not to be indexed.
        foreach (['login', 'create-account'] as $sUri)
            $this->assertNotContains(bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $sUri)), $aLinks);

        $this->assertSame(count($aLinks), count(array_unique($aLinks)), 'no link twice');
    }

    public function testModuleLimitFallsBackAndIsCapped(): void
    {
        $sBackup = $this->_requireLimitOption();
        $oSitemap = BxDolSitemap::getInstance();

        try {
            foreach (['' => BxDolSitemap::LIMIT_MODULE, '0' => BxDolSitemap::LIMIT_MODULE, '-5' => BxDolSitemap::LIMIT_MODULE, 'abc' => BxDolSitemap::LIMIT_MODULE, '250' => 250, '999999' => BxDolSitemap::LIMIT_TOTAL] as $sValue => $iExpected) {
                setParam('sys_sitemap_limit_module', (string)$sValue);
                $this->assertSame($iExpected, $oSitemap->getLimitModule(), 'option value "' . $sValue . '"');
            }
        } finally {
            setParam('sys_sitemap_limit_module', $sBackup);
        }
    }

    public function testModuleEntriesHonourTheLimit(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $sBackup = $this->_requireLimitOption();
        try {
            $this->_addPost('SitemapTest limit post 1', BX_DOL_PG_ALL);
            $this->_addPost('SitemapTest limit post 2', BX_DOL_PG_ALL);

            setParam('sys_sitemap_limit_module', '1');
            $this->assertCount(1, BxDolSitemap::getInstance()->getModuleEntries('bx_posts'));
        } finally {
            setParam('sys_sitemap_limit_module', $sBackup);
        }
    }

    public function testSitemapXmlIsValid(): void
    {
        $sXml = BxDolSitemap::getInstance()->getSitemapXml(false);

        $oXml = simplexml_load_string($sXml);
        $this->assertNotFalse($oXml);
        $this->assertSame('urlset', $oXml->getName());
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $oXml->getNamespaces()[''] ?? '');
        $this->assertGreaterThan(0, count($oXml->children()));
    }

    /** @return string the option's current value, to put back */
    private function _requireLimitOption(): string
    {
        $mValue = BxDolDb::getInstance()->getOne("SELECT `value` FROM `sys_options` WHERE `name` = 'sys_sitemap_limit_module'");
        if ($mValue === false || $mValue === null)
            $this->markTestSkipped('The sys_sitemap_limit_module option is not installed.');

        return (string)$mValue;
    }

    private function _addPost(string $sTitle, string $sAllowView, array $aFields = []): int
    {
        $iNow = time();
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL(array_merge([
            'author' => 1, 'added' => $iNow, 'changed' => $iNow, 'published' => $iNow,
            'thumb' => 0, 'thumb_data' => '', 'title' => $sTitle, 'cat' => 0, 'multicat' => '',
            'abstract' => '', 'text' => '<p>' . $sTitle . '</p>', 'labels' => '', 'location' => '',
            'allow_view_to' => $sAllowView, 'status' => 'active', 'status_admin' => 'active',
        ], $aFields)));

        return $this->_aPosts[] = (int)$oDb->lastId();
    }
}
