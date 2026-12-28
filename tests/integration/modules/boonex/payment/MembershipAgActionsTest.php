<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MembershipAgActionsTest extends BxDolIntegrationTestCase
{
    private function grid(string $sObject, string $sModule)
    {
        $aOptions = BxDolGridQuery::getGridObject($sObject);
        if (!$aOptions || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
            $this->markTestSkipped("The module for $sObject is not installed.");
        }

        $sClass = $aOptions['override_class_name'];
        $oModule = BxDolModule::getInstance($sModule);
        bx_import(bx_ltrim_str($sClass, $oModule->_aModule['class_prefix']), $oModule->_aModule);
        $aOptions['engine'] = 'ag';
        $oGrid = new $sClass($aOptions);
        $this->configure($oGrid, ['_bAgRows' => true, '_bIsApi' => true]);
        return $oGrid;
    }

    private function configure($oGrid, array $aValues): void
    {
        foreach ($aValues as $sKey => $mixedValue) {
            (new ReflectionProperty($oGrid, $sKey))->setValue($oGrid, $mixedValue);
        }
    }

    private function action($oGrid, string $sName, array $aRow): array
    {
        $aAction = ['title' => $sName, 'icon_only' => 0, 'attr' => []];
        return (new ReflectionMethod($oGrid, '_getAction' . ucfirst($sName)))
            ->invoke($oGrid, 'single', $sName, $aAction, false, false, $aRow);
    }

    public function testWebPaymentActionsAndAppCallbacks(): void
    {
        $oGrid = $this->grid('bx_acl_view', 'bx_acl');
        $this->configure($oGrid, ['_iLogged' => 2, '_iOwner' => 1, '_bTypeSingle' => true, '_bTypeRecurring' => true]);
        $aSingle = ['id' => 23, 'period' => 0, 'period_unit' => '', 'price' => 20];
        $aRecurring = ['id' => 24, 'period' => 30, 'period_unit' => 'day', 'price' => 20];

        $this->assertStringContainsString('.addToCart(', $this->action($oGrid, 'buy', $aSingle)['attr']['onclick']);
        $this->assertStringContainsString('.subscribe(this,', $this->action($oGrid, 'subscribe', $aRecurring)['attr']['onclick']);
        $this->assertSame([], $this->action($oGrid, 'buy', ['price' => 0] + $aSingle));
        $this->assertSame([], $this->action($oGrid, 'subscribe', $aSingle));

        $this->configure($oGrid, ['_iLogged' => 0]);
        $this->assertStringContainsString('login', $this->action($oGrid, 'buy', $aSingle)['attr']['onclick']);
        $this->assertStringContainsString('login', $this->action($oGrid, 'subscribe', $aRecurring)['attr']['onclick']);

        $this->configure($oGrid, ['_iLogged' => 2, '_bAgRows' => false]);
        $this->assertSame('redirect', $this->action($oGrid, 'buy', $aSingle)['on_callback']);
        $this->assertSame('object', $this->action($oGrid, 'subscribe', $aRecurring)['type']);
        $this->assertSame('', $oGrid->getJsCode());

        $this->configure($oGrid, ['_bIsApi' => false]);
        $this->assertSame(1, substr_count($oGrid->getJsCode(), 'new BxPaymentCart('));
    }

    public function testContinueUsesTheSelectedSellerOnlyOnWeb(): void
    {
        $oGrid = $this->grid('bx_payment_grid_carts', 'bx_payment');
        $aRow = ['vendor_id' => 17];
        $aWeb = $this->action($oGrid, 'continue', $aRow);
        $this->assertStringContainsString('seller_id=17', $aWeb['attr']['href']);
        $this->configure($oGrid, ['_bAgRows' => false]);
        $aApp = $this->action($oGrid, 'continue', $aRow);
        $this->assertSame($aWeb['attr']['href'], $aApp['url']);
        $this->assertArrayNotHasKey('href', $aApp['attr']);
    }

    public function testCartBulkMenuUsesProviderButtons(): void
    {
        $this->grid('bx_payment_grid_cart', 'bx_payment');
        $oCart = new class extends BxPaymentGridCart {
            public function __construct()
            {
                $this->_aOptions['actions_bulk']['checkout'] = ['active' => 1, 'title' => 'Placeholder'];
            }

            protected function _getActions($sType, $sActionData = false, $isSmall = false, $isDisabled = false, $isPermanentState = false, $aRow = [])
            {
                return $sType === 'bulk' ? 'configured-provider-button' : '';
            }

            public function menu()
            {
                return $this->_agBulkMenu('test-provider-menu');
            }
        };
        $this->assertStringContainsString('configured-provider-button', $oCart->menu());
        $this->assertStringNotContainsString('Placeholder', $oCart->menu());
    }

    public function testLevelPriceAndPeriodAreTextOnWebAndStructuredInApps(): void
    {
        $oGrid = $this->grid('bx_acl_administration', 'bx_acl');
        foreach (['price' => 20, 'period' => 0] as $sKey => $iValue) {
            $oMethod = new ReflectionMethod($oGrid, '_getCell' . ucfirst($sKey));
            $aArgs = [$iValue, $sKey, ['translatable' => 0], ['period_unit' => '']];
            $this->configure($oGrid, ['_bAgRows' => true]);
            $this->assertIsString($oMethod->invoke($oGrid, ...$aArgs)['value']);
            $this->configure($oGrid, ['_bAgRows' => false]);
            $aApi = $oMethod->invoke($oGrid, ...$aArgs);
            $this->assertSame($sKey, $aApi['type']);
            $this->assertIsArray($aApi['value']);
        }
    }

    public function testActionIconsRespectTheConfiguredIconSet(): void
    {
        $oGrid = $this->grid('bx_acl_administration', 'bx_acl');
        $oMethod = new ReflectionMethod($oGrid, '_agActionIcon');
        foreach (['pencil-alt', 'remove', 'cart-plus', 'far credit-card', 'far check-square'] as $sName) {
            $sResult = $oMethod->invoke($oGrid, $sName);
            if (getParam('sys_iconset_default') === 'sys_lucide') {
                $this->assertStringContainsString('<svg', $sResult);
            } else {
                $this->assertSame(BxDolIconset::getObjectInstance()->getIconHtml($sName) ?: $sName, $sResult);
            }
        }
        foreach (['<svg></svg>', 'example.png', 'unknown-grid-action-icon'] as $sName) {
            $this->assertSame($sName, $oMethod->invoke($oGrid, $sName));
        }
    }
}
