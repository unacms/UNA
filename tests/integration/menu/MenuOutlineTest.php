<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A menu's outline for the apps (BxBaseMenu::getOutlineAPI), sent with each page as `header.menu_outline`: NEO draws
 * placeholders shaped like the menu while it loads, as many tabs as the bar has, with their icons and label lengths.
 */
#[Group('integration')]
class MenuOutlineTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
    }

    public function testTheOutlineFollowsTheItemsTheAppsGet(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_site');
        $this->assertNotNull($oMenu);

        $aOutline = $oMenu->getOutlineAPI();
        $this->assertSame(['size', 'shape', 'items', 'more'], array_keys($aOutline));
        $this->assertSame($oMenu->getButtonSize(), $aOutline['size']);
        $this->assertSame($oMenu->getButtonShape(), $aOutline['shape']);
        $this->assertLessThanOrEqual(BxBaseMenu::OUTLINE_MAX, count($aOutline['items']));

        // a tab for each link the apps get that is not hidden on wide screens, Home included
        $aTabs = array_filter($oMenu->getMenuItemsForApps(), function ($a) {
            return !in_array($a['name'], ['more', 'more-auto'], true)
                && !(is_array($a['hidden_on'] ?? null) && in_array('desktop', $a['hidden_on'], true))
                && (!empty($a['link']) || $a['name'] === 'home');
        });
        $this->assertSame(min(count($aTabs), BxBaseMenu::OUTLINE_MAX), count($aOutline['items']));

        foreach ($aOutline['items'] as $aItem) {
            $this->assertSame(['icon', 'label'], array_keys($aItem));
            $this->assertContains($aItem['icon'], [0, 1]);
            $this->assertIsInt($aItem['label']);
        }
    }

    public function testLabelsAreCountedInCharacters(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_site');
        $aTitles = [];
        foreach ($oMenu->getMenuItemsForApps() as $a)
            if ((!empty($a['link']) || $a['name'] === 'home') && empty($a['icon_only']) && !(is_array($a['hidden_on'] ?? null) && in_array('desktop', $a['hidden_on'], true)))
                $aTitles[] = get_mb_len(strip_tags((string)$a['title']));

        $aLabels = array_column(array_filter($oMenu->getOutlineAPI()['items'], fn($a) => $a['label'] > 0), 'label');
        foreach ($aLabels as $iLabel)
            $this->assertContains($iLabel, $aTitles);
    }

    public function testThePageSendsTheOutlineOfItsHeaderMenu(): void
    {
        $oPage = BxDolPage::getObjectInstanceByURI('about');
        if (!$oPage)
            $this->markTestSkipped('The About page is not installed.');

        $aHeader = $this->bxCallProtected($oPage, '_getHeaderAPI', []);
        $this->assertArrayHasKey('menu_outline', $aHeader);
        if ($aHeader['menu'] === '')
            $this->assertNull($aHeader['menu_outline'], 'no menu, no outline');
        else
            $this->assertSame(BxDolMenu::getObjectInstance($aHeader['menu'])->getOutlineAPI(), $aHeader['menu_outline']);
    }

    /** The page sends its toolbar's button size and shape, so the apps size the toolbar's placeholders like its buttons. */
    public function testThePageSendsTheLookOfItsToolbar(): void
    {
        $oPage = BxDolPage::getObjectInstanceByURI('about');
        if (!$oPage)
            $this->markTestSkipped('The About page is not installed.');

        $aHeader = $this->bxCallProtected($oPage, '_getHeaderAPI', []);
        $aToolbar = BxDolMenuQuery::getMenuObject($aHeader['toolbar']);
        $this->assertNotFalse($aToolbar);
        $this->assertSame([
            'button_size' => $aToolbar['button_size'],
            'button_shape' => $aToolbar['button_shape'],
        ], $aHeader['toolbar_look']);
    }
}
