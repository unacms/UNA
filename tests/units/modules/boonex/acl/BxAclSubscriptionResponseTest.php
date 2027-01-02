<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class BxAclSubscriptionResponseTest extends BxDolTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testFreeLevelChangeEmitsOneResponseAndOnlyReloadsOnSuccess(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl'))
            $this->markTestSkipped('Paid Levels is not installed.');

        BxDolModule::getInstance('bx_acl');
        bx_import('GridView', 'bx_acl');
        $oGrid = new class extends BxAclGridView {
            public int $iChanges = 0;
            public int $iReloads = 0;

            public function __construct()
            {
                $this->_bIsApi = false;
                $this->_iLogged = 1;
                $this->_iOwner = 1;
                $this->_oPayment = $this;
                $this->_oModule = (object)['_oDb' => $this, '_oConfig' => $this];
            }

            public function getId()
            {
                return 23;
            }

            protected function _getIds()
            {
                return [17];
            }

            public function getPrices($aParams)
            {
                return ['id' => 17, 'price' => 0];
            }

            public function getClientSubscription($iUser, $iOwner, $iModule)
            {
                return ['pending_id' => 7];
            }

            public function changeSubscription($iPending, $iPrice, $iQuantity)
            {
                return $this->iChanges++ === 0 ? ['code' => 1, 'message' => 'error'] : ['code' => 0, 'message' => 'changed'];
            }

            public function getCode($isDisplayHeader = true)
            {
                $this->iReloads++;
                return 'updated';
            }
        };

        foreach ([['msg' => 'error'], ['msg' => 'changed', 'grid' => 'updated', 'blink' => 17]] as $i => $aExpected) {
            ob_start();
            try {
                $oGrid->performActionChoose();
                $sResponse = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $this->assertEquals($aExpected, json_decode($sResponse, true, 512, JSON_THROW_ON_ERROR));
            $this->assertSame($i, $oGrid->iReloads);
        }
    }
}
