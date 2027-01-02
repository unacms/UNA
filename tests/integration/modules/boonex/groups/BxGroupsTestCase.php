<?php

abstract class BxGroupsTestCase extends BxDolIntegrationTestCase
{
    protected $_aCreatedContentIds = [];
    protected $_aCreatedProfileIds = [];

    /**
     * Create an active bx_groups row + active sys_profiles row with the given privacy and timestamp.
     * @return array{content_id: int, profile_id: int, name: string}
     */
    protected function createGroup(int $iAuthorProfileId, int $iAccountId, string $sName, string $sAllowViewTo, int $iAdded): array
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT INTO `bx_groups_data` SET " . $oDb->arrayToSQL([
                'author' => $iAuthorProfileId,
                'added' => $iAdded,
                'changed' => $iAdded,
                'picture' => 0,
                'cover' => 0,
                'group_name' => $sName,
                'group_cat' => 0,
                'group_desc' => 'Description for ' . $sName,
                'allow_view_to' => $sAllowViewTo,
                'status' => 'active',
                'status_admin' => 'active',
            ])
        );
        $iContentId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iContentId);
        $this->_aCreatedContentIds[] = $iContentId;

        $oDb->query(
            "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                'account_id' => $iAccountId,
                'type' => 'bx_groups',
                'content_id' => $iContentId,
                'status' => 'active',
            ])
        );
        $iProfileId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iProfileId);
        $this->_aCreatedProfileIds[] = $iProfileId;

        return [
            'content_id' => $iContentId,
            'profile_id' => $iProfileId,
            'name' => $sName,
        ];
    }

    protected function removeGroupFixtures(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aCreatedProfileIds as $iProfileId) {
            $oDb->query("DELETE FROM `bx_groups_fans` WHERE `content` = :pid OR `initiator` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `bx_groups_invites` WHERE `group_profile_id` = :pid OR `invited_profile_id` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_acl_levels_members` WHERE `IDMember` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :pid", ['pid' => $iProfileId]);
        }
        $this->_aCreatedProfileIds = [];

        foreach ($this->_aCreatedContentIds as $iContentId) {
            $oDb->query("DELETE FROM `bx_groups_data` WHERE `id` = :id", ['id' => $iContentId]);
        }
        $this->_aCreatedContentIds = [];
    }
}
