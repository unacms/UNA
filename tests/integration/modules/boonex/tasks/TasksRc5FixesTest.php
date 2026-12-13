<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Tasks, RC5 testing:
 * - the budget in points and the usage rates reach updated sites (tables, columns, forms, grids, the
 *   Rates block), so logging time no longer fails on bx_tasks_budget_usage_rates;
 * - Edit state opens on the task's state;
 * - Tasks home offers New task and says where tasks are created when there are none;
 * - an archived community (profile status hidden) is not offered in "Post to".
 *
 * It adds one task in a community id no profile has and removes it.
 */
#[Group('integration')]
class TasksRc5FixesTest extends BxDolIntegrationTestCase
{
    /** @var BxTasksModule */
    protected $_oModule;
    protected $_aTaskIds = [];
    protected $_iGroup = 0;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_tasks'))
            $this->markTestSkipped('Tasks is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_tasks');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        if ($this->_aTaskIds)
            $oDb->query("DELETE FROM `bx_tasks_tasks` WHERE `id` IN (" . implode(',', array_map('intval', $this->_aTaskIds)) . ")");

        if ($this->_iGroup && ($oGroup = BxDolProfile::getInstance($this->_iGroup)))
            $oGroup->delete(false, true, true);
        BxDolService::cleanMemoryCache();

