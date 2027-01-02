-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- MENU: Message a confirmed friend from a People card.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `hidden_on_cxt`, `active`, `copyable`, `order`)
SELECT 'bx_persons_snippet_meta', 'bx_messenger', 'message-friend', '_bx_messenger_menu_new_chat_sys_title', '_bx_messenger_menu_new_chat_action_title', 'page.php?i=messenger&profile_id={profile_id}', 'messages-square', 2147483646, 'recom_friends,recom_subscriptions', 1, 0, 65
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_persons_snippet_meta' AND `name` = 'message-friend');
