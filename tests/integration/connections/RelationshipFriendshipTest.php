<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RelationshipFriendshipTest extends BxDolIntegrationTestCase
{
    private const OPTION = 'sys_relations_require_friendship';

    public function testConfirmedFriendshipIsTheDefaultForRequestsAndConfirmation(): void
    {
        $this->assertSame('on', getParam(self::OPTION));
        $this->assertNotSame('_adm_stg_cpt_option_' . self::OPTION, _t('_adm_stg_cpt_option_' . self::OPTION));
        $oRelations = BxDolConnection::getObjectInstance('sys_profiles_relations');
        $sKey = 'BxTemplConnection!sys_profiles_friends';
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $bConfirmed = false;
        $oStub = $this->createStub(BxDolConnection::class);
        $oStub->method('isConnected')->willReturnCallback(static function ($iFrom, $iTo, $bMutual) use (&$bConfirmed) {
            return !$bMutual || $bConfirmed;
        });

        try {
            $GLOBALS['bxDolClasses'][$sKey] = $oStub;
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConnectCustom(1, 2));
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConnectCustom(1, 2, false, false, true));
            $bConfirmed = true;
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConnectCustom(1, 2));
        }
        finally {
            $GLOBALS['bxDolClasses'][$sKey] = $oFriends;
        }
    }

    public function testOnlyFriendshipIsOptional(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('People is not installed.');

        $this->bxLoginAsAdmin();
        $iFrom = bx_get_logged_profile_id();
        $iTo = (int)BxDolDb::getInstance()->getOne("SELECT id FROM sys_profiles WHERE type = 'bx_persons' AND status = 'active' AND id <> :viewer ORDER BY id DESC LIMIT 1", ['viewer' => $iFrom]);
        if(!$iTo)
            $this->markTestSkipped('No second person installed.');

        $oRelations = BxDolConnection::getObjectInstance('sys_profiles_relations');
        $aOriginal = [];
        foreach([self::OPTION, 'sys_relations_enable', 'sys_relations'] as $sName)
            $aOriginal[$sName] = getParam($sName);

        try {
            setParam('sys_relations_enable', 'on');
            setParam('sys_relations', 'bx_persons_bx_persons');
            setParam(self::OPTION, 'on');
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedAddConnection($iFrom, $iTo));
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConfirmConnection($iFrom, $iTo));

            setParam(self::OPTION, '');
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConnect($iFrom, $iTo));
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedAddConnection($iFrom, $iTo));
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedConfirmConnection($iFrom, $iTo));
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedAddConnection($iFrom, $iFrom));

            setParam('sys_relations', '');
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedAddConnection($iFrom, $iTo));
            setParam('sys_relations', 'bx_persons_bx_persons');
            setParam('sys_relations_enable', '');
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oRelations->checkAllowedAddConnection($iFrom, $iTo));
        }
        finally {
            foreach($aOriginal as $sName => $sValue)
                setParam($sName, $sValue);
        }
    }
}
