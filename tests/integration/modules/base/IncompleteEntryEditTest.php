<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class IncompleteEntryEditTest extends BxDolIntegrationTestCase
{
    private int $iPost = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Posts is not installed.');
        }
    }

    protected function tearDown(): void
    {
        if ($this->iPost) {
            BxDolDb::getInstance()->query("DELETE FROM `bx_posts_posts` WHERE `id`=:id", ['id' => $this->iPost]);
        }
        foreach (['bx_posts_entry_add', 'bx_posts_entry_edit'] as $sDisplay) {
            BxDolForm::unSetObjectInstance('bx_posts', $sDisplay);
        }
        parent::tearDown();
    }

    private function createEntry(): array
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL([
            'author' => bx_get_logged_profile_id(), 'added' => time(), 'changed' => time(), 'published' => time(),
            'title' => '', 'text' => 'Original body', 'cat' => 0, 'multicat' => '', 'abstract' => '',
            'thumb' => 0, 'thumb_data' => '', 'labels' => '', 'location' => '', 'allow_view_to' => BX_DOL_PG_ALL,
        ]));
        $this->iPost = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iPost);
        return $this->readEntry();
    }

    private function readEntry(): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `bx_posts_posts` WHERE `id`=:id", ['id' => $this->iPost]);
    }

    private function edit(array $aEntry, string $sTitle, string $sText = 'Updated body', bool $bToken = true)
    {
        $_POST = ['title' => $sTitle, 'text' => $sText, 'do_submit' => 1];
        if ($bToken) {
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
        }

        $oHelper = BxDolModule::getInstance('bx_posts')->getFormsHelper();
        $oForm = clone $oHelper->getObjectFormEdit();
        $oForm->aInputs = array_intersect_key($oForm->aInputs, array_flip(['title', 'text', 'do_submit']));
        $oForm = (new ReflectionMethod($oHelper, 'formForExistingEntry'))->invoke($oHelper, $oForm, $aEntry);
        $oForm->initChecker($aEntry);
        return $oForm;
    }

    public function testModeratorCanLeaveAnExistingBlankWithoutWritingIt(): void
    {
        $this->bxLoginAsAdmin();
        $aEntry = $this->createEntry();
        $oForm = $this->edit($aEntry, '');
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->assertEmpty($oForm->aInputs['title']['required']);
        $this->assertArrayNotHasKey('db', $oForm->aInputs['title']);

        // Another editor fills in the missing title before this form is saved.
        BxDolDb::getInstance()->query("UPDATE `bx_posts_posts` SET `title`='Completed' WHERE `id`=:id", ['id' => $this->iPost]);
        $this->assertTrue((bool)$oForm->update($this->iPost));
        $aSaved = $this->readEntry();
        $this->assertSame('Completed', $aSaved['title']);
        $this->assertSame('Updated body', $aSaved['text']);
        $this->assertFalse($this->edit($aSaved, '')->isSubmittedAndValid());
    }

    public function testNewValuesStillPassTheOriginalChecks(): void
    {
        $this->bxLoginAsAdmin();
        $aEntry = $this->createEntry();
        $this->assertFalse($this->edit($aEntry, 'x')->isSubmittedAndValid());
        $this->assertTrue($this->edit($aEntry, 'Valid title')->isSubmittedAndValid());
        $this->assertFalse($this->edit($aEntry, '', '')->isSubmittedAndValid());
        if (getParam('sys_security_form_token_enable') === 'on') {
            $this->assertFalse($this->edit($aEntry, '', 'Updated body', false)->isSubmittedAndValid());
        }
    }

    public function testTheCachedFormCreationAndProtectedFieldsStayRequired(): void
    {
        $this->bxLoginAsAdmin();
        $aEntry = $this->createEntry();
        $oHelper = BxDolModule::getInstance('bx_posts')->getFormsHelper();
        $oForm = $oHelper->getObjectFormEdit();
        $oMethod = new ReflectionMethod($oHelper, 'formForExistingEntry');
        $_POST = [];
        $oEdit = $oMethod->invoke($oHelper, $oForm, $aEntry);
        $this->assertNotSame($oForm, $oEdit);
        $this->assertEmpty($oEdit->aInputs['title']['required']);
        $this->assertSame($oForm->aInputs['title']['checker'], $oEdit->aInputs['title']['checker']);
        $this->assertSame($oForm->aInputs['title']['db'], $oEdit->aInputs['title']['db']);
        $this->assertNotEmpty($oForm->aInputs['title']['required']);
        $this->assertNotEmpty($oForm->aInputs['title']['checker']);
        $this->assertNotEmpty($oForm->aInputs['title']['db']);

        $oAdd = $oHelper->getObjectFormAdd();
        $this->assertSame($oAdd, $oMethod->invoke($oHelper, $oAdd, $aEntry));
        $this->assertNotEmpty($oAdd->aInputs['title']['required']);

        $oField = new ReflectionMethod($oHelper, 'isEmptyRequiredField');
        $aInput = $oForm->aInputs['title'];
        foreach ([
            ['type' => 'hidden'], ['type' => 'custom'], ['type' => 'checkbox'],
            ['secret' => true], ['unique' => true], ['checker' => ['func' => 'Email']],
            ['db' => ['pass' => 'Password']], ['name' => 'another'],
        ] as $aOverride) {
            $this->assertFalse($oField->invoke($oHelper, 'title', $aOverride + $aInput, $aEntry));
        }
        $this->assertFalse($oField->invoke($oHelper, 'title', $aInput, []));
        $this->assertFalse($oField->invoke($oHelper, 'title', $aInput, ['title' => '0']));
        $this->assertTrue($oField->invoke($oHelper, 'title', $aInput, ['title' => null]));
    }

    public function testOrdinaryAuthorCannotBypassRequiredFields(): void
    {
        $this->bxLoginAsUser();
        $this->assertFalse($this->edit($this->createEntry(), '')->isSubmittedAndValid());
    }
}
