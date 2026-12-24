-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'join-event-profile' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-fan-add' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'edit-event-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'check-check' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-questionnaire' AND `icon` = 'check-double';
UPDATE `sys_menu_items` SET `icon` = 'calendar-days' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-sessions' AND `icon` = 'calendar-day';
UPDATE `sys_menu_items` SET `icon` = 'wallet-cards' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-pricing' AND `icon` = 'money-check-alt';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'invite-to-event' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'delete-event-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'calendar-plus' WHERE `set_name` = 'bx_events_my' AND `module` = 'bx_events' AND `name` = 'create-event-profile' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'info col-gray' WHERE `set_name` = 'bx_events_view_submenu' AND `module` = 'bx_events' AND `name` = 'event-profile-info' AND `icon` = 'info-circle col-gray';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_events_menu_manage_tools' AND `module` = 'bx_events' AND `name` = 'delete' AND `icon` = 'far trash-alt';
