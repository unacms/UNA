-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'bx_messenger' AND `name` = 'notifications-messenger' AND `icon` = 'comments col-green1';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_profile_view_actions' AND `module` = 'bx_messenger' AND `name` = 'messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_messenger' AND `name` = 'notifications-messenger' AND `icon` = 'comments col-green1';
UPDATE `sys_menu_items` SET `icon` = 'menu' WHERE `set_name` = 'bx_messenger_lot_menu' AND `module` = 'bx_messenger' AND `name` = 'list' AND `icon` = 'bars';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_messenger_lot_menu' AND `module` = 'bx_messenger' AND `name` = 'settings' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'inbox' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'inbox' AND `icon` = 'inbox col-red3';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'direct' AND `icon` = 'comment col-blue1';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'threads' AND `icon` = 'comments col-blue2';
UPDATE `sys_menu_items` SET `icon` = 'at-sign' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'mentions_reactions' AND `icon` = 'at col-green2';
UPDATE `sys_menu_items` SET `icon` = 'bookmark' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'saved' AND `icon` = 'bookmark col-red1';
UPDATE `sys_menu_items` SET `icon` = 'star' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'favorites' AND `icon` = 'star col-red2';
UPDATE `sys_menu_items` SET `icon` = 'circle-plus' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'add_participants' AND `icon` = 'plus-circle';
UPDATE `sys_menu_items` SET `icon` = 'delete' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'delete' AND `icon` = 'backspace';
UPDATE `sys_menu_items` SET `icon` = 'log-out' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'leave' AND `icon` = 'sign-out-alt';
UPDATE `sys_menu_items` SET `icon` = 'image-play' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'media' AND `icon` = 'photo-video';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'settings' AND `icon` = 'cogs';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `module` = 'bx_messenger' AND `name` = 'info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'face-slightly-smiling' WHERE `set_name` = 'bx_messenger_jot_menu' AND `module` = 'bx_messenger' AND `name` = 'reaction' AND `icon` = 'smile';
UPDATE `sys_menu_items` SET `icon` = 'square-pen' WHERE `set_name` = 'bx_messenger_jot_menu' AND `module` = 'bx_messenger' AND `name` = 'edit' AND `icon` = 'edit';
UPDATE `sys_menu_items` SET `icon` = 'delete' WHERE `set_name` = 'bx_messenger_jot_menu' AND `module` = 'bx_messenger' AND `name` = 'remove' AND `icon` = 'backspace';
UPDATE `sys_menu_items` SET `icon` = 'message-square-dashed' WHERE `set_name` = 'bx_messenger_jot_menu' AND `module` = 'bx_messenger' AND `name` = 'thread' AND `icon` = 'comment-dots';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `module` = 'bx_messenger' AND `name` = 'standard' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `module` = 'bx_messenger' AND `name` = 'followers' AND `icon` = 'group';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `module` = 'bx_messenger' AND `name` = 'friends' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'megaphone' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `module` = 'bx_messenger' AND `name` = 'broadcast' AND `icon` = 'bullhorn';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_profile_snippet_meta' AND `module` = 'bx_messenger' AND `name` = 'message' AND `icon` = 'comments';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'megaphone' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `name` = 'broadcast' AND `icon` = 'bullhorn';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `name` = 'followers' AND `icon` = 'group';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `name` = 'friends' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_messenger_create_convo_menu' AND `name` = 'standard' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'square-pen' WHERE `set_name` = 'bx_messenger_jot_menu' AND `name` = 'edit' AND `icon` = 'edit';
UPDATE `sys_menu_items` SET `icon` = 'face-slightly-smiling' WHERE `set_name` = 'bx_messenger_jot_menu' AND `name` = 'reaction' AND `icon` = 'smile';
UPDATE `sys_menu_items` SET `icon` = 'delete' WHERE `set_name` = 'bx_messenger_jot_menu' AND `name` = 'remove' AND `icon` = 'backspace';
UPDATE `sys_menu_items` SET `icon` = 'message-square-dashed' WHERE `set_name` = 'bx_messenger_jot_menu' AND `name` = 'thread' AND `icon` = 'comment-dots';
UPDATE `sys_menu_items` SET `icon` = 'circle-plus' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'add_participants' AND `icon` = 'plus-circle';
UPDATE `sys_menu_items` SET `icon` = 'delete' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'delete' AND `icon` = 'backspace';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'log-out' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'leave' AND `icon` = 'sign-out-alt';
UPDATE `sys_menu_items` SET `icon` = 'image-play' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'media' AND `icon` = 'photo-video';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_messenger_lot_info_menu' AND `name` = 'settings' AND `icon` = 'cogs';
UPDATE `sys_menu_items` SET `icon` = 'menu' WHERE `set_name` = 'bx_messenger_lot_menu' AND `name` = 'list' AND `icon` = 'bars';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_messenger_lot_menu' AND `name` = 'settings' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_messenger_nav_menu' AND `name` = 'direct' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `icon` = 'at-sign' WHERE `set_name` = 'bx_messenger_nav_menu' AND `name` = 'mentions_reactions' AND `icon` = 'at';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_nav_menu' AND `name` = 'threads' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_profile_snippet_meta' AND `name` = 'message' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_organizations_view_actions' AND `name` = 'messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_organizations_view_actions_all' AND `name` = 'messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_persons_view_actions_all' AND `name` = 'messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_account_notifications' AND `name` = 'notifications-messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_toolbar_member' AND `name` = 'notifications-messenger' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_profile_view_actions' AND `name` = 'messenger' AND `icon` = 'comments';
