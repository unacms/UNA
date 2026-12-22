<?php

use PHPUnit\Framework\Attributes\Group;

class StudioReleaseTestLauncher extends BxTemplStudioLauncher
{
    public bool $bStarred = false;
    public int $iChecks = 0;

    public function __construct()
    {
    }

    public function announcement()
    {
        return $this->getReleaseAnnouncement();
    }

    protected function hasStarredUna()
    {
        $this->iChecks++;
        return $this->bStarred;
    }
}

#[Group('integration')]
class StudioReleaseTest extends BxDolIntegrationTestCase
{
    private StudioReleaseTestLauncher $oLauncher;
    private array $aServer;
    private bool $bTransaction = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aServer = $_SERVER;
        $this->bxLoginAsAdmin();
        $this->oLauncher = new StudioReleaseTestLauncher();
        $this->bTransaction = BxDolDb::getLink()->beginTransaction();
        $this->assertTrue($this->bTransaction);
        BxDolToursQuery::getInstance()->deleteByAccount(getLoggedId());
    }

    protected function tearDown(): void
    {
        if($this->bTransaction)
            BxDolDb::getLink()->rollBack();
        $_SERVER = $this->aServer;
        parent::tearDown();
    }

    private function post($sAction, $sVersion = '')
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['action' => $sAction, 'version' => $sVersion, 'csrf_token' => BxDolForm::getCsrfToken()];
        return $this->oLauncher->checkAction();
    }

    public function testOncePerInstalledVersionAndNoCheckOnPageLoad(): void
    {
        $sVersion = bx_get_ver();
        $sHtml = $this->oLauncher->announcement();
        $sNotes = 'https://github.com/unacms/UNA/releases';
        if($sVersion === BX_DOL_VERSION)
            $sNotes .= '/tag/' . rawurlencode($sVersion);
        $this->assertStringContainsString('href="' . $sNotes . '"', $sHtml);
        $this->assertStringContainsString('template/images/mark-generic.svg', $sHtml);
        $this->assertStringContainsString('template/images/mark-dark-generic.svg', $sHtml);
        $this->assertFalse($this->post('launcher-release', 'stale-version')['show']);
        $this->assertSame(0, $this->oLauncher->iChecks);
        $this->assertSame(['code' => 0, 'show' => true, 'star' => true], $this->post('launcher-release', $sVersion));
        $this->assertFalse($this->post('launcher-release', $sVersion)['show']);
        $this->assertSame('', $this->oLauncher->announcement());
        $this->assertSame(1, $this->oLauncher->iChecks);
    }

    public function testStarClickSuppressesOnlyTheInvitation(): void
    {
        $this->assertSame(0, $this->post('launcher-release-star')['code']);
        $this->assertSame(0, $this->post('launcher-release-star')['code']);
        $this->assertSame(['code' => 0, 'show' => true, 'star' => false], $this->post('launcher-release', bx_get_ver()));
        $this->assertSame(0, $this->oLauncher->iChecks);
    }

    public function testConfirmedStarIsRemembered(): void
    {
        $this->oLauncher->bStarred = true;
        $this->assertFalse($this->post('launcher-release', bx_get_ver())['star']);
        $this->assertTrue(BxDolTours::getInstance()->isSeen('studio-github-star'));
    }

    public function testActionsRequireOperatorAndPost(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        foreach(['launcher-release', 'launcher-release-star'] as $sAction) {
            $_POST = ['action' => $sAction];
            $this->assertSame(3, $this->oLauncher->checkAction()['code']);
        }

        $this->bxBecomeGuest();
        $this->assertSame('', $this->oLauncher->announcement());
        foreach(['launcher-release', 'launcher-release-star'] as $sAction)
            $this->assertSame(BxDolStudioPage::getAccessDeniedError(), $this->post($sAction, bx_get_ver()));
    }
}
