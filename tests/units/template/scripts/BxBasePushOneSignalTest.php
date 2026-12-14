<?php

/**
 * OneSignal in the browser runs on Web SDK v16: its page script, the `OneSignalDeferred` queue and `OneSignal.User`
 * (not the legacy `OneSignal.push([...])` calls of the v15 SDK), and the service worker served by onesignal_sw.js.php.
 */
class BxBasePushOneSignalTest extends BxDolTestCase
{
    private function read(string $sPath): string
    {
        return str_replace("\r\n", "\n", (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath));
    }

    private function push(): BxBasePushOneSignal
    {
        return (new ReflectionClass(BxBasePushOneSignal::class))->newInstanceWithoutConstructor();
    }

    public function testPageScriptIsSdkV16(): void
    {
        $this->assertSame('https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js', BxBasePushOneSignal::SDK_URL);
    }

    public function testServiceWorkerPathFollowsTheSiteFolder(): void
    {
        $o = $this->push();

        $this->assertSame('/onesignal_sw.js.php', $o->getServiceWorkerPath('https://example.com/'));
        $this->assertSame('/onesignal_sw.js.php', $o->getServiceWorkerPath('https://example.com'));
        $this->assertSame('/una/onesignal_sw.js.php', $o->getServiceWorkerPath('https://example.com/una/'));
        $this->assertSame('/a/b/onesignal_sw.js.php', $o->getServiceWorkerPath('https://example.com/a/b'));
    }

    public function testServiceWorkerFileLoadsSdkV16Worker(): void
    {
        $sCode = $this->read('onesignal_sw.js.php');

        $this->assertStringContainsString('importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");', $sCode);
        $this->assertStringContainsString("header('Service-Worker-Allowed: /');", $sCode);
        $this->assertStringContainsString("header('Content-Type: application/javascript", $sCode);
        $this->assertStringNotContainsString('sdks/OneSignalSDKWorker.js', $sCode, 'The legacy worker does not work with SDK v16.');
    }

    public function testServiceWorkerOutputIsJavaScriptOnly(): void
    {
        $sFile = BX_DIRECTORY_PATH_ROOT . 'onesignal_sw.js.php';
        $rProcess = proc_open([PHP_BINARY, '-d', 'xdebug.mode=off', $sFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $aPipes);
        $sOut = stream_get_contents($aPipes[1]);
        stream_get_contents($aPipes[2]);
        proc_close($rProcess);

        $this->assertSame('importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");', trim($sOut));
    }

    public function testBrowserCodeUsesSdkV16Api(): void
    {
        $sCode = $this->read('inc/js/classes/BxDolPushOneSignal.js');

        $this->assertStringContainsString('OneSignalDeferred.push(', $sCode);
        $this->assertStringContainsString('OneSignal.init(', $sCode);
        $this->assertStringContainsString('OneSignal.User.addTags(', $sCode);
        $this->assertStringContainsString('OneSignal.User.addEmail(', $sCode);

        foreach (['OneSignal.push(', 'sendTags', 'setEmail', 'isPushNotificationsEnabled', 'isPushNotificationsSupported', 'showHttpPermissionRequest', 'setDefaultNotificationUrl', 'SERVICE_WORKER_PATH', 'autoRegister', 'subdomainName'] as $sLegacy)
            $this->assertStringNotContainsString($sLegacy, $sCode, "$sLegacy is a call of the legacy SDK.");
    }

    public function testBuildNoLongerGeneratesLegacyWorkers(): void
    {
        $aPackage = json_decode($this->read('package.json'), true);

        $this->assertArrayNotHasKey('build:onesignal', $aPackage['scripts']);
    }
}
