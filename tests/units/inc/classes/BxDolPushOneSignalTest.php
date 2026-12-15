<?php

/**
 * OneSignal push: the server sends notifications through the current REST API (api.onesignal.com, not the
 * deprecated onesignal.com/api/v1), with the authorization scheme of the key type, and logs every kind of error
 * the API can answer with.
 */
class BxDolPushOneSignalTest extends BxDolTestCase
{
    private function push(string $sRestApi = 'key'): BxDolPushOneSignal
    {
        $o = (new ReflectionClass(BxDolPushOneSignal::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($o, '_sRestApi', $sRestApi, BxDolPushOneSignal::class);

        return $o;
    }

    public function testEndpointIsTheCurrentApi(): void
    {
        $oPush = (new ReflectionClass(BxDolPushOneSignal::class))->newInstanceWithoutConstructor();
        $oConstructor = new ReflectionMethod(BxDolPushOneSignal::class, '__construct');
        $oConstructor->invoke($oPush, ['object' => 'sys_onesignal']);

        $sEndpoint = $this->bxGetProtected($oPush, '_sEndpoint', BxDolPush::class);
        $this->assertSame('https://api.onesignal.com/notifications', $sEndpoint);
        $this->assertStringNotContainsString('/api/v1', $sEndpoint);
    }

    public function testAppApiKeyUsesKeyScheme(): void
    {
        $this->assertSame('Key os_v2_app_abc', $this->bxCallProtected($this->push('os_v2_app_abc'), '_getAuthorization'));
        $this->assertSame('Key os_v2_org_abc', $this->bxCallProtected($this->push('os_v2_org_abc'), '_getAuthorization'));
    }

    public function testLegacyRestApiKeyUsesBasicScheme(): void
    {
        $this->assertSame('Basic NGEwMGZm', $this->bxCallProtected($this->push('NGEwMGZm'), '_getAuthorization'));
        $this->assertSame('Basic NGEwMGZm', $this->bxCallProtected($this->push("  NGEwMGZm\n"), '_getAuthorization'), 'The key is trimmed.');
    }

    public function testErrorsAsList(): void
    {
        $o = $this->push();

        $this->assertSame(
            ['No subscribed users', 'Invalid app'],
            $this->bxCallProtected($o, '_getErrors', json_encode(['errors' => ['No subscribed users', 'Invalid app']]))
        );
    }

    public function testErrorsAsObject(): void
    {
        $o = $this->push();

        $aErrors = $this->bxCallProtected($o, '_getErrors', json_encode(['errors' => ['invalid_aliases' => ['external_id' => ['1', '2']]]]));
        $this->assertCount(1, $aErrors);
        $this->assertSame(['invalid_aliases' => ['external_id' => ['1', '2']]], json_decode($aErrors[0], true));
    }

    public function testErrorsAsString(): void
    {
        $this->assertSame(['Bad key'], $this->bxCallProtected($this->push(), '_getErrors', json_encode(['errors' => 'Bad key'])));
    }

    public function testNoErrors(): void
    {
        $o = $this->push();

        $this->assertSame([], $this->bxCallProtected($o, '_getErrors', json_encode(['id' => 'abc', 'recipients' => 3])));
        $this->assertSame([], $this->bxCallProtected($o, '_getErrors', json_encode(['id' => '', 'errors' => []])));
        $this->assertSame([], $this->bxCallProtected($o, '_getErrors', 'not json'));
        $this->assertSame([], $this->bxCallProtected($o, '_getErrors', false), 'A failed request has no response.');
    }
}
