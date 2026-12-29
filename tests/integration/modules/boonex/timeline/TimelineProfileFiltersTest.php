<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelineProfileFiltersTest extends BxDolIntegrationTestCase
{
    public function testAuthorFiltersFollowTheProfileCapabilityInBothViews(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName('bx_channels')) {
            $this->markTestSkipped('Timeline and Channels must be installed.');
        }

        $this->bxLoginAsAdmin();
        $iOwner = bx_get_logged_profile_id();
        $oOwner = BxDolProfile::getInstance($iOwner);
        $this->assertTrue((bool)bx_srv($oOwner->getModule(), 'act_as_profile'));
        $aChannel = bx_srv('bx_channels', 'entity_add_forcedly', [$iOwner, [
            'channel_name' => 'memories' . bin2hex(random_bytes(5)),
            'cf' => 1
        ]]);
        $this->assertNotEmpty($aChannel['content']['id']);
        $iChannel = (int)$aChannel['content']['id'];

        $bSetQuery = !isset($_SERVER['QUERY_STRING']);
        $_SERVER['QUERY_STRING'] ??= ''; // Live updates read the page query during HTML rendering.
        try {
            $aPost = bx_srv('bx_channels', 'get_timeline_post', [[
                'id' => 0, 'owner_id' => 0, 'type' => 'bx_channels', 'action' => 'added',
                'object_id' => $iChannel, 'object_owner_id' => 0, 'object_privacy_view' => BX_DOL_PG_ALL,
                'content' => '', 'title' => '', 'description' => '', 'date' => time()
            ]]);
            $this->assertTrue($aPost['content']['context_card']);
            $this->assertArrayNotHasKey('members', $aPost['content']);

            $oTimeline = BxDolModule::getInstance('bx_timeline');
            foreach (['timeline' => 'serviceGetBlockViewProfile', 'outline' => 'serviceGetBlockViewProfileOutline'] as $sView => $sMethod) {
                $aContext = $oTimeline->$sMethod('bx_channels', $iChannel);
                $aPersonal = $oTimeline->$sMethod($oOwner->getModule(), $oOwner->getContentId());
                $sContext = $aContext['menu']->getCode();
                $sPersonal = $aPersonal['menu']->getCode();
                foreach (['-view-all', '-get-rss'] as $sSuffix) {
                    $this->assertStringContainsString('id="' . $sView . $sSuffix . '"', $sContext);
                }
                foreach (['-view-owner', '-view-other'] as $sSuffix) {
                    $sId = 'id="' . $sView . $sSuffix . '"';
                    $this->assertStringContainsString($sId, $sPersonal);
                    $this->assertStringNotContainsString($sId, $sContext);
                }
            }
        } finally {
            if ($bSetQuery) {
                unset($_SERVER['QUERY_STRING']);
            }
            bx_srv('bx_channels', 'delete_entity', [$iChannel]);
        }
    }
}
