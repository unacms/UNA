<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The other sign-in methods the apps (NEO) get with every page (`auths`, BxBaseServiceLogin::serviceGetAuthsApi): the
 * ones the login form shows, so a connect app turned on and configured in Studio drives the apps' buttons, with the
 * public settings an app signs in with (Google's client IDs) and never a secret. Options are set in the options cache
 * only, the database is not changed.
 */
#[Group('integration')]
class AuthsApiTest extends BxDolIntegrationTestCase
{
    protected $_aParamsBackup;

    protected function setUp(): void
    {
        parent::setUp();

        $oProp = new ReflectionProperty(BxDolDb::class, '_aParams');
        $this->_aParamsBackup = $oProp->getValue();

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, $this->_aParamsBackup);
        $this->bxResetModules();

        parent::tearDown();
    }

    protected function bxSetParamCache(string $sKey, $mixedValue): void
    {
        getParam($sKey); // the options cache is filled before it is changed
        $oProp = new ReflectionProperty(BxDolDb::class, '_aParams');
        $aParams = $oProp->getValue();
        $aParams[$sKey] = $mixedValue;
        $oProp->setValue(null, $aParams);
    }

    protected function bxResetModules(): void
    {
        foreach (['bx_googlecon', 'bx_facebook'] as $sModule)
            if (($aModule = BxDolModuleQuery::getInstance()->getModuleByName($sModule)))
                unset($GLOBALS['bxDolClasses'][$aModule['class_prefix'] . 'Module'], $GLOBALS['bxDolClasses'][$aModule['class_prefix'] . 'Config']);
    }

    protected function bxRequire(string $sModule): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');
    }

    protected function bxGoogle(string $sClientId, string $sSecret, string $sIos = '', string $sAndroid = ''): void
    {
        $this->bxSetParamCache('bx_googlecon_api_key', $sClientId);
        $this->bxSetParamCache('bx_googlecon_secret', $sSecret);
        $this->bxSetParamCache('bx_googlecon_ios_client_id', $sIos);
        $this->bxSetParamCache('bx_googlecon_android_client_id', $sAndroid);
        $this->bxResetModules();
    }

    protected function bxAuths(): array
    {
        $aResult = [];
        foreach ((new BxTemplServiceLogin())->serviceGetAuthsApi() as $aAuth)
            $aResult[$aAuth['name']] = $aAuth;
        return $aResult;
    }

    public function testGoogleGivesTheAppsItsClientIdsAndNoSecret(): void
    {
        $this->bxRequire('bx_googlecon');
        $this->bxGoogle('web-id.apps.googleusercontent.com', 'phpunit-secret-value', 'ios-id.apps.googleusercontent.com', 'android-id.apps.googleusercontent.com');

        $aAuths = $this->bxAuths();
        $this->assertArrayHasKey('bx_googlecon', $aAuths);
        $this->assertSame([
            'type' => 'google',
            'web_client_id' => 'web-id.apps.googleusercontent.com',
            'ios_client_id' => 'ios-id.apps.googleusercontent.com',
            'android_client_id' => 'android-id.apps.googleusercontent.com',
        ], $aAuths['bx_googlecon']['app']);
        $this->assertStringEndsWith('modules/?r=googlecon/start', $aAuths['bx_googlecon']['url']);
        $this->assertNotSame('', $aAuths['bx_googlecon']['title']);
        $this->assertStringNotContainsString('phpunit-secret-value', json_encode($aAuths), 'The secret never reaches the apps.');
    }

    public function testGoogleAcceptsTokensIssuedToTheAppsClientIds(): void
    {
        $this->bxRequire('bx_googlecon');
        $this->bxGoogle('web-id', 'secret', 'ios-id', 'android-id');

        $oModule = BxDolModule::getInstance('bx_googlecon');
        foreach (['web-id', 'ios-id', 'android-id'] as $sId)
            $this->assertContains($sId, $oModule->_oConfig->aClientIds, $sId . ' may sign in.');
    }

    public function testGoogleIsLeftOutUntilItIsConfigured(): void
    {
        $this->bxRequire('bx_googlecon');
        $this->bxGoogle('', '');

        $this->assertArrayNotHasKey('bx_googlecon', $this->bxAuths(), 'An app shows no Google button the site does not show.');
    }

    public function testARedirectMethodGivesTheAppsItsStartAndNoSecret(): void
    {
        $this->bxRequire('bx_facebook');
        $this->bxSetParamCache('bx_facebook_connect_api_key', 'phpunit');
        $this->bxSetParamCache('bx_facebook_connect_secret', 'phpunit-secret-value');
        $this->bxSetParamCache('bx_facebook_connect_redirect_page', 'dashboard');
        $this->bxResetModules();

        $aAuths = $this->bxAuths();
        $this->assertArrayHasKey('bx_facebook', $aAuths);
        $this->assertSame([
            'type' => 'redirect',
            'start_url' => BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink('modules/?r=facebook_connect/') . 'app_start',
        ], $aAuths['bx_facebook']['app'], 'The apps sign in through the site\'s pages (BxDolAuthHandoff).');
        $this->assertStringNotContainsString('phpunit-secret-value', json_encode($aAuths));
    }

    public function testAMethodEndingOnTheJoinFormIsListedWithoutAppSettings(): void
    {
        $this->bxRequire('bx_facebook');
        $this->bxSetParamCache('bx_facebook_connect_api_key', 'phpunit');
        $this->bxSetParamCache('bx_facebook_connect_secret', 'phpunit');
        $this->bxSetParamCache('bx_facebook_connect_redirect_page', 'join');
        $this->bxResetModules();

        $aAuths = $this->bxAuths();
        $this->assertArrayHasKey('bx_facebook', $aAuths);
        $this->assertNull($aAuths['bx_facebook']['app'], 'The member would finish on the site\'s join form.');
    }

    public function testAMemberGetsNoMethods(): void
    {
        $this->bxLoginAs('admin');

        $this->assertSame([], (new BxTemplServiceLogin())->serviceGetAuthsApi());
    }
}
