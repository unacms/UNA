<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TranscoderConcurrencyTest extends BxDolIntegrationTestCase
{
    private const OPTION = 'sys_transcoder_concurrency';

    private string $sOriginal;
    private string $sObject;
    private string $sServer;
    private BxDolTranscoderQuery $oQueue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sOriginal = (string)getParam(self::OPTION);
        $this->sObject = 'test_queue_' . genRndPwd(12, false);
        $this->sServer = 'server_' . genRndPwd(12, false);
        // An unregistered object is invisible to an actual queue worker.
        $this->oQueue = new BxDolTranscoderQuery(['object' => $this->sObject], true);
        foreach (['first', 'second', 'third'] as $sFile) {
            $this->oQueue->query("INSERT INTO `sys_transcoder_queue`
                (`transcoder_object`, `file_id_source`, `profile_id`, `file_url_source`, `file_url_result`, `file_ext_result`,
                 `file_id_result`, `server`, `status`, `added`, `changed`, `log`)
                VALUES (:object, :file, 0, '', '', '', 0, '', 'pending', 1, 1, '')",
                ['object' => $this->sObject, 'file' => $sFile]);
        }
    }

    protected function tearDown(): void
    {
        $this->oQueue->query("DELETE FROM `sys_transcoder_queue` WHERE `transcoder_object`=:object", ['object' => $this->sObject]);
        setParam(self::OPTION, $this->sOriginal);
        parent::tearDown();
    }

    public function testTwoWorkersAndAStaleBatch(): void
    {
        setParam(self::OPTION, '2');
        $this->assertTrue($this->oQueue->claimPendingFile('first', $this->sServer, 10));
        $this->assertFalse($this->oQueue->claimPendingFile('first', $this->sServer, 11));
        $this->assertFalse($this->oQueue->claimPendingFile('first', 'other-' . $this->sServer, 12));
        $this->assertTrue($this->oQueue->claimPendingFile('second', $this->sServer, 11));
        $this->assertFalse($this->oQueue->claimPendingFile('third', $this->sServer, 12));
        $this->assertSame([], BxDolTranscoderQuery::getNextInQueue($this->sServer));
        $aFile = $this->oQueue->getFromQueue('first');
        $this->assertSame(10, (int)$aFile['pid']);
        $this->assertSame($this->sServer, $aFile['server']);
        $this->assertSame('pending', $this->oQueue->getFromQueue('third')['status']);
        $this->oQueue->updateQueueStatus('first', 'complete');
        $this->assertTrue($this->oQueue->claimPendingFile('third', $this->sServer, 12));
        $this->assertSame('complete', $this->oQueue->getFromQueue('first')['status']);
    }

    public function testEachServerHasItsOwnLimitAndZeroDoesNotStopTheQueue(): void
    {
        setParam(self::OPTION, '0');
        $this->assertTrue($this->oQueue->claimPendingFile('first', $this->sServer, 10));
        $this->assertFalse($this->oQueue->claimPendingFile('second', $this->sServer, 11));
        setParam(self::OPTION, '1');
        $this->assertFalse($this->oQueue->claimPendingFile('second', $this->sServer, 11));
        $this->assertTrue($this->oQueue->claimPendingFile('second', 'other-' . $this->sServer, 12));
    }
}
