<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class NavigationLabelTest extends BxDolIntegrationTestCase
{
    private array $aItems = [];
    private array $aKeys = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsAdmin();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->aItems as $iId) {
            $oDb->query("DELETE FROM `sys_menu_items` WHERE `id`=:id", ['id' => $iId]);
        }
        $oLang = BxDolStudioLanguagesUtils::getInstance();
        foreach (array_unique($this->aKeys) as $sKey) {
            if ($sKey && (str_starts_with($sKey, '_sys_builder_label_') || str_starts_with($sKey, '_test_nav_'))) {
                $oLang->deleteLanguageString($sKey, 0, false);
            }
        }
        $oLang->compileLanguage();
        parent::tearDown();
    }

    private function item(string $sKey): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_menu_items` SET " . $oDb->arrayToSQL([
            'set_name' => 'sys_test_label', 'module' => 'custom', 'name' => uniqid('test-'),
            'title' => $sKey, 'title_system' => $sKey, 'title_attr' => '',
            'link' => '', 'onclick' => '', 'target' => '', 'icon' => '', 'addon' => '', 'markers' => '', 'submenu_object' => '',
            'visibility_custom' => '', 'config_api' => '', 'editable' => 1, 'active' => 1, 'order' => 1,
        ]));
        return $this->aItems[] = (int)$oDb->lastId();
    }

    private function getItem(int $iId): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `sys_menu_items` WHERE `id`=:id", ['id' => $iId]);
    }

    private function save(int $iId, array $aValues): array
    {
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_items', BxDolStudioTemplate::getInstance());
        $aItem = $this->getItem($iId);
        $oForm = (new ReflectionMethod($oGrid, '_getFormObject'))->invoke($oGrid, 'edit', $aItem);
        $oForm->aInputs = array_intersect_key($oForm->aInputs, array_flip(['title', 'title_system', 'title_attr', 'info', 'area_label', 'link']));
        $_POST = $aValues + ['link' => 'page.php?i=home', 'title' => '_test_nav_forged'];
        $mixedResult = $oForm->updateBuilderItem($aItem);
        $aSaved = $this->getItem($iId);
        array_push($this->aKeys, $aSaved['title'], $aSaved['title_system'], $aSaved['title_attr'], $aSaved['info'], $aSaved['area_label']);
        $this->assertNotFalse($mixedResult);
        return $aSaved;
    }

    public function testOnlyAnEditedLabelGetsItsOwnKey(): void
    {
        $oLang = BxDolStudioLanguagesUtils::getInstance();
        $sKey = $this->aKeys[] = uniqid('_test_nav_');
        $this->assertNotEmpty($oLang->addLanguageString($sKey, 'Original'));
        $aOriginal = $oLang->getLanguageString($sKey);
        $iFirst = $this->item($sKey);
        $iSecond = $this->item($sKey);
        $this->assertSame($sKey, $this->save($iFirst, ['title-en' => 'Original'])['title']);

        $aSaved = $this->save($iFirst, ['title-en' => 'New label', 'title_attr-en' => '0']);
        $this->assertSame($sKey, $aSaved['title_system']);
        $this->assertNotSame($sKey, $aSaved['title']);
        $this->assertSame($sKey, $this->getItem($iSecond)['title']);
        $this->assertSame($aOriginal, $oLang->getLanguageString($sKey));
        $this->assertEmpty($oLang->getLanguageString('_test_nav_forged'));
        $aNew = $oLang->getLanguageString($aSaved['title']);
        $iEnglish = $oLang->getLangId('en');
        $this->assertSame('0', $oLang->getLanguageString($aSaved['title_attr'])[$iEnglish]['string']);
        foreach ($aOriginal as $iId => $aTranslation) {
            $this->assertSame($iId == $iEnglish ? 'New label' : $aTranslation['string'], $aNew[$iId]['string']);
        }

        $this->assertSame($aSaved['title'], $this->save($iFirst, ['title-en' => 'New label'])['title']);
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_items', BxDolStudioTemplate::getInstance());
        $iCopy = $this->item($aSaved['title']);
        $this->assertTrue($oGrid->deleteById($iFirst));
        $this->assertSame($aNew, $oLang->getLanguageString($aSaved['title']));
        $this->assertEmpty($oLang->getLanguageString($aSaved['title_attr']));
        $this->assertTrue($oGrid->deleteById($iCopy));
        $this->assertEmpty($oLang->getLanguageString($aSaved['title']));
        $this->assertSame($aOriginal, $oLang->getLanguageString($sKey));
    }

    public function testInfoAndAccessibleNameCanShareOneKeyOnTheSameItem(): void
    {
        $oLang = BxDolStudioLanguagesUtils::getInstance();
        $iEnglish = (int)$oLang->getLanguageInfo('en')['id'];
        $iItem = $this->item('');
        $sKey = $this->save($iItem, ['info-en' => 'Description'])['info'];
        $this->assertNotEmpty($sKey);
        BxDolDb::getInstance()->query("UPDATE `sys_menu_items` SET `area_label`=:label WHERE `id`=:id", [
            'label' => $sKey, 'id' => $iItem,
        ]);

        $aSaved = $this->save($iItem, ['area_label-en' => 'Accessible name']);
        $this->assertSame($sKey, $aSaved['info']);
        $this->assertNotSame($sKey, $aSaved['area_label']);
        $this->assertSame('Description', $oLang->getLanguageString($sKey)[$iEnglish]['string']);
        $this->assertSame('Accessible name', $oLang->getLanguageString($aSaved['area_label'])[$iEnglish]['string']);
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_items', BxDolStudioTemplate::getInstance());
        $this->assertTrue($oGrid->deleteById($iItem));
        $this->assertEmpty($oLang->getLanguageString($sKey));
        $this->assertEmpty($oLang->getLanguageString($aSaved['area_label']));
    }

    public function testFailedSaveDoesNotLeaveALabelBehind(): void
    {
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_items', BxDolStudioTemplate::getInstance());
        $iId = $this->item('');
        $aItem = $this->getItem($iId);
        $oForm = (new ReflectionMethod($oGrid, '_getFormObject'))->invoke($oGrid, 'edit', $aItem);
        $oForm->aInputs = array_intersect_key($oForm->aInputs, array_flip(['title', 'link']));
        $this->assertTrue($oGrid->deleteById($iId));
        $_POST = ['title-en' => 'No longer needed', 'link' => 'page.php?i=home'];
        $this->assertFalse($oForm->updateBuilderItem($aItem));
        $this->assertEquals(0, BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` LIKE :pattern", [
            'pattern' => '_sys_builder_label_' . $iId . '_%',
        ]));
    }

    public function testClearingAnItemDoesNotDeleteItsSystemKey(): void
    {
        $sKey = '_sys_menu_item_title_system_va_approve';
        $oLang = BxDolStudioLanguagesUtils::getInstance();
        $aBefore = $oLang->getLanguageString($sKey);
        $this->assertNotEmpty($aBefore);
        $aValues = [];
        foreach ($oLang->getLanguagesInfo() as $aLanguage) {
            $aValues['title-' . $aLanguage['name']] = '';
        }
        $aItem = $this->save($this->item($sKey), $aValues);
        $this->assertSame('', $aItem['title']);
        $this->assertSame($sKey, $aItem['title_system']);
        $this->assertSame($aBefore, $oLang->getLanguageString($sKey));
    }
}
