<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MembershipGridBuyTest extends BxDolIntegrationTestCase
{
    private function buy(array $aRequest, array $aResults, array $aExpectedIds, bool $bMember = true, string $sUrl = '/payment-cart?seller_id=4'): array
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl')) {
            $this->markTestSkipped('Paid Levels is not installed.');
        }

        $oModule = BxDolModule::getInstance('bx_acl');
        bx_import('GridView', $oModule->_aModule);
        $oGrid = new BxAclGridView(BxDolGridQuery::getGridObject('bx_acl_view'));
        $oPayments = $this->createMock(BxDolPayments::class);
        $aAdded = [];
        $oPayments->expects($this->exactly(count($aExpectedIds)))->method('addToCart')
            ->willReturnCallback(function ($iOwner, $sModule, $iId, $iCount) use (&$aAdded, &$aResults) {
                $this->assertSame([4, 'bx_acl', 1], [$iOwner, $sModule, $iCount]);
                $aAdded[] = $iId;
                return array_shift($aResults);
            });
        $oPayments->method('getCartUrl')->with(4)->willReturn($sUrl);
        foreach (['_iLogged' => $bMember ? 2 : 0, '_iOwner' => 4, '_oPayment' => $oPayments, '_bIsApi' => false] as $sName => $mixedValue) {
            (new ReflectionProperty($oGrid, $sName))->setValue($oGrid, $mixedValue);
        }

        $aBefore = $_GET;
        $_GET = $aRequest;
        ob_start();
        try {
            $oGrid->performActionBuy();
            $aResponse = json_decode(ob_get_contents(), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
            $_GET = $aBefore;
        }
        $this->assertSame($aExpectedIds, $aAdded);
        return $aResponse;
    }

    public function testRejectsTheWholeInvalidSelectionBeforeChangingTheCart(): void
    {
        $this->assertSame([], $this->buy(['id' => '23'], [], [], false));
        $this->assertSame([], $this->buy([], [], []));
        $this->assertSame([], $this->buy(['id' => '23abc'], [], []));
        foreach ([['23', '24x'], ['23', '23'], ['23', ['24']], [0], [-1]] as $aIds) {
            $this->assertSame([], $this->buy(['ids' => $aIds], [], []));
        }
    }

    public function testBuyRedirectsToSellerOnlyOnSuccess(): void
    {
        $aRedirect = ['redirect' => '/payment-cart?seller_id=4'];
        $this->assertSame($aRedirect, $this->buy(['id' => '23'], [['code' => 0]], [23]));
        $this->assertSame($aRedirect, $this->buy(['ids' => ['23', '24']], [['code' => 0], ['code' => '0']], [23, 24]));
        $this->assertSame(['msg' => 'Payment unavailable'],
            $this->buy(['ids' => ['23', '24']], [['code' => 5, 'message' => 'Payment unavailable']], [23]));
        $aError = ['msg' => _t('_sys_txt_error_occured')];
        $this->assertSame($aError, $this->buy(['id' => '23'], [[]], [23]));
        $this->assertSame($aError, $this->buy(['id' => '23'], [['code' => 0]], [23], true, ''));
    }
}
