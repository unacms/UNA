<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SmsProvidersTest extends BxDolIntegrationTestCase
{
    private array $aHistory = [];
    private array $aLogs = [];

    private function provider(string $sClass, array $aResponses, array $aOptions, int $iFailures = 0): BxDolSmsJson
    {
        $oStack = HandlerStack::create(new MockHandler($aResponses));
        $oStack->push(Middleware::history($this->aHistory));
        $oSms = $this->getMockBuilder($sClass)->disableOriginalConstructor()->onlyMethods(['_writeLog'])->getMock();
        $oSms->expects($this->exactly($iFailures))->method('_writeLog')->willReturnCallback(function ($sMessage) {
            $this->aLogs[] = $sMessage;
        });
        $this->bxSetProtected($oSms, '_sObject', $sClass);
        $this->bxSetProtected($oSms, '_oClient', new Client(['handler' => $oStack]));
        $this->bxSetProtected($oSms, '_sSender', '');
        foreach ($aOptions as $sKey => $sValue) {
            $this->bxSetProtected($oSms, $sKey, $sValue);
        }

        return $oSms;
    }

    public function testStudioProvidersAndCredentials(): void
    {
        $aProviders = BxDolSmsQuery::getObjects();
        $this->assertContains('sys_gatewayapi', array_column($aProviders, 'object'));
        $this->assertContains('sys_bulksms', array_column($aProviders, 'object'));
        $this->assertInstanceOf(BxDolSmsGatewayApi::class, BxDolSms::getObjectInstance('sys_gatewayapi'));
        $this->assertInstanceOf(BxDolSmsBulkSms::class, BxDolSms::getObjectInstance('sys_bulksms'));

        foreach (['sys_sms_gatewayapi_token', 'sys_sms_bulksms_token_id', 'sys_sms_bulksms_token_secret'] as $sName) {
            $this->assertContains($sName, BxTemplStudioOptions::EXPORT_EXCLUDE);
            $this->assertSame('secret', BxDolDb::getInstance()->getOne('SELECT type FROM sys_options WHERE name = :name', ['name' => $sName]));
        }
    }

    public function testGatewayApiRegionSenderAndRecipient(): void
    {
        $oAccepted = new Response(202, [], '{"recipient":447700900000,"msg_id":"test"}');
        $oSms = $this->provider(BxDolSmsGatewayApi::class, [$oAccepted, $oAccepted, $oAccepted], [
            '_sSender' => 'Example', '_sToken' => 'test-token', '_bEu' => false
        ], 1);
        $this->assertTrue($oSms->send('+44 (7700) 900-000', 'Héllo'));
        $oRequest = $this->aHistory[0]['request'];
        $this->assertSame('POST', $oRequest->getMethod());
        $this->assertSame('https://messaging.gatewayapi.com/mobile/single', (string)$oRequest->getUri());
        $this->assertSame('Token test-token', $oRequest->getHeaderLine('Authorization'));
        $this->assertSame(['recipient' => 447700900000, 'sender' => 'Example', 'message' => 'Héllo'], json_decode((string)$oRequest->getBody(), true));

        $this->bxSetProtected($oSms, '_bEu', true);
        $this->assertTrue($oSms->send('447700900000', 'Hello', 'Other'));
        $this->assertSame('messaging.gatewayapi.eu', $this->aHistory[1]['request']->getUri()->getHost());
        $this->assertSame('Other', json_decode((string)$this->aHistory[1]['request']->getBody(), true)['sender']);
        $this->assertFalse($oSms->send('447700900001', 'Hello'));
    }

    public function testBulkSmsWithoutAndWithSender(): void
    {
        $oAccepted = new Response(201, [], '[{"id":"123","status":{"type":"ACCEPTED"}}]');
        $oSms = $this->provider(BxDolSmsBulkSms::class, [$oAccepted, $oAccepted], [
            '_sTokenId' => 'test-id', '_sTokenSecret' => 'test-secret'
        ]);
        $this->assertTrue($oSms->send('447700900000', 'Olá'));
        $oRequest = $this->aHistory[0]['request'];
        $this->assertSame('https://api.bulksms.com/v1/messages?auto-unicode=true', (string)$oRequest->getUri());
        $this->assertSame('Basic ' . base64_encode('test-id:test-secret'), $oRequest->getHeaderLine('Authorization'));
        $this->assertSame(['to' => '+447700900000', 'body' => 'Olá'], json_decode((string)$oRequest->getBody(), true));
        $this->assertTrue($oSms->send('+447700900000', 'Test', 'Example'));
        $this->assertSame('Example', json_decode((string)$this->aHistory[1]['request']->getBody(), true)['from']);
    }

    public function testFailuresDoNotLeakOrResubmit(): void
    {
        $aResponses = [
            new Response(201, [], '[{"id":"123","status":{"type":"FAILED"}}]'),
            new Response(401, [], 'test-secret'),
            new Response(302, ['Location' => 'https://example.invalid/']),
            new Response(201, [], 'invalid'),
            new ConnectException('test-secret', new Request('POST', 'https://example.invalid/'))
        ];
        $oSms = $this->provider(BxDolSmsBulkSms::class, $aResponses, [
            '_sTokenId' => 'test-id', '_sTokenSecret' => 'test-secret'
        ], count($aResponses));
        foreach ($aResponses as $i => $oResponse) {
            $this->assertFalse($oSms->send('447700900000', 'Private message'));
            $this->assertCount($i + 1, $this->aHistory);
            $this->assertFalse($this->aHistory[$i]['options']['allow_redirects']);
        }

        $this->assertCount(count($aResponses), $this->aLogs);
        foreach (['test-secret', '447700900000', 'Private message'] as $sSensitive) {
            $this->assertStringNotContainsString($sSensitive, implode(' ', $this->aLogs));
        }
    }

    public function testInvalidInputMakesNoRequest(): void
    {
        $oSms = $this->provider(BxDolSmsGatewayApi::class, [], ['_sToken' => 'test-token'], 2);
        $this->assertFalse($oSms->send('+447700900000', 'No sender'));
        $this->assertFalse($oSms->send('+447700900000,+447700900001', 'Message', 'Sender'));
        $this->assertFalse($oSms->send('447700900000', ' ', 'Sender'));
        $this->bxSetProtected($oSms, '_sToken', '');
        $this->assertFalse($oSms->send('447700900000', 'Message', 'Sender'));
        $this->assertSame([], $this->aHistory);
    }
}
