<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * "Show more" of the followed contexts (Profile followings, `sys_profile_followings`) in the apps: the item says what
 * to ask the menu for (`load_more`), and the menu answers with that module's next contexts alone. The site keeps its
 * own way (`onclick`, performActionLoadMore).
 */
#[Group('integration')]
class ProfileFollowingsMoreApiTest extends BxDolIntegrationTestCase
{
    const TOTAL = 25;

    /** The menu with one module's item and TOTAL contexts, all of them the viewer's own profile. */
    protected function menu(bool $bApi = true, int $iActiveApi = 1): BxBaseMenuProfileFollowings
    {
        $aObject = BxDolMenuQuery::getMenuObject('sys_profile_followings');
        if (!$aObject)
            $this->markTestSkipped('sys_profile_followings is not installed.');
        $aObject['cache'] = 'off';

        $oMenu = new class ($aObject, BxDolTemplate::getInstance()) extends BxTemplMenuProfileFollowings {
            public $iTotal = 0;

            protected function _getContextIds($iProfile, $sContextModule, $iStart, $iLimit)
            {
                return array_slice(array_fill(0, $this->iTotal, $iProfile), $iStart, $iLimit);
            }
        };
        $oMenu->iTotal = self::TOTAL;

        (new ReflectionProperty($oMenu, '_bIsApi'))->setValue($oMenu, $bApi);

        $oQuery = $this->createStub(BxDolMenuQuery::class);
        $oQuery->method('getMenuItemsHierarchy')->willReturn([[
            'id' => 1, 'module' => 'test_module', 'name' => 'test', 'title' => 'Test', 'link' => 'javascript:void(0)',
            'onclick' => '', 'target' => '', 'icon' => 'users', 'addon' => '', 'submenu_object' => '',
            'visible_for_levels' => BX_DOL_INT_MAX, 'active' => 1, 'active_api' => $iActiveApi,
        ]]);
        (new ReflectionProperty($oMenu, '_oQuery'))->setValue($oMenu, $oQuery);

        return $oMenu;
    }

    protected function more(string $sModule, $mixedStart, int $iActiveApi = 1): array
    {
        $oMenu = $this->menu(true, $iActiveApi);
        $oMenu->setContentParams(['context_module' => $sModule, 'start' => $mixedStart]);
        return $oMenu->getCodeAPI()['items'];
    }

    public function testTheMenuSaysWhatToAskFor(): void
    {
        $this->bxLoginAsUser();

        $aItems = $this->menu()->getCodeAPI()['items'];
        $this->assertCount(1, $aItems);
        $this->assertCount(11, $aItems[0]['subitems']);

        $aMore = end($aItems[0]['subitems']);
        $this->assertSame(['context_module' => 'test_module', 'start' => 10], $aMore['load_more']);
        $this->assertSame('', $aMore['link']);
        $this->assertArrayNotHasKey('load_more', $aItems[0]['subitems'][0]);
    }

    public function testTheNextContextsUntilTheLast(): void
    {
        $this->bxLoginAsUser();

        $aSecond = $this->more('test_module', 10);
        $this->assertCount(11, $aSecond);
        $this->assertSame(['context_module' => 'test_module', 'start' => 20], end($aSecond)['load_more']);
        $this->assertStringStartsWith('context-', $aSecond[0]['name']);
        $this->assertNotSame('', $aSecond[0]['link']);

        $aLast = $this->more('test_module', 20);
        $this->assertCount(5, $aLast);
        foreach ($aLast as $a)
            $this->assertArrayNotHasKey('load_more', $a);

        $this->assertSame([], $this->more('test_module', self::TOTAL));
    }

    public function testOnlyAModuleTheAppsShow(): void
    {
        $this->bxLoginAsUser();

        $this->assertSame([], $this->more('another_module', 0));
        $this->assertSame([], $this->more('test_module', 0, 0), 'Off for the apps in Studio.');
        $this->assertCount(11, $this->more('test_module', '-5'), 'A wrong start is the first rows.');
    }

    public function testNothingForAGuest(): void
    {
        $this->assertSame([], $this->more('test_module', 0));
    }
}
