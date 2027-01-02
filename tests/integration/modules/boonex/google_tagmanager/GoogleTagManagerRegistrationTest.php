<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GoogleTagManagerRegistrationTest extends BxDolAccountTestCase
{
    private $sOriginalContainer;
    private $oTracker;

    protected function setUp(): void
    {
        parent::setUp();

        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_googletagman'))
            $this->markTestSkipped('Google Tag Manager is not installed');

        $this->sOriginalContainer = getParam('bx_googletagman_container_id');
        $this->bxSetParamCache('bx_googletagman_container_id', 'GTM-LOCALTEST');
        $aModule = $oModules->getModuleByName('bx_googletagman');
        bx_import('Module', $aModule);
        $this->oTracker = new BxGoogleTagManModule($aModule);
    }

    protected function tearDown(): void
    {
        if ($this->sOriginalContainer !== null)
            $this->bxSetParamCache('bx_googletagman_container_id', $this->sOriginalContainer);
        parent::tearDown();
    }

    private function dataLayer(): array
    {
        $sHead = $this->oTracker->serviceInjection('injection_head_begin');
        $this->assertSame(1, preg_match('/dataLayer = (.+);/', $sHead, $aMatches));
        return json_decode($aMatches[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function testAccountCreationIsReportedOnceOnTheFirstLandingPage(): void
    {
        $this->bxCreateLifecycleAccount();
        $aLayer = $this->dataLayer();
        $this->assertArrayHasKey('profile-type', $aLayer[0]);
        $this->assertSame([['event' => 'register']], array_slice($aLayer, 1));
        $this->assertCount(1, $this->dataLayer());
    }

    public function testRegisterParameterDoesNotReportAConversion(): void
    {
        $this->bxLoginAsAdmin();
        $aRequest = $_REQUEST;
        $aGet = $_GET;
        try {
            $_REQUEST['register'] = $_GET['register'] = '1';
            $this->assertSame('', $this->oTracker->serviceTrackingCodeRegister());
            $this->assertCount(1, $this->dataLayer());
        } finally {
            $_REQUEST = $aRequest;
            $_GET = $aGet;
        }
    }

    public function testAnotherAccountCannotClaimTheEvent(): void
    {
        $this->bxLoginAsAdmin();
        $oSession = BxDolSession::getInstance();
        $oSession->setValue('bx_googletagman_registration', getLoggedId() + 1);
        $this->assertCount(1, $this->dataLayer());
        $this->assertFalse($oSession->getValue('bx_googletagman_registration'));
    }

    public function testDisabledContainerDoesNotQueueAnEvent(): void
    {
        $this->bxSetParamCache('bx_googletagman_container_id', '');
        $this->bxCreateLifecycleAccount();
        $this->assertCount(1, $this->dataLayer());
    }
}
