<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ApiV2OrganizationPostingTest extends ApiV2TestCase
{
    public function testOrganizationProfileKeepsItsOwnPostingPermissions(): void
    {
        $this->requireModule('bx_organizations');
        [$iOwner] = $this->userToken();
        $this->forgetNotificationsFromNowOn();
        $oModule = BxDolModule::getInstance('bx_organizations');
        $aCats = BxDolForm::getDataItems('bx_organizations_cats');
        $mBefore = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $GLOBALS['glForceCurrentProfileId'] = $iOwner;
        $oProfile = null;
        try {
            $a = $oModule->serviceEntityAddForcedly($iOwner, [
                'org_name' => 'Posting test ' . bin2hex(random_bytes(3)),
                'org_desc' => 'Posting rules',
                'org_cat' => (string)(array_key_last(is_array($aCats) ? $aCats : []) ?? ''),
                'allow_view_to' => BX_DOL_PG_ALL,
                'allow_post_to' => 'p',
                'post_modules_0' => ['-'],
            ]);
            $this->assertSame(0, $a['code'] ?? null, json_encode($a['errors'] ?? []));
            $iId = (int)$a['content']['id'];
            $oProfile = BxDolProfile::getInstanceByContentAndType($iId, 'bx_organizations');
            $this->assertSame([[]], json_decode($oModule->_oDb->getContentInfoById($iId)['posting_rules'], true));
            $this->assertFalse($oModule->isFan($iId, $oProfile->id()));
            $this->assertNull($oModule->isAllowedModuleActionByProfile($iId, 'bx_posts', 'post', $oProfile->id()));
        }
        finally {
            $GLOBALS['glForceCurrentProfileId'] = $mBefore;
            if ($oProfile)
                $oProfile->delete(false, true, true);
        }
    }
}
