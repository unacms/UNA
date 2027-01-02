<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AppearOfflineTest extends BxDolAccountTestCase
{
    private function saveStatus(array $account, bool $hidden): void
    {
        $form = $this->bxAccountForm('sys_account_settings_info');
        $this->assertSame('switcher', $form->aInputs['appear_offline']['type']);
        $_POST = ['name' => $account['name'], 'do_submit' => '1'];
        if ($hidden)
            $_POST['appear_offline'] = '1';

        $result = (new BxTemplAccountForms())->editAccountInfoForm($account['id']);
        $this->assertStringContainsString(_t('_sys_account_settings_info_successfully_submitted'), $result);
        $this->assertSame($hidden, (bool)BxDolAccountQuery::getInstance()->getInfoById($account['id'])['appear_offline']);
        $this->assertSame((int)$account['id'], (int)BxDolSession::getInstance()->getUserId());
    }

    public function testChangingVisibilityRefreshesCachedPresenceWithoutEndingSession(): void
    {
        $account = $this->bxLoginAsUser();
        $profile = (int)bx_get_logged_profile_id();
        $query = BxDolProfileQuery::getInstance();
        $accounts = BxDolAccountQuery::getInstance();
        try {
            $this->saveStatus($account, false);
            $query->clearOnlineStatus($profile);
            $this->assertSame([$profile => true], $query->isOnlineBatch([$profile]));
            $this->assertTrue($accounts->isOnline($account['id']));
            $before = $query->getOnlineCount();
            $this->saveStatus($account, true);
            $this->assertFalse($query->isOnline($profile));
            $this->assertFalse($accounts->isOnline($account['id']));
            $this->assertLessThan($before, $query->getOnlineCount());
            $query->clearOnlineStatus($profile);
            $this->assertSame([$profile => false], $query->isOnlineBatch([$profile]));
            $this->saveStatus($account, false);
            $this->assertTrue($query->isOnline($profile));
            $this->assertTrue($accounts->isOnline($account['id']));
        } finally {
            $this->restoreStatus($account, $profile);
        }
    }

    public function testOnlinePeopleExcludeHiddenProfiles(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('People is not installed');

        $account = $this->bxLoginAsUser();
        $profile = (int)bx_get_logged_profile_id();
        $person = BxDolProfile::getInstance($profile);
        $this->assertSame('bx_persons', $person->getModule());
        $module = BxDolModule::getInstance('bx_persons');
        bx_import('SearchResult', $module->_aModule);
        $online = static function () {
            $rows = (new BxPersonsSearchResult('online'))->getSearchData();
            return array_map('intval', array_column($rows ?: [], 'id'));
        };
        try {
            $this->saveStatus($account, false);
            $this->assertContains((int)$person->getContentId(), $online());
            $this->saveStatus($account, true);
            $this->assertNotContains((int)$person->getContentId(), $online());
        } finally {
            $this->restoreStatus($account, $profile);
        }
    }

    private function restoreStatus(array $account, int $profile): void
    {
        BxDolDb::getInstance()->query('UPDATE sys_accounts SET appear_offline = :hidden WHERE id = :id',
            ['hidden' => $account['appear_offline'], 'id' => $account['id']]);
        BxDolProfileQuery::getInstance()->clearOnlineStatus($profile);
        BxDolAccount::getInstance($account['id'], true);
    }
}
