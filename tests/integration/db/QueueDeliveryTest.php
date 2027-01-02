<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class QueueDeliveryTest extends BxDolIntegrationTestCase
{
    private BxDolQueueQuery $oQuery;
    private BxDolQueue $oQueue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->oQuery = new class extends BxDolQueueEmailQuery {
            public function __construct()
            {
                parent::__construct();
                $this->_sTable = 'test_queue_delivery';
                $this->query("CREATE TEMPORARY TABLE `test_queue_delivery` LIKE `sys_queue_email`");
            }
        };
        $this->oQueue = new QueueTestEmail($this->oQuery);
    }

    protected function tearDown(): void
    {
        BxDolDb::getInstance()->query("DROP TEMPORARY TABLE IF EXISTS `test_queue_delivery`");
        parent::tearDown();
    }

    private function enqueue(string $sSubject): void
    {
        $this->assertTrue($this->oQueue->add('private@example.invalid', $sSubject, 'private body', 0, [], 0, '', false, []));
    }

    public function testFailedHeadDoesNotBlockTheNextItemAndCanRecover(): void
    {
        $this->enqueue('fail');
        $this->enqueue('ok');
        $this->assertSame(0, $this->oQueue->send(1));
        $this->assertSame(1, $this->oQueue->send(1));
        $this->assertSame(0, $this->oQueue->send());
        $aRows = $this->oQuery->getItems();
        $this->assertCount(1, $aRows);
        $this->assertSame(1, (int)$aRows[0]['failures']);
        $this->oQuery->query("UPDATE `test_queue_delivery` SET `ready_at`=NOW(), `subject`='ok'");
        $this->assertSame(1, $this->oQueue->send());
        $this->assertSame([], $this->oQuery->getItems());
    }

    public function testLimitIsPerRunAndDoesNotSpendRetries(): void
    {
        $this->enqueue('ok');
        $this->enqueue('ok');
        $this->assertSame(1, $this->oQueue->send());
        $this->assertSame(0, (int)$this->oQuery->getItems()[0]['failures']);
        $this->assertSame(1, $this->oQueue->send());
    }

    public function testFinalFailureRemovesOnlyTheFailedRowAndLogsNoPayload(): void
    {
        $this->enqueue('fail');
        foreach ([1, 5, 15] as $iCount => $iDelay) {
            $this->assertSame(0, $this->oQueue->send());
            $aRow = $this->oQuery->getRow("SELECT `failures`, TIMESTAMPDIFF(SECOND, NOW(), `ready_at`) AS remaining FROM `test_queue_delivery`");
            $this->assertSame($iCount + 1, (int)$aRow['failures']);
            $this->assertEqualsWithDelta(60 * $iDelay, (int)$aRow['remaining'], 5);
            $this->oQuery->query("UPDATE `test_queue_delivery` SET `ready_at`=NOW()");
        }
        $this->enqueue('ok');
        $sLog = tempnam(sys_get_temp_dir(), 'una-queue-');
        $sPrevious = ini_set('error_log', $sLog);
        try {
            $this->assertSame(0, $this->oQueue->send(1));
            $sOutput = file_get_contents($sLog);
            $this->assertStringContainsString('removed item 1 after 4 failed attempts', $sOutput);
            $this->assertStringNotContainsString('private', $sOutput);
        } finally {
            ini_set('error_log', $sPrevious);
            unlink($sLog);
        }
        $this->assertSame(1, $this->oQueue->send());
        $this->assertSame([], $this->oQuery->getItems());
    }

    public function testProviderExceptionDoesNotLeakRecipientOrLeaveQueueLocked(): void
    {
        $this->enqueue('throw');
        $this->enqueue('ok');
        try {
            $this->oQueue->send();
            $this->fail('The cron run must report the provider error.');
        } catch (RuntimeException $oException) {
            $this->assertStringNotContainsString('private', $oException->getMessage());
        }
        $this->assertSame(0, $this->oQueue->getBusy());
        $this->assertCount(1, $this->oQuery->getItems());
        $this->assertSame(0, $this->oQueue->send());
    }

    public function testPushThrottlingIsDistinctFromDeliveryFailure(): void
    {
        $oPush = new class extends BxDolQueuePush {
            public function __construct()
            {
                $this->_aSentTo = [21 => 1];
                $this->_iLimitSendPerRecipient = 1;
            }
            public function attempt($iId)
            {
                return $this->_send($iId, serialize(false));
            }
        };
        $this->assertNull($oPush->attempt(21));
        $this->assertFalse($oPush->attempt(22));
    }
}

class QueueTestEmail extends BxDolQueueEmail
{
    public int $busy = 0;

    public function __construct($oQuery)
    {
        $this->_oQuery = $oQuery;
        $this->_iLimitSend = 10;
        $this->_iLimitSendPerRecipient = 1;
    }

    public function getBusy()
    {
        return $this->busy;
    }

    public function setBusy($iTime = 0)
    {
        $this->busy = $iTime;
    }

    protected function _send($sEmail, $sSubject, $sBody, $sParams = '')
    {
        if (isset($this->_aSentTo[$sEmail])) {
            // Test the actual recipient limit. Never call a delivery provider.
            return parent::_send($sEmail, $sSubject, $sBody, $sParams);
        }
        if ($sSubject === 'throw') {
            throw new RuntimeException($sEmail);
        }
        if ($sSubject === 'fail') {
            return false;
        }
        $this->_aSentTo[$sEmail] = 1;
        return true;
    }
}
