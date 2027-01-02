<?php

use PHPUnit\Framework\Attributes\Group;

final class GitHubTasksFixtureDb
{
    public static function addApp(int $iOwner, string $sClient): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_github_apps` (`profile_id`, `title`, `client_id`, `client_secret`)
            VALUES (:owner, 'Tasks fixture', :client, 'fixture-secret')", ['owner' => $iOwner, 'client' => $sClient]);
        return (int)$oDb->lastId();
    }

    public static function setRepository(int $iContext, int $iApp, string $sRepository): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `bx_tasks_contexts` (`id`, `gh_app_id`, `gh_username`, `gh_repository`)
            VALUES (:context, :app, 'fixture', :repo) ON DUPLICATE KEY UPDATE `gh_app_id`=VALUES(`gh_app_id`),
            `gh_username`=VALUES(`gh_username`), `gh_repository`=VALUES(`gh_repository`)",
            ['context' => $iContext, 'app' => $iApp, 'repo' => $sRepository]);
    }

    public static function clear(int $iApp, int $iContext): void
    {
        $oDb = BxDolDb::getInstance();
        if($iApp) {
            $oDb->query("DELETE FROM `bx_github_authorizations` WHERE `app_id` = :id", ['id' => $iApp]);
            $oDb->query("DELETE FROM `bx_github_apps` WHERE `id` = :id", ['id' => $iApp]);
        }
        if($iContext)
            $oDb->query("DELETE FROM `bx_tasks_contexts` WHERE `id` = :id", ['id' => $iContext]);
    }
}

#[Group('integration')]
class GitHubTasksTest extends BxDolIntegrationTestCase
{
    public function testContextAuthorizationAndSettingsUseTheCurrentReader(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if(!$oModules->isEnabledByName('bx_github') || !$oModules->isEnabledByName('bx_tasks') || !$oModules->isEnabledByName('bx_groups'))
            $this->markTestSkipped('GitHub, Tasks and Groups are required.');

        $this->bxLoginAsAdmin();
        $iOwner = (int)bx_get_logged_profile_id();
        $oGitHub = BxDolModule::getInstance('bx_github');
        $oTasks = BxDolModule::getInstance('bx_tasks');
        $oGroups = BxDolModule::getInstance('bx_groups');
        $sMode = $oGitHub->_oConfig->getAuthorize();
        $bGitHubApi = $this->bxGetProtected($oGitHub, '_bIsApi');
        $bTasksApi = $this->bxGetProtected($oTasks, '_bIsApi');
        $sClient = 'fixture-' . bin2hex(random_bytes(6));
        $iApp = $iContext = 0;

        try {
            $this->bxSetProtected($oGitHub, '_bIsApi', true);
            $this->bxSetProtected($oTasks, '_bIsApi', true);
            $this->bxSetProtected($oGitHub->_oConfig, '_sAuthorize', 'app');
            $aResult = $oGroups->serviceEntityAddForcedly($iOwner, [
                'group_name' => $sClient,
                'group_desc' => 'Task repository',
                'group_cat' => (string)array_key_last((array)BxDolForm::getDataItems('bx_groups_cats')),
                'allow_view_to' => BX_DOL_PG_ALL, 'allow_post_to' => 'p', 'join_confirmation' => 0,
            ]);
            $this->assertSame(0, $aResult['code'] ?? null);
            $oContext = BxDolProfile::getInstanceByContentAndType((int)$aResult['content']['id'], 'bx_groups');
            $iContext = (int)$oContext->id();
            $iApp = GitHubTasksFixtureDb::addApp($iOwner, $sClient);
            $this->assertGreaterThan(0, $iApp);

            $aChoices = array_column($oGitHub->serviceGetApps($iOwner), null, 'id');
            $this->assertSame(['id', 'title'], array_keys($aChoices[$iApp]));
            GitHubTasksFixtureDb::setRepository($iContext, $iApp, '');
            $this->assertFalse($oTasks->ghGetRepository($iContext));
            $this->assertSame([], $oTasks->serviceGetBlockContextAuthorize($iContext));

            GitHubTasksFixtureDb::setRepository($iContext, $iApp, 'demo');
            $this->assertEquals(['fixture', 'demo', [$iOwner, $iApp]], $oTasks->ghGetRepository($iContext));
            $aBlock = $oTasks->serviceGetBlockContextAuthorize($iContext);
            $this->assertSame('html', $aBlock[0]['type']);
            $this->assertStringContainsString('client_id=' . $sClient, $aBlock[0]['data']['content']);
            $this->assertStringNotContainsString('fixture-secret', json_encode($aBlock));

            $oGitHub->_oDb->insertAuthorization($iOwner, $iApp, ['access_token' => 'fixture-access', 'refresh_token' => 'fixture-refresh']);
            $this->assertTrue($oGitHub->_oDb->isAuthorization($iOwner, $iApp));
            BxDolService::cleanMemoryCache();
            $aBlock = $oTasks->serviceGetBlockContextAuthorize($iContext);
            $this->assertStringContainsString(_t('_bx_github_txt_authorized'), $aBlock[0]['data']['content']);
            $aStatus = $oGitHub->serviceGetBlockSettings();
            $this->assertStringContainsString(_t('_Yes'), $aStatus[0]['data']['content']);
            $this->assertStringNotContainsString('fixture-', json_encode([$aStatus, $aBlock]));

            $oGitHub->_oDb->insertAuthorization($iOwner, $iApp, ['access_token' => 'fixture-expired', 'at_expires_in' => -1]);
            $this->assertFalse($oGitHub->_oDb->isAuthorization($iOwner, $iApp));
            $this->assertSame([], $oGitHub->serviceGetBlockAuthorize());

            $this->bxSetProtected($oGitHub->_oConfig, '_sAuthorize', 'pat');
            BxDolService::cleanMemoryCache();
            $this->assertFalse($oGitHub->serviceGetApps($iOwner));
            $this->assertSame([], $oTasks->serviceGetBlockContextAuthorize($iContext));
            $this->assertStringNotContainsString('fixture-', json_encode($oGitHub->serviceGetBlockSettings()));

            $this->bxSetProtected($oGitHub->_oConfig, '_sAuthorize', 'app');
            $this->bxBecomeGuest();
            $this->assertSame([], $oGitHub->serviceGetBlockSettings($iOwner));
            $this->assertSame([], $oGitHub->serviceGetBlockAuthorize($iApp, $iOwner));
        } finally {
            $this->bxSetProtected($oGitHub, '_bIsApi', $bGitHubApi);
            $this->bxSetProtected($oTasks, '_bIsApi', $bTasksApi);
            $this->bxSetProtected($oGitHub->_oConfig, '_sAuthorize', $sMode);
            GitHubTasksFixtureDb::clear($iApp, $iContext);
            if($iContext)
                $oContext->delete(false, true, true);
            BxDolService::cleanMemoryCache();
        }
    }
}
