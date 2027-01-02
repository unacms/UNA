<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ContentTranslationTest extends BxDolIntegrationTestCase
{
    private $oModule;
    private $iId;
    private $sLanguage;
    private $sPrefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sLanguage = bx_lang_name();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts') || count(BxDolContentTranslation::languages()) < 2)
            $this->markTestSkipped('Requires Posts and a second language module.');

        $this->bxLoginAsAdmin();
        $this->oModule = BxDolModule::getInstance('bx_posts');
        $this->sPrefix = 'content_translation_' . BxDolContentTranslation::languages()[$this->sLanguage]['id'] . '_';
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET `author` = :author, `added` = :now, `changed` = :now,
            `published` = :now, `cat` = 1, `title` = 'Mobile phone', `text` = 'Original #phone', `allow_view_to` = 3,
            `status` = 'active', `status_admin` = 'active'", ['author' => bx_get_logged_profile_id(), 'now' => time()]);
        $this->iId = (int)$oDb->lastId();
        $oDb->query("INSERT INTO `bx_posts_meta_keywords` SET `object_id` = :id, `keyword` = 'phone'", ['id' => $this->iId]);
        $oDb->cleanMemoryAll();
    }

    protected function tearDown(): void
    {
        if ($this->iId) {
            $GLOBALS['sCurrentLanguage'] = $this->sLanguage;
            BxDolContentTranslation::remove($this->oModule, $this->iId);
            $oDb = BxDolDb::getInstance();
            $oDb->query("DELETE FROM `bx_posts_meta_keywords` WHERE `object_id` = :id", ['id' => $this->iId]);
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $this->iId]);
            $oDb->cleanMemoryAll();
            $this->resetForm();
        }
        parent::tearDown();
    }

    private function resetForm(): void
    {
        $CNF = $this->oModule->_oConfig->CNF;
        BxDolForm::unSetObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
    }

    private function row(): array
    {
        return $this->oModule->_oDb->getContentInfoById($this->iId, true);
    }

    private function form(array $aValues = [])
    {
        $this->resetForm();
        $CNF = $this->oModule->_oConfig->CNF;
        $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
        $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
        $oForm->aParams['csrf']['disable'] = true;
        $aRow = $this->row();
        if ($aValues) {
            $aValues += $aRow;
            $aSubmit = (array)$oForm->aParams['db']['submit_name'];
            $aValues[reset($aSubmit)] = '1';
        }
        $oForm->initChecker($aRow, $aValues);
        return $oForm;
    }

    private function edit(array $aValues): void
    {
        $oForm = $this->form($aValues);
        $this->assertTrue($oForm->isSubmittedAndValid(), json_encode(array_filter(array_column($oForm->aInputs, 'error'))));
        $this->assertNotFalse($oForm->update($this->iId));
    }

    public function testEditLocalizesTheDisplayCopyAndPreservesTheOriginal(): void
    {
        $sTitle = $this->sPrefix . 'title';
        $sTag = $this->sPrefix . BxDolContentTranslation::tagField('phone');
        $oForm = $this->form();
        $this->assertArrayHasKey($sTitle, $oForm->aInputs);
        $this->assertArrayHasKey($sTag, $oForm->aInputs);
        $oTags = BxDolMetatags::getObjectInstance($this->oModule->_oConfig->CNF['OBJECT_METATAGS']);
        $aOriginal = $oTags->getKeywordsList($this->iId, 0, true);
        $this->edit([$sTitle => 'Teléfono móvil', $this->sPrefix . 'abstract' => '0', $sTag => 'teléfono']);
        $aRow = $this->row();
        $this->assertSame('Mobile phone', $aRow['title']);
        $this->assertSame('Teléfono móvil', $this->oModule->_oTemplate->getTitle($aRow, false));
        $this->assertSame('0', $this->oModule->_oTemplate->getAbstract($aRow, false));
        $this->assertSame('Teléfono móvil', $this->oModule->decodeDataAPI($aRow)['title']);
        $this->assertStringContainsString('Teléfono móvil', $this->oModule->_oTemplate->entryBreadcrumb($aRow));
        $aTranslated = $oTags->getKeywordsList($this->iId, 0, true);
        $this->assertSame('teléfono', $aTranslated['bx_repeat:units'][0]['keyword']);
        $this->assertSame($aOriginal['bx_repeat:units'][0]['href'], $aTranslated['bx_repeat:units'][0]['href']);
        $sInline = $oTags->keywordsParse($this->iId, 'See #phone');
        $this->assertStringContainsString('teléfono', $sInline);
        $this->assertStringContainsString($aOriginal['bx_repeat:units'][0]['href'], $sInline);
        $GLOBALS['sCurrentLanguage'] = current(array_diff(array_keys(BxDolContentTranslation::languages()), [$this->sLanguage]));
        $this->assertSame($aRow, BxDolContentTranslation::display($this->oModule, $aRow));
        $GLOBALS['sCurrentLanguage'] = $this->sLanguage;
        $this->assertSame('Teléfono móvil', $this->form()->aInputs[$sTitle]['value']);
    }

    public function testStaleFieldsFallBackUntilRevisedAndBlanksRemoveOnlyThatField(): void
    {
        $sTitle = $this->sPrefix . 'title';
        $sText = $this->sPrefix . 'text';
        $this->edit([$sTitle => 'Teléfono móvil', $sText => 'Descripción']);
        $this->edit(['title' => 'Second model', $sTitle => 'Teléfono móvil']);
        $aRow = $this->row();
        $this->assertSame('Second model', $this->oModule->_oTemplate->getTitle($aRow, false));
        $this->assertSame('Descripción', $this->oModule->_oTemplate->getText($aRow, false));
        $aInput = $this->form()->aInputs[$sTitle];
        $this->assertSame('Teléfono móvil', $aInput['value']);
        $this->assertSame(_t('_sys_content_translation_outdated'), $aInput['info']);
        $this->edit([$sTitle => 'Segundo modelo', $sText => '']);
        $aRow = $this->row();
        $this->assertSame('Segundo modelo', $this->oModule->_oTemplate->getTitle($aRow, false));
        $this->assertSame($aRow['text'], $this->oModule->_oTemplate->getText($aRow, false));
        $this->assertArrayNotHasKey('title', BxDolContentTranslation::display($this->oModule, ['id' => $this->iId]));
    }

    public function testEditOnlyAcceptsEnabledLanguagesAndVisibleSourceFields(): void
    {
        $sText = $this->sPrefix . 'text';
        $sSource = 'Descripción';
        $this->edit([
            $this->sPrefix . 'author' => '999',
            'content_translation_0_title' => 'Ignored',
            $this->sPrefix . 'tag_unknown' => 'Ignored',
            $sText => $sSource
        ]);
        $aRows = (new BxDolContentTranslationQuery())->getTranslations($this->oModule->_aModule['id'], [$this->iId]);
        $this->assertSame(['text'], array_column($aRows, 'field'));
        $this->assertSame(bx_process_input($sSource, BX_DATA_HTML), $aRows[0]['translation']);
        $this->assertSame((int)bx_get_logged_profile_id(), (int)$this->row()['author']);
        $oInvalid = $this->form([$this->sPrefix . 'title' => str_repeat('é', 161)]);
        $this->assertFalse($oInvalid->isValid());
        $this->assertNotEmpty($oInvalid->aInputs[$this->sPrefix . 'title']['error']);
        $this->assertFalse($oInvalid->aInputs[$this->sPrefix . 'begin']['collapsed']);
        $oForm = $this->form();
        unset($oForm->aInputs['text']);
        $oForm->initChecker($this->row());
        $this->assertArrayNotHasKey($sText, $oForm->aInputs);
        $this->assertArrayHasKey($this->sPrefix . 'title', $oForm->aInputs);
        $this->bxBecomeGuest();
        $oForm->initChecker($this->row());
        $this->assertArrayNotHasKey($this->sPrefix . 'title', $oForm->aInputs);
        $this->assertArrayNotHasKey($sText, $this->form()->aInputs);
    }

    public function testGuestPrivatePlaceholderDoesNotContainTranslation(): void
    {
        $this->edit([$this->sPrefix . 'title' => 'Private translation']);
        BxDolDb::getInstance()->query("UPDATE `bx_posts_posts` SET `allow_view_to` = 4 WHERE `id` = :id", ['id' => $this->iId]);
        $this->bxBecomeGuest();
        $aResult = $this->oModule->decodeDataAPI($this->row());
        $this->assertSame('sys_private', $aResult['module']);
        $this->assertStringNotContainsString('Private translation', json_encode($aResult));
    }

    public function testDeleteRemovesAllTranslations(): void
    {
        $this->edit([$this->sPrefix . 'title' => 'Teléfono móvil']);
        $this->assertNotFalse($this->form()->delete($this->iId, $this->row()));
        $this->assertSame([], (new BxDolContentTranslationQuery())->getTranslations($this->oModule->_aModule['id'], [$this->iId]));
    }

    public function testBatchLookupCachesMissingTranslationsAndKeepsModulesSeparate(): void
    {
        $this->edit([$this->sPrefix . 'title' => 'Teléfono móvil']);
        $aRow = $this->row();
        BxDolContentTranslation::forget($this->oModule->_aModule['id'], $this->iId);
        $aMissing = ['id' => $this->iId + 1000000, 'title' => 'Source'];
        $iBefore = BxDolDb::getQueriesCounter();
        BxDolContentTranslation::primeRows($this->oModule, [$aRow, $aMissing, $aRow]);
        $this->assertSame('Teléfono móvil', BxDolContentTranslation::display($this->oModule, $aRow)['title']);
        $this->assertSame($aMissing, BxDolContentTranslation::display($this->oModule, $aMissing));
        $this->assertSame(1, BxDolDb::getQueriesCounter() - $iBefore);
        $this->assertSame([], BxDolContentTranslation::tagLabels($this->oModule->getName(), 'unrelated', $this->iId, ['phone']));
    }

    public function testTimelineCacheKeysAreSeparateAndInvalidatedTogether(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Requires Timeline.');

        $oConfig = BxDolModule::getInstance('bx_timeline')->_oConfig;
        $aKeys = [];
        foreach (array_keys(BxDolContentTranslation::languages()) as $sLanguage) {
            $GLOBALS['sCurrentLanguage'] = $sLanguage;
            $sKey = $oConfig->getCacheItemKey($this->iId, 'post');
            $this->assertNotContains($sKey, $aKeys);
            $this->assertContains($sKey, $oConfig->getCacheItemKeys($this->iId, 'post'));
            $aKeys[] = $sKey;
        }
    }

    public function testEditMarkupAndApiHaveSeparateTranslationInputs(): void
    {
        $oForm = $this->form();
        $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_POST;
        $sHtml = $oForm->getCode();
        foreach (BxDolContentTranslation::languages() as $aLanguage) {
            $sPrefix = 'content_translation_' . $aLanguage['id'] . '_';
            $this->assertStringContainsString('name="' . $sPrefix . 'title"', $sHtml);
            $this->assertStringContainsString('name="' . $sPrefix . 'text"', $sHtml);
        }
        $oForm->aInputs['title']['checker']['func'] = 'length';
        $oForm->initChecker($this->row());
        $sName = $this->sPrefix . 'title';
        $this->assertSame(0, $oForm->aInputs[$sName]['checker']['params']['min']);
        $aApi = $oForm->getCodeAPI()['inputs'];
        $this->assertArrayHasKey($sName, $aApi);
        $this->assertArrayNotHasKey('checker', $aApi[$sName]);
        $this->assertNotEmpty($oForm->aInputs[$sName]['checker']);
        $this->assertNotEmpty($aApi['title']['checker']);
    }

    public function testApiTagCaptionUsesPlainTextAndHtmlRemainsEscaped(): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `bx_posts_meta_keywords` SET `object_id` = :id, `keyword` = 'r&d'", ['id' => $this->iId]);
        $sName = $this->sPrefix . BxDolContentTranslation::tagField('r&d');
        $oForm = $this->form();
        $this->assertStringContainsString('r&amp;d', $oForm->aInputs[$sName]['caption']);
        $this->assertStringContainsString('r&d', $oForm->getCodeAPI()['inputs'][$sName]['caption']);
        $this->assertStringContainsString('r&amp;d', $oForm->aInputs[$sName]['caption']);
    }

    public static function otherModules(): array
    {
        return [
            'Albums' => ['bx_albums', ['thumb' => 0, 'labels' => '', 'location' => '']],
            'Discussions' => ['bx_forum', ['thumb' => 0, 'thumb_data' => '', 'cat' => 1, 'multicat' => '', 'text_comments' => '',
                'lr_timestamp' => 0, 'lr_profile_id' => 0, 'lr_comment_id' => 0, 'labels' => '']],
            'Groups' => ['bx_groups', ['picture' => 0, 'cover' => 0, 'cover_data' => '', 'group_cat' => 1,
                'labels' => '', 'location' => '', 'stg_tabs' => '']]
        ];
    }

    #[DataProvider('otherModules')]
    public function testConfiguredTitleAndBodyOnTheModuleEditDisplay(string $sModule, array $aExtra): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped('Requires ' . $sModule);

        $oModule = BxDolModule::getInstance($sModule);
        $CNF = $oModule->_oConfig->CNF;
        $sTitle = $CNF['FIELD_TITLE'];
        $sBody = $CNF['FIELD_TEXT'];
        if ($sModule === 'bx_groups') {
            // Data providers run before the privacy class defines its group constants.
            $this->assertNotFalse(BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']));
            $aExtra['allow_view_to'] = BX_DOL_PG_MEMBERS;
        }

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `" . $CNF['TABLE_ENTRIES'] . "` SET " . $oDb->arrayToSQL($aExtra + [
            'author' => bx_get_logged_profile_id(), 'added' => time(), 'changed' => time(),
            'allow_view_to' => 3, 'status' => 'active', 'status_admin' => 'active',
            $sTitle => 'Fixture title', $sBody => 'Fixture body'
        ]));
        $iId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iId);
        $iProfile = 0;
        try {
            if ($sModule === 'bx_groups') {
                $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = :module, `content_id` = :id, `status` = 'active'",
                    ['account' => $this->bxAccount('admin')->id(), 'module' => $sModule, 'id' => $iId]);
                $iProfile = (int)$oDb->lastId();
            }
            $aRow = $oModule->_oDb->getContentInfoById($iId, true);
            BxDolForm::unSetObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
            $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
            $oForm->initChecker($aRow);
            $this->assertArrayHasKey($this->sPrefix . $sTitle, $oForm->aInputs);
            $this->assertArrayHasKey($this->sPrefix . $sBody, $oForm->aInputs);
            $oQuery = new BxDolContentTranslationQuery();
            foreach ([$sTitle => 'Nuevo título', $sBody => 'Descripción'] as $sField => $sValue)
                $this->assertNotFalse($oQuery->saveTranslation($oModule->_aModule['id'], $iId,
                    BxDolContentTranslation::languages()[$this->sLanguage]['id'], $sField, hash('sha256', $aRow[$sField]), $sValue));

            BxDolContentTranslation::forget($oModule->_aModule['id'], $iId);
            $this->assertSame('Nuevo título', $oModule->_oTemplate->getTitle($aRow, false));
            $this->assertSame('Descripción', $oModule->_oTemplate->getText($aRow, false));
            $this->assertSame('Nuevo título', $oModule->decodeDataAPI($aRow, ['extended' => true])['title']);
            if ($sModule === 'bx_groups') {
                $this->assertSame('Nuevo título', BxDolProfile::getInstance($iProfile)->getDisplayName());
                $aPost = $oModule->serviceGetTimelinePost(['object_id' => $iId, 'owner_id' => bx_get_logged_profile_id()]);
                $this->assertSame('Nuevo título', $aPost['content']['title']);
                $this->bxBecomeGuest();
                $aPrivate = $oModule->_oDb->getContentInfoById($iId, true);
                $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oModule->checkAllowedView($aPrivate));
                $this->assertSame('Fixture title', $oModule->getProfileName($aPrivate));
            }
            $this->assertSame('Fixture title', $oModule->_oDb->getContentInfoById($iId, true)[$sTitle]);
        } finally {
            BxDolForm::unSetObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
            BxDolContentTranslation::remove($oModule, $iId);
            if ($iProfile)
                $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :id", ['id' => $iProfile]);
            $oDb->query("DELETE FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `id` = :id", ['id' => $iId]);
            $oDb->cleanMemoryAll();
        }
    }
}
