<?php

/**
 * Unit tests for BxBaseModGroupsDb::getViewVisibilityAsSQLPart().
 */
class BxBaseModGroupsDbVisibilityTest extends BxDolTestCase
{
    protected $_oDb;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('bx_groups module is not installed.');

        $oGroups = BxDolModule::getInstance('bx_groups');
        $this->_oDb = $oGroups->_oDb;
    }

    protected function baseParams(array $aOverrides = []): array
    {
        return array_merge([
            'table' => 'bx_groups_data',
            'field_id' => 'id',
            'field_author' => 'author',
            'field_privacy' => 'allow_view_to',
            'profile_table' => 'sys_profiles',
            'viewer_id' => 0,
            'is_moderator' => false,
            'is_admin' => false,
            'allowed_view_acl' => true,
            'privacy_object' => 'bx_groups_allow_view_to',
            'public_groups' => ['3', 'c'],
            'viewer_level_id' => 1,
            'memberships_selected_active' => true,
            'table_fans' => 'bx_groups_fans',
            'table_invites' => 'bx_groups_invites',
        ], $aOverrides);
    }

    public function testModeratorHasNoPrivacyRestriction(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 10,
            'is_moderator' => true,
        ]));

        $this->assertSame('', $sSql);
    }

    public function testAdminWithoutModeratorPermissionOnlyExcludesHidden(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 10,
            'is_admin' => true,
            'allowed_view_acl' => true,
        ]));

        $this->assertStringContainsString("`bx_groups_data`.`allow_view_to` <> '1'", $sSql);
    }

    public function testGuestWithoutViewAclGetsFalseCondition(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 0,
            'allowed_view_acl' => false,
        ]));

        $this->assertSame(' AND 0', $sSql);
    }

    public function testGuestWithViewAclQuotesAllPrivacyValuesAsStrings(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 0,
            'allowed_view_acl' => true,
            'public_groups' => [3, 'c', 'ml1'],
            'memberships_selected_active' => false,
        ]));

        $this->assertStringContainsString("`bx_groups_data`.`allow_view_to` IN ('3', 'c', 'ml1')", $sSql);
        $this->assertStringNotContainsString('bx_vis_fans', $sSql);
        $this->assertStringNotContainsString('bx_vis_inv', $sSql);
        $this->assertStringNotContainsString('sys_privacy_groups_custom', $sSql);
    }

    public function testLoggedInUserIncludesOwnAuthorFansInvitesAndMembershipChecks(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 42,
            'allowed_view_acl' => true,
            'public_groups' => ['3', 'c', 'ml3'],
            'viewer_level_id' => 3,
            'memberships_selected_active' => true,
        ]));

        $this->assertStringContainsString('`sys_profiles`.`id` = 42', $sSql);
        $this->assertStringContainsString('(`bx_groups_data`.`author` = 42 OR `bx_groups_data`.`author` = -42)', $sSql);
        $this->assertStringContainsString("FROM `bx_groups_fans` AS `bx_vis_fans` WHERE `bx_vis_fans`.`initiator` = 42 AND `bx_vis_fans`.`content` = `sys_profiles`.`id` AND `bx_vis_fans`.`mutual` = 1", $sSql);
        $this->assertStringContainsString("FROM `bx_groups_invites` AS `bx_vis_inv` WHERE `bx_vis_inv`.`group_profile_id` = `sys_profiles`.`id` AND `bx_vis_inv`.`invited_profile_id` = 42", $sSql);
        $this->assertStringContainsString("`bx_groups_data`.`allow_view_to` IN ('3', 'c', 'ml3')", $sSql);
        $this->assertStringContainsString('`bx_vis_pgcm`.`membership_id` = 3', $sSql);
    }

    public function testLoggedInUserWithoutViewAclOnlyGetsOwnAuthorFansAndInvites(): void
    {
        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 42,
            'allowed_view_acl' => false,
        ]));

        $this->assertStringContainsString('`sys_profiles`.`id` = 42', $sSql);
        $this->assertStringContainsString('bx_vis_fans', $sSql);
        $this->assertStringNotContainsString('IN (', $sSql);
        $this->assertStringNotContainsString('sys_privacy_groups_custom', $sSql);
    }

    public function testInvalidIdentifiersAreRejected(): void
    {
        $this->assertSame('', $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'table' => 'bx_groups_data; DROP TABLE sys_profiles',
        ])));

        $sSql = $this->_oDb->getViewVisibilityAsSQLPart($this->baseParams([
            'viewer_id' => 42,
            'table_fans' => 'bad`table',
            'table_invites' => 'bad table',
        ]));
        $this->assertStringNotContainsString('bx_vis_fans', $sSql);
        $this->assertStringNotContainsString('bx_vis_inv', $sSql);
    }
}
