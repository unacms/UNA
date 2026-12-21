<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The page head link previews read: text is escaped exactly once, and the oEmbed discovery link
 * resolves on a site installed in a sub-folder (a request uri there carries the folder, which
 * em.php couldn't resolve, so every lookup ended with 404). Needs no module.
 */
#[Group('integration')]
class LinkPreviewHeadTest extends BxDolIntegrationTestCase
{
    protected $_aGetBackup;
    protected $_sRequestUriBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;
        $this->_sRequestUriBackup = $_SERVER['REQUEST_URI'] ?? null;

        $this->bxBecomeGuest();
        BxDolTemplate::getInstance()->resetPageMeta();
    }

    protected function tearDown(): void
    {
        BxDolTemplate::getInstance()->resetPageMeta();
        BxDolTemplate::getInstance()->setPageHeader('');

        $_GET = $this->_aGetBackup ?? [];
        if ($this->_sRequestUriBackup === null)
            unset($_SERVER['REQUEST_URI']);
        else
            $_SERVER['REQUEST_URI'] = $this->_sRequestUriBackup;

        parent::tearDown();
    }

    public function testTextIsEscapedOnce(): void
    {
        unset($_GET['i']);

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->setPageHeader('Tom &amp; "Jerry" <b>bold</b> it\'s');
        $oTemplate->setPageDescription('<p>R&amp;D "quoted" &lt;tag&gt;</p><p>Second</p>');
        $oTemplate->addPageMetaImage('https://example.com/a.jpg?x=1&y="2"');
        $sHead = $oTemplate->getMetaInfo();

        $this->assertStringContainsString('<meta property="og:title" content="Tom &amp; &quot;Jerry&quot; bold it&apos;s" />', $sHead);
        $this->assertStringContainsString('<meta property="og:description" content="R&amp;D &quot;quoted&quot; &lt;tag&gt; Second" />', $sHead);
        $this->assertStringContainsString('<meta name="description" content="R&amp;D &quot;quoted&quot; &lt;tag&gt; Second" />', $sHead);
        $this->assertStringNotContainsString('y="2"', $sHead, 'The image url doesn\'t break the attribute.');
        $this->assertStringContainsString('<meta property="og:site_name" content="', $sHead);
    }

    public function testTemplateKeysInTextStayText(): void
    {
        // Without the template cache the engine parses __keys__ in the rendered text.
        unset($_GET['i']);
        $oTemplate = BxDolTemplate::getInstance();
        $oCache = new ReflectionProperty($oTemplate, '_bCacheEnable');
        $bCache = $oCache->getValue($oTemplate);
        $oCache->setValue($oTemplate, false);
        try {
            $oTemplate->setPageHeader('Python __meta_info__');
            $oTemplate->setPageDescription('Call __site_title__ twice');
            $oTemplate->addPageMetaImage('https://example.com/__x__.jpg');
            $sHead = $oTemplate->getMetaInfo();
        }
        finally {
            $oCache->setValue($oTemplate, $bCache);
        }

        $this->assertStringContainsString('<meta property="og:title" content="Python &#95;&#95;meta_info&#95;&#95;" />', $sHead);
        $this->assertStringContainsString('<meta property="og:description" content="Call &#95;&#95;site_title&#95;&#95; twice" />', $sHead);
        $this->assertStringContainsString('<meta property="og:image" content="https://example.com/&#95;&#95;x&#95;&#95;.jpg" />', $sHead);
    }

    public function testNoEmptyDescription(): void
    {
        unset($_GET['i']);

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->setPageHeader('LinkPreviewHeadTest');
        $sHead = $oTemplate->getMetaInfo();

        $this->assertStringNotContainsString('og:description', $sHead);
        $this->assertStringNotContainsString('name="description"', $sHead);
        $this->assertStringContainsString('<meta property="og:type" content="website" />', $sHead);
    }

    public function testOembedLinkResolvesInASubFolder(): void
    {
        $_SERVER['REQUEST_URI'] = '/una/about';
        $_GET['i'] = 'about';

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->setPageHeader('About');
        $oTemplate->setPageUrl('page.php?i=about');
        $sHead = $oTemplate->getMetaInfo();

        $this->assertSame(1, preg_match('#em\.php\?url=([^&"]+)#', $sHead, $aMatch), 'The page has an oEmbed link.');
        $aEmbed = BxDolPage::getEmbedData(urldecode($aMatch[1]));
        $this->assertNotEmpty($aEmbed['title'] ?? '', 'em.php resolves it.');
        $this->assertStringContainsString('<meta property="og:url" content="' . BX_DOL_URL_ROOT, $sHead);
    }

    public function testPageWithoutDescriptionGetsTheDefault(): void
    {
        // Explore has no description and no text block of its own.
        unset($GLOBALS['bxDolClasses']['BxDolPage!' . BxDolPageQuery::getPageObjectNameByURI('explore')]);
        $_GET = ['i' => 'explore', 'api' => 1];
        $aData = BxDolPage::getObjectInstanceByURI('explore')->getPageAPI();

        $sDefault = bx_replace_markers(_t('_sys_page_meta_description_default'), ['site_title' => getParam('site_title')]);
        $this->assertStringNotContainsString('_sys_page_meta_description_default', $sDefault, 'The language key is installed.');
        $this->assertSame(htmlspecialchars(BxTemplFunctions::getInstance()->getMetaText($sDefault), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aData['description']);
    }

    public function testPageWithoutDescriptionDescribesItselfWithItsText(): void
    {
        // About has a text block: its first words, not the site's default description.
        unset($GLOBALS['bxDolClasses']['BxDolPage!' . BxDolPageQuery::getPageObjectNameByURI('about')]);
        $_GET = ['i' => 'about', 'api' => 1];
        $aData = BxDolPage::getObjectInstanceByURI('about')->getPageAPI();

        $sText = bx_replace_markers(_t('_sys_page_lang_block_about'), ['site_title' => getParam('site_title')]);
        $this->assertSame(htmlspecialchars(BxTemplFunctions::getInstance()->getMetaText($sText), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aData['description']);
    }

    public function testGuestDenialOnlyPublishesTheConfiguredStaticHeading(): void
    {
        $sCacheKey = 'BxDolPage!' . BxDolPageQuery::getPageObjectNameByURI('about');
        $aServer = $_SERVER;
        try {
            unset($GLOBALS['bxDolClasses'][$sCacheKey], $_SERVER['HTTP_X_NEO_GUEST_LIST'], $_SERVER['HTTP_X_NEO_PLATFORM']);
            $_GET = ['i' => 'about', 'api' => 1];
            $oPage = BxDolPage::getObjectInstanceByURI('about');
            $oDefinition = new ReflectionProperty($oPage, '_aObject');
            $oDefinition->setValue($oPage, array_merge($oDefinition->getValue($oPage), ['visible_for_levels' => 0]));

            $this->assertArrayNotHasKey('guest_access', $oPage->getPageAPI());
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'web';
            $aPage = $oPage->getPageAPI();
            $this->assertSame(403, $aPage['page_status']);
            $this->assertSame(_t('_sys_page_title_about'), $aPage['guest_access']['page_heading']);

            unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            $_SERVER['HTTP_X_NEO_GUEST_LIST'] = '1';
            $this->assertSame($aPage['guest_access'], $oPage->getPageAPI()['guest_access']);
            $oPage->setTitle('_sys_acl_state_unauthenticated_title');
            $this->assertArrayNotHasKey('page_heading', $oPage->getPageAPI()['guest_access']);
        }
        finally {
            $_SERVER = $aServer;
            unset($GLOBALS['bxDolClasses'][$sCacheKey]);
        }
    }

    public function testHomeHasNoOembedLink(): void
    {
        $_GET['i'] = 'home';

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->setPageHeader('Home');
        $oTemplate->setPageUrl(BX_DOL_URL_ROOT);
        $sHead = $oTemplate->getMetaInfo();

        $this->assertStringNotContainsString('application/json+oembed', $sHead, 'em.php has no page for the site root.');
        $this->assertStringContainsString('<link rel="canonical" href="' . BX_DOL_URL_ROOT . '" />', $sHead);
    }
}
