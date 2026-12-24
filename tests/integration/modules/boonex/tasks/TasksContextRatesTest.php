<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The rates of a context, in the context's administration:
 * - an administrator of one context cannot delete the rates of another one;
 * - a rate is set for a member of the context only.
 *
 * It adds two communities and their rates, and removes them.
 */
#[Group('integration')]
class TasksContextRatesTest extends BxDolIntegrationTestCase
{
    /** @var BxTasksModule */
    protected $_oModule;
    /** @var BxBaseModGroupsModule */
    protected $_oGroups;

    protected $_aContextIds = [];
    protected $_aRateIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_tasks'))
            $this->markTestSkipped('Tasks is not installed.');

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_tasks');
        $this->_oGroups = BxDolModule::getInstance('bx_groups');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();

        if ($this->_aRateIds)
            $oDb->query("DELETE FROM `bx_tasks_budget_usage_rates` WHERE `id` IN (" . implode(',', array_map('intval', $this->_aRateIds)) . ")");

        foreach ($this->_aContextIds as $iContextId)
            if (($oContext = BxDolProfile::getInstance($iContextId)))
                $oContext->delete(false, true, true);

        BxDolService::cleanMemoryCache();

        parent::tearDown();
    }

    /**
     * The grid of a context deletes only the rates of that context: the administrator of one
     * context may not touch the rates of another one.
     */
    public function testRateOfAnotherContextIsNotDeleted(): void
    {
        $this->bxLoginAsUser();

        $iMemberProfileId = (int)bx_get_logged_profile_id();
        $iAdminProfileId = 1;

        // a community of the member, who administers it, and one of the site admin
        $iContextId = $this->_addContext($iMemberProfileId);
        $iOtherContextId = $this->_addContext($iAdminProfileId);

        $this->assertTrue($this->_oModule->isAdministratorByContext($iContextId, $iMemberProfileId), 'The member administers the community.');
        $this->assertFalse($this->_oModule->isAdministratorByContext($iOtherContextId, $iMemberProfileId), 'The member does not administer the other community.');

        $iRateId = $this->_addRate($iOtherContextId, $iAdminProfileId);

        $this->_deleteRates($iContextId, [$iRateId]);

        $this->assertSame('1', (string)$this->_rateCount($iRateId), 'The rate of another community stays.');
    }

    /**
     * The grid of a context deletes the rates of that context.
     */
    public function testRateOfItsOwnContextIsDeleted(): void
    {
        $this->bxLoginAsUser();

        $iMemberProfileId = (int)bx_get_logged_profile_id();

        $iContextId = $this->_addContext($iMemberProfileId);

        $iRateId = $this->_addRate($iContextId, $iMemberProfileId);

        $this->_deleteRates($iContextId, [$iRateId]);

        $this->assertSame('0', (string)$this->_rateCount($iRateId), 'The rate of the community is gone.');
    }

    /**
     * A rate is set for a member of the context only: the form offers the community's members,
     * and the submitted value is checked, as a request may carry any profile id.
     */
    public function testRateIsSetForAMemberOfTheContextOnly(): void
    {
        $this->bxLoginAsUser();

        $iMemberProfileId = (int)bx_get_logged_profile_id();
        $iAdminProfileId = 1;

        $iContextId = $this->_addContext($iMemberProfileId);
        $this->_oGroups->setRole($iContextId, $iMemberProfileId, 1);

        $this->assertTrue($this->_oModule->isMemberByContext($iContextId, $iMemberProfileId), 'The member is a member of the community.');
        $this->assertFalse($this->_oModule->isMemberByContext($iContextId, $iAdminProfileId), 'The site admin is not a member of the community.');

        $this->assertTrue($this->_isRateFormValid($iContextId, $iMemberProfileId), 'A member of the community can have a rate.');
        $this->assertFalse($this->_isRateFormValid($iContextId, $iAdminProfileId), 'Someone who is not a member of the community cannot.');
    }

    /**
     * A community, its id is the id of its profile.
     */
    protected function _addContext(int $iAuthorProfileId): int
    {
        $aCats = BxDolForm::getDataItems('bx_groups_cats');

        $aResult = $this->_oGroups->serviceEntityAddForcedly($iAuthorProfileId, [
            'group_name' => 'Tasks rates test ' . bin2hex(random_bytes(4)),
            'group_desc' => 'Tasks rates test',
            'group_cat' => (string)(array_key_last((array)$aCats) ?? ''),
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
            'join_confirmation' => 0,
        ]);

        $this->assertSame(0, $aResult['code'] ?? null, 'The community was made.');

        $iContentId = (int)($aResult['content']['id'] ?? 0);
        $iContextId = (int)BxDolProfile::getInstanceByContentAndType($iContentId, 'bx_groups')->id();
        $this->_aContextIds[] = $iContextId;

        return $iContextId;
    }

    protected function _addRate(int $iContextId, int $iProfileId): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_tasks_budget_usage_rates` (`context_id`, `profile_id`, `rate`) VALUES (:context, :profile, 1.5)", [
            'context' => $iContextId,
            'profile' => $iProfileId,
        ]);

        $iId = (int)$oDb->lastId();
        $this->_aRateIds[] = $iId;

        return $iId;
    }

    protected function _rateCount(int $iRateId): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_tasks_budget_usage_rates` WHERE `id` = ?", [$iRateId]);
    }

    /**
     * The rates grid of a context, with its delete action.
     */
    protected function _deleteRates(int $iContextId, array $aRateIds): void
    {
        $sObject = 'bx_tasks_rates_context_administration';

        $aGet = $_GET;
        try {
            $_GET['o'] = $sObject;
            $_GET['a'] = 'delete';
            $_GET['context_pid'] = $iContextId;
            $_GET['ids'] = $aRateIds;

            unset($GLOBALS['bxDolClasses']['BxDolGrid!' . $sObject]);
            $oGrid = BxDolGrid::getObjectInstance($sObject);
            $this->assertInstanceOf('BxTasksGridRatesContextAdministration', $oGrid);

            ob_start();
            $oGrid->performActionDelete();
            ob_end_clean();
        }
        finally {
            $_GET = $aGet;
            unset($GLOBALS['bxDolClasses']['BxDolGrid!' . $sObject]);
        }
    }

    /**
     * The rate form of a context, sent with a profile id: whether it passes its check.
     */
    protected function _isRateFormValid(int $iContextId, int $iProfileId): bool
    {
        $aPost = $_POST;
        try {
            $_POST = [
                'profile_id' => (string)$iProfileId,
                'rate' => '1.5',
                'submit' => '1',
            ];

            $oForm = BxDolForm::getObjectInstance('bx_tasks_rate', 'bx_tasks_rate_add');
            $this->assertInstanceOf('BxTasksFormRate', $oForm);

            // the check of the token is off: the request has none
            $oForm->aParams['csrf']['disable'] = true;
            $oForm->setContextPid($iContextId);
            $oForm->initChecker();

            return $oForm->isSubmittedAndValid();
        }
        finally {
            $_POST = $aPost;
        }
    }
}
