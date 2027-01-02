<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class FriendsBlockCountTest extends BxDolIntegrationTestCase
{
    public function testBlockCountsConfirmedFriendsBeyondThePreview(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $aProfiles = BxDolProfileQuery::getInstance()->getProfilesByAccount($this->bxAccount()->id());
        $aPeople = array_filter($aProfiles, static fn($a) => $a['type'] === 'bx_persons');
        if(!$aPeople)
            $this->markTestSkipped('The test account has no personal profile.');

        $aPerson = reset($aPeople);
        $iProfile = (int)$aPerson['id'];
        $iContent = (int)$aPerson['content_id'];
        $oModule = BxDolModule::getInstance('bx_persons');
        $oPage = BxDolPage::getObjectInstance('sys_home');
        $oService = new ReflectionMethod($oPage, '_getBlockService');
        $aBlock = [
            'id' => 900001,
            'title' => '_bx_persons_page_block_title_profile_friends',
            'content' => BxDolService::getSerializedService('bx_persons', 'profile_friends', [$iContent]),
        ];

        $oReal = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $oFriends = new class($oReal, $iProfile) {
            public array $aCounts = [];
            public bool $bEmpty = false;
            public function __construct(private $oReal, private int $iProfile) {}
            public function getConnectionsAsArray(...$aArgs) { return $this->bEmpty ? [] : [$this->iProfile]; }
            public function getConnectedContentCount($iId, $bMutual = false)
            {
                $this->aCounts[] = [(int)$iId, $bMutual];
                return 37;
            }
            public function __call($sName, $aArgs) { return $this->oReal->$sName(...$aArgs); }
        };

        $sKey = 'BxTemplConnection!sys_profiles_friends';
        $aPrevious = BxDolPage::getBlockProcessing();
        try {
            $GLOBALS['bxDolClasses'][$sKey] = $oFriends;
            BxDolPage::unsetBlockProcessing();
            $this->assertIsString($oModule->serviceProfileFriends($iContent));
            $this->assertSame([], $oFriends->aCounts);

            $aResult = $oService->invoke($oPage, $aBlock);
            $this->assertNotEmpty($aResult['content']);
            $this->assertSame(_t('_sys_template_mixed_mask', _t($aBlock['title']), 37), $aResult['title']);
            $this->assertSame([[$iProfile, true]], $oFriends->aCounts);

            $oFriends->bEmpty = true;
            BxDolPage::setBlockProcessing($aBlock);
            $this->assertFalse($oModule->serviceProfileFriends($iContent));
            $this->assertCount(1, $oFriends->aCounts);
        }
        finally {
            BxDolPage::setBlockProcessing($aPrevious);
            $GLOBALS['bxDolClasses'][$sKey] = $oReal;
        }
    }
}
