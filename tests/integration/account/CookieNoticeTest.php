<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountTestCase.php';

#[Group('integration')]
class CookieNoticeTest extends BxDolAccountTestCase
{
    private array $aOptions = [];
    private array $aCookies;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aCookies = $_COOKIE;
        unset($_COOKIE['bx_cookie_notice']);
        foreach (['sys_cookie_notice', 'sys_lock_from_unauthenticated', 'sys_lock_from_unauthenticated_exceptions'] as $sName) {
            $this->aOptions[$sName] = getParam($sName);
        }
        $this->bxSetParamCache('sys_lock_from_unauthenticated', '');
        $this->bxSetParamCache('sys_cookie_notice', 'on');
    }

    protected function tearDown(): void
    {
        foreach ($this->aOptions as $sName => $sValue) {
            $this->bxSetParamCache($sName, $sValue);
        }
        $_COOKIE = $this->aCookies;
        unset($GLOBALS['bxDolClasses']['BxDolInformer']);
        parent::tearDown();
    }

    private function renderNotice(): string
    {
        unset($GLOBALS['bxDolClasses']['BxDolInformer']);
        $oInformer = BxDolInformer::getInstance(BxDolTemplate::getInstance());
        $oInformer->add('another-message', 'Independent message');
        return $oInformer->display();
    }

    public function testChoiceIsOptionalAndDismissalOnlyAffectsThisNotice(): void
    {
        $this->bxBecomeGuest();
        $this->bxSetParamCache('sys_cookie_notice', '');
        $this->assertStringNotContainsString('sys-cookie-notice', $this->renderNotice());
        $this->bxSetParamCache('sys_cookie_notice', 'on');
        $sHtml = $this->renderNotice();
        $this->assertStringContainsString('id="sys-cookie-notice"', $sHtml);
        $this->assertStringContainsString('data-bx-dismiss-cookie-notice=', $sHtml);
        $this->assertStringContainsString(_t('_sys_cookie_notice_text'), $sHtml);
        $this->assertStringContainsString(_t('_sys_cookie_notice_dismiss'), $sHtml);
        $_COOKIE['bx_cookie_notice'] = 'hidden';
        $sHtml = $this->renderNotice();
        $this->assertStringNotContainsString('sys-cookie-notice', $sHtml);
        $this->assertStringContainsString('Independent message', $sHtml);
        $_COOKIE['bx_cookie_notice'] = ['hidden'];
        $this->assertStringContainsString('sys-cookie-notice', $this->renderNotice());
    }

    public function testGuestPrivacyLinkRespectsSiteRestrictions(): void
    {
        $this->bxBecomeGuest();
        $sUrl = bx_html_attribute(bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=privacy')));
        $this->assertStringContainsString($sUrl, $this->renderNotice());
        $this->bxSetParamCache('sys_lock_from_unauthenticated', 'on');
        $this->bxSetParamCache('sys_lock_from_unauthenticated_exceptions', 'terms');
        $sHtml = $this->renderNotice();
        $this->assertStringContainsString('sys-cookie-notice', $sHtml);
        $this->assertStringNotContainsString($sUrl, $sHtml);
        $this->bxSetParamCache('sys_lock_from_unauthenticated_exceptions', 'terms,privacy');
        $this->assertStringContainsString($sUrl, $this->renderNotice());
    }

    public function testMemberSeesNoticeUnlessDismissed(): void
    {
        $this->bxLoginAsUser();
        $this->assertStringContainsString('sys-cookie-notice', $this->renderNotice());
        $_COOKIE['bx_cookie_notice'] = 'hidden';
        $this->assertStringNotContainsString('sys-cookie-notice', $this->renderNotice());
    }
}
