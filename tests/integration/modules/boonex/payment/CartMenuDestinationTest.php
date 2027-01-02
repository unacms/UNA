<?php

class CartMenuDestinationTest extends BxDolIntegrationTestCase
{
    private const SUBMENU = 'bx_payment_menu_cart_submenu';

    public function testCartDestinationFollowsSellerModeWithoutRewritingStudio(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not installed.');

        $this->bxLoginAsUser();
        $oPayment = BxDolModule::getInstance('bx_payment');
        $oConfig = $oPayment->_oConfig;
        $bSingle = $oConfig->isSingleSeller();
        $oLinks = BxDolPermalinks::getInstance();
        $sHistory = $oLinks->permalink($oConfig->CNF['URL_HISTORY']);
        $sKey = 'BxDolMenu!' . self::SUBMENU;
        $oPrevious = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        try {
            foreach ([false, true, false] as $bMode) {
                $this->bxSetProtected($oConfig, '_bSingleSeller', $bMode);
                unset($GLOBALS['bxDolClasses'][$sKey]);
                $oMenu = BxDolMenu::getObjectInstance(self::SUBMENU);
                // The site submenu checks visibility first, priming the menu's stored items.
                $this->assertTrue($oMenu->isVisible());
                $sExpected = $oLinks->permalink($oConfig->CNF[$bMode ? 'URL_CART' : 'URL_CARTS']);
                $aRows = $oMenu->getQueryObject()->getMenuItems();
                $aSite = array_column($oMenu->getMenuItems(), 'link', 'name');
                $this->assertSame($sExpected, $aSite['cart']);
                $this->assertSame($sHistory, $aSite['cart-history']);
                if (!empty($aRows['cart']['active_api'])) {
                    $aApp = array_column($oMenu->getMenuItemsForApps(), 'link', 'name');
                    $this->assertSame($sExpected, $aApp['cart']);
                }
                $this->assertSame($aRows, $oMenu->getQueryObject()->getMenuItems());

                if (BxDolPayments::getInstance()->getActive() === 'bx_payment') {
                    $oAccount = clone BxDolMenu::getObjectInstance('sys_account_notifications');
                    $aObject = $this->bxGetProtected($oAccount, '_aObject');
                    unset($aObject['menu_items']);
                    $this->bxSetProtected($oAccount, '_aObject', $aObject);
                    $aAccount = array_column($oAccount->getMenuItems(), 'link', 'name');
                    $aCart = $oAccount->getQueryObject()->getMenuItems()['cart'];
                    $bStock = $aCart['link'] === $oConfig->CNF['URL_CARTS'];
                    $this->assertSame($bStock ? 'cart.php' : $oLinks->permalink($aCart['link']), $aAccount['cart']);
                    if ($bStock && !empty($aCart['active_api'])) {
                        $aAccountApp = array_column($oAccount->getMenuItemsForApps(), 'link', 'name');
                        $this->assertSame($sExpected, $aAccountApp['cart']);
                    }
                }
            }

            $this->bxSetProtected($oConfig, '_bSingleSeller', true);
            unset($GLOBALS['bxDolClasses'][$sKey]);
            $oMenu = BxDolMenu::getObjectInstance(self::SUBMENU);
            $aRows['cart']['link'] = 'page.php?i=operator-checkout';
            $oQuery = $this->createStub(BxDolMenuQuery::class);
            $oQuery->method('getMenuItems')->willReturn($aRows);
            $this->bxSetProtected($oMenu, '_oQuery', $oQuery);
            $aSite = array_column($oMenu->getMenuItems(), 'link', 'name');
            $this->assertSame($oLinks->permalink($aRows['cart']['link']), $aSite['cart']);
        } finally {
            $this->bxSetProtected($oConfig, '_bSingleSeller', $bSingle);
            if ($oPrevious)
                $GLOBALS['bxDolClasses'][$sKey] = $oPrevious;
            else
                unset($GLOBALS['bxDolClasses'][$sKey]);
        }
    }
}
