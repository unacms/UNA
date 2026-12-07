<?php

/**
 * 1. BxBaseMenuSubmenu::getPageCoverParams() ignores the sys_site/home item (matching isVisible()),
 *    so standalone pages whose submenu falls back to Home (such as /payment-orders) keep their own
 *    page title ("Orders") instead of rendering "Home".
 * 2. BxBaseMenu::getCodeAPI() exposes the item's `selected` boolean so block header switchers
 *    (such as Processed / Pending on /payment-orders) can highlight the server-selected tab.
 */
class MenuSubmenuCoverParamsAndApiSelectedTest extends BxDolTestCase
{
    public function testSubmenuCoverParamsIgnoresSysSiteHome(): void
    {
        $oSubmenu = new class ([
            'object' => 'sys_site_submenu',
            'title_public' => '',
            'config_api' => '',
            'persistent' => 0,
            'template' => 'menu_horizontal.html',
            'active' => 1,
            'menu_items' => [
                [
                    'id' => 1,
                    'set_name' => 'sys_site',
                    'module' => 'system',
                    'name' => 'home',
                    'title' => 'Home',
                    'link' => '',
                    'icon' => 'house',
                    'submenu_object' => 'sys_account_dashboard',
                    'visible_for_levels' => BX_DOL_INT_MAX,
                    'active' => 1,
                ],
            ],
        ], BxDolTemplate::getInstance()) extends BxTemplMenuSubmenu {
            public function getSelectedMenuItem()
            {
                return [
                    'set_name' => 'sys_site',
                    'name' => 'home',
                    'title' => 'Home',
                    'link' => '',
                    'icon' => 'house',
                ];
            }
        };

        $this->assertSame('', $oSubmenu->getPageCoverParams());
    }

    public function testSubmenuCoverParamsKeepsRealSectionTitle(): void
    {
        $oSubmenu = new class ([
            'object' => 'sys_site_submenu',
            'title_public' => '',
            'config_api' => '',
            'persistent' => 0,
            'template' => 'menu_horizontal.html',
            'active' => 1,
            'menu_items' => [],
        ], BxDolTemplate::getInstance()) extends BxTemplMenuSubmenu {
            public function getSelectedMenuItem()
            {
                return [
                    'set_name' => 'sys_site',
                    'name' => 'discussions-home',
                    'title' => 'Discussions',
                    'link' => 'page.php?i=discussions-home',
                    'icon' => '',
                ];
            }
        };

        $aParams = $oSubmenu->getPageCoverParams();
        $this->assertIsArray($aParams);
        $this->assertSame('Discussions', $aParams['title']);
    }

    public function testMenuApiItemsExposeSelectedFlag(): void
    {
        $oMenu = new class ([
            'object' => 'bx_payment_menu_orders_submenu',
            'title_public' => '',
            'config_api' => '',
            'persistent' => 0,
            'template' => 'menu_inline.html',
            'menu_items' => [
                [
                    'id' => 1,
                    'module' => 'bx_payment',
                    'name' => 'orders-processed',
                    'title' => 'Processed',
                    'link' => 'page.php?i=payment-orders&type=processed',
                    'onclick' => '',
                    'target' => '',
                    'icon' => '',
                    'addon' => '',
                    'submenu_object' => '',
                    'visible_for_levels' => BX_DOL_INT_MAX,
                    'active' => 1,
                    'active_api' => 1,
                ],
                [
                    'id' => 2,
                    'module' => 'bx_payment',
                    'name' => 'orders-pending',
                    'title' => 'Pending',
                    'link' => 'page.php?i=payment-orders&type=pending',
                    'onclick' => '',
                    'target' => '',
                    'icon' => '',
                    'addon' => '',
                    'submenu_object' => '',
                    'visible_for_levels' => BX_DOL_INT_MAX,
                    'active' => 1,
                    'active_api' => 1,
                ],
            ],
        ], BxDolTemplate::getInstance()) extends BxTemplMenu {
            public function enableApi(): void
            {
                $this->_bIsApi = true;
            }
        };

        $oMenu->enableApi();
        $oMenu->setSelected('bx_payment', 'orders-pending');
        $aItems = $oMenu->getCodeAPI()['items'];

        $this->assertCount(2, $aItems);
        $this->assertFalse($aItems[0]['selected']);
        $this->assertTrue($aItems[1]['selected']);
    }
}
