<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GroupVisibilityPermissionsTest extends BxDolIntegrationTestCase
{
    public static function visibilities(): array
    {
        return [
            ['bx_groups', 'c', 's'],
            ['bx_groups', 's', 'c'],
            ['bx_spaces', 'c', 's'],
            ['bx_spaces', 's', 'c'],
        ];
    }

    #[DataProvider('visibilities')]
    public function testCreationAndChangesRespectMembership(string $sModule, string $sDenied, string $sAllowed): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');

        $this->bxLoginAsUser();
        $oModule = BxDolModule::getInstance($sModule);
        $aConfig = $oModule->_oConfig->CNF;
        $sObject = $aConfig['OBJECT_FORM_ENTRY'];
        $sAdd = $aConfig['OBJECT_FORM_ENTRY_DISPLAY_ADD'];
        $sEdit = $aConfig['OBJECT_FORM_ENTRY_DISPLAY_EDIT'];
        $sField = $aConfig['FIELD_ALLOW_VIEW_TO'];
        $oAcl = BxDolAcl::getInstance();
        $iLevel = $oAcl->getMemberMembershipInfo(bx_get_logged_profile_id())['id'];
        $iAction = $oAcl->getMembershipActionId($aConfig['ACL_CREATE_BY_VISIBILITY'][$sDenied], $sModule);
        $this->assertGreaterThan(0, $iAction);

        $oDb = new GroupVisibilityFixtureDb();
        $aGrant = $oDb->grant($iLevel, $iAction);
        $this->assertNotEmpty($aGrant);
        $iId = 0;
        try {
            $oDb->revoke($iLevel, $iAction);
            BxDolForm::unSetObjectInstance($sObject, $sAdd);
            $oAdd = BxTemplFormView::getObjectInstance($sObject, $sAdd);
            $oAdd->initChecker([$sField => $sDenied]);
            $aChoices = array_column($oAdd->aInputs[$sField]['values'], 'key');
            $this->assertNotContains($sDenied, $aChoices);
            $this->assertContains($sAllowed, $aChoices);
            $this->assertSame('', $oAdd->aInputs[$sField]['value']);
            $this->assertFalse($oAdd->insert([$sField => $sDenied]));
            $this->assertNotEmpty($oAdd->aInputs[$sField]['error']);

            $iId = $oDb->createEntry($aConfig, $sModule, $sAllowed);
            $this->assertGreaterThan(0, $iId);
            BxDolForm::unSetObjectInstance($sObject, $sEdit);
            $oEdit = BxTemplFormView::getObjectInstance($sObject, $sEdit);
            $oEdit->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
            $oEdit->initChecker($oModule->_oDb->getContentInfoById($iId), [$sField => $sDenied, 'do_submit' => '1']);
            $this->assertTrue($oEdit->isSubmitted());
            $this->assertFalse($oEdit->isValid());
            $this->assertNotEmpty($oEdit->aInputs[$sField]['error']);
            $this->assertFalse($oEdit->update($iId));
            $this->assertSame($sAllowed, $oModule->_oDb->getContentInfoById($iId, true)[$sField]);

            // A member can keep an existing restricted audience after a downgrade.
            $oDb->setAudience($aConfig, $iId, $sDenied);
            BxDolForm::unSetObjectInstance($sObject, $sEdit);
            $oEdit = BxTemplFormView::getObjectInstance($sObject, $sEdit);
            $oEdit->initChecker($oModule->_oDb->getContentInfoById($iId, true));
            $this->assertContains($sDenied, array_column($oEdit->aInputs[$sField]['values'], 'key'));
            $this->assertSame($sDenied, $oEdit->aInputs[$sField]['value']);
        } finally {
            $oDb->restore($aGrant);
            if ($iId)
                $oDb->deleteEntry($aConfig, $sModule, $iId);
            BxDolForm::unSetObjectInstance($sObject, $sAdd);
            BxDolForm::unSetObjectInstance($sObject, $sEdit);
        }
    }
}

class GroupVisibilityFixtureDb extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }

    public function grant($iLevel, $iAction)
    {
        return $this->getRow("SELECT * FROM sys_acl_matrix WHERE IDLevel = :l AND IDAction = :a", ['l' => $iLevel, 'a' => $iAction]);
    }

    public function revoke($iLevel, $iAction)
    {
        $this->query("DELETE FROM sys_acl_matrix WHERE IDLevel = :l AND IDAction = :a", ['l' => $iLevel, 'a' => $iAction]);
        $this->cleanMemoryAll();
    }

    public function restore($aGrant)
    {
        $this->query("INSERT INTO sys_acl_matrix SET " . $this->arrayToSQL($aGrant));
        $this->cleanMemoryAll();
    }

    public function createEntry($aConfig, $sModule, $sAudience)
    {
        $this->query("INSERT INTO `{$aConfig['TABLE_ENTRIES']}` SET " . $this->arrayToSQL([
            'author' => bx_get_logged_profile_id(),
            $aConfig['FIELD_TITLE'] => 'Visibility test',
            $aConfig['FIELD_TEXT'] => 'Visibility test',
            'allow_view_to' => $sAudience,
        ]));
        $iId = (int)$this->lastId();
        $this->query("INSERT INTO sys_profiles SET " . $this->arrayToSQL([
            'account_id' => BxDolAccount::getInstance()->id(),
            'type' => $sModule,
            'content_id' => $iId,
            'status' => 'active',
        ]));
        return $iId;
    }

    public function setAudience($aConfig, $iId, $sAudience)
    {
        $this->cleanMemoryAll();
        $this->query("UPDATE `{$aConfig['TABLE_ENTRIES']}` SET allow_view_to = :v WHERE id = :id", ['v' => $sAudience, 'id' => $iId]);
    }

    public function deleteEntry($aConfig, $sModule, $iId)
    {
        $this->query("DELETE FROM sys_profiles WHERE type = :m AND content_id = :id", ['m' => $sModule, 'id' => $iId]);
        $this->query("DELETE FROM `{$aConfig['TABLE_ENTRIES']}` WHERE id = :id", ['id' => $iId]);
    }
}