        parent::tearDown();
    }

    public function testBudgetInPointsSchemaIsThere()
    {
        $oDb = BxDolDb::getInstance();

        $this->assertTrue($oDb->isTableExists('bx_tasks_budget_usage_rates'), 'Logging time reads the usage rates.');
        foreach ([['bx_tasks_time_track', 'points'], ['bx_tasks_budget', 'points_total'], ['bx_tasks_budget', 'points_spent'], ['bx_tasks_budget_track', 'points']] as $a)
            $this->assertTrue($oDb->isFieldExists($a[0], $a[1]), $a[0] . '.' . $a[1]);

        // what logging time asks for a performer's rate: no query error
        $this->assertIsArray($oDb->getAll("SELECT `rate` FROM `bx_tasks_budget_usage_rates` WHERE `context_id` = 0 AND `profile_id` = 0"));

        $this->assertSame('1', (string)$oDb->getOne("SELECT COUNT(*) FROM `sys_objects_form` WHERE `object` = 'bx_tasks_rate'"));
        $this->assertSame('1', (string)$oDb->getOne("SELECT COUNT(*) FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_budget' AND `name` = 'points'"));
        $this->assertSame('1', (string)$oDb->getOne("SELECT COUNT(*) FROM `sys_objects_grid` WHERE `object` = 'bx_tasks_rates_context_administration'"));
        $this->assertSame('1', (string)$oDb->getOne("SELECT COUNT(*) FROM `sys_pages_blocks` WHERE `object` = 'bx_tasks_context_budget_administration' AND `title_system` = '_bx_tasks_page_block_title_sys_entries_budget_in_context_rates'"));
    }

    public function testGroupsHaveTheTasksTab()
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');

        $aItem = BxDolDb::getInstance()->getRow("SELECT * FROM `sys_menu_items` WHERE `set_name` = 'bx_groups_view_submenu' AND `module` = 'bx_tasks' AND `name` = 'tasks-context'");
        $this->assertNotEmpty($aItem, 'A group has the Tasks tab.');
        $this->assertSame('1', (string)$aItem['active']);
        $this->assertSame('page.php?i=tasks-context&profile_id={profile_id}', $aItem['link']);

        // a profile's menu, which may share an item name with the trigger, gets no Tasks tab
        $this->assertSame('0', (string)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_menu_items` WHERE `set_name` IN ('bx_persons_view_submenu', 'bx_organizations_view_submenu') AND `name` = 'tasks-context'"));
    }

    public function testEditStateSelectsTheTasksState()
    {
        $this->bxLoginAsAdmin();

        foreach ([2, 3] as $iState) {
            $iTaskId = $this->_addTask(['state' => $iState]);

            // the popup of Edit state on the site
            $sCode = $this->_oModule->serviceProcessTaskFormEditProperty($iTaskId, 'state');
            $this->assertIsString($sCode);
            $this->assertMatchesRegularExpression('/<option[^>]*value="' . $iState . '"[^>]*selected/', $sCode, 'The current state is selected.');
            $this->assertDoesNotMatchRegularExpression('/<option[^>]*value=""[^>]*selected/', $sCode, 'Not "Please select...".');
        }
    }

    public function testTasksHomeOffersNewTaskAndAHint()
    {
        $this->bxLoginAsAdmin();

        // a profile id nobody has: no community, so nothing to list
        $iNobody = (int)BxDolDb::getInstance()->getOne("SELECT MAX(`id`) FROM `sys_profiles`") + 900000;
        $sCode = $this->_oModule->_oTemplate->getEntriesList(0, ['for_profile' => $iNobody]);

        $sCreate = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=create-task'));
        $this->assertStringContainsString('href="' . $sCreate . '"', $sCode, 'New task opens the create form.');
        $this->assertStringContainsString(_t('_bx_tasks_txt_new_task'), $sCode);
        $this->assertStringContainsString('bx-tasks-home-empty', $sCode);
        $this->assertStringContainsString(_t('_bx_tasks_txt_home_empty'), $sCode);
    }

    public function testArchivedCommunityIsNotOfferedInPostTo()
    {
        $this->bxLoginAsAdmin();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');

        $oGroups = BxDolModule::getInstance('bx_groups');
        $aCats = BxDolForm::getDataItems('bx_groups_cats');
        $aResult = $oGroups->serviceEntityAddForcedly(bx_get_logged_profile_id(), [
            'group_name' => 'Task chooser ' . bin2hex(random_bytes(4)),
            'group_desc' => 'Task chooser test',
            'group_cat' => (string)(array_key_last((array)$aCats) ?? ''),
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
            'join_confirmation' => 0,
        ]);
        $this->assertSame(0, $aResult['code'] ?? null);
        $iId = (int)$aResult['content']['id'];
        $this->_iGroup = (int)BxDolProfile::getInstanceByContentAndType($iId, 'bx_groups')->id();
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolService::cleanMemoryCache();
        $this->assertContains(-$this->_iGroup, $this->_spaces());
        $oGroups->_oDb->updateEntriesBy(['status' => 'hidden'], ['id' => $iId]);
        $this->assertContains($this->_iGroup, array_map("intval", $oGroups->_oDb->getArchivedProfileIds([$this->_iGroup])));
        $this->assertNotContains(-$this->_iGroup, $this->_spaces());
    }

    protected function _spaces()
    {
        $aValues = BxDolPrivacy::getGroupChooser('bx_tasks_allow_view_to', bx_get_logged_profile_id())['values'];

        $aKeys = [];
        foreach ($aValues as $a)
            if (isset($a['key']) && (int)$a['key'] < 0)
                $aKeys[] = (int)$a['key'];

        return $aKeys;
    }

    protected function _addTask(array $aValues): int
    {
        $iMax = (int)BxDolDb::getInstance()->getOne("SELECT MAX(`id`) FROM `sys_profiles`");
        $aValues = array_merge([
            'author' => 1,
            'added' => time(),
            'changed' => time(),
            'title' => 'RC5 test task',
            'text' => '',
            'allow_view_to' => -($iMax + 900000 + mt_rand(1, 99999)),
            'status' => 'active',
            'status_admin' => 'active',
        ], $aValues);

        $aSet = [];
        foreach ($aValues as $sKey => $mixedValue)
            $aSet[] = "`" . $sKey . "` = " . BxDolDb::getInstance()->escape($mixedValue);

        BxDolDb::getInstance()->query("INSERT INTO `bx_tasks_tasks` SET " . implode(', ', $aSet));
        $iId = (int)BxDolDb::getInstance()->lastId();
        $this->_aTaskIds[] = $iId;

        return $iId;
    }
}
