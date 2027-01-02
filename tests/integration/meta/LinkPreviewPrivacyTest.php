<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Link previews (Slack, X, Facebook...) are made from what a guest gets: the page head on the
 * site and the page API data on NEO. A page the guest can't open gives none of its content there:
 * no title, text or image of a pending or private entry, and em.php (oEmbed) gives nothing.
 *
 * The test makes its own posts and deletes them, so it runs on any site with Posts installed.
 */
#[Group('integration')]
class LinkPreviewPrivacyTest extends BxDolIntegrationTestCase
{
    protected $_aGetBackup;
    protected $_aIds = [];
    protected $_aPersonBackup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts are not installed.');

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aIds as $iId) {
            BxDolPage::deleteSeoLink('bx_posts', 'bx_posts', $iId);
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
        }
        if ($this->_aPersonBackup)
            $oDb->query("UPDATE `bx_persons_data` SET `allow_view_to` = :value WHERE `id` = :id", $this->_aPersonBackup);
        $oDb->cleanMemoryAll();
        $GLOBALS['glMemCache'] = [];

        BxDolTemplate::getInstance()->resetPageMeta();
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    protected function addPost(array $aFields = []): int
    {
        $iAuthor = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iNow = time();

        $aFields = array_merge([
            'author' => $iAuthor,
            'added' => $iNow,
            'changed' => $iNow,
            'published' => $iNow,
            'thumb' => 0,
            'thumb_data' => '',
            'title' => 'LinkPreviewPrivacyTest post',
            'cat' => 0,
            'multicat' => '',
            'abstract' => '',
            'text' => '<p>LinkPreviewPrivacyTest secret text.</p>',
            'labels' => '',
            'location' => '',
            'allow_view_to' => BX_DOL_PG_ALL,
            'status' => 'active',
            'status_admin' => 'active',
        ], $aFields);

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL($aFields));
        $iId = (int)$oDb->lastId();
        $this->_aIds[] = $iId;
        $oDb->cleanMemoryAll();

        return $iId;
    }

    /**
     * The view page of a post as the API builds it for NEO; page objects are cached per request, so drop the cached one.
     */
    protected function getPage(int $iId)
    {
        $sObject = BxDolPageQuery::getPageObjectNameByURI('view-post');
        unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);

        $_GET['i'] = 'view-post';
        $_GET['id'] = $iId;
        $_GET['api'] = 1;

        $oPage = BxDolPage::getObjectInstanceByURI('view-post');
        $this->assertInstanceOf(BxDolPage::class, $oPage);

        return $oPage;
    }

    protected function assertSiteLevelOnly(array $aData): void
    {
        $sSiteTitle = getParam('site_title');
        $this->assertSame($sSiteTitle, $aData['title']);
        $this->assertSame($sSiteTitle, $aData['name']);
        $this->assertSame('', $aData['description']);
        $this->assertSame('', $aData['image']);
        $this->assertSame('', $aData['keywords']);
        $this->assertSame([], $aData['elements'], 'No blocks: the blocks of a pending entry show it.');
        $this->assertStringNotContainsString('LinkPreviewPrivacyTest', json_encode($aData));
    }

    public function testPublicPostDescribesItself(): void
    {
        $aData = $this->getPage($this->addPost())->getPageAPI();

        $this->assertArrayNotHasKey('page_status', $aData);
        $this->assertSame('LinkPreviewPrivacyTest post', $aData['title']);
        $this->assertStringContainsString('LinkPreviewPrivacyTest secret text.', $aData['description']);
    }

    public function testPendingPostGivesNothing(): void
    {
        $aData = $this->getPage($this->addPost(['status_admin' => 'pending']))->getPageAPI();

        $this->assertSame(404, $aData['page_status']);
        $this->assertSiteLevelOnly($aData);
    }

    public function testMeOnlyPostGivesNothing(): void
    {
        $aData = $this->getPage($this->addPost(['allow_view_to' => BX_DOL_PG_MEONLY]))->getPageAPI();

        $this->assertSame(403, $aData['page_status']);
        $this->assertSiteLevelOnly($aData);
    }

    public function testContentApiHidesTitleOfPendingPost(): void
    {
        $aData = $this->getPage($this->addPost(['status' => 'awaiting']))->getPageContentAPI();

        $this->assertSame(getParam('site_title'), $aData['title']);
        $this->assertSame([], $aData['elements']);
    }

    public function testContentApiHidesTitleOfPrivatePost(): void
    {
        $aData = $this->getPage($this->addPost(['allow_view_to' => BX_DOL_PG_MEONLY]))->getPageContentAPI();

        $this->assertSame(getParam('site_title'), $aData['title']);
        $this->assertSame([], $aData['elements']);
    }

    public function testEmbedDataOnlyForViewablePost(): void
    {
        $iPublic = $this->addPost();
        $iMeOnly = $this->addPost(['allow_view_to' => BX_DOL_PG_MEONLY]);
        $sObject = BxDolPageQuery::getPageObjectNameByURI('view-post');

        unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);
        $aEmbed = BxDolPage::getEmbedData('page.php?i=view-post&id=' . $iPublic);
        $this->assertSame('LinkPreviewPrivacyTest post', $aEmbed['title'] ?? null);

        unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);
        $this->assertSame([], BxDolPage::getEmbedData('page.php?i=view-post&id=' . $iMeOnly));

        $this->assertSame([], BxDolPage::getEmbedData('page.php?i=no-such-page-uri'));
    }

    public function testEmbedDataChecksTheEntryOwnPage(): void
    {
        $iMeOnly = $this->addPost(['allow_view_to' => BX_DOL_PG_MEONLY]);
        $iProfile = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();

        // Another page of the module ignores the id, so it can't vouch for the entry.
        foreach (['posts-home', 'posts-popular'] as $sUri)
            $this->assertSame([], BxDolPage::getEmbedData('page.php?i=' . $sUri . '&id=' . $iMeOnly), $sUri);

        // Params of the url other than the id don't reach the page.
        $this->assertSame([], BxDolPage::getEmbedData('page.php?i=view-post&id=' . $iMeOnly . '&profile_id=' . $iProfile));
        $_GET['profile_id'] = $iProfile;
        $this->assertSame([], BxDolPage::getEmbedData('page.php?i=view-post&id=' . $iMeOnly));
    }

    public function testEmailSharingChecksTheEntryPageAsTheSender(): void
    {
        // A preceding API request may have cached the app version of this menu.
        unset($GLOBALS['bxDolClasses']['BxDolMenu!sys_social_sharing']);
        $this->bxLoginAsUser();
        $iPublic = $this->addPost();
        $iPrivate = $this->addPost(['allow_view_to' => BX_DOL_PG_MEONLY]);
        $oPage = BxDolPage::getObjectInstance('sys_home');
        $aRequest = [$_POST, $_SERVER['REQUEST_METHOD'] ?? null];
        try {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_POST = [];
            foreach (["view-post&id=$iPublic", "view-post&id=$iPrivate", "posts-home&id=$iPrivate"] as $i => $sPath) {
                $_GET['url'] = BX_DOL_URL_ROOT . 'page.php?i=' . $sPath . '&token=drop-me';
                ob_start();
                try {
                    $oPage->performActionShareEmail();
                    $sPopup = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
                $this->assertSame($i === 0, str_contains($sPopup, 'share_recipient'), $sPath);
                $this->assertStringNotContainsString('drop-me', $sPopup);
                $this->assertStringNotContainsString('secret text', $sPopup);
            }
        } finally {
            [$_POST, $sMethod] = $aRequest;
            if ($sMethod === null)
                unset($_SERVER['REQUEST_METHOD']);
            else
                $_SERVER['REQUEST_METHOD'] = $sMethod;
        }
    }

    public function testSharePopupPageKeepsItsEmbed(): void
    {
        $iPublic = $this->addPost();

        // page.php creates the page object before the share popup asks for the embed, without the entry id.
        $sObject = BxDolPageQuery::getPageObjectNameByURI('view-post');
        unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject], $_GET['id']);
        $oPage = BxDolPage::getObjectInstance($sObject);

        $aEmbed = BxDolPage::getEmbedData('page.php?i=view-post&id=' . $iPublic);

        $this->assertSame('LinkPreviewPrivacyTest post', $aEmbed['title'] ?? null);
        $this->assertSame($oPage, BxDolPage::getObjectInstance($sObject), 'The page keeps its own object.');
        $this->assertArrayNotHasKey('id', $_GET, 'The request is put back.');
    }

    public function testGuestProfileNotFoundMessage(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons are not installed.');

        $oProfile = BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id());
        if (!$oProfile || $oProfile->getModule() != 'bx_persons')
            $this->markTestSkipped('The test account has no person profile.');

        $oModule = BxDolModule::getInstance('bx_persons');
        $iProfileWas = $oModule->setProfileId(0);
        $sObject = BxDolPageQuery::getPageObjectNameByURI('view-persons-profile');
        $oDb = BxDolDb::getInstance();
        $sStatus = $oProfile->getStatus();
        // Keep pending profile data out of the shared profile instance used by other tests.
        $sProfileKey = 'BxDolProfile_' . $oProfile->id();
        unset($GLOBALS['bxDolClasses'][$sProfileKey]);
        $sUpdate = "UPDATE `sys_profiles` SET `status` = :status WHERE `id` = :id";
        $getPage = static function ($iId, $bRestrict = false) use ($sObject) {
            BxDolDb::getInstance()->cleanMemoryAll();
            $GLOBALS['glMemCache'] = [];
            unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);
            $_GET = ['i' => 'view-persons-profile', 'id' => $iId, 'api' => 1];
            $oPage = BxDolPage::getObjectInstanceByURI('view-persons-profile');
            if ($bRestrict) {
                $oDefinition = new ReflectionProperty($oPage, '_aObject');
                $oDefinition->setValue($oPage, array_merge($oDefinition->getValue($oPage), ['visible_for_levels' => 0]));
            }
            return $oPage->getPageAPI();
        };

        try {
            $aMissing = $getPage(0);
            $this->assertSame(404, $aMissing['page_status']);
            $this->assertArrayNotHasKey('guest_not_found', $aMissing);

            $iContentId = $oProfile->getContentId();
            $this->_aPersonBackup = ['id' => $iContentId, 'value' => $oDb->getOne("SELECT `allow_view_to` FROM `bx_persons_data` WHERE `id` = :id", ['id' => $iContentId])];
            $sPrivacy = "UPDATE `bx_persons_data` SET `allow_view_to` = :value WHERE `id` = :id";
            $oDb->query($sUpdate, ['status' => BX_PROFILE_STATUS_PENDING, 'id' => $oProfile->id()]);
            $oDb->query($sPrivacy, ['value' => BX_DOL_PG_ALL, 'id' => $iContentId]);
            $aData = $getPage($iContentId);
            $this->assertSame(404, $aData['page_status']);
            $this->assertSame([
                'title' => _t('_sys_txt_profile_not_available_title'),
                'text' => _t('_sys_txt_profile_not_available_text'),
            ], $aData['guest_not_found'] ?? null);

            $this->assertArrayNotHasKey('guest_not_found', $getPage($iContentId, true));

            $oDb->query($sPrivacy, ['value' => BX_DOL_PG_HIDDEN, 'id' => $iContentId]);
            $aHidden = $getPage($iContentId);
            $this->assertSame(404, $aHidden['page_status']);
            $this->assertArrayNotHasKey('guest_not_found', $aHidden);
        }
        finally {
            $GLOBALS['bxDolClasses'][$sProfileKey] = $oProfile;
            $oDb->query($sUpdate, ['status' => $sStatus, 'id' => $oProfile->id()]);
            unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);
            $oModule->setProfileId($iProfileWas);
        }
    }

    public function testClosedProfileShowsNoInfo(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons are not installed.');

        $oProfile = BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id());
        if (!$oProfile || $oProfile->getModule() != 'bx_persons')
            $this->markTestSkipped('The test account has no person profile.');

        // Friends only: the closed page is shown, with the name, picture and cover, but no info.
        $iContentId = (int)$oProfile->getContentId();
        $oDb = BxDolDb::getInstance();
        $this->_aPersonBackup = ['id' => $iContentId, 'value' => $oDb->getOne("SELECT `allow_view_to` FROM `bx_persons_data` WHERE `id` = :id", ['id' => $iContentId])];
        $oDb->query("UPDATE `bx_persons_data` SET `allow_view_to` = '5' WHERE `id` = :id", ['id' => $iContentId]);
        $oDb->cleanMemoryAll();
        $GLOBALS['glMemCache'] = []; // view checks are remembered for a page load

        // The module keeps the profile that was logged in when it was made: a test before this one, as admin, made the
        // guest the profile's owner, who sees everything.
        $oModule = BxDolModule::getInstance('bx_persons');
        $iProfileWas = $oModule->setProfileId(0);

        try {
            $sObject = BxDolPageQuery::getPageObjectNameByURI('view-persons-profile');
            unset($GLOBALS['bxDolClasses']['BxDolPage!' . $sObject]);
            $_GET = ['i' => 'view-persons-profile', 'id' => $iContentId, 'api' => 1];
            $aData = BxDolPage::getObjectInstanceByURI('view-persons-profile')->getPageAPI();
        }
        finally {
            $oModule->setProfileId($iProfileWas);
        }

        $this->assertArrayNotHasKey('page_status', $aData);
        $this->assertArrayNotHasKey('guest_not_found', $aData);
        $sDefault = bx_replace_markers(_t('_sys_page_meta_description_default'), ['site_title' => getParam('site_title')]);
        $this->assertSame(htmlspecialchars(BxTemplFunctions::getInstance()->getMetaText($sDefault), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aData['description'], 'The site default, not the About text.');
        if (!empty($aData['cover_block']['profile']))
            $this->assertArrayNotHasKey('info', $aData['cover_block']['profile'], 'No about, birthday or location in the cover.');
    }

    public function testTemplateKeysInTitleStayText(): void
    {
        // Without the template cache the engine parses __keys__ in the rendered text: __meta_info__ in a title
        // made getMetaInfo call itself.
        $oTemplate = BxDolTemplate::getInstance();
        $oCache = new ReflectionProperty($oTemplate, '_bCacheEnable');
        $bCache = $oCache->getValue($oTemplate);
        $oCache->setValue($oTemplate, false);
        try {
            $_GET['i'] = 'about';
            $oTemplate->setPageHeader('Python __meta_info__ and __site_title__');
            $oTemplate->setPageUrl('page.php?i=about');
            $sHead = $oTemplate->getMetaInfo();
        }
        finally {
            $oCache->setValue($oTemplate, $bCache);
            $oTemplate->setPageHeader('');
        }

        $this->assertStringContainsString('&#95;&#95;meta_info&#95;&#95; and &#95;&#95;site_title&#95;&#95;', $sHead);
        $this->assertSame(1, substr_count($sHead, 'rel="canonical"'), 'The head is rendered once.');
    }

    public function testResetPageMetaClearsTheHead(): void
    {
        unset($_GET['i']);

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->setPageDescription('LinkPreviewPrivacyTest secret text');
        $oTemplate->addPageMetaImage('https://example.com/LinkPreviewPrivacyTest.jpg');
        $oTemplate->setPageUrl('page.php?i=view-post&id=1');
        $oTemplate->addPageKeywords('LinkPreviewPrivacyTest');

        $oTemplate->resetPageMeta();
        $sHead = $oTemplate->getMetaInfo();

        $this->assertStringNotContainsString('LinkPreviewPrivacyTest', $sHead);
        $this->assertStringNotContainsString('rel="canonical"', $sHead);
    }
}
