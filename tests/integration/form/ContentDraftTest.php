<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ContentDraftTest extends BxDolIntegrationTestCase
{
    private BxDolContentDraftQuery $oDrafts;
    private array $aScope;
    private array $aTokens = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsUser();
        $this->oDrafts = new BxDolContentDraftQuery();
        $this->aScope = [(int)bx_get_logged_profile_id(), 'test_text', 'test_add', 0];
    }

    protected function tearDown(): void
    {
        foreach ($this->aTokens as $sToken)
            BxDolDb::getInstance()->query("DELETE FROM `sys_content_drafts` WHERE `token` = ?", [$sToken]);

        parent::tearDown();
    }

    private function reserve(): array
    {
        $aDraft = $this->oDrafts->reserve(...$this->aScope);
        $this->assertIsArray($aDraft);
        $this->aTokens[] = $aDraft['token'];
        return $aDraft;
    }

    public function testOnlyOpeningProfileAndFormCanResume(): void
    {
        $this->assertFalse($this->oDrafts->reserve(0, 'test_text', 'test_add', 0));
        $aDraft = $this->reserve();
        $aOther = $this->reserve();
        $this->assertNotEquals($aDraft['id'], $aOther['id']);
        $this->assertNotSame($aDraft['token'], $aOther['token']);
        $this->assertTrue($this->oDrafts->isOpen($aDraft['id'], $this->aScope[0]));
        $this->assertFalse($this->oDrafts->isOpen($aDraft['id'], $this->aScope[0] + 1));
        $this->assertFalse($this->oDrafts->resume([], ...$this->aScope));
        foreach ([$this->aScope[0] + 1, 'other', 'different_display', 1] as $iIndex => $mixedValue) {
            $aScope = $this->aScope;
            $aScope[$iIndex] = $mixedValue;
            $this->assertEmpty($this->oDrafts->resume($aDraft['token'], ...$aScope));
        }
        $this->assertEquals($aDraft, $this->oDrafts->resume($aDraft['token'], ...$this->aScope));
    }

    public function testRetryAfterFailureButNoConcurrentOrRepeatedPublication(): void
    {
        $aDraft = $this->reserve();
        $sToken = $aDraft['token'];
        $iOwner = $this->aScope[0];
        $this->assertFalse($this->oDrafts->claim($sToken, $iOwner + 1));
        $this->assertTrue($this->oDrafts->claim($sToken, $iOwner));
        $this->assertFalse($this->oDrafts->claim($sToken, $iOwner));
        $this->assertFalse($this->oDrafts->isOpen($aDraft['id'], $iOwner));
        $this->assertEmpty($this->oDrafts->resume($sToken, ...$this->aScope));
        $this->oDrafts->finish($sToken, $iOwner, false);
        $this->assertTrue($this->oDrafts->claim($sToken, $iOwner));
        $this->oDrafts->finish($sToken, $iOwner, true);
        $this->assertFalse($this->oDrafts->claim($sToken, $iOwner));
        $this->assertEmpty($this->oDrafts->resume($sToken, ...$this->aScope));
    }

    public function testExpiredDraftCannotPublish(): void
    {
        $aDraft = $this->reserve();
        $oDb = BxDolDb::getInstance();
        $oDb->query("UPDATE `sys_content_drafts` SET `expires` = 0 WHERE `id` = ?", [$aDraft['id']]);
        $this->assertEmpty($this->oDrafts->resume($aDraft['token'], ...$this->aScope));
        $this->assertFalse($this->oDrafts->claim($aDraft['token'], $this->aScope[0]));
        $this->assertFalse($this->oDrafts->isOpen($aDraft['id'], $this->aScope[0]));
        $this->oDrafts->prune();
        $this->assertEmpty($oDb->getOne("SELECT `id` FROM `sys_content_drafts` WHERE `id` = ?", [$aDraft['id']]));
    }

    public function testConversationAutosaveRetainsItsOwnDraft(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_convos'))
            $this->markTestSkipped('Conversations are not installed.');

        $oHelper = BxDolModule::getInstance('bx_convos')->getFormsHelper();
        $oHelper->addDataForm();
        $oForm = $oHelper->getObjectFormAdd();
        $this->assertArrayHasKey('draft_id', $oForm->aInputs);
        $this->assertArrayNotHasKey('content_draft', $oForm->aInputs);
    }

    public function testUploadsBelongToTheirOwnComposer(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $oModule = BxDolModule::getInstance('bx_posts');
        $CNF = $oModule->_oConfig->CNF;
        $this->aScope[1] = $oModule->getName();
        $this->aScope[2] = $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD'];
        $iOwner = $this->aScope[0];
        $aDraft = $this->reserve();
        $aOther = $this->reserve();
        $oForm = clone $oModule->getFormsHelper()->getObjectFormAdd();
        $this->assertTrue($oForm->usesContentDraft());
        $this->assertTrue($oForm->bindContentDraft($aDraft));
        $this->assertSame(-$aDraft['id'], $oForm->aInputs[$CNF['FIELD_FILE']]['content_id']);
        $this->assertSame($aDraft['token'], $oForm->aInputs['content_draft']['value']);

        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE_FILES']);
        $sPath = BX_DIRECTORY_PATH_TMP . 'draft-' . bin2hex(random_bytes(8)) . '.txt';
        file_put_contents($sPath, 'ContentDraftTest');
        $iFile = 0;
        try {
            $iFile = (int)$oStorage->storeFileFromPath($sPath, true, $iOwner, -$aDraft['id']);
            $this->assertGreaterThan(0, $iFile);
            $this->assertContains($iFile, array_map('intval', array_column($oStorage->getGhosts($iOwner, -$aDraft['id']), 'id')));
            foreach ([false, 0, -$aOther['id']] as $mixedScope)
                $this->assertNotContains($iFile, array_map('intval', array_column($oStorage->getGhosts($iOwner, $mixedScope), 'id')));
            $this->assertEmpty($oStorage->getGhosts($iOwner + 1, -$aDraft['id']));
            $this->assertEmpty($oStorage->getGhosts($iOwner + 1, -$aDraft['id'], true, true));
            $this->assertEmpty($oStorage->getGhosts(false, -$aDraft['id']));

            $sObject = $CNF['OBJECT_STORAGE_FILES'];
            BxDolDb::getInstance()->query("UPDATE `sys_storage_ghosts` SET `created` = 1 WHERE `id` = ? AND `object` = ?", [$iFile, $sObject]);
            $bPrunable = static function () use ($iFile, $sObject) {
                foreach (BxDolStorageQuery::getOutdatedUnusedGhosts(60) as $aGhost)
                    if ((int)$aGhost['id'] === $iFile && $aGhost['object'] === $sObject)
                        return true;
                return false;
            };
            $this->assertFalse($bPrunable());
            $this->assertTrue($this->oDrafts->claim($aDraft['token'], $iOwner));
            $this->oDrafts->finish($aDraft['token'], $iOwner, true);
            $this->assertTrue($bPrunable());
        } finally {
            if ($iFile)
                $oStorage->deleteFile($iFile);
            if (file_exists($sPath))
                unlink($sPath);
        }
    }
}
