<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The notification settings services the apps call (enable_setting, change_setting): only an admin changes a setting
 * for the whole site; a member changes their own; a guest changes nothing.
 */
#[Group('integration')]
class NotificationsSettingsApiTest extends BxDolIntegrationTestCase
{
    protected $oModule;
    protected $aSetting;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');

        $this->oModule = BxDolModule::getInstance('bx_notifications');

        $this->aSetting = BxDolDb::getInstance()->getRow("SELECT * FROM `bx_notifications_settings` WHERE `delivery`='email' AND `group`='mention' LIMIT 1");
        if (empty($this->aSetting))
            $this->markTestSkipped('No mention setting.');
    }

    protected function tearDown(): void
    {
        if (!empty($this->aSetting))
            BxDolDb::getInstance()->query("UPDATE `bx_notifications_settings` SET `active`=:active, `value`=:value WHERE `group`=:group AND `delivery`='email'", [
                'active' => (int)$this->aSetting['active'],
                'value' => (int)$this->aSetting['value'],
                'group' => $this->aSetting['group'],
            ]);

        bx_logout();
        $GLOBALS['logged'] = ['member' => false, 'admin' => false];

        parent::tearDown();
    }

    protected function setting(): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `bx_notifications_settings` WHERE `id`=:id", ['id' => (int)$this->aSetting['id']]);
    }

    protected function flip(string $sService): bool
    {
        $iValue = $sService == 'ChangeSetting' ? 1 - (int)$this->aSetting['value'] : 1 - (int)$this->aSetting['active'];
        return $this->oModule->{'service' . $sService}(json_encode(['id' => (int)$this->aSetting['id'], 'value' => $iValue, 'admin' => 1]));
    }

    public function testGuestChangesNothing(): void
    {
        $this->assertFalse($this->flip('EnableSetting'));
        $this->assertFalse($this->flip('ChangeSetting'));

        $this->assertSame((int)$this->aSetting['active'], (int)$this->setting()['active']);
        $this->assertSame((int)$this->aSetting['value'], (int)$this->setting()['value']);
    }

    public function testMemberCannotChangeTheSite(): void
    {
        $this->bxLoginAsUser();

        $this->assertFalse($this->flip('EnableSetting'));
        $this->assertFalse($this->flip('ChangeSetting'));

        $this->assertSame((int)$this->aSetting['active'], (int)$this->setting()['active']);
        $this->assertSame((int)$this->aSetting['value'], (int)$this->setting()['value']);
    }

    public function testAdminChangesTheSite(): void
    {
        $this->bxLoginAsAdmin();

        $this->assertTrue($this->flip('EnableSetting'));
        $this->assertSame(1 - (int)$this->aSetting['active'], (int)$this->setting()['active']);

        $this->assertTrue($this->flip('ChangeSetting'));
        $this->assertSame(1 - (int)$this->aSetting['value'], (int)$this->setting()['value']);
    }
}
