<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Members' home: the site and the apps show one left block, Profile stats. The apps get it as one `profile_menu` item
 * (the member menu older apps already draw) with the member in `profile`, so they draw the picture, name and
 * membership above the menu as the site does, and no profile row of their own.
 */
#[Group('integration')]
class HomeLeftBlockApiTest extends BxDolIntegrationTestCase
{
    private $_mApiBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_mApiBackup = $_GET['api'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->_mApiBackup === null)
            unset($_GET['api']);
        else
            $_GET['api'] = $this->_mApiBackup;

        parent::tearDown();
    }

    public function testAppsGetTheMenuWithTheProfile(): void
    {
        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The test account has no profile.');

        $_GET['api'] = 1;
        $a = (new BxTemplServiceProfiles())->serviceProfileStats();

        $this->assertIsArray($a, 'The active template answers the apps with data, not its markup.');
        $this->assertCount(1, $a, 'One item: an app that knows no profile row draws the menu as before.');
        $this->assertSame('profile_menu', $a[0]['type']);

        $aData = $a[0]['data'];
        $this->assertSame('sys_profile_stats', $aData['object']);
        $this->assertNotEmpty($aData['items']);

        $this->assertSame($iProfileId, (int)$aData['profile']['id']);
        $this->assertSame(BxDolProfile::getInstance($iProfileId)->getDisplayName(), $aData['profile']['display_name']);
        $this->assertArrayHasKey('url_avatar', $aData['profile']);
        $this->assertArrayHasKey('online', $aData['profile']);

        $oAcl = BxDolAcl::getInstance();
        $aAclInfo = $oAcl->getMembershipInfo($oAcl->getMemberMembershipInfo($iProfileId)['id']);
        $this->assertSame(_t($aAclInfo['name']), $aData['profile']['membership_name']);
        $this->assertNotSame('', $aData['profile']['membership_icon']);
    }

    public function testTheSiteKeepsItsMarkup(): void
    {
        $this->bxLoginAsUser();
        if (!bx_get_logged_profile_id())
            $this->markTestSkipped('The test account has no profile.');

        unset($_GET['api']);
        $s = (new BxTemplServiceProfiles())->serviceProfileStats();

        $this->assertIsString($s);
        $this->assertStringContainsString('bx-profile-stats', $s);
    }
}
