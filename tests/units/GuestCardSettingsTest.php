<?php

class GuestCardSettingsTest extends BxDolTestCase
{
    public function testGuestCardHonoursSiteOrderVisibilityAndProfileAccess(): void
    {
        $oMenu = new class extends BxBaseModProfileMenuSnippetMeta {
            public function __construct()
            {
                $this->_bContentPublic = true;
                $this->_oContentProfile = new stdClass();
                $this->_oModule = (object)['_oConfig' => (object)['CNF' => []]];
                $this->_aObject = ['menu_items' => [
                    'subscribers' => ['active' => 1, 'active_api' => 0],
                    'friends' => ['active' => 0, 'active_api' => 1],
                    'members' => ['active' => 1, 'active_api' => 0],
                    'date' => ['active' => 1],
                ]];
            }

            public function hideMembers(): void
            {
                $this->_aObject['menu_items']['members']['hidden_on_cxt'] = 'all';
                $this->_oModule->_oConfig->CNF['T']['txt_unit_view'] = '_sys_profile_unit_view';
            }
        };

        $this->assertSame(['counts' => ['followers', 'members'], 'show_view' => false], $oMenu->getGuestCardOptions());
        $oMenu->hideMembers();
        $this->assertSame(['counts' => ['followers'], 'show_view' => true], $oMenu->getGuestCardOptions());
        $oMenu->setContentPublic(false);
        $this->assertSame([], $oMenu->getGuestCardOptions()['counts']);
    }
}
