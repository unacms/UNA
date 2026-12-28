<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxGroupsRecommendationQuery extends BxDolRecommendationQuery
{
    /** Recheck cached candidates before counting and paging, even after a privacy change. */
    protected function _getConnectedExclusionWhere()
    {
        $iViewer = (int)bx_get_logged_profile_id();
        $aAccess = checkActionModule($iViewer, 'view entry', $this->_aObject['module'], false);
        if (($aAccess[CHECK_ACTION_RESULT] ?? null) !== CHECK_ACTION_RESULT_ALLOWED)
            return ' AND 0';

        $aVisibility = $iViewer ? [BX_DOL_PG_ALL, BX_DOL_PG_MEMBERS] : [BX_DOL_PG_ALL];
        $sVisibility = implode(',', array_map([$this, 'escape'], $aVisibility));
        return parent::_getConnectedExclusionWhere() . " AND EXISTS (
            SELECT 1 FROM `sys_profiles` AS `p`
            INNER JOIN `bx_groups_data` AS `g` ON `g`.`id`=`p`.`content_id`
            INNER JOIN `sys_privacy_groups` AS `pg` ON `pg`.`id`=`g`.`allow_view_to` AND `pg`.`active`=1
            WHERE `p`.`id`=`d`.`item_id` AND `p`.`type`='bx_groups' AND `p`.`status`='active'
            AND `g`.`status`='active' AND `g`.`status_admin`='active' AND `g`.`allow_view_to` IN ($sVisibility))";
    }
}
