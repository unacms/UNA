<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MenuLiveCountersTest extends BxDolIntegrationTestCase
{
    public function testCounterTargetsUseTheConfiguredSet(): void
    {
        $this->bxLoginAsAdmin();
        $menu = BxDolMenuQuery::getMenuObject('sys_site_in_panel');
        $targets = [
            'mi_child' => ['menu_object' => $menu['object'], 'menu_item' => 'inbox'],
            'mi_parent' => ['menu_object' => 'sys_toolbar_member', 'menu_set' => 'explicit_set'],
        ];
        $updates = BxDolLiveUpdates::getInstance();
        $data = $this->bxCallProtected($updates, 'withMenuSets', $targets);
        $this->assertSame($menu['set_name'], $data['mi_child']['menu_set']);
        $this->assertSame($targets['mi_parent'], $data['mi_parent']);
        $this->assertSame([], $this->bxCallProtected($updates, 'withMenuSets', []));
    }

    public function testStudioSetKeepsCounterIdentityInAnotherMenu(): void
    {
        $this->bxLoginAsAdmin();
        $config = BxDolMenuQuery::getMenuObject('sys_account_notifications');
        $config['object'] = 'test_mirror';
        $menu = new BxTemplMenu($config, BxDolTemplate::getInstance());
        $menu->setDisplayAddons(true);
        $items = $menu->getMenuItems();
        $counters = 0;
        foreach ($items as $item) {
            if (empty($item['addon']))
                continue;

            ++$counters;
            $this->assertStringContainsString('bx-menu-live-set-' . $config['set_name'], $item['class_add']);
            $this->assertStringContainsString('bx-menu-live-item-' . $item['name'], $item['class_add']);
        }
        $this->assertGreaterThan(0, $counters);

        $menu->setDisplayAddons(false);
        foreach ($menu->getMenuItems() as $item)
            $this->assertStringNotContainsString('bx-menu-live-set-', $item['class_add']);
    }
}
