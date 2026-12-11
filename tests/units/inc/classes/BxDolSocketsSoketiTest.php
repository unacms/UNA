<?php

/**
 * Socket events of one request share one client, which waits BX_DOL_SOCKETS_TIMEOUT at most
 * for the sockets server instead of the library's 30 s. No event is sent here. Without a
 * sockets server pages get no client script.
 */
class BxDolSocketsSoketiTest extends BxDolTestCase
{
    private function sockets(): BxDolSocketsSoketi
    {
        $o = (new ReflectionClass(BxDolSocketsSoketi::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($o, '_sKey', 'key', BxDolSocketsSoketi::class);
        $this->bxSetProtected($o, '_sHost', 'sockets.example.com', BxDolSockets::class);
        $this->bxSetProtected($o, '_sPort', '443', BxDolSockets::class);
        $this->bxSetProtected($o, '_sScheme', 'https', BxDolSockets::class);

        return $o;
    }

    public function testOneClientWithAShortTimeout(): void
    {
        $o = $this->sockets();

        $oPusher = $this->bxCallProtected($o, 'getPusher');
        $this->assertSame($oPusher, $this->bxCallProtected($o, 'getPusher'), 'The client is made once.');

        $aSettings = $oPusher->getSettings();
        $this->assertSame(BX_DOL_SOCKETS_TIMEOUT, $aSettings['timeout']);
        $this->assertLessThan(30, $aSettings['timeout']);
        $this->assertSame('sockets.example.com', $aSettings['host']);
    }

    public function testNoClientScriptWithoutASocketsServer(): void
    {
        $o = $this->sockets();

        $this->bxSetProtected($o, '_sIsEnabled', false, BxDolSockets::class);
        $this->assertSame('', $o->getJsCode(), 'A fresh install (no sockets URL) would connect to Pusher\'s own hosts on every page.');

        $this->bxSetProtected($o, '_sIsEnabled', true, BxDolSockets::class);
        $this->bxSetProtected($o, '_sJsClass', 'BxDolSockets', BxDolSocketsSoketi::class);
        $this->bxSetProtected($o, '_sJsObject', 'oBxDolSockets', BxDolSocketsSoketi::class);
        $this->assertStringContainsString('var oBxDolSockets = new BxDolSockets(', $o->getJsCode());
    }

    public function testEventsGoTenARequest(): void
    {
        $o = $this->sockets();
        $oPusher = new class {
            public array $aBatches = [];
            public function triggerBatchAsync(array $aBatch): \GuzzleHttp\Promise\PromiseInterface
            {
                $this->aBatches[] = $aBatch;
                return \GuzzleHttp\Promise\Create::promiseFor((object) []);
            }
        };
        $this->bxSetProtected($o, '_oPusher', $oPusher, BxDolSocketsSoketi::class);

        $aEvents = [];
        for ($i = 1; $i <= 23; $i++) {
            $aEvents['call_' . $i] = ['convo' => 7, 'call' => 'start'];
        }
        $o->sendEvents('bx', 'messenger', $aEvents);

        $this->assertSame([10, 10, 3], array_map('count', $oPusher->aBatches), 'One request for each ten events.');
        $this->assertSame(['channel' => 'bx_messenger', 'name' => 'call_1', 'data' => ['convo' => 7, 'call' => 'start']], $oPusher->aBatches[0][0]);
        $this->assertSame('call_23', $oPusher->aBatches[2][2]['name']);
    }

    public function testNoRequestWithoutEvents(): void
    {
        $o = $this->sockets();
        $oPusher = new class {
            public int $iCalls = 0;
            public function triggerBatchAsync(array $aBatch): \GuzzleHttp\Promise\PromiseInterface
            {
                $this->iCalls++;
                return \GuzzleHttp\Promise\Create::promiseFor((object) []);
            }
        };
        $this->bxSetProtected($o, '_oPusher', $oPusher, BxDolSocketsSoketi::class);

        $o->sendEvents('bx', 'messenger', []);
        $this->assertSame(0, $oPusher->iCalls);
    }

    public function testAFailedRequestDoesNotStopTheOthers(): void
    {
        $o = $this->sockets();
        $oPusher = new class {
            public int $iCalls = 0;
            public function triggerBatchAsync(array $aBatch): \GuzzleHttp\Promise\PromiseInterface
            {
                return ++$this->iCalls === 1
                    ? \GuzzleHttp\Promise\Create::rejectionFor(new Exception('The sockets server did not answer.'))
                    : \GuzzleHttp\Promise\Create::promiseFor((object) []);
            }
        };
        $this->bxSetProtected($o, '_oPusher', $oPusher, BxDolSocketsSoketi::class);

        $aEvents = [];
        for ($i = 1; $i <= 15; $i++) {
            $aEvents['call_' . $i] = ['convo' => 7];
        }
        $o->sendEvents('bx', 'messenger', $aEvents);

        $this->assertSame(2, $oPusher->iCalls, 'Both requests were sent; the failure is logged, not thrown.');
    }
}
