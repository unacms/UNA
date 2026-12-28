<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class JoinRequestUrlTest extends BxDolIntegrationTestCase
{
    public function testJoinRequestsLinkToThePageWithTheMembersGrid(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        $aPages = [];
        foreach(BxDolPageQuery::getServiceBlocksWithPage('fans_table') as $aBlock) {
            $aService = unserialize($aBlock['content'], ['allowed_classes' => false]);
            if(($aService['method'] ?? '') === 'fans_table')
                $aPages[$aService['module']][] = $aBlock['uri'];
        }

        $iChecked = 0;
        foreach($aPages as $sModule => $aUris) {
            if(!$oModules->isEnabledByName($sModule))
                continue;

            $oConfig = BxDolModule::getInstance($sModule)->_oConfig;
            if(!($oConfig instanceof BxBaseModGroupsConfig))
                continue;

            $aUrls = [];
            foreach($aUris as $sUri)
                $aUrls[] = BxDolPermalinks::getInstance()->permalink('page.php?i=' . $sUri, ['profile_id' => 42]);

            $this->assertContains($oConfig->getMembersUrl(42, true), $aUrls, $sModule);
            $this->assertSame('', $oConfig->getMembersUrl(0, true));
            ++$iChecked;
        }

        if(!$iChecked)
            $this->markTestSkipped('No group-based module with a members grid is installed.');
    }

    public function testOrdinaryLinksAndFallbackWhenThereIsNoManagePage(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');

        $oConfig = clone BxDolModule::getInstance('bx_groups')->_oConfig;
        $sMembers = BxDolPermalinks::getInstance()->permalink($oConfig->CNF['URL_ENTRY_FANS'], ['profile_id' => 42]);
        $this->assertSame($sMembers, $oConfig->getMembersUrl(42));
        unset($oConfig->CNF['URL_ENTRY_MANAGE']);
        $this->assertSame($sMembers, $oConfig->getMembersUrl(42, true));
        unset($oConfig->CNF['URL_ENTRY_FANS']);
        $this->assertSame('', $oConfig->getMembersUrl(42, true));
    }
}
