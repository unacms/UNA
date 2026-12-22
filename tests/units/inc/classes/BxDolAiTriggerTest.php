<?php

/**
 * Operators see the provider's own error. The log keeps the full HTTP text.
 */
class BxDolAiTriggerTest extends \PHPUnit\Framework\TestCase
{
    public function testAuthenticationErrorIsTheProviderMessage()
    {
        $o = new Exception('HTTP 401 error during POST chat/completions: {"error":{"message":"Unauthorized","type":"authentication_error"}}');

        $this->assertSame('Unauthorized', BxDolAiTrigger::visibleError($o));
    }

    public function testHumanSourceStillGetsAReplyAfterAnotherAgentResponds(): void
    {
        $oTrigger = new class extends BxDolAiTriggerMessage {
            public function __construct() {}
            protected function getAi()
            {
                return new class {
                    public function isAgentProfile($iId) { return $iId === 9; }
                };
            }
            public function blocked($oModule, $iSource)
            {
                return $this->isAgentFlood($oModule, 7, $iSource);
            }
        };
        $oDb = new class {
            public function getJotById($iId)
            {
                return match ($iId) {
                    1 => ['lot_id' => 7, 'user_id' => 2],
                    2 => ['lot_id' => 7, 'user_id' => 9],
                    3 => ['lot_id' => 8, 'user_id' => 2],
                    4 => ['lot_id' => 7, 'user_id' => 2, 'trash' => 1],
                    default => [],
                };
            }
            public function getLatestJot($iLot) { return $this->getJotById(2); }
        };
        $oModule = (object)['_oDb' => $oDb];
        $this->assertFalse($oTrigger->blocked($oModule, 1));
        foreach ([0, 2, 3, 4, 5] as $iId)
            $this->assertTrue($oTrigger->blocked($oModule, $iId));
    }

    public function testPlainExceptionStaysIntact()
    {
        $o = new Exception('Vector store 9 has no embedding model');

        $this->assertSame('Vector store 9 has no embedding model', BxDolAiTrigger::visibleError($o));
    }
}
