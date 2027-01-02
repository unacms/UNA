<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Scope: install
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 */

// Run before the default menu row, including when folded into a release baseline.
// Retain the operator's original position, visibility and enabled state.
return BxDolDb::getInstance()->query("UPDATE `sys_menu_items` AS old_item
LEFT JOIN `sys_menu_items` AS current_item ON current_item.`set_name` = old_item.`set_name` AND current_item.`name` = 'unread-comment'
SET old_item.`module` = 'system', old_item.`name` = 'unread-comment',
    old_item.`title_system` = '_sys_menu_item_title_unread_comment', old_item.`title` = '_cmt_badge_new', old_item.`editable` = 1
WHERE old_item.`set_name` = 'sys_cmts_item_meta' AND old_item.`module` = 'bx_new_comments' AND old_item.`name` = 'new-comment'
AND current_item.`id` IS NULL") !== false;
