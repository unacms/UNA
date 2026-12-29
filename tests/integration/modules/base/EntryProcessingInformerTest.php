<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class EntryProcessingInformerTest extends BxDolIntegrationTestCase
{
    private $module;
    private int $id = 0;
    private array $get = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->get = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_videos'))
            $this->markTestSkipped('Videos is not installed.');

        $this->bxLoginAsUser();
        $this->module = BxDolModule::getInstance('bx_videos');
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_videos_entries`
            (`author`, `added`, `changed`, `title`, `cat`, `multicat`, `text`, `duration`, `labels`, `location`, `status`)
            VALUES (:author, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'EntryProcessingInformerTest', 0, '', '', 0, '', '', 'awaiting')",
            ['author' => bx_get_logged_profile_id()]);
        $this->id = (int)$db->lastId();
    }

    protected function tearDown(): void
    {
        if ($this->id) {
            BxDolInformer::getInstance()->remove('bx-videos-processing');
            BxDolPage::deleteSeoLink('bx_videos', 'bx_videos', $this->id);
            BxDolDb::getInstance()->query("DELETE FROM `bx_videos_entries` WHERE `id` = :id", ['id' => $this->id]);
            $this->resetPage();
        }
        $_GET = $this->get;
        parent::tearDown();
    }

    private function resetPage(): void
    {
        $name = BxDolPageQuery::getPageObjectNameByURI('view-video');
        unset($GLOBALS['bxDolClasses']['BxDolPage!' . $name]);
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolTemplate::getInstance()->resetPageMeta();
    }

    private function notice(bool $api): string
    {
        $this->resetPage();
        $_GET = ['i' => 'view-video', 'id' => $this->id, 'api' => (int)$api];
        BxDolInformer::getInstance()->remove('bx-videos-processing');
        BxDolPage::getObjectInstanceByURI('view-video');
        return BxDolInformer::getInstance()->get('bx-videos-processing')['msg'];
    }

    public function testOnlyWaitingWebNoticeWatchesForChanges(): void
    {
        $this->assertStringContainsString('check_processing/' . $this->id, $this->notice(false));
        $this->assertSame(_t('_bx_videos_txt_processing_awaiting'), $this->notice(true));
        $this->assertSame(['waiting' => true], $this->module->getProcessingUpdate($this->id));

        foreach (['failed', 'active'] as $state) {
            BxDolDb::getInstance()->query("UPDATE `bx_videos_entries` SET `status` = :state WHERE `id` = :id", ['state' => $state, 'id' => $this->id]);
            $this->resetPage();
            $this->assertSame(['waiting' => false], $this->module->getProcessingUpdate($this->id));
            if ($state === 'failed')
                $this->assertSame(_t('_bx_videos_txt_processing_failed'), $this->notice(false));
        }
    }

    public function testReaderCannotProbeAnotherAuthorsConversion(): void
    {
        $this->assertSame([], $this->module->getProcessingUpdate(0));
        $this->assertSame([], $this->module->getProcessingUpdate($this->id + 1000000));
        $admin = BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id());
        BxDolDb::getInstance()->query("UPDATE `bx_videos_entries` SET `author` = :author WHERE `id` = :id", ['author' => $admin->id(), 'id' => $this->id]);
        $this->resetPage();
        $this->assertSame([], $this->module->getProcessingUpdate($this->id));
        $this->bxBecomeGuest();
        $this->assertSame([], $this->module->getProcessingUpdate($this->id));
    }
}
