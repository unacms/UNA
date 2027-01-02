<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Edit mode of pages (sys_page_inplace_edit): an operator edits a text, HTML or raw block where it is, on the site
 * (page.php, BxBasePage::performActionInplaceEdit) and in the apps (get_page_block_source, set_page_block_source).
 * Only with the setting on, only for an operator, only these block types and only a block of the page.
 */
#[Group('integration')]
class PageInplaceEditTest extends BxDolIntegrationTestCase
{
    private const PAGE = 'sys_home';

    private PDO $_oPdo;
    private string $_sParamBackup = '';
    private $_mApiBackup;
    private $_sMethodBackup;
    /** Block ids the test added. */
    private array $_aBlocks = [];
    /** Language keys the test added. */
    private array $_aKeys = [];
    /** Menu item ids the test added. */
    private array $_aMenuItems = [];
    /** A language the test added (sys_localization_languages), 0 for none. */
    private int $_iLanguage = 0;

    protected function setUp(): void
    {
        parent::setUp();
        BxDolDb::getInstance();
        $this->_oPdo = BxDolDb::getLink();

        if (BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_options` WHERE `name` = 'sys_page_inplace_edit'") === false)
            $this->markTestSkipped('The sys_page_inplace_edit option is not installed: run the migrations.');

        $this->_sParamBackup = (string)getParam('sys_page_inplace_edit');
        $this->_mApiBackup = $_GET['api'] ?? null;
        $this->_sMethodBackup = $_SERVER['REQUEST_METHOD'] ?? null;
    }

    protected function tearDown(): void
    {
        foreach ($this->_aBlocks as $iId)
            $this->_oPdo->exec('DELETE FROM `sys_pages_blocks` WHERE `id` = ' . (int)$iId);

        foreach ($this->_aMenuItems as $iId)
            $this->_oPdo->exec('DELETE FROM `sys_menu_items` WHERE `id` = ' . (int)$iId);

        foreach ($this->_aKeys as $sKey)
            BxDolStudioLanguagesUtils::getInstance()->deleteLanguageString($sKey);

        if ($this->_iLanguage)
            $this->_oPdo->exec('DELETE FROM `sys_localization_languages` WHERE `ID` = ' . $this->_iLanguage);

        setParam('sys_page_inplace_edit', $this->_sParamBackup);

        if ($this->_mApiBackup === null)
            unset($_GET['api']);
        else
            $_GET['api'] = $this->_mApiBackup;

        if ($this->_sMethodBackup === null)
            unset($_SERVER['REQUEST_METHOD']);
        else
            $_SERVER['REQUEST_METHOD'] = $this->_sMethodBackup;

        BxDolDb::getInstance()->cleanMemoryAll();
        parent::tearDown();
    }

    public function testOnlyAnOperatorWithTheSettingOn(): void
    {
        setParam('sys_page_inplace_edit', '');
        $this->bxLoginAsAdmin();
        $this->assertFalse(BxDolPage::isInplaceEditAllowed(), 'Off: not even the operator.');

        setParam('sys_page_inplace_edit', 'on');
        $this->assertTrue(BxDolPage::isInplaceEditAllowed(), 'On: the operator.');

        $this->bxLoginAsUser();
        $this->assertFalse(BxDolPage::isInplaceEditAllowed(), 'Never a member.');

        $this->bxBecomeGuest();
        $this->assertFalse(BxDolPage::isInplaceEditAllowed(), 'Never a guest.');
    }

    public function testOnlyTextHtmlAndRawBlocksOfThePage(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $oPage = $this->_page();
        foreach (['raw', 'html', 'lang'] as $sType)
            $this->assertNotFalse($oPage->getInplaceEditBlock($this->_addBlock($sType, $sType == 'lang' ? '' : '<p>x</p>')), $sType);

        $this->assertFalse($oPage->getInplaceEditBlock($this->_addBlock('menu', 'sys_site')), 'A menu block is not edited in place.');
        $this->assertFalse($oPage->getInplaceEditBlock($this->_addBlock('html', '<p>x</p>', 'sys_dashboard')), 'A block of another page is not.');
        $this->assertFalse($oPage->getInplaceEditBlock($this->_addBlock('html', '<p>x</p>', self::PAGE, 0)), 'A block that is off on the site is not.');
        $this->assertFalse($oPage->getInplaceEditBlock(0));
    }

    public function testSavingHtmlKeepsItsSearchText(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $iId = $this->_addBlock('html', '<p>Old</p>');
        $oPage = $this->_page();
        $aBlock = $oPage->getInplaceEditBlock($iId);

        $this->assertSame('<p>Old</p>', $oPage->getInplaceEditSource($aBlock));
        $this->assertTrue($oPage->saveInplaceEdit($aBlock, '<p>New {site_title}</p>'));

        $aRow = $this->_oPdo->query('SELECT `content`, `text` FROM `sys_pages_blocks` WHERE `id` = ' . $iId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('<p>New {site_title}</p>', $aRow['content'], 'Markers stay as they are stored.');
        $this->assertSame('New {site_title}', $aRow['text']);
    }

    public function testATextBlockGetsItsKeyAndChangesTheCurrentLanguageOnly(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $iId = $this->_addBlock('lang', '');
        $sKey = '_sys_bpb_content_' . $iId;
        $this->_aKeys[] = $sKey;

        $oPage = $this->_page();
        $this->assertSame('', $oPage->getInplaceEditSource($oPage->getInplaceEditBlock($iId)));

        $this->assertTrue($oPage->saveInplaceEdit($oPage->getInplaceEditBlock($iId), '<p>First</p>'));
        $this->assertSame($sKey, BxDolDb::getInstance()->getOne('SELECT `content` FROM `sys_pages_blocks` WHERE `id` = ' . $iId), 'The block keeps its new key.');

        $oLanguages = BxDolLanguages::getInstance();
        $iLangId = (int)$oLanguages->getCurrentLangId();
        $aLanguages = $oLanguages->getLanguages(true);
        $this->assertNotEmpty($aLanguages);

        $this->assertTrue($oPage->saveInplaceEdit($oPage->getInplaceEditBlock($iId), '<p>Second</p>'));
        $this->assertSame('<p>Second</p>', $oPage->getInplaceEditSource($oPage->getInplaceEditBlock($iId)));

        $oUtils = BxDolStudioLanguagesUtils::getInstance();
        foreach (array_keys($aLanguages) as $iOtherId) {
            $aString = $oUtils->getLanguageString($sKey, (int)$iOtherId);
            $this->assertSame((int)$iOtherId == $iLangId ? '<p>Second</p>' : '<p>First</p>', $aString['string'] ?? null, 'Language ' . $iOtherId);
        }
    }

    public function testTheAppsGetTheFlagTheFormAndTheSavedBlock(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;

        $iId = $this->_addBlock('html', '<p>Old</p>');
        $aElement = $this->_apiElement($iId);
        $this->assertSame('html', $aElement['inplace_edit'] ?? null);

        $oService = new BxTemplServicePages();
        $aSource = $oService->serviceGetPageBlockSource($iId);
        $this->assertSame(0, $aSource['code']);
        $this->assertSame('html', $aSource['type']);
        $this->assertSame('<p>Old</p>', $aSource['content']);
        $this->assertIsArray($aSource['form']);

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertNotSame(0, $oService->serviceSetPageBlockSource($iId)['code'], 'Saving takes a POST.');

        setParam('sys_page_inplace_edit', '');
        $this->assertSame(1, $oService->serviceGetPageBlockSource($iId)['code'], 'Off: nothing to edit.');
        $this->assertArrayNotHasKey('inplace_edit', $this->_apiElement($iId), 'Off: no flag.');

        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsUser();
        $this->assertSame(1, $oService->serviceGetPageBlockSource($iId)['code'], 'A member gets nothing.');
        $this->assertArrayNotHasKey('inplace_edit', $this->_apiElement($iId), 'A member gets no flag.');
    }

    public function testTheSiteGivesTheOperatorTheFormAndOthersNothing(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $iId = $this->_addBlock('html', '<p>Old</p>');
        $_GET['b'] = (string)$iId;

        try {
            $this->bxLoginAsAdmin();
            $_SERVER['REQUEST_METHOD'] = 'GET';
            ob_start();
            $this->_page()->performActionInplaceEdit();
            $sForm = ob_get_clean();

            $this->assertStringContainsString('id="bx-page-inplace-edit-' . $iId . '"', $sForm);
            $this->assertStringContainsString('name="content"', $sForm);
            $this->assertStringContainsString('csrf_token', $sForm, 'The form is sent with its CSRF token.');

            $this->bxBecomeGuest();
            ob_start();
            $this->_page()->performActionInplaceEdit();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(1, $aAnswer['code'] ?? null);
        } finally {
            unset($_GET['b']);
        }
    }

    public function testATitleOnlyItsBlockUsesChangesItsKey(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sKey = $this->_addKey('Old title');
        $iId = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);

        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iId);
        $this->assertNotFalse($aTarget);
        $this->assertSame(1, $aTarget['uses']);
        $this->assertSame('Old title', $oPage->getInplaceTextSource($aTarget));

        $this->assertSame('New title', $oPage->saveInplaceText($aTarget, 'New title'));
        $this->assertSame($sKey, $this->_blockTitle($iId), 'The block keeps its key.');
        $this->assertSame('New title', $this->_string($sKey));
    }

    public function testASharedTitleGetsAKeyOfItsOwnUnlessChangedEverywhere(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sKey = $this->_addKey('Shared');
        $iFirst = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);
        $iSecond = $this->_addBlock('html', '<p>y</p>', self::PAGE, 1, $sKey);

        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iFirst);
        $this->assertSame(2, $aTarget['uses']);

        $this->assertSame('Only here', $oPage->saveInplaceText($aTarget, 'Only here'));
        $sOwnKey = $this->_blockTitle($iFirst);
        $this->_aKeys[] = $sOwnKey;
        $this->assertSame('_sys_bpb_title_' . $iFirst, $sOwnKey, 'The block gets a key of its own.');
        $this->assertSame('Only here', $this->_string($sOwnKey));
        $this->assertSame($sKey, $this->_blockTitle($iSecond), 'The other block keeps the shared key.');
        $this->assertSame('Shared', $this->_string($sKey), 'The shared text stays.');

        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iSecond);
        $this->assertSame(1, $aTarget['uses'], 'Now only the second block uses it.');

        $iThird = $this->_addBlock('html', '<p>z</p>', self::PAGE, 1, $sKey);
        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iThird);
        $this->assertSame('Everywhere', $oPage->saveInplaceText($aTarget, 'Everywhere', true));
        $this->assertSame($sKey, $this->_blockTitle($iThird));
        $this->assertSame('Everywhere', $this->_string($sKey), 'Changed for every block that uses it.');
    }

    public function testMenuItemsAndFormFieldsAreFoundByWhatThePageShows(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $oPage = $this->_page();

        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $this->assertNotEmpty($aMenu);
        $aItems = (new BxDolMenuQuery($aMenu))->getMenuItemsFromSet($aMenu['set_name']);
        $aItem = null;
        foreach ($aItems as $a)
            if (trim((string)$a['title']) !== '') {
                $aItem = $a;
                break;
            }
        $this->assertNotNull($aItem, 'The footer menu has an item with a title.');

        $aTarget = $oPage->getInplaceTextTarget('menu', $aItem['name'], 'sys_footer');
        $this->assertSame((int)$aItem['id'], $aTarget['id'] ?? null);
        $this->assertFalse($oPage->getInplaceTextTarget('menu', $aItem['name'], 'no_such_menu'));
        $this->assertFalse($oPage->getInplaceTextTarget('menu', 'no-such-item', 'sys_footer'));

        $aInput = BxDolFormQuery::getInputByName('sys_login', 'ID');
        $this->assertNotEmpty($aInput);
        $aTarget = $oPage->getInplaceTextTarget('form', (string)$aInput['id']);
        $this->assertSame((int)$aInput['id'], $aTarget['id'] ?? null);

        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login');
        $this->assertStringContainsString('data-bx-inplace-input="' . (int)$aInput['id'] . '"', $oForm->getCode(), 'The field says which one it is.');

        $this->bxLoginAsUser();
        $this->assertFalse($oPage->getInplaceTextTarget('form', (string)$aInput['id']), 'A member gets nothing.');
        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login');
        $this->assertStringNotContainsString('data-bx-inplace-input', $oForm->getCode(), 'A member gets no marks.');
    }

    public function testThePageHeadingIsItsTitleOrItsCustomTitle(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $aPage = BxDolDb::getInstance()->getRow("SELECT `id`, `title`, `cover_title` FROM `sys_objects_page` WHERE `object` = :object", ['object' => self::PAGE]);
        $aTarget = $this->_page()->getInplaceTextTarget('page', '0');
        $this->assertSame((int)$aPage['id'], $aTarget['id'] ?? null);

        $sCustom = trim((string)$aPage['cover_title']);
        $bCustom = $sCustom !== '' && strcmp(_t($sCustom), $sCustom) != 0;
        $this->assertSame($bCustom ? 'cover_title' : 'title', $aTarget['field']);
        $this->assertSame(trim((string)$aPage[$aTarget['field']]), $aTarget['key']);
    }

    public function testTheSiteGivesTheOperatorTheTextForm(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $sKey = $this->_addKey('Popup title');
        $iId = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);
        $_GET['t'] = 'block';
        $_GET['i'] = (string)$iId;

        try {
            $this->bxLoginAsAdmin();
            ob_start();
            $this->_page()->performActionInplaceText();
            $sForm = ob_get_clean();

            $this->assertStringContainsString('id="bx-page-inplace-text-popup"', $sForm);
            foreach (array_keys(BxDolLanguages::getInstance()->getLanguages(true, true)) as $iLangId)
                $this->assertStringContainsString('name="text_' . (int)$iLangId . '"', $sForm, 'A field for every language.');
            $this->assertStringContainsString('Popup title', $sForm);
            $this->assertStringContainsString('csrf_token', $sForm);

            $this->bxBecomeGuest();
            ob_start();
            $this->_page()->performActionInplaceText();
            $this->assertSame(1, json_decode(ob_get_clean(), true)['code'] ?? null);
        } finally {
            unset($_GET['t'], $_GET['i']);
        }
    }

    public function testAMenuItemsDescriptionIsEditedApartFromItsTitle(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sTitle = $this->_addKey('Item title');
        $sInfo = $this->_addKey('Item info');
        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $sName = 'test-inplace-' . bin2hex(random_bytes(4));
        $iId = $this->_addMenuItem($aMenu['set_name'], $sName, $sTitle, $sInfo);

        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('menu', $sName, 'sys_footer', 'info');
        $this->assertSame('info', $aTarget['field'] ?? null);
        $this->assertSame($sInfo, $aTarget['key']);
        $this->assertSame('title', $oPage->getInplaceTextTarget('menu', $sName, 'sys_footer', 'nonsense')['field'], 'Anything else is the title.');

        $this->assertSame('New info', $oPage->saveInplaceText($aTarget, 'New info'));
        $this->assertSame('New info', $this->_string($sInfo));
        $this->assertSame('Item title', $this->_string($sTitle), 'The title stays.');

        // A description another item shares gets a key of its own.
        $this->_addMenuItem($aMenu['set_name'], $sName . '-2', $sTitle, $sInfo);
        BxDolDb::getInstance()->cleanMemoryAll();
        $aTarget = $oPage->getInplaceTextTarget('menu', $sName, 'sys_footer', 'info');
        $this->assertSame(2, $aTarget['uses']);
        $this->assertSame('Only here', $oPage->saveInplaceText($aTarget, 'Only here'));

        $sOwnKey = (string)BxDolDb::getInstance()->getOne('SELECT `info` FROM `sys_menu_items` WHERE `id` = ' . $iId);
        $this->_aKeys[] = $sOwnKey;
        $this->assertSame('_sys_menu_item_info_' . $iId, $sOwnKey);
        $this->assertSame('Only here', $this->_string($sOwnKey));
        $this->assertSame('New info', $this->_string($sInfo), 'The shared text stays.');
    }

    public function testTheMenuMarksOnlyTheItemsItShowsAsTheirStrings(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sTitle = $this->_addKey('Marked title');
        $sInfo = $this->_addKey('Marked info');
        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $sName = 'test-inplace-' . bin2hex(random_bytes(4));
        $this->_addMenuItem($aMenu['set_name'], $sName, $sTitle, $sInfo);
        $sMarker = 'test-inplace-' . bin2hex(random_bytes(4));
        $this->_addMenuItem($aMenu['set_name'], $sMarker, $this->_addKey('Hello {test_inplace_name}'), '');
        BxDolDb::getInstance()->cleanMemoryAll();

        $oMenu = new BxTemplMenu(array_merge($aMenu, ['template' => 'menu_list_desc.html', 'cache' => 'off']), BxDolTemplate::getInstance());
        $oMenu->addMarkers(['test_inplace_name' => 'Ann']);
        $sCode = $oMenu->getCode();
        $this->assertStringContainsString('Hello Ann', $sCode);
        $this->assertMatchesRegularExpression('/bx-menu-item-' . $sName . '[^"]*bx-menu-item-inplace bx-menu-item-inplace-info/', $sCode, 'A title and a description shown as their strings are marked.');
        $this->assertDoesNotMatchRegularExpression('/bx-menu-item-' . $sMarker . '[^"]*bx-menu-item-inplace/', $sCode, 'A title made with markers is not.');

        $this->bxLoginAsUser();
        $oMenu = new BxTemplMenu(array_merge($aMenu, ['template' => 'menu_list_desc.html', 'cache' => 'off']), BxDolTemplate::getInstance());
        $this->assertStringNotContainsString('bx-menu-item-inplace', $oMenu->getCode(), 'A member gets no marks.');
    }

    public function testTheFootersCopyrightAndDesignAreEditedButNotItsOtherTools(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $aClasses = [];
        foreach (BxDolMenu::getObjectInstance('sys_footer')->getMenuItems() as $aItem)
            $aClasses[$aItem['name']] = $aItem['class_add'] ?? '';

        if (isset($aClasses['copyright']))
            $this->assertStringContainsString('bx-menu-item-inplace', $aClasses['copyright'], 'The copyright notice is marked.');
        if (isset($aClasses['switch_template'])) {
            // Test both Navigation choices without changing the installed site's menu.
            $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
            $aRaw = array_column((new BxDolMenuQuery($aMenu))->getMenuItemsFromSet('sys_footer'), null, 'name');
            $aMenu['menu_items'] = [array_merge($aRaw['switch_template'], ['icon' => 'palette', 'icon_only' => 0])];
            $oLabeled = new BxTemplMenuFooter($aMenu, BxDolTemplate::getInstance());
            $this->assertStringContainsString('bx-menu-item-inplace', $oLabeled->getMenuItems()[0]['class_add'], 'The visible Design label can be edited.');

            $aMenu['menu_items'][0]['icon_only'] = 1;
            $oIcon = new BxTemplMenuFooter($aMenu, BxDolTemplate::getInstance());
            $aIcon = $oIcon->getMenuItems()[0];
            $this->assertStringContainsString('bx-menu-item-icon-only', $aIcon['class_add']);
            $this->assertStringNotContainsString('bx-menu-item-inplace', $aIcon['class_add'], 'There is no text to edit on an icon.');
        }
        if (isset($aClasses['switch_language']))
            $this->assertStringNotContainsString('bx-menu-item-inplace', $aClasses['switch_language'], 'The language switcher shows a code.');

        // The Edit mode switch: for the operator while the setting is on, with its On and Off menu.
        $oFooter = BxDolMenu::getObjectInstance('sys_footer');
        $this->assertArrayHasKey('edit_mode', $aClasses, 'The operator gets the Edit mode switch.');
        $this->assertStringNotContainsString('bx-menu-item-inplace', $aClasses['edit_mode']);
        $sSwitchMenu = $oFooter->getSwitcherPopups();
        $this->assertStringContainsString('id="' . BxBaseMenuFooter::POPUP_INPLACE_EDIT . '"', $sSwitchMenu);
        $this->assertStringContainsString('data-bx-inplace-edit-option="on"', $sSwitchMenu);
        $this->assertStringContainsString('data-bx-inplace-edit-option="off"', $sSwitchMenu);

        // The apps get it too, named for their icon-only button (NEO's footer).
        $aApps = array_column($oFooter->getMenuItemsForApps(), null, 'name');
        $this->assertArrayHasKey('edit_mode', $aApps, 'The apps get the Edit mode switch.');
        $this->assertSame(_t('_sys_page_inplace_edit_mode'), $aApps['edit_mode']['title_attr'] ?? null);

        setParam('sys_page_inplace_edit', '');
        $this->assertNotContains('edit_mode', array_column($oFooter->getMenuItems(), 'name'), 'Not with the setting off.');
        setParam('sys_page_inplace_edit', 'on');

        $this->bxLoginAsUser();
        $this->assertNotContains('edit_mode', array_column($oFooter->getMenuItems(), 'name'), 'Not for a member.');
        $this->assertNotContains('edit_mode', array_column($oFooter->getMenuItemsForApps(), 'name'), 'Not for a member in the apps.');
        $this->assertStringNotContainsString(BxBaseMenuFooter::POPUP_INPLACE_EDIT, $oFooter->getSwitcherPopups());
        $this->bxLoginAsAdmin();

        // The copyright notice changes its own string, markers and all, as nothing else shows it.
        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $aItems = (new BxDolMenuQuery($aMenu))->getMenuItemsFromSet($aMenu['set_name']);
        if (empty($aItems['copyright']))
            $this->markTestSkipped('The footer has no copyright notice.');

        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('menu', 'copyright', 'sys_footer');
        $this->assertSame('_sys_txt_copyright_full', $aTarget['key'] ?? null);
        $this->assertSame(0, $aTarget['uses'], 'Never a key of its own.');

        $sOld = $this->_string('_sys_txt_copyright_full');
        $oCache = bx_content_cache_obj();
        $sCacheKey = bx_content_cache_key('menu_sys_footer_test_inplace');
        $oCache->setData($sCacheKey, 'old');
        try {
            $this->assertSame('© {0} {1}. Test.', $oPage->saveInplaceText($aTarget, '© {0} {1}. Test.'));
            $this->assertNull($oCache->getData($sCacheKey), 'The menus show the new text.');
            $this->assertSame('© {0} {1}. Test.', $this->_string('_sys_txt_copyright_full'));
            $this->assertSame('', (string)BxDolDb::getInstance()->getOne("SELECT `title` FROM `sys_menu_items` WHERE `id` = " . (int)$aItems['copyright']['id'] . " AND `title` LIKE '_sys_menu_item_title_" . (int)$aItems['copyright']['id'] . "%'"), 'The item keeps its title.');
        } finally {
            BxDolStudioLanguagesUtils::getInstance()->updateLanguageString('_sys_txt_copyright_full', (string)$sOld, (int)BxDolLanguages::getInstance()->getCurrentLangId());
        }
    }

    public function testTextIsSavedPerLanguage(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $iLangId = (int)BxDolLanguages::getInstance()->getCurrentLangId();
        $aLanguages = BxDolLanguages::getInstance()->getLanguages(true);

        $sKey = $this->_addKey('Old');
        $iId = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);
        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iId);

        $this->assertFalse($oPage->saveInplaceText($aTarget, [$iLangId => ' ']), 'The current language may not be left empty.');
        $this->assertSame('Old', $this->_string($sKey));

        // Every language given is saved; one left empty keeps its text.
        $aTexts = [];
        foreach (array_keys($aLanguages) as $iId2)
            $aTexts[(int)$iId2] = (int)$iId2 == $iLangId ? 'Current' : '';
        $this->assertSame('Current', $oPage->saveInplaceText($aTarget, $aTexts));

        $oUtils = BxDolStudioLanguagesUtils::getInstance();
        foreach (array_keys($aLanguages) as $iId2) {
            $this->assertSame((int)$iId2 == $iLangId ? 'Current' : 'Old', $oUtils->getLanguageString($sKey, (int)$iId2)['string'] ?? null, 'Language ' . $iId2);
            $this->assertSame((int)$iId2 == $iLangId ? 'Current' : 'Old', $oPage->getInplaceTextSource($aTarget, (int)$iId2));
        }

        // A text block is saved in the language asked for.
        $iBlock = $this->_addBlock('lang', '');
        $this->_aKeys[] = '_sys_bpb_content_' . $iBlock;
        $this->assertTrue($oPage->saveInplaceEdit($oPage->getInplaceEditBlock($iBlock), '<p>Mine</p>', $iLangId));
        $this->assertSame('<p>Mine</p>', $oPage->getInplaceEditSource($oPage->getInplaceEditBlock($iBlock), $iLangId));
    }

    public function testAnotherLanguageAloneIsSavedAndTheKeyKeepsItsCategory(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $iLangId = (int)BxDolLanguages::getInstance()->getCurrentLangId();
        $this->_oPdo->exec("INSERT INTO `sys_localization_languages` (`Name`, `Flag`, `Title`, `LanguageCountry`, `Enabled`) VALUES ('zz', 'zz', 'Test language', 'zz_ZZ', 1)");
        $this->_iLanguage = (int)$this->_oPdo->lastInsertId();
        BxDolDb::getInstance()->cleanMemoryAll();

        // A key of the system category, as a module's or the core's own captions are.
        $sKey = '_sys_test_inplace_' . bin2hex(random_bytes(4));
        $this->assertNotFalse(BxDolStudioLanguagesUtils::getInstance()->addLanguageString($sKey, 'Old', 0, BX_DOL_LANGUAGE_CATEGORY_SYSTEM));
        $this->_aKeys[] = $sKey;

        $iId = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);
        $oPage = $this->_page();
        $aTarget = $oPage->getInplaceTextTarget('block', (string)$iId);

        // Only the other language changes: the current one's text is the same, which is no failure.
        $this->assertSame('Old', $oPage->saveInplaceText($aTarget, [$iLangId => 'Old', $this->_iLanguage => 'New']));
        $this->assertSame('New', BxDolStudioLanguagesUtils::getInstance()->getLanguageString($sKey, $this->_iLanguage)['string'] ?? null);
        $this->assertSame('Old', $this->_string($sKey));

        // Nothing changed at all: saved too.
        $this->assertSame('Old', $oPage->saveInplaceText($aTarget, [$iLangId => 'Old', $this->_iLanguage => 'New']));

        // The key stays in its category: a module's strings are removed with the module by their category.
        $oStatement = $this->_oPdo->prepare('SELECT `IDCategory` FROM `sys_localization_keys` WHERE `Key` = :key');
        $oStatement->execute(['key' => $sKey]);
        $this->assertSame(BX_DOL_LANGUAGE_CATEGORY_SYSTEM, (int)$oStatement->fetchColumn());
    }

    public function testTheNewOrderKeepsWhatIsNotShownInItsPlace(): void
    {
        // a, h (not shown), b, c: c is moved before a.
        $this->assertSame([3 => 10, 2 => 20, 1 => 30, 4 => 40], BxBasePage::getInplaceOrder([1 => 10, 2 => 20, 3 => 30, 4 => 40], [3, 1, 4]));
        $this->assertSame([3 => 10, 1 => 20, 2 => 30, 4 => 40], BxBasePage::getInplaceOrder([1 => 10, 2 => 20, 3 => 30, 4 => 40], [3, 1, 2, 4]), 'All shown.');

        // Moved in from another list: after the place it was dropped at; moved out: gone.
        $this->assertSame([1 => 5, 9 => 7, 2 => 8], BxBasePage::getInplaceOrder([1 => 5, 2 => 7], [1, 9, 2], [1 => true, 9 => true, 2 => true]));
        $this->assertSame([2 => 7], BxBasePage::getInplaceOrder([1 => 5, 2 => 7], [2], [1 => true, 2 => true]));
        $this->assertSame([9 => 1], BxBasePage::getInplaceOrder([], [9], [9 => true]), 'An empty cell starts at 1.');

        // The same numbers twice: they grow all the same.
        $this->assertSame([2 => 0, 1 => 1, 3 => 2], BxBasePage::getInplaceOrder([1 => 0, 2 => 0, 3 => 0], [2, 1, 3]));
    }

    public function testBlocksMoveInTheirCellAndToAnother(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $aBackup = $this->_blocksPlaces();
        $iA = $this->_addBlock('html', '<p>A</p>');
        $iB = $this->_addBlock('html', '<p>B</p>');
        $iC = $this->_addBlock('html', '<p>C</p>');
        $aCell1 = array_keys(array_filter($this->_blocksPlaces(), fn($a) => $a[0] == 1));

        try {
            $oPage = $this->_page();

            // C before A, in cell 1: the others there keep their places.
            $aShown = array_values(array_diff($aCell1, [$iC]));
            array_splice($aShown, array_search($iA, $aShown), 0, [$iC]);
            $this->assertTrue($oPage->saveInplaceBlocksOrder([1 => $aShown]));
            $this->assertSame($aShown, array_keys(array_filter($this->_blocksPlaces(), fn($a) => $a[0] == 1)));

            // B to cell 2, at its start.
            $aCell2 = array_keys(array_filter($this->_blocksPlaces(), fn($a) => $a[0] == 2));
            $this->assertTrue($oPage->saveInplaceBlocksOrder([1 => array_values(array_diff($aShown, [$iB])), 2 => array_merge([$iB], $aCell2)]));
            $aPlaces = $this->_blocksPlaces();
            $this->assertSame(2, $aPlaces[$iB][0]);
            $this->assertSame(array_merge([$iB], $aCell2), array_keys(array_filter($aPlaces, fn($a) => $a[0] == 2)));

            // Not a block of this page, a cell the page doesn't have, a block twice.
            $iOther = $this->_addBlock('html', '<p>X</p>', 'sys_dashboard');
            $this->assertFalse($oPage->saveInplaceBlocksOrder([1 => [$iOther, $iA]]));
            $this->assertFalse($oPage->saveInplaceBlocksOrder([99 => [$iA]]));
            $this->assertFalse($oPage->saveInplaceBlocksOrder([1 => [$iA], 2 => [$iA]]));

            $this->bxLoginAsUser();
            $this->assertFalse($oPage->saveInplaceBlocksOrder([1 => [$iA, $iC]]), 'Not for a member.');
        } finally {
            $this->_restoreBlocksPlaces($aBackup);
        }
    }

    public function testMenuItemsMoveAmongTheirMenusItems(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $aBackup = BxDolMenuQuery::getMenuItemsOrder('sys_footer');
        $sA = 'test_inplace_a_' . bin2hex(random_bytes(3));
        $sB = 'test_inplace_b_' . bin2hex(random_bytes(3));
        $iA = $this->_addMenuItem('sys_footer', $sA, '_sys_test_a', '');
        $iB = $this->_addMenuItem('sys_footer', $sB, '_sys_test_b', '');

        try {
            $oPage = $this->_page();
            bx_content_cache_set('menu_sys_footer_test_inplace_order', 'cached');

            // B before A; a name the set doesn't have (an item a class adds) is left out.
            $this->assertTrue($oPage->saveInplaceMenuOrder('sys_footer', [$sB, 'no_such_item', $sA]));
            $aItems = BxDolMenuQuery::getMenuItemsOrder('sys_footer');
            $this->assertLessThan($aItems[$iA]['order'], $aItems[$iB]['order']);
            foreach ($aBackup as $iId => $aItem)
                $this->assertSame($aItem['order'], $aItems[$iId]['order'], 'The other items stay: ' . $aItem['name']);
            $this->assertNull(bx_content_cache_get('menu_sys_footer_test_inplace_order'), "The menus' cache is dropped.");

            $this->assertFalse($oPage->saveInplaceMenuOrder('no_such_menu', [$sB, $sA]));
            $this->assertFalse($oPage->saveInplaceMenuOrder('sys_footer', [$sA]), 'Nothing to change places with.');
        } finally {
            foreach ($aBackup as $iId => $aItem)
                BxDolMenuQuery::setMenuItemOrder($iId, $aItem['order']);
        }
    }

    public function testFormFieldsMoveAmongTheirDisplaysFields(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sDisplay = 'sys_account_settings_pwd';
        $aBackup = BxDolFormQuery::getDisplayInputsOrder($sDisplay);
        if (count($aBackup) < 2)
            $this->markTestSkipped('The form has no fields to move.');

        try {
            $oPage = $this->_page();
            $aIds = array_column($aBackup, 'input_id');
            $aNew = array_reverse($aIds);
            $this->assertTrue($oPage->saveInplaceFormOrder($sDisplay, $aNew));
            $this->assertSame($aNew, array_column(BxDolFormQuery::getDisplayInputsOrder($sDisplay), 'input_id'));

            // A field of another display.
            $aOther = BxDolFormQuery::getDisplayInputsOrder('sys_login_step3');
            $this->assertFalse($oPage->saveInplaceFormOrder($sDisplay, [$aIds[0], (int)current($aOther)['input_id']]));

            // The form marks its fields for the operator in edit mode, not for a member.
            $sForm = BxDolForm::getObjectInstance('sys_account', $sDisplay)->getCode();
            $this->assertStringContainsString('data-bx-inplace-display="' . $sDisplay . '"', $sForm);
            $this->assertMatchesRegularExpression('/data-bx-inplace-field="\d+"/', $sForm);

            $this->bxLoginAsUser();
            $this->assertStringNotContainsString('data-bx-inplace-field', BxDolForm::getObjectInstance('sys_account', $sDisplay)->getCode());
        } finally {
            foreach ($aBackup as $iId => $aInput)
                BxDolFormQuery::setDisplayInputOrder($iId, $aInput['order']);
        }
    }

    public function testAMoveIsAPostWithTheCsrfToken(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET['t'] = 'menu';
        try {
            ob_start();
            $this->_page()->performActionInplaceOrder();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(4, $aAnswer['code'] ?? null, 'A GET changes nothing.');

            $this->bxBecomeGuest();
            ob_start();
            $this->_page()->performActionInplaceOrder();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(1, $aAnswer['code'] ?? null);
        } finally {
            unset($_GET['t']);
        }
    }

    public function testAMenuItemOpensStudiosEditWindowForTheAdministrator(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $sName = 'test_inplace_studio_' . bin2hex(random_bytes(3));
        $iId = $this->_addMenuItem('sys_footer', $sName, '_sys_test_a', '');

        $oPage = $this->_page();
        foreach (array_keys(BxDolPage::INPLACE_STUDIO_KINDS) as $sKind)
            $this->assertTrue(BxDolPage::isInplaceStudioAllowed($sKind), 'The administrator has Studio for ' . $sKind . '.');
        $this->assertFalse(BxDolPage::isInplaceStudioAllowed('no_such_kind'));

        $aItem = $oPage->getInplaceStudioMenuItem('sys_footer', $sName);
        $this->assertSame('sys_studio_nav_items', $aItem['o'] ?? null);
        $this->assertSame($iId, $aItem['id'] ?? null, "The item is found by its menu's set and its name.");
        $this->assertSame(['module' => 'system', 'set' => 'sys_footer'], (array)$aItem['query_append']);
        $this->assertSame('oBxDolStudioNavigationItems', $aItem['objects'][0]['name'] ?? null, "The window's fields call Studio's script of menu items.");
        $this->assertStringContainsString('navigation_items.js', $aItem['js'][0]['u'] ?? '');

        $this->assertFalse($oPage->getInplaceStudioMenuItem('sys_footer', 'no_such_item'), 'An item a class adds is not in Studio.');
        $this->assertFalse($oPage->getInplaceStudioMenuItem('no_such_menu', $sName));

        // The page loads what every window needs, and shows the buttons for what the role has, only for the administrator.
        $oOptions = new ReflectionMethod($oPage, '_getInplaceStudioOptions');
        $aOptions = $oOptions->invoke($oPage);
        $this->assertSame(array_keys(BxDolPage::INPLACE_STUDIO_KINDS), $aOptions['aKinds']);
        $this->assertStringContainsString('BxDolGrid.js', $aOptions['aJs'][0]['u'] ?? '');

        $_GET['t'] = 'menu_item';
        $_GET['n'] = 'sys_footer';
        $_GET['i'] = $sName;
        try {
            ob_start();
            $oPage->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(0, $aAnswer['code'] ?? null);
            $this->assertSame($iId, $aAnswer['id'] ?? null);

            $_GET['t'] = 'no_such_kind';
            ob_start();
            $oPage->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(1, $aAnswer['code'] ?? null);

            $this->bxLoginAsUser();
            $this->assertFalse(BxDolPage::isInplaceStudioAllowed('menu_item'), 'Never a member.');
            $this->assertNull($oOptions->invoke($this->_page()));

            $_GET['t'] = 'menu_item';
            ob_start();
            $this->_page()->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(1, $aAnswer['code'] ?? null);
        } finally {
            unset($_GET['t'], $_GET['n'], $_GET['i']);
        }
    }

    public function testAMenuAFormItsFieldAndABlockOpenStudiosEditWindows(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $oDb = BxDolDb::getInstance();
        $oPage = $this->_page();

        $aMenu = $oPage->getInplaceStudioMenu('sys_footer');
        $this->assertSame('sys_studio_nav_menus', $aMenu['o'] ?? null);
        $this->assertSame((int)$oDb->getOne("SELECT `id` FROM `sys_objects_menu` WHERE `object` = 'sys_footer'"), $aMenu['id']);
        $this->assertSame('oBxDolStudioNavigationMenus', $aMenu['objects'][0]['name'] ?? null);
        $this->assertFalse($oPage->getInplaceStudioMenu('no_such_menu'));

        // The login form's Password field, in the display it is shown in.
        $aRow = $oDb->getRow("SELECT `d`.`id` AS `di_id`, `i`.`id` AS `input_id` FROM `sys_form_display_inputs` AS `d` INNER JOIN `sys_form_inputs` AS `i` ON (`i`.`object` = 'sys_login' AND `i`.`name` = `d`.`input_name`) WHERE `d`.`display_name` = 'sys_login' AND `d`.`input_name` = 'Password'");
        if (empty($aRow))
            $this->markTestSkipped('The login form has no Password field.');

        $aField = $oPage->getInplaceStudioField('sys_login', (int)$aRow['input_id']);
        $this->assertSame('sys_studio_forms_fields', $aField['o'] ?? null);
        $this->assertSame((int)$aRow['di_id'], $aField['id'], "Studio's grid of fields edits the field's row in the display.");
        $this->assertSame(['module' => 'system', 'object' => 'sys_login', 'display' => 'sys_login'], (array)$aField['query_append']);
        $this->assertSame('oBxDolStudioFormsFields', $aField['objects'][0]['name'] ?? null);
        $this->assertFalse($oPage->getInplaceStudioField('sys_login', 0));
        $this->assertFalse($oPage->getInplaceStudioField('no_such_display', (int)$aRow['input_id']));

        $aForm = $oPage->getInplaceStudioForm('sys_login');
        $this->assertSame('sys_studio_forms', $aForm['o'] ?? null);
        $this->assertSame((int)$oDb->getOne("SELECT `id` FROM `sys_objects_form` WHERE `object` = 'sys_login'"), $aForm['id']);
        $this->assertFalse($oPage->getInplaceStudioForm('no_such_display'));

        $iBlock = $this->_addBlock('raw', '<p>Raw</p>');
        $aBlock = $oPage->getInplaceStudioBlock($iBlock);
        $this->assertSame($iBlock, $aBlock['id'] ?? null);
        $this->assertSame(self::PAGE, $aBlock['builder']['page'] ?? null, "The builder's page is the block's page.");
        $this->assertSame('oBxDolStudioBuilderPage', $aBlock['builder']['object'] ?? null);
        $this->assertSame('adm-bp-edit-block-popup', $aBlock['builder']['html_ids']['edit_block_popup_id'] ?? null);
        $this->assertStringContainsString('builder_page.js', implode(' ', array_column($aBlock['js'], 'u')));
        $this->assertFalse($oPage->getInplaceStudioBlock(0));

        $_GET['t'] = 'field';
        $_GET['d'] = 'sys_login';
        $_GET['i'] = (string)$aRow['input_id'];
        try {
            ob_start();
            $oPage->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(0, $aAnswer['code'] ?? null);
            $this->assertSame((int)$aRow['di_id'], $aAnswer['id'] ?? null);

            $_GET['t'] = 'block';
            $_GET['i'] = (string)$iBlock;
            ob_start();
            $oPage->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(0, $aAnswer['code'] ?? null);
            $this->assertSame($iBlock, $aAnswer['id'] ?? null);

            $_GET['i'] = '0';
            ob_start();
            $oPage->performActionInplaceStudio();
            $aAnswer = json_decode(ob_get_clean(), true);
            $this->assertSame(2, $aAnswer['code'] ?? null);
        } finally {
            unset($_GET['t'], $_GET['d'], $_GET['i']);

            // BxDolGrid::getObjectInstance keeps a grid for the whole process, so the Studio grids made here would
            // reach later tests (whose role may not allow them).
            foreach (array_keys($GLOBALS['bxDolClasses'] ?? []) as $sKey)
                if (str_starts_with($sKey, 'BxDolGrid!sys_studio_'))
                    unset($GLOBALS['bxDolClasses'][$sKey]);
        }
    }

    public function testTheAppsAreToldWhatTheEditModeMayDo(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();

        $aInplace = BxDolPage::getInplaceEditAPI();
        $this->assertTrue($aInplace['text'] ?? null);
        $this->assertTrue($aInplace['order'] ?? null);
        $this->assertSame(array_keys(BxDolPage::INPLACE_STUDIO_KINDS), $aInplace['settings'] ?? null);

        $this->bxLoginAsUser();
        $this->assertNull(BxDolPage::getInplaceEditAPI(), 'Nothing for a member.');

        setParam('sys_page_inplace_edit', '');
        $this->bxLoginAsAdmin();
        $this->assertNull(BxDolPage::getInplaceEditAPI(), 'Nothing with the setting off.');
    }

    public function testAMenuAndAFormForTheAppsSayWhatTheEditModeChanges(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;

        $sTitle = $this->_addKey('Apps title');
        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $sName = 'test-inplace-' . bin2hex(random_bytes(4));
        $this->_addMenuItem($aMenu['set_name'], $sName, $sTitle, '');
        $sMarker = 'test-inplace-' . bin2hex(random_bytes(4));
        $this->_addMenuItem($aMenu['set_name'], $sMarker, $this->_addKey('Hi {test_inplace_name}'), '');
        BxDolDb::getInstance()->cleanMemoryAll();

        $oMenu = new BxTemplMenu(array_merge($aMenu, ['cache' => 'off']), BxDolTemplate::getInstance());
        $oMenu->addMarkers(['test_inplace_name' => 'Ann']);
        $aCode = $oMenu->getCodeAPI();
        $this->assertTrue($aCode['inplace']);
        $aItems = array_column($aCode['items'], null, 'name');
        $this->assertSame(['title'], $aItems[$sName]['inplace'] ?? null, 'Its title is shown as its string.');
        $this->assertSame([], $aItems[$sMarker]['inplace'] ?? null, 'A title made with markers is not edited in place.');

        $aForm = BxDolForm::getObjectInstance('sys_login', 'sys_login')->getCodeAPI();
        $this->assertTrue($aForm['params']['inplace']);
        $aInput = BxDolFormQuery::getInputByName('sys_login', 'ID');
        $this->assertSame((int)$aInput['id'], $aForm['inputs']['ID']['inplace']['field'] ?? null);
        $this->assertIsBool($aForm['inputs']['ID']['inplace']['caption']);

        $this->bxLoginAsUser();
        $oMenu = new BxTemplMenu(array_merge($aMenu, ['cache' => 'off']), BxDolTemplate::getInstance());
        $aCode = $oMenu->getCodeAPI();
        $this->assertFalse($aCode['inplace'], 'A member gets no marks.');
        $this->assertArrayNotHasKey('inplace', array_column($aCode['items'], null, 'name')[$sName] ?? []);
        $aForm = BxDolForm::getObjectInstance('sys_login', 'sys_login')->getCodeAPI();
        $this->assertFalse($aForm['params']['inplace']);
        $this->assertArrayNotHasKey('inplace', $aForm['inputs']['ID']);
    }

    public function testTheAppsEditACaptionAndMoveAMenusItems(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;

        $sKey = $this->_addKey('Old apps title');
        $iId = $this->_addBlock('html', '<p>x</p>', self::PAGE, 1, $sKey);
        $oPage = $this->_page();
        $aTarget = ['t' => 'block', 'i' => (string)$iId];

        $aText = $oPage->getInplaceTextFormAPI($aTarget);
        $this->assertSame(0, $aText['code']);
        $this->assertSame(1, $aText['uses']);
        $iLangId = (int)BxDolLanguages::getInstance()->getCurrentLangId();
        $this->assertSame('Old apps title', $aText['form']['inputs']['text_' . $iLangId]['value'] ?? null);
        foreach ($aText['form']['inputs']['controls'] as $mixedKey => $aControl)
            if (is_numeric($mixedKey))
                $this->assertNotSame('reset', $aControl['type'] ?? '', "The apps close the form themselves.");

        $this->assertSame(3, $oPage->saveInplaceTextAPI($aTarget, ['text_' . $iLangId => ' '])['code'], 'Not empty.');
        $aSaved = $oPage->saveInplaceTextAPI($aTarget, ['text_' . $iLangId => 'New apps title']);
        $this->assertSame(0, $aSaved['code']);
        $this->assertSame('New apps title', $this->_string($sKey));
        $this->assertSame(0, $oPage->saveInplaceTextAPI($aTarget, ['text_' . $iLangId => 'New apps title'])['code'], 'Saved unchanged.');
        $this->assertSame(2, $oPage->getInplaceTextFormAPI(['t' => 'block', 'i' => '0'])['code']);

        // A cell named as the page's API names it: cell_<number>, or the layout's name, found by its blocks.
        $aBlocksBackup = $this->_blocksPlaces();
        try {
            $aCell = array_keys(array_filter($aBlocksBackup, fn($a) => $a[0] == 1));
            $aMoved = array_merge([$iId], array_values(array_diff($aCell, [$iId])));
            $this->assertSame(0, $oPage->saveInplaceOrderAPI(['t' => 'block', 'cells' => ['cell_center' => $aMoved]])['code']);
            $this->assertSame($aMoved, array_keys(array_filter($this->_blocksPlaces(), fn($a) => $a[0] == 1)));
            $this->assertSame(0, $oPage->saveInplaceOrderAPI(['t' => 'block', 'cells' => ['cell_1' => $aCell]])['code']);
            $this->assertSame($aCell, array_keys(array_filter($this->_blocksPlaces(), fn($a) => $a[0] == 1)));
            $this->assertSame(3, $oPage->saveInplaceOrderAPI(['t' => 'block', 'cells' => ['cell_center' => [0]]])['code'], 'Not a block of the page.');
        } finally {
            $this->_restoreBlocksPlaces($aBlocksBackup);
        }

        $aBackup = BxDolMenuQuery::getMenuItemsOrder('sys_footer');
        $sA = 'test_inplace_a_' . bin2hex(random_bytes(3));
        $sB = 'test_inplace_b_' . bin2hex(random_bytes(3));
        $iA = $this->_addMenuItem('sys_footer', $sA, '_sys_test_a', '');
        $iB = $this->_addMenuItem('sys_footer', $sB, '_sys_test_b', '');
        try {
            $this->assertSame(0, $oPage->saveInplaceOrderAPI(['t' => 'menu', 'n' => 'sys_footer', 'items' => [$sB, $sA]])['code']);
            $aItems = BxDolMenuQuery::getMenuItemsOrder('sys_footer');
            $this->assertLessThan($aItems[$iA]['order'], $aItems[$iB]['order']);
            $this->assertSame(3, $oPage->saveInplaceOrderAPI(['t' => 'nothing'])['code']);
        } finally {
            foreach ($aBackup as $iItem => $aItem)
                BxDolMenuQuery::setMenuItemOrder($iItem, $aItem['order']);
        }

        // The services: a change is a POST.
        $oService = new BxTemplServicePages();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertSame(0, $oService->serviceGetInplaceText('home', json_encode($aTarget))['code']);
        $this->assertSame(4, $oService->serviceSetInplaceText('home', json_encode($aTarget))['code']);
        $this->assertSame(4, $oService->serviceSetInplaceOrder('home')['code']);
        $this->assertSame(2, $oService->serviceGetInplaceText('no-such-page', json_encode($aTarget))['code']);

        $this->bxLoginAsUser();
        $this->assertSame(1, $oService->serviceGetInplaceText('home', json_encode($aTarget))['code'], 'A member gets nothing.');
        $this->assertSame(1, $oPage->saveInplaceOrderAPI(['t' => 'menu', 'n' => 'sys_footer', 'items' => [$sA, $sB]])['code']);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testLanguageBlockRequiresARowChangeOnlyForNewBindings(bool $bDeleted): void
    {
        $this->bxLoginAsAdmin();
        $sLang = BxDolStudioLanguagesUtils::getInstance()->getCurrentLangName(false);
        $sBody = $this->_addKey('Original body');
        $iBlock = $this->_addBlock('lang', $sBody);
        $aBlock = ['id' => $iBlock, 'title' => '', 'content' => $sBody];
        $oForm = new BxTemplStudioFormView([
            'form_attrs' => ['id' => 'adm-bp-block-edit', 'method' => 'post'],
            'params' => ['db' => ['table' => 'sys_pages_blocks', 'key' => 'id', 'uri' => '', 'uri_title' => '', 'submit_name' => 'do_submit']],
            'inputs' => [
                'title' => ['name' => 'title', 'type' => 'text_translatable', 'value' => '', 'db' => ['pass' => 'Xss']],
                'content' => ['name' => 'content', 'type' => 'textarea_translatable', 'value' => $sBody, 'db' => ['pass' => 'XssHtml']],
            ],
        ]);
        if ($bDeleted) {
            $oStatement = $this->_oPdo->prepare('DELETE FROM sys_pages_blocks WHERE id = :id');
            $oStatement->execute(['id' => $iBlock]);
        }

        $aPost = $_POST;
        try {
            $_POST = ['title-' . $sLang => $bDeleted ? 'Deleted title' : '', 'content' => $sBody, 'content-' . $sLang => 'New body'];
            $mResult = $oForm->updateBuilderItem($aBlock);
            $aLabels = BxDolDb::getInstance()->getColumn("SELECT `Key` FROM sys_localization_keys WHERE `Key` LIKE :pattern", [
                'pattern' => '_sys_builder_label_' . $iBlock . '_%',
            ]);
            $this->_aKeys = array_merge($this->_aKeys, $aLabels);
            $this->assertSame($bDeleted ? false : 1, $mResult);
            $this->assertSame([], $aLabels);
            $this->assertSame($bDeleted ? 'Original body' : 'New body', $this->_string($sBody));
        } finally {
            $_POST = $aPost;
        }
    }

    public function testStudioBlockEditPreservesTheSharedMenuLabel(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;
        $oPage = $this->_page();
        $sLang = BxDolStudioLanguagesUtils::getInstance()->getCurrentLangName(false);
        $sKey = $this->_addKey('Shared title');
        $iBlock = $this->_addBlock('raw', 'Body', self::PAGE, 1, $sKey);
        $this->_addMenuItem('sys_footer', uniqid('test_caption_'), $sKey, '');

        $aResult = $oPage->getInplaceStudioFormAPI('block', ['i' => (string)$iBlock], ['title-' . $sLang => 'Only this block']);
        $this->assertSame(['code' => 0, 'saved' => true], $aResult);
        $sNew = $this->_aKeys[] = $this->_blockTitle($iBlock);
        $this->assertNotSame($sKey, $sNew);
        $this->assertSame('Only this block', $this->_string($sNew));
        $this->assertSame('Shared title', $this->_string($sKey));
    }

    #[TestWith(['text', 'caption'])]
    #[TestWith(['button', 'value'])]
    #[TestWith(['reset', 'value'])]
    #[TestWith(['submit', 'value'])]
    public function testStudioFormFieldEditKeepsTheOriginalCaption(string $sType, string $sLabel): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;
        $oPage = $this->_page();
        $sLang = BxDolStudioLanguagesUtils::getInstance()->getCurrentLangName(false);
        $aInput = BxDolFormQuery::getInputByName('sys_login', $sType === 'text' ? 'ID' : 'login');
        $aInput['type'] = $sType;
        if ($sLabel === 'value') {
            $aInput['value'] = $this->_addKey('Shared button');
            $this->_addMenuItem('sys_footer', uniqid('test_button_'), $aInput['value'], '');
        } else {
            $aInput['value'] = $this->_addKey('Literal default');
        }
        $sOriginal = $this->_string($aInput[$sLabel]);
        $this->assertNotEmpty($sOriginal);
        unset($aInput['id']);
        $sName = $aInput['name'] = uniqid('test_label_');
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_form_inputs` SET " . $oDb->arrayToSQL($aInput));
        $iInput = (int)$oDb->lastId();

        try {
            $oDb->query("INSERT INTO `sys_form_display_inputs` SET `display_name`='sys_login', `input_name`=:name, `order`=999", ['name' => $sName]);
            $oLanguage = BxDolStudioLanguagesUtils::getInstance();
            $this->assertEmpty($oLanguage->getOwnBuilderLabels([$aInput['value']]), 'A shared button has two bindings. A literal default has none.');
            $aResult = $oPage->getInplaceStudioFormAPI('field', ['d' => 'sys_login', 'i' => (string)$iInput], [$sLabel . '-' . $sLang => 'Another caption']);
            $this->assertSame(['code' => 0, 'saved' => true], $aResult);
            $aSaved = BxDolFormQuery::getInputByName('sys_login', $sName);
            $this->assertNotSame($aInput[$sLabel], $aSaved[$sLabel]);
            $this->assertSame('Another caption', $this->_string($aSaved[$sLabel]));
            $this->assertSame([$aSaved[$sLabel]], $oLanguage->getOwnBuilderLabels([$aSaved[$sLabel]]));
            $this->assertSame($sOriginal, $this->_string($aInput[$sLabel]));
            $this->assertSame($aInput['caption_system'], $aSaved['caption_system']);
            if ($sType === 'text') {
                $this->assertSame($aInput['value'], $aSaved['value']);
            }
        } finally {
            $aRow = BxDolFormQuery::getInputByName('sys_login', $sName);
            $oDb->query("DELETE FROM `sys_form_display_inputs` WHERE `display_name`='sys_login' AND `input_name`=:name", ['name' => $sName]);
            $oDb->query("DELETE FROM `sys_form_inputs` WHERE `id`=:id", ['id' => $iInput]);
            BxDolStudioLanguagesUtils::getInstance()->removeBuilderLabels('sys_form_inputs', [$aRow]);
        }
    }

    public function testAStudioWindowKeepsTheTextsOfLanguagesTheAppsDidNotSend(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;
        $oPage = $this->_page();
        $sLang = BxDolStudioLanguagesUtils::getInstance()->getCurrentLangName(false);

        // A second language: Studio checks a block's title in every language (checkLengthTranslatable).
        $this->_oPdo->exec("INSERT INTO `sys_localization_languages` (`Name`, `Flag`, `Title`, `LanguageCountry`, `Enabled`) VALUES ('zz', 'zz', 'Test language', 'zz_ZZ', 1)");
        $this->_iLanguage = (int)$this->_oPdo->lastInsertId();
        BxDolDb::getInstance()->cleanMemoryAll();

        $sTitle = $this->_addKey('Block title');
        $iBlock = $this->_addBlock('raw', '<p>Raw</p>', self::PAGE, 1, $sTitle);

        // The apps send the text in the language they show.
        $aSaved = $oPage->getInplaceStudioFormAPI('block', ['i' => (string)$iBlock], ['title-' . $sLang => 'Block title saved']);
        $this->assertSame(['code' => 0, 'saved' => true], $aSaved);
        $this->assertSame('Block title saved', $this->_string($sTitle));

        $aOther = BxDolStudioLanguagesUtils::getInstance()->getLanguageString($sTitle, $this->_iLanguage);
        $this->assertSame('Block title', $aOther['string'] ?? null, 'The other language keeps its text.');
    }

    public function testTheAppsGetStudiosEditWindowsAsFormsAndSaveThem(): void
    {
        setParam('sys_page_inplace_edit', 'on');
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;
        $oPage = $this->_page();
        $sLang = BxDolStudioLanguagesUtils::getInstance()->getCurrentLangName(false);

        // A menu item: every setting Studio has, its title in every language.
        $sTitle = $this->_addKey('Studio title');
        $sName = 'test_inplace_studio_' . bin2hex(random_bytes(3));
        $iItem = $this->_addMenuItem('sys_footer', $sName, $sTitle, '');
        $this->_oPdo->exec("UPDATE `sys_menu_items` SET `link` = 'page.php?i=test-inplace', `icon` = 'star' WHERE `id` = " . $iItem);

        $aWindow = $oPage->getInplaceStudioFormAPI('menu_item', ['n' => 'sys_footer', 'i' => $sName]);
        $this->assertSame(0, $aWindow['code'], $aWindow['msg'] ?? '');
        $this->assertNotSame('', $aWindow['title'], "The window's title.");
        $aInputs = $aWindow['form']['inputs'];
        $this->assertSame('text_translatable', $aInputs['title']['type'] ?? null);
        $this->assertSame('Studio title', $aInputs['title']['values'][$sLang] ?? null);
        $this->assertSame('page.php?i=test-inplace', $aInputs['link']['value'] ?? null);
        $this->assertArrayNotHasKey('icon_image', $aInputs, 'No file fields.');
        $this->assertArrayNotHasKey('icon_preview', $aInputs, "No Studio's own HTML.");

        // Saved: what was sent changes, what wasn't stays.
        $aSaved = $oPage->getInplaceStudioFormAPI('menu_item', ['n' => 'sys_footer', 'i' => $sName], ['title-' . $sLang => 'Saved title', 'link' => 'page.php?i=test-inplace-2']);
        $this->assertSame(['code' => 0, 'saved' => true], $aSaved);
        $aRow = BxDolDb::getInstance()->getRow('SELECT `title`, `link`, `icon`, `active` FROM `sys_menu_items` WHERE `id` = ' . $iItem);
        $this->assertSame($sTitle, $aRow['title'], 'The item keeps its key.');
        $this->assertSame('Saved title', $this->_string($sTitle));
        $this->assertSame('page.php?i=test-inplace-2', $aRow['link']);
        $this->assertSame('star', $aRow['icon'], 'A field not sent keeps its value.');

        // Not valid: the window again, with its errors.
        $iBlock = $this->_addBlock('raw', '<p>Raw</p>', self::PAGE, 1, $this->_addKey('Block title'));
        $aInvalid = $oPage->getInplaceStudioFormAPI('block', ['i' => (string)$iBlock], ['title-' . $sLang => 'x']);
        $this->assertSame(0, $aInvalid['code']);
        $this->assertArrayHasKey('form', $aInvalid, 'A title too short: the form with its error.');

        $aSaved = $oPage->getInplaceStudioFormAPI('block', ['i' => (string)$iBlock], ['title-' . $sLang => 'Block title saved']);
        $this->assertSame(['code' => 0, 'saved' => true], $aSaved);
        $this->assertSame('Block title saved', $this->_string($this->_blockTitle($iBlock)));
        $this->assertSame('<p>Raw</p>', BxDolDb::getInstance()->getOne('SELECT `content` FROM `sys_pages_blocks` WHERE `id` = ' . $iBlock), 'The content stays.');

        // A menu, a form and a field have their windows too; a field's type stays as it is.
        $this->assertSame(0, $oPage->getInplaceStudioFormAPI('menu', ['n' => 'sys_footer'])['code']);
        $this->assertSame(0, $oPage->getInplaceStudioFormAPI('form', ['d' => 'sys_login'])['code']);
        $aInput = BxDolFormQuery::getInputByName('sys_login', 'Password');
        if (!empty($aInput)) {
            $aField = $oPage->getInplaceStudioFormAPI('field', ['d' => 'sys_login', 'i' => (string)$aInput['id']]);
            $this->assertSame(0, $aField['code'], $aField['msg'] ?? '');
            $this->assertSame('hidden', $aField['form']['inputs']['type']['type'] ?? null);
            if (isset($aField['form']['inputs']['type_display']))
                $this->assertSame('hidden', $aField['form']['inputs']['type_display']['type'], "The type is shown in Studio only.");
            foreach ($aField['form']['inputs'] as $aFieldInput)
                if (isset($aFieldInput['required']))
                    $this->assertIsBool($aFieldInput['required'], "Studio's '0' reads as true in the apps.");
        }

        $this->assertSame(2, $oPage->getInplaceStudioFormAPI('menu_item', ['n' => 'sys_footer', 'i' => 'no_such_item'])['code']);
        $this->assertSame(1, $oPage->getInplaceStudioFormAPI('no_such_kind', [])['code']);

        $this->bxLoginAsUser();
        $this->assertSame(1, $oPage->getInplaceStudioFormAPI('menu_item', ['n' => 'sys_footer', 'i' => $sName])['code'], 'A member gets nothing.');
    }

    public function testTheCellsOfTheLayoutAreFoundInItsTemplate(): void
    {
        $oPage = $this->_page();
        $oMethod = new ReflectionMethod($oPage, '_getInplaceCells');
        $oObject = new ReflectionProperty($oPage, '_aObject');
        $aObject = $oObject->getValue($oPage);

        $aCells = $oMethod->invoke($oPage);
        $this->assertSame(range(1, (int)$aObject['cells_number']), array_values(array_unique($aCells)), 'Every cell of the page, once.');

        // The wiki's layout holds cell 1 in its second element, the included rows' cells come too, cell 0 doesn't.
        $oObject->setValue($oPage, array_merge($aObject, ['template' => 'layout_1_column_wiki.html', 'cells_number' => 1]));
        $this->assertSame(['bx-layout-cell-2' => 1], $oMethod->invoke($oPage));

        $oObject->setValue($oPage, array_merge($aObject, ['template' => 'layout_top_area_2_columns.html', 'cells_number' => 3]));
        $this->assertSame(['bx-layout-cell-1' => 1, 'bx-layout-cell-2' => 2, 'bx-layout-cell-3' => 3], $oMethod->invoke($oPage));
    }

    /** The page's blocks in its cells: id => [cell, order], in order. */
    private function _blocksPlaces(): array
    {
        $aResult = [];
        foreach ((new BxDolPageQuery(['object' => self::PAGE]))->getPageBlocksPlaces(self::PAGE) as $iId => $a)
            $aResult[$iId] = [$a['cell_id'], $a['order']];

        return $aResult;
    }

    private function _restoreBlocksPlaces(array $aPlaces): void
    {
        $oStatement = $this->_oPdo->prepare('UPDATE `sys_pages_blocks` SET `cell_id` = :cell, `order` = :order WHERE `id` = :id');
        foreach ($aPlaces as $iId => $a)
            $oStatement->execute(['id' => $iId, 'cell' => $a[0], 'order' => $a[1]]);
    }

    private function _addMenuItem(string $sSet, string $sName, string $sTitle, string $sInfo): int
    {
        $oStatement = $this->_oPdo->prepare("INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `info`, `link`, `onclick`, `target`, `icon`, `addon`, `markers`, `submenu_object`, `visibility_custom`, `config_api`, `active`, `active_api`, `order`) VALUES (:set, 'system', :name, '', :title, :info, '', '', '', '', '', '', '', '', '', 1, 1, 999)");
        $oStatement->execute(['set' => $sSet, 'name' => $sName, 'title' => $sTitle, 'info' => $sInfo]);

        $iId = (int)$this->_oPdo->lastInsertId();
        $this->_aMenuItems[] = $iId;
        return $iId;
    }

    private function _addKey(string $sText): string
    {
        $sKey = '_sys_test_inplace_' . bin2hex(random_bytes(4));
        $this->assertNotFalse(BxDolStudioLanguagesUtils::getInstance()->addLanguageString($sKey, $sText));
        $this->_aKeys[] = $sKey;
        return $sKey;
    }

    private function _string(string $sKey): ?string
    {
        $aString = BxDolStudioLanguagesUtils::getInstance()->getLanguageString($sKey, (int)BxDolLanguages::getInstance()->getCurrentLangId());
        return $aString['string'] ?? null;
    }

    private function _blockTitle(int $iId): string
    {
        return (string)BxDolDb::getInstance()->getOne('SELECT `title` FROM `sys_pages_blocks` WHERE `id` = ' . $iId);
    }

    private function _page(): BxDolPage
    {
        $oPage = BxDolPage::getObjectInstance(self::PAGE);
        $this->assertNotFalse($oPage);
        return $oPage;
    }

    private function _apiElement(int $iId): array
    {
        $aCells = $this->_page()->getPageBlocksAPI(['system:block_' . $iId]);
        foreach ($aCells as $aCell)
            foreach ($aCell as $aElement)
                if ((int)$aElement['id'] == $iId)
                    return $aElement;

        $this->fail('Block ' . $iId . ' is not on the page for the apps.');
    }

    private function _addBlock(string $sType, string $sContent, string $sObject = self::PAGE, int $iActive = 1, string $sTitle = ''): int
    {
        $oStatement = $this->_oPdo->prepare("INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `active_api`, `order`) VALUES (:object, 1, 'system', '', :title, 11, 2147483647, :type, :content, 1, 0, :active, 1, 999)");
        $oStatement->execute(['object' => $sObject, 'type' => $sType, 'content' => $sContent, 'active' => $iActive, 'title' => $sTitle]);

        $iId = (int)$this->_oPdo->lastInsertId();
        $this->_aBlocks[] = $iId;
        return $iId;
    }
}
