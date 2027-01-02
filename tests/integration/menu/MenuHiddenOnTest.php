<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MenuHiddenOnTest extends BxDolIntegrationTestCase
{
    private function menu(int $mask): BxBaseMenu
    {
        $object = BxDolMenuQuery::getMenuObject('sys_footer');
        $object['template'] = 'menu_vertical.html';
        $object['cache'] = 'off';
        $object['hidden_on'] = $mask;
        $object['menu_items'] = [
            ['id' => 1, 'name' => 'first', 'title' => '_Home', 'link' => '/', 'icon' => '', 'hidden_on' => 2],
            ['id' => 2, 'name' => 'second', 'title' => '_Home', 'link' => '/', 'icon' => '', 'hidden_on' => 0],
            ['id' => 3, 'name' => 'web', 'title' => '_Home', 'link' => '/', 'icon' => '', 'active_api' => 0],
        ];
        return new BxTemplMenu($object, BxDolTemplate::getInstance());
    }

    public function testItemsInheritOnlyTheirMenuRestrictions(): void
    {
        $menu = $this->menu(1 | 8);
        $items = $menu->getMenuItemsForApps();
        $this->assertSame(['first', 'second'], array_column($items, 'name'));
        $this->assertSame(['phone', 'tablet', 'mobile-app'], $items[0]['hidden_on']);
        $this->assertSame(['phone', 'mobile-app'], $items[1]['hidden_on']);
        $this->assertSame($items, $menu->getMenuItemsForApps());

        $other = $this->menu(0)->getMenuItemsForApps();
        $this->assertSame(['tablet'], $other[0]['hidden_on']);
        $this->assertFalse($other[1]['hidden_on']);
        $this->assertSame([], $this->menu(4)->getOutlineAPI()['items']);
    }

    public function testSiteHidesTheBarAndIndividuallyRenderedItems(): void
    {
        $menu = $this->menu(1);
        $html = $menu->getCode();
        $this->assertStringContainsString('contents bx-def-media-phone-hide', $html);
        $this->assertStringContainsString('bx-def-media-tablet-hide', $html);
        $items = $menu->getMenuItems();
        $this->assertStringContainsString('bx-def-media-phone-hide', $items[1]['class_add']);
        $this->assertStringNotContainsString('bx-def-media-tablet-hide', $items[1]['class_add']);
        $this->assertStringNotContainsString('contents bx-def-media-', $this->menu(0)->getCode());
    }

    public function testStudioReadsSettingsAndChangesInvalidateTheNavigationCache(): void
    {
        $db = BxDolDb::getInstance();
        $row = $db->getRow("SELECT id, hidden_on, section_nav, section_nav_small FROM sys_objects_menu WHERE object = 'sys_account_settings_submenu'");
        $this->assertNotEmpty($row);
        $params = ['id' => $row['id']];
        $mask = (int)$row['hidden_on'] ^ 4;
        $before = BxDolMenuQuery::getNavigationFingerprint();
        try {
            $db->query("UPDATE sys_objects_menu SET hidden_on = :mask WHERE id = :id", $params + ['mask' => $mask]);
            $studio = new BxDolStudioNavigationQuery();
            $edit = [];
            $studio->getMenus(['type' => 'by_id', 'value' => $row['id']], $edit, false);
            $this->assertSame($mask, (int)$edit['hidden_on']);
            $this->assertSame($row['section_nav'], $edit['section_nav']);
            $this->assertSame($row['section_nav_small'], $edit['section_nav_small']);
            $this->assertNotSame($before, BxDolMenuQuery::getNavigationFingerprint());
        } finally {
            $db->query("UPDATE sys_objects_menu SET hidden_on = :mask WHERE id = :id", $params + ['mask' => $row['hidden_on']]);
        }
    }
}
