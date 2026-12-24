-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'join-event-profile' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-fan-add' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-out' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-fan-remove' AND `icon` = 'sign-out-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_events_view_actions' AND `module` = 'bx_events' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-manage' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'edit-event-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'check-check' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-questionnaire' AND `icon` = 'check-double';
UPDATE `sys_menu_items` SET `icon` = 'calendar-days' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-sessions' AND `icon` = 'calendar-day';
UPDATE `sys_menu_items` SET `icon` = 'wallet-cards' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'event-pricing' AND `icon` = 'money-check-alt';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'invite-to-event' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_events_view_actions_more' AND `module` = 'bx_events' AND `name` = 'delete-event-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_events_view_actions_all' AND `module` = 'bx_events' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'calendar-plus' WHERE `set_name` = 'bx_events_my' AND `module` = 'bx_events' AND `name` = 'create-event-profile' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'info col-gray' WHERE `set_name` = 'bx_events_view_submenu' AND `module` = 'bx_events' AND `name` = 'event-profile-info' AND `icon` = 'info-circle col-gray';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_events_view_submenu' AND `module` = 'bx_events' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_events_menu_manage_tools' AND `module` = 'bx_events' AND `name` = 'delete' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_events_menu_manage_tools' AND `module` = 'bx_events' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
UPDATE `sys_grid_actions` SET `icon` = 'check-check' WHERE `object` = 'bx_events_fans' AND `type` = 'single' AND `name` = 'questionnaire' AND `icon` = 'check-double';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_events_fans' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_events_invites' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_events_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'search-check' WHERE `object` = 'bx_events_administration' AND `type` = 'single' AND `name` = 'audit_context' AND `icon` = 'search-location';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_events_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_events_questions_manage' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_events_questions_manage' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_events_sessions_manage' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_events_sessions_manage' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_events_prices_manage' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_events_prices_manage' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'shopping-cart' WHERE `object` = 'bx_events_prices_view' AND `type` = 'single' AND `name` = 'buy' AND `icon` = 'cart-plus';
UPDATE `sys_grid_actions` SET `icon` = 'square-check-big' WHERE `object` = 'bx_events_prices_view' AND `type` = 'single' AND `name` = 'choose' AND `icon` = 'far check-square';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_events_menu_manage_tools' AND `name` = 'delete' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_events_menu_manage_tools' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `name` = 'join-event-profile' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_events_view_actions' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_events_view_actions' AND `name` = 'profile-fan-add' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-out' WHERE `set_name` = 'bx_events_view_actions' AND `name` = 'profile-fan-remove' AND `icon` = 'sign-out-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_events_view_actions' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_events_view_actions_all' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'delete-event-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'edit-event-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'event-manage' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'wallet-cards' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'event-pricing' AND `icon` = 'money-check-alt';
UPDATE `sys_menu_items` SET `icon` = 'check-check' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'event-questionnaire' AND `icon` = 'check-double';
UPDATE `sys_menu_items` SET `icon` = 'calendar-days' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'event-sessions' AND `icon` = 'calendar-day';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'invite-to-event' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_events_view_actions_more' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'info col-gray' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'event-profile-info' AND `icon` = 'info-circle col-gray';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
