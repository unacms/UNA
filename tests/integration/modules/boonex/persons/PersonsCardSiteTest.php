<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A person's card on the site (the gallery unit, unit_with_cover.html) is drawn as the apps draw it
 * (modules/base/profile/template/unit_card.html, css/unit_card.css; NEO: components/units/content-list/bx-persons.js):
 * a square picture, the name, the friends and followers, then two buttons at most, the first one the main one. A card
 * with no action to offer opens the profile ("View profile"), and the viewer's own card says "You" in a slot of a
 * button's size.
 *
 * The other person is any active one that isn't the test admin's; a site without one skips those cases.
 */
#[Group('integration')]
class PersonsCardSiteTest extends BxDolIntegrationTestCase
{
    protected const MENU = 'bx_persons_snippet_meta';

    protected $_aGetBackup;
    protected $_iProfileId = 0;
    protected $_mixedViewerBackup = null;

    protected function setUp(): void
    {
        parent::setUp();

        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->_iProfileId = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());

        // the site's card, not the API's: the menu reads bx_is_api() when it is made, and menus are kept per request
        $this->_aGetBackup = $_GET;
        unset($_GET['api']);
        unset($GLOBALS['bxDolClasses']['BxDolMenu!' . self::MENU]);
    }

    protected function tearDown(): void
    {
        if($this->_mixedViewerBackup !== null)
            $this->viewerProp()->setValue(BxDolModule::getInstance('bx_persons'), $this->_mixedViewerBackup[0]);

        $_GET = $this->_aGetBackup ?? [];
        unset($GLOBALS['bxDolClasses']['BxDolMenu!' . self::MENU]);

        parent::tearDown();
    }

    protected function viewerProp(): ReflectionProperty
    {
        return new ReflectionProperty(BxBaseModGeneralModule::class, '_iProfileId');
    }

    /** The module keeps the viewer it was made for: give it this test's (0 for a guest), as a request of its own would. */
    protected function viewAs(int $iProfileId): void
    {
        $oModule = BxDolModule::getInstance('bx_persons');
        if($this->_mixedViewerBackup === null)
            $this->_mixedViewerBackup = [$this->viewerProp()->getValue($oModule)];

        $this->viewerProp()->setValue($oModule, $iProfileId);
    }

    /** The card of the person with that content id, as the gallery draws it. */
    protected function card(int $iContentId): string
    {
        unset($GLOBALS['bxDolClasses']['BxDolMenu!' . self::MENU]);

        $oModule = BxDolModule::getInstance('bx_persons');
        $aData = $oModule->_oDb->getContentInfoById($iContentId);
        $this->assertIsArray($aData);

        return (string)$oModule->_oTemplate->unit($aData, true, 'unit_with_cover.html');
    }

    /** Whether the module's gallery card is the apps' card. */
    protected function isCard(string $sModule): bool
    {
        // a module's template comes wrapped (BxDolModuleProxy adds its CSS and JS on the first call)
        $oTemplate = BxDolModule::getInstance($sModule)->_oTemplate;
        if($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($oTemplate);
        $this->assertInstanceOf(BxBaseModProfileTemplate::class, $oTemplate, $sModule . ': ' . (is_object($oTemplate) ? get_class($oTemplate) : gettype($oTemplate)));

        return (bool)(new ReflectionProperty(BxBaseModProfileTemplate::class, '_bUnitCard'))->getValue($oTemplate);
    }

    /** An active person other than the given profile: [profile id, content id], or nulls. */
    protected function otherPerson(int $iProfileId): array
    {
        $aRow = BxDolDb::getInstance()->getRow("SELECT `id`, `content_id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' AND `id` <> :id ORDER BY `id` DESC LIMIT 1", ['id' => $iProfileId]);

        return $aRow ? [(int)$aRow['id'], (int)$aRow['content_id']] : [null, null];
    }

    public function testCardOffersTheConfiguredSmallerAvatarAndKeepsTheGalleryFallback(): void
    {
        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_persons');
        $oTemplate = $oModule->_oTemplate;
        if($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($oTemplate);

        $sGallery = BX_DOL_URL_ROOT . 'gallery.jpg';
        $oSources = new ReflectionMethod($oTemplate, '_getCardImageSources');
        $oAvatar = BxDolTranscoderImage::getObjectInstance($oModule->_oConfig->CNF['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG']);
        $aCookies = $_COOKIE;
        $sAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
            unset($_COOKIE['devicePixelRatio']);
            $aSources = $oSources->invoke($oTemplate, ['picture' => 1], $sGallery);
            $this->assertStringContainsString('&dpx=1&', html_entity_decode($aSources['avatar_src']));
            $this->assertTrue($oAvatar->isDevicePixelRatioUnknown());

            $_COOKIE['devicePixelRatio'] = '2';
            $aSources = $oSources->invoke($oTemplate, ['picture' => 1], $sGallery);
            $this->assertStringContainsString('&dpx=1&', html_entity_decode($aSources['avatar_src']));
            $this->assertSame(2, $oAvatar->getDevicePixelRatio());
        } finally {
            $_COOKIE = $aCookies;
            if ($sAgent === null)
                unset($_SERVER['HTTP_USER_AGENT']);
            else
                $_SERVER['HTTP_USER_AGENT'] = $sAgent;
        }
        $this->assertSame($sGallery, $aSources['gallery_src']);
        $this->assertGreaterThan(0, $aSources['avatar_width']);
        $this->assertGreaterThan($aSources['avatar_width'], $aSources['gallery_width']);
        $this->assertStringContainsString('image_transcoder.php?', $aSources['avatar_src']);
        $this->assertStringContainsString('bx_persons_avatar_big', $aSources['avatar_src']);
    }

    public function testGuestCardResolvesOnlyTheSelectedPublicMobileCopy(): void
    {
        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_persons');
        $oTemplate = $oModule->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject', BxDolModuleProxy::class);
        $aConfig = $oModule->_oConfig->CNF;
        $oStorage = BxDolStorage::getObjectInstance($aConfig['OBJECT_STORAGE']);
        $oGallery = BxDolTranscoderImage::getObjectInstance($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY']);
        $sFile = BX_DIRECTORY_PATH_TMP . 'gallery_test_' . getmypid() . '.png';
        $sAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $aCookies = $_COOKIE;
        $bChecked = $this->bxGetProtected($oTemplate, '_bCardImageChecked');
        $iFile = 0;
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Android 14) Mobile';
            unset($_COOKIE['devicePixelRatio']);
            imagepng(imagecreatetruecolor(640, 640), $sFile);
            $iFile = (int)$oStorage->storeFileFromPath($sFile, false, 0);
            $this->assertGreaterThan(0, $iFile);
            $sDeferred = $oGallery->getFileUrlNotReady($iFile);
            $this->assertFalse($oGallery->getReadyMobileImageUrl($iFile, $sDeferred));
            $this->assertTrue((bool)$oGallery->transcode($iFile));
            $sReady = $oGallery->getFileMetaImage($iFile)['url'];
            $this->assertNotEmpty($sReady);
            $this->assertFalse($oGallery->getReadyMobileImageUrl($iFile, $oGallery->getFileUrlNotReady($iFile . '0')));
            $this->assertFalse($oGallery->getReadyMobileImageUrl($iFile, 'https://example.com/alternate.svg'));

            $aData = [$aConfig['FIELD_PICTURE'] => $iFile];
            $aSources = ['avatar_src' => 'small.jpg', 'gallery_src' => bx_html_attribute($sDeferred)];
            $aImage = ['thumb_url' => $sDeferred, 'bx_if:card_sources' => ['condition' => true, 'content' => $aSources]];
            $aShared = ['cover_url' => '', 'bx_if:show_thumbnail' => ['content' => [
                'bx_if:show_thumb_image' => ['condition' => true, 'content' => $aImage],
            ]]];
            $this->bxSetProtected($oTemplate, '_bCardImageChecked', false);
            $aVars = $aShared;
            $aAllowed = ['is_allowed_view_profile_img' => true];
            $this->bxCallProtectedArgs($oTemplate, '_resolveCardImage', [&$aVars, $aData, $aAllowed]);
            $aResolved = $aVars['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['content'];
            $this->assertSame($sReady, $aResolved['thumb_url']);
            $this->assertSame(bx_html_attribute($sReady), $aResolved['bx_if:card_sources']['content']['gallery_src']);
            $this->assertSame('small.jpg', $aResolved['bx_if:card_sources']['content']['avatar_src']);
            $this->assertSame($aImage, $aShared['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['content']);
            $this->assertTrue($oGallery->isDevicePixelRatioUnknown());

            // A second card keeps its deferred URL. Permission for a cover alone cannot resolve a picture.
            $aVars = $aShared;
            $this->bxCallProtectedArgs($oTemplate, '_resolveCardImage', [&$aVars, $aData, $aAllowed]);
            $this->assertSame($aShared, $aVars);
            // Render through the list loop after the lead image has already been checked.
            // The storage scope must end with this list, including when a card throws.
            bx_import('SearchResult', 'bx_persons');
            $oList = new class($oModule) extends BxBaseModProfileSearchResult {
                public $render;

                public function __construct($oModule)
                {
                    $this->oModule = $oModule;
                    $this->sUnitTemplate = 'unit_with_cover.html';
                }

                public function displaySearchUnit($aData)
                {
                    return ($this->render)($aData, $this->aUnitParams);
                }
            };
            $oList->render = function ($aRow, $aParams) use ($oTemplate, $aShared, $aAllowed) {
                $aCard = $aShared;
                $this->bxCallProtectedArgs($oTemplate, '_resolveCardImage', [&$aCard, $aRow, $aParams + $aAllowed]);
                return $aCard['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['content']['thumb_url'];
            };
            $aRows = [$aData, $aData];
            $this->assertSame($sReady . $sReady, $this->bxCallProtectedArgs($oList, '_displaySearchUnits', [$aRows]));
            $this->assertSame($sDeferred, $oList->displaySearchUnit($aData));
            $oList->setUnitTemplate('unit_wo_cover.html');
            $this->assertSame($sDeferred . $sDeferred, $this->bxCallProtectedArgs($oList, '_displaySearchUnits', [$aRows]));
            $oList->setUnitTemplate('unit_with_cover.html');
            $fnRender = $oList->render;
            $oList->render = static function () {
                throw new RuntimeException('Interrupted gallery');
            };
            try {
                $this->bxCallProtectedArgs($oList, '_displaySearchUnits', [$aRows]);
                $this->fail('Expected a rendering exception.');
            } catch (RuntimeException $oError) {
                $this->assertSame('Interrupted gallery', $oError->getMessage());
            }
            $oList->render = $fnRender;
            $this->assertSame($sDeferred, $oList->displaySearchUnit($aData));

            $this->bxSetProtected($oTemplate, '_bCardImageChecked', false);
            $aCoverOnly = ['is_allowed_view_cover_img' => true];
            $this->bxCallProtectedArgs($oTemplate, '_resolveCardImage', [&$aVars, $aData, $aCoverOnly]);
            $this->assertSame($aShared, $aVars);

            $this->bxSetProtected($oTemplate, '_bCardImageChecked', false);
            $aVars['cover_url'] = $sDeferred;
            $aData = [$aConfig['FIELD_COVER'] => $iFile];
            $this->bxCallProtectedArgs($oTemplate, '_resolveCardImage', [&$aVars, $aData, $aCoverOnly]);
            $this->assertSame($sReady, $aVars['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['content']['thumb_url']);

            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
            $this->assertFalse($oGallery->getReadyMobileImageUrl($iFile, $sDeferred));
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Android 14) Mobile';
            $_COOKIE['devicePixelRatio'] = '2';
            $this->assertFalse($oGallery->getReadyMobileImageUrl($iFile, $sDeferred));
        } finally {
            $this->bxSetProtected($oTemplate, '_bCardImageChecked', $bChecked);
            $_COOKIE = $aCookies;
            if ($sAgent === null)
                unset($_SERVER['HTTP_USER_AGENT']);
            else
                $_SERVER['HTTP_USER_AGENT'] = $sAgent;
            @unlink($sFile);
            if ($iFile > 0) {
                $oGallery->onDeleteFileOrig($iFile);
                $oStorage->deleteFile($iFile, 0);
            }
        }
    }

    public function testMemberSeesTwoButtonsTheFirstOneMain(): void
    {
        $this->assertGreaterThan(0, $this->_iProfileId, 'The test admin has no profile.');

        list($iOtherProfileId, $iOtherContentId) = $this->otherPerson($this->_iProfileId);
        if(!$iOtherProfileId)
            $this->markTestSkipped('The site has no other person.');

        $this->bxLoginAsAdmin();
        $this->viewAs($this->_iProfileId);

        $sCard = $this->card($iOtherContentId);

        $this->assertStringContainsString('bx-base-pofile-unit-with-cover bx-base-pofile-card', $sCard, 'The gallery card is the apps\' card.');
        $this->assertStringContainsString('bx-base-pofile-card-picture', $sCard);
        $this->assertStringNotContainsString('bx-base-pofile-unit-cover', $sCard, 'No cover on the card.');

        // the friend and follow toggles: two buttons, the first one the main one
        $this->assertSame(2, substr_count($sCard, 'bx-menu-item-button '), 'Two buttons.');
        $this->assertSame(1, substr_count($sCard, 'bx-menu-item-button-first'));
        $this->assertSame(1, preg_match_all('/class="bx-conn-do bx-btn bx-btn-primary/', $sCard), 'One main button.');
        $this->assertLessThan(strpos($sCard, 'bx-menu-item-obj-subscriptions'), strpos($sCard, 'bx-btn-primary'), 'The first button is the main one.');

        $this->assertStringNotContainsString('bx-base-pofile-card-view', $sCard, 'A card with buttons has no "View profile".');
    }

    /** The friends' and followers' counts share one group of avatars: neither count has avatars of its own. */
    public function testCountsShareOneGroupOfAvatars(): void
    {
        list($iOtherProfileId, $iOtherContentId) = $this->otherPerson($this->_iProfileId);
        if(!$iOtherProfileId)
            $this->markTestSkipped('The site has no other person.');

        $this->bxLoginAsAdmin();
        $this->viewAs($this->_iProfileId);

        $sCard = $this->card($iOtherContentId);

        $this->assertLessThanOrEqual(1, substr_count($sCard, 'bx-base-pofile-connections-preview'));
        $this->assertStringNotContainsString('bx-conn-counter-profiles', $sCard);
    }

    public function testOwnCardOpensTheProfileAndSaysYou(): void
    {
        $this->assertGreaterThan(0, $this->_iProfileId, 'The test admin has no profile.');

        $oProfile = BxDolProfile::getInstance($this->_iProfileId);
        if(!$oProfile || $oProfile->getModule() != 'bx_persons')
            $this->markTestSkipped('The test admin is not a person.');

        $this->bxLoginAsAdmin();
        $this->viewAs($this->_iProfileId);

        $sCard = $this->card((int)$oProfile->getContentId());

        // "You" stays; no "View profile" button repeats the name's link.
        $this->assertStringContainsString('bx-base-pofile-card-view', $sCard);
        $this->assertStringNotContainsString('<u>' . _t('_sys_profile_unit_view') . '</u>', $sCard);
        $this->assertStringContainsString('bx-base-pofile-card-you', $sCard);
        $this->assertStringContainsString(_t('_sys_profile_unit_you'), $sCard);
        $this->assertStringNotContainsString('bx-menu-item-button', $sCard, 'No action on the viewer\'s own card.');
    }

    public function testGuestCardOpensTheProfile(): void
    {
        list($iOtherProfileId, $iOtherContentId) = $this->otherPerson($this->_iProfileId);
        if(!$iOtherProfileId)
            $this->markTestSkipped('The site has no other person.');

        $this->bxBecomeGuest();
        $this->viewAs(0);

        $sCard = $this->card($iOtherContentId);

        // The name and the picture open the profile: no icon-only "View profile" button repeats them.
        $this->assertStringNotContainsString('bx-base-pofile-card-view', $sCard);
        $this->assertStringContainsString('bx-base-pofile-card-title', $sCard);
        $this->assertStringNotContainsString('bx-base-pofile-card-you', $sCard);
        $this->assertStringNotContainsString('bx-menu-item-button', $sCard);
    }

    /** Contexts have the card too (GroupsCardTest, ContentCardTest). */
    public function testProfilesTurnTheCardOn(): void
    {
        $this->assertTrue($this->isCard('bx_persons'));

        if(BxDolModuleQuery::getInstance()->isEnabledByName('bx_organizations'))
            $this->assertTrue($this->isCard('bx_organizations'));
    }

    public function testStringsAndIconAreThere(): void
    {
        $this->assertNotSame('_sys_profile_unit_view', _t('_sys_profile_unit_view'));
        $this->assertNotSame('_sys_profile_unit_you', _t('_sys_profile_unit_you'));
        $this->assertSame('circle-user-round', BxDolIconset::getObjectInstance('sys_lucide')->getLucideName('user-circle'));
    }

    public function testOnlyConfirmedFriendsCanMessageFromTheCard(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        [$iRecipient, $iContent] = $this->otherPerson($this->_iProfileId);
        if(!$iRecipient)
            $this->markTestSkipped('The site has no other person.');

        $this->bxLoginAsAdmin();
        $this->viewAs($this->_iProfileId);
        $oMessenger = BxDolModule::getInstance('bx_messenger');
        $iPrevious = $oMessenger->setProfileId($this->_iProfileId);
        $sKey = 'BxTemplConnection!sys_profiles_friends';
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $oMenu = BxDolMenu::getObjectInstance(self::MENU);
        $oMenu->setContentId($iContent);
        $oMenu->setCard(true);

        try {
            // Only the direction and confirmation of the relationship are simulated.
            $bConfirmed = false;
            $oStub = $this->createStub(BxDolConnection::class);
            $oStub->method('isConnected')->willReturnCallback(function ($iFrom, $iTo, $bMutual) use (&$bConfirmed, $iRecipient) {
                return $iFrom == $this->_iProfileId && $iTo == $iRecipient && (!$bMutual || $bConfirmed);
            });
            $GLOBALS['bxDolClasses'][$sKey] = $oStub;
            $this->assertFalse($oMenu->getMenuItem('message-friend'));
            $bConfirmed = true;
            $oMenu->setContext('recom_friends');
            $this->assertFalse($oMenu->getMenuItem('message-friend'));
            $oMenu->setContext('');
            $sItem = $oMenu->getMenuItem('message-friend')['item'];
            $sUrl = BxDolPermalinks::getInstance()->permalink('page.php?i=messenger&profile_id=' . $iRecipient);
            $this->assertStringContainsString($sUrl, $sItem);
            $this->assertStringContainsString(_t('_bx_messenger_menu_new_chat_action_title'), $sItem);
            $oMenu->setCard(false);
            $this->assertFalse($oMenu->getMenuItem('message-friend'));
        }
        finally {
            $GLOBALS['bxDolClasses'][$sKey] = $oFriends;
            $oMessenger->setProfileId($iPrevious);
        }
    }

}
