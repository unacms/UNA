<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MyFavoritesTest extends BxDolIntegrationTestCase
{
    public function testOnlyCurrentProfileAcrossListsAndPages(): void
    {
        $this->bxLoginAsUser();
        $iOwner = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iOwner);
        $aGet = $_GET;
        $aFavorites = &BxDolFavorite::getSystems();
        $aContent = &BxDolContentInfo::getSystems();
        $aBackup = $aFavorites;
        $aContentBackup = $aContent;
        $oDb = BxDolDb::getLink();
        $oDb->exec('CREATE TEMPORARY TABLE test_my_saved (id INT PRIMARY KEY, author_id INT, object_id INT, list_id INT)');
        try {
            $aFavorites = [
                'test_saved' => ['is_on' => 1, 'table_track' => 'test_my_saved'],
                'test_disabled' => ['is_on' => 0, 'table_track' => 'test_my_saved'],
                'test_missing' => ['is_on' => 1, 'table_track' => 'test_my_saved'],
            ];
            $aContent['test_saved'] = ['alert_unit' => 'system', 'title' => '_sys_page_title_favorites'];
            $aContent['test_disabled'] = $aContent['test_saved'];
            $aContent['test_missing'] = ['alert_unit' => 'uninstalled_module'];
            $GLOBALS['bxDolClasses']['BxDolContentInfo!test_saved'] = new class extends BxDolContentInfo {
                public function __construct()
                {
                    parent::__construct('test_saved');
                }

                public function isViewAllowed($iContentId)
                {
                    return in_array($iContentId, [10, 20, 30], true);
                }

                public function getContentTitle($iContentId)
                {
                    return 'Saved "' . $iContentId . '" <b>item</b>';
                }

                public function getContentLink($iContentId)
                {
                    return $iContentId === 30 ? 'https://other.invalid/' : BX_DOL_URL_ROOT . 'item/' . $iContentId;
                }
            };

            $oInsert = $oDb->prepare('INSERT INTO test_my_saved VALUES (?, ?, ?, ?)');
            foreach ([[1, 10, 0], [2, 20, 0], [3, 10, 1], [4, 30, 2], [5, 40, 0]] as $aRow) {
                $oInsert->execute([$aRow[0], $iOwner, $aRow[1], $aRow[2]]);
            }
            $oInsert->execute([6, $iOwner + 1, 60, 0]);

            $oService = new BxTemplFavoriteServices();
            $_GET = ['profile_id' => $iOwner + 1, 'list_id' => 1];
            $this->assertSame(['test_saved' => [5 => 40, 4 => 30, 3 => 10]], BxDolFavoriteQuery::getOwnSavedItems('', 0, 3));
            $this->assertSame(['test_saved' => [2 => 20]], BxDolFavoriteQuery::getOwnSavedItems('test_saved', 3, 3));
            $this->assertSame([], BxDolFavoriteQuery::getOwnSavedItems('test_unknown', 0, 3));

            $sHtml = $oService->serviceBrowseMySaved(['per_page' => 3]);
            $this->assertStringContainsString('Saved &quot;10&quot; item', $sHtml);
            $this->assertStringNotContainsString('item/20', $sHtml);
            $this->assertStringContainsString('favorite_type=test_saved', $sHtml);
            $this->assertStringNotContainsString('other.invalid', $sHtml);

            $_GET['api'] = 1;
            $_GET['favorite_type'] = 'test_saved';
            $aBlock = $oService->serviceBrowseMySaved()[0];
            $this->assertSame('menu', $aBlock['type']);
            $aItems = $aBlock['data']['content']['items'];
            $this->assertSame(['/item/10', '/item/20'], array_column($aItems, 'url'));
            $this->assertSame('test_saved', $aItems[0]['section']['key']);
            $this->assertSame('Saved "10" item', $aItems[0]['title']);
            $_GET['favorite_before'] = 3;
            $this->assertSame(['/item/20'], array_column($oService->serviceBrowseMySaved()[0]['data']['content']['items'], 'url'));
            $this->bxBecomeGuest();
            $this->assertSame([], BxDolFavoriteQuery::getOwnSavedItems('', 0, 3));
            $this->assertSame('msg', $oService->serviceBrowseMySaved()[0]['type']);
        } finally {
            $_GET = $aGet;
            $aFavorites = $aBackup;
            $aContent = $aContentBackup;
            unset($GLOBALS['bxDolClasses']['BxDolContentInfo!test_saved']);
            $oDb->exec('DROP TEMPORARY TABLE test_my_saved');
        }
    }
}
