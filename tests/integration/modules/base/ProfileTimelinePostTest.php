<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The feed post of a new profile (BxBaseModProfileModule::serviceGetTimelinePost). A new member (a module whose
 * entries act as profiles: persons, organizations) "joined" and sees the post alone, as a welcome. A context (a group,
 * an event, a space...) is created, not joined: its post keeps the module's text and the privacy Timeline stored for it,
 * or nobody but its creator sees the new context in the feed. The modules come from BxDolModuleQuery.
 */
#[Group('integration')]
class ProfileTimelinePostTest extends BxDolIntegrationTestCase
{
    /**
     * @return array<string, array{0: BxBaseModProfileModule, 1: int}> module name => [module, content id of an active profile]
     */
    protected function profileModules(bool $bActAsProfile): array
    {
        $oDb = BxDolDb::getInstance();

        $a = [];
        foreach (BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules', 'active' => 1]) as $aModule) {
            $oModule = BxDolModule::getInstance($aModule['name']);
            if (!$oModule instanceof BxBaseModProfileModule || (bool)$oModule->serviceActAsProfile() !== $bActAsProfile)
                continue;

            // the first profile whose entry is active too: an entry may be hidden while its profile is active
            $CNF = &$oModule->_oConfig->CNF;
            foreach ($oDb->getColumn("SELECT `content_id` FROM `sys_profiles` WHERE `type` = :type AND `status` = 'active' ORDER BY `id` LIMIT 50", ['type' => $aModule['name']]) as $iContentId) {
                $aInfo = $oModule->_oDb->getContentInfoById((int)$iContentId);
                if (empty($aInfo) || !is_array($aInfo))
                    continue;

                $bActive = true;
                foreach (['FIELD_STATUS', 'FIELD_STATUS_ADMIN'] as $sField)
                    if (!empty($CNF[$sField]) && isset($aInfo[$CNF[$sField]]) && $aInfo[$CNF[$sField]] != 'active')
                        $bActive = false;

                if ($bActive && ($oProfile = BxDolProfile::getInstanceByContentAndType((int)$iContentId, $aModule['name'])) !== false) {
                    $a[$aModule['name']] = [$oModule, (int)$iContentId, $oProfile];
                    break;
                }
            }
        }

        return $a;
    }

    protected function event(string $sModule, int $iContentId, $mixedPrivacy): array
    {
        return [
            'id' => 0,
            'owner_id' => 0,
            'type' => $sModule,
            'action' => 'added',
            'object_id' => $iContentId,
            'object_owner_id' => 0,
            'object_privacy_view' => $mixedPrivacy,
            'content' => '',
            'title' => '',
            'description' => '',
            'date' => time(),
        ];
    }

    public function testAMissingProfileHasNoPost(): void
    {
        $aModules = $this->profileModules(true) + $this->profileModules(false);
        if (empty($aModules))
            $this->markTestSkipped('No profile module with an active profile is installed.');

        foreach ($aModules as $sModule => [$oModule]) {
            $aErrors = [];
            set_error_handler(function ($iErrno, $sError) use (&$aErrors) {
                $aErrors[] = $sError;
                return true;
            }, E_DEPRECATED | E_WARNING);
            try {
                $mixedResult = $oModule->serviceGetTimelinePost($this->event($sModule, PHP_INT_MAX, BX_DOL_PG_ALL));
            } finally {
                restore_error_handler();
            }

            $this->assertFalse($mixedResult, $sModule . ': no post for a profile that does not exist.');
            $this->assertSame([], $aErrors, $sModule);
        }
    }

    public function testANewContextIsAddedWithItsOwnPrivacy(): void
    {
        $aModules = $this->profileModules(false);
        if (empty($aModules))
            $this->markTestSkipped('No context module with an active context is installed.');

        $iChecked = 0;
        foreach ($aModules as $sModule => [$oModule, $iContentId, $oProfile]) {
            $mixedResult = $oModule->serviceGetTimelinePost($this->event($sModule, $iContentId, BX_DOL_PG_ALL));
            if ($mixedResult === false)
                continue; // a context its viewer may not see

            $this->assertArrayNotHasKey('object_privacy_view', $mixedResult, $sModule . ': the post keeps the privacy Timeline stored.');
            $this->assertNotSame('_sys_txt_profile_joined_sample', $mixedResult['sample_action'] ?? '', $sModule . ': a context is not "joined".');
            $this->assertNotSame($oProfile->id(), (int)$mixedResult['object_owner_id'], $sModule . ': the context is not the author of its own post.');
            $iChecked++;
        }

        if (!$iChecked)
            $this->markTestSkipped('No installed context module has a context with a feed post: ' . implode(', ', array_keys($aModules)));
    }

    public function testContextWithoutAMembershipConnectionStillHasACard(): void
    {
        $this->bxLoginAsAdmin();
        foreach ($this->profileModules(false) as $sModule => [$oModule, $iContentId, $oProfile]) {
            if (!$oModule instanceof BxBaseModGroupsModule)
                continue;

            $aEvent = $this->event($sModule, $iContentId, BX_DOL_PG_ALL);
            $aPost = $oModule->serviceGetTimelinePost($aEvent);
            if (!$aPost || empty($aPost['content']['context_card']))
                continue;

            $aConfig = $oModule->_oConfig->CNF;
            $aErrors = [];
            set_error_handler(function ($iErrno, $sError) use (&$aErrors) {
                $aErrors[] = $sError;
                return true;
            }, E_DEPRECATED | E_WARNING);
            try {
                unset($oModule->_oConfig->CNF['OBJECT_CONNECTIONS']);
                $aCard = $oModule->serviceGetTimelinePost($aEvent)['content'];
                $this->assertSame([], $aErrors, $sModule);
                $this->assertTrue($aCard['context_card']);
                $this->assertSame($aPost['content']['url'], $aCard['url']);
                $this->assertSame($aPost['content']['title'], $aCard['title']);
                $this->assertArrayNotHasKey('members', $aCard);
                $this->assertArrayNotHasKey('members_label', $aCard);
            } finally {
                restore_error_handler();
                $oModule->_oConfig->CNF = $aConfig;
            }
            return;
        }
        $this->markTestSkipped('No installed context module has an active profile with a Timeline card.');
    }

    public function testANewMemberJoinsForThemselves(): void
    {
        $aModules = $this->profileModules(true);
        if (empty($aModules))
            $this->markTestSkipped('No profile module with an active profile is installed.');

        foreach ($aModules as $sModule => [$oModule, $iContentId, $oProfile]) {
            $mixedResult = $oModule->serviceGetTimelinePost($this->event($sModule, $iContentId, BX_DOL_PG_ALL));
            if ($mixedResult === false)
                continue;

            $this->assertSame('_sys_txt_profile_joined_sample', $mixedResult['sample_action'], $sModule);
            $this->assertSame((int)BX_DOL_PG_MEONLY, (int)$mixedResult['object_privacy_view'], $sModule . ': a welcome post.');
            $this->assertSame($oProfile->id(), (int)$mixedResult['object_owner_id'], $sModule);
        }
    }
}
