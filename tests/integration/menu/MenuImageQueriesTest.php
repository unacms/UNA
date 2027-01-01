<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MenuImageQueriesTest extends BxDolIntegrationTestCase
{
    private function item(int $iId, string $sIcon): array
    {
        return [
            'id' => $iId, 'name' => 'sample' . $iId, 'title' => '_sys_menu_item_title_home',
            'icon' => $sIcon, 'icon_only' => 1, 'module' => 'system', 'set_name' => 'sys_site',
            'link' => 'index.php', 'onclick' => '', 'addon' => '', 'target' => '', 'markers' => '',
            'submenu_object' => '', 'visible_for_levels' => 2147483647, 'visibility_custom' => '',
            'active' => 1, 'active_api' => 1, 'hidden_on' => 0, 'hidden_on_cxt' => '',
            'hidden_on_pt' => 0, 'hidden_on_col' => 0, 'primary' => 0, 'config_api' => '',
        ];
    }

    private function menu(array $aItems): BxTemplMenu
    {
        return new BxTemplMenu(['cache' => 'off', 'menu_items' => $aItems] + BxDolMenuQuery::getMenuObject('sys_site'));
    }

    public function testImageQueriesAreBoundedOnSiteAndInApps(): void
    {
        $aIcons = $aPlain = [];
        for ($i = 1; $i <= 24; $i++) {
            $aIcons[] = $this->item($i, (string)(2147483000 + $i));
            $aPlain[] = $this->item($i, 'house');
        }
        foreach (['getMenuItems', 'getMenuItemsForApps'] as $sMethod) {
            $oPlain = $this->menu($aPlain);
            $oImages = $this->menu($aIcons);
            // Warm the common menu, language and storage configuration first.
            $oPlain->$sMethod();
            $oImages->$sMethod();
            $iStart = BxDolDb::getQueriesCounter();
            $oPlain->$sMethod();
            $iPlain = BxDolDb::getQueriesCounter() - $iStart;
            $iStart = BxDolDb::getQueriesCounter();
            $aItems = $oImages->$sMethod();
            $this->assertSame($iPlain + 1, BxDolDb::getQueriesCounter() - $iStart, $sMethod);
            $this->assertCount(24, $aItems);
            $this->assertSame(0, (int)$aItems[0]['icon_only'], 'A missing upload keeps its text fallback.');
        }
    }

    public function testHiddenImagesAndThrowingRenderersLeaveNoFileRowsBehind(): void
    {
        $aItems = [
            ['active' => 0, 'active_api' => 0] + $this->item(1, '2147483001'),
            ['visible_for_levels' => 0] + $this->item(2, '2147483002'),
        ];
        $oHidden = $this->menu($aItems);
        $oHidden->getMenuItems();
        $iStart = BxDolDb::getQueriesCounter();
        $this->assertSame([], $oHidden->getMenuItems());
        $this->assertSame($iStart, BxDolDb::getQueriesCounter());

        $aConfig = ['menu_items' => [$this->item(1, '2147483001'), $this->item(2, '2147483002')]];
        $oMenu = new class($aConfig + BxDolMenuQuery::getMenuObject('sys_site'), false) extends BxTemplMenu {
            protected function _getMenuIcon($a)
            {
                throw new RuntimeException('menu icon test');
            }
        };

        $oScopes = new ReflectionProperty(BxDolStorageQuery::class, '_aFileRowsScopes');
        $iOuter = BxDolStorageQuery::openFileRowsScope();
        try {
            $aBefore = $oScopes->getValue();
            try {
                $oMenu->getMenuItems();
                $this->fail('The renderer should have thrown.');
            } catch (RuntimeException $oError) {
                $this->assertSame('menu icon test', $oError->getMessage());
            }
            $this->assertSame($aBefore, $oScopes->getValue());
        } finally {
            BxDolStorageQuery::closeFileRowsScope($iOuter);
        }
    }

    public function testNestedIconsKeepTheirUrlsAndVisibility(): void
    {
        $oStorage = BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES);
        $sPath = BX_DIRECTORY_PATH_TMP . uniqid('menu-image-') . '.svg';
        $iId = 0;
        try {
            copy(BX_DIRECTORY_PATH_ROOT . 'template/images/account.svg', $sPath);
            $iId = (int)$oStorage->storeFileFromPath($sPath, false, 0);
            $this->assertGreaterThan(0, $iId);
            $sUrl = $oStorage->getFileUrlById($iId);
            $this->assertNotEmpty($sUrl);
            $aParent = $this->item(1, (string)$iId);
            $aParent['subitems'] = [
                $this->item(2, (string)$iId),
                ['active_api' => 0] + $this->item(3, (string)$iId),
                ['visible_for_levels' => 0] + $this->item(4, (string)$iId),
            ];
            $oMenu = $this->menu([$aParent]);
            $this->bxSetProtected($oMenu, '_isMultilevel', true, BxDolMenu::class);
            $oMenu->getMenuItemsForApps();
            $iStart = BxDolDb::getQueriesCounter();
            $aItems = $oMenu->getMenuItemsForApps();
            $this->assertSame(1, BxDolDb::getQueriesCounter() - $iStart);
            $this->assertCount(1, $aItems[0]['subitems']);
            $this->assertSame($sUrl, $aItems[0]['image']);
            $this->assertSame($sUrl, $aItems[0]['subitems'][0]['image']);
            $this->assertSame((string)$iId, $aItems[0]['subitems'][0]['icon_code']);
        } finally {
            if ($iId > 0)
                $oStorage->deleteFile($iId, 0);
            if (is_file($sPath))
                unlink($sPath);
        }
    }
}
