<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Who may edit a task attaches files right on its view page in the app: the file is uploaded as a
 * ghost of the viewer, then add_attachment ties it to the task, as the edit form does on save.
 * Only the viewer's own ghost that belongs to no content yet, only for a field of the edit form,
 * only for who may edit the task.
 *
 * The test signs in as the test member, makes its own tasks and files and removes them.
 */
#[Group('integration')]
class TaskAttachmentsTest extends BxDolIntegrationTestCase
{
    /** @var BxTasksModule */
    protected $_oModule;
    /** @var BxDolStorage */
    protected $_oStorage;
    protected $_aTaskIds = [];
    protected $_aFileIds = [];
    protected $_aTmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_tasks'))
            $this->markTestSkipped('Tasks is not installed.');

        $this->bxLoginAsUser();

        $this->_oModule = BxDolModule::getInstance('bx_tasks');
        $this->_oStorage = BxDolStorage::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_STORAGE_FILES']);
        if (!$this->_oStorage)
            $this->markTestSkipped('The tasks files storage is missing.');
    }

    protected function tearDown(): void
    {
        foreach ($this->_aFileIds as $iFileId)
            $this->_oStorage->deleteFile($iFileId);

        if ($this->_aTaskIds)
            BxDolDb::getInstance()->query("DELETE FROM `bx_tasks_tasks` WHERE `id` IN (" . $this->bxIdList($this->_aTaskIds) . ")");

        foreach ($this->_aTmpFiles as $sPath)
            @unlink($sPath);

        parent::tearDown();
    }

    public function testAttachesTheViewersUpload()
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        $iTask = $this->bxTask($iProfileId);
        $iFile = $this->bxGhost($iProfileId);

        $aResult = $this->_oModule->serviceAddAttachment($iTask, 'files', $iFile);

        $this->assertArrayNotHasKey('code', $aResult, 'The author may attach a file of theirs.');
        $this->assertSame($iTask, $this->bxGhostContent($iFile), 'The file belongs to the task now.');
        $this->assertContains($iFile, $this->bxAttachedFileIds($iTask, $iProfileId));
    }

    public function testRefusesAnotherProfilesFile()
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        $iTask = $this->bxTask($iProfileId);
        $iOther = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iFile = $this->bxGhost($iOther);

        $this->assertSame(1, $this->_oModule->serviceAddAttachment($iTask, 'files', $iFile)['code'] ?? 0);
        $this->assertSame(0, $this->bxGhostContent($iFile), 'Another profile\'s upload stays where it is.');
    }

    public function testRefusesAFileOfAnotherTask()
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        $iTask = $this->bxTask($iProfileId);
        $iOtherTask = $this->bxTask($iProfileId);
        $iFile = $this->bxGhost($iProfileId, $iOtherTask);

        $this->assertSame(1, $this->_oModule->serviceAddAttachment($iTask, 'files', $iFile)['code'] ?? 0);
        $this->assertSame($iOtherTask, $this->bxGhostContent($iFile), 'An attached file is not moved to another task.');
    }

    public function testRefusesAFieldTheEditFormHasNot()
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        $iTask = $this->bxTask($iProfileId);
        $iFile = $this->bxGhost($iProfileId);

        $this->assertSame(1, $this->_oModule->serviceAddAttachment($iTask, 'covers', $iFile)['code'] ?? 0);
        $this->assertSame(0, $this->bxGhostContent($iFile));
    }

    public function testRefusesWhoMayNotEditTheTask()
    {
        $iProfileId = (int)bx_get_logged_profile_id();
        $iOther = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iTask = $this->bxTask($iOther);
        $iFile = $this->bxGhost($iProfileId);

        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->_oModule->checkAllowedEdit($this->_oModule->_oDb->getContentInfoById($iTask)), 'The test member may not edit the admin\'s task.');
        $this->assertSame(1, $this->_oModule->serviceAddAttachment($iTask, 'files', $iFile)['code'] ?? 0);
        $this->assertSame(0, $this->bxGhostContent($iFile));
    }

    protected function bxIdList(array $aIds): string
    {
        return implode(',', array_map('intval', $aIds));
    }

    protected function bxTask(int $iAuthor): int
    {
        $oDb = BxDolDb::getInstance();
        $iNow = time();
        $oDb->query("INSERT INTO `bx_tasks_tasks` SET `author` = :author, `added` = :now, `changed` = :now, `published` = :now, `thumb` = 0, `title` = 'TaskAttachmentsTest', `cat` = 0, `multicat` = '', `text` = '', `labels` = '', `due_date` = 0, `tasks_list` = 0, `allow_view_to` = 3", [
            'author' => $iAuthor,
            'now' => $iNow,
        ]);
        $iId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iId);
        $this->_aTaskIds[] = $iId;

        return $iId;
    }

    /** A file in the tasks files storage, as an upload of the profile leaves it (a ghost). */
    protected function bxGhost(int $iProfileId, int $iContentId = 0): int
    {
        // tempnam makes the file it names: remove it too, the storage wants the .txt one.
        $sBase = tempnam(BX_DIRECTORY_PATH_TMP, 'tat');
        $sPath = $sBase . '.txt';
        $this->_aTmpFiles[] = $sBase;
        $this->_aTmpFiles[] = $sPath;
        file_put_contents($sPath, 'TaskAttachmentsTest');

        $iFileId = (int)$this->_oStorage->storeFileFromPath($sPath, false, $iProfileId, $iContentId);
        if (!$iFileId)
            $this->fail('The storage should take the file: ' . $this->_oStorage->getErrorString());
        $this->_aFileIds[] = $iFileId;

        return $iFileId;
    }

    protected function bxGhostContent(int $iFileId): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT `content_id` FROM `sys_storage_ghosts` WHERE `object` = :object AND `id` = :id", [
            'object' => $this->_oStorage->getObject(),
            'id' => $iFileId,
        ]);
    }

    protected function bxAttachedFileIds(int $iTask, int $iAuthor): array
    {
        $aGhosts = $this->_oStorage->getGhosts($iAuthor, $iTask);
        return array_map('intval', array_column(is_array($aGhosts) ? $aGhosts : [], 'id'));
    }
}
