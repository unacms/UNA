-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'house' WHERE `set_name` = 'sys_site' AND `module` = 'system' AND `name` = 'home' AND `icon` = 'home';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'sys_site' AND `module` = 'system' AND `name` = 'about' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'sys_site' AND `module` = 'system' AND `name` = 'login' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'sys_site' AND `module` = 'system' AND `name` = 'create-account' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'house col-gray-dark' WHERE `set_name` = 'sys_application' AND `module` = 'system' AND `name` = 'home' AND `icon` = 'home col-gray-dark';
UPDATE `sys_menu_items` SET `icon` = 'info col-blue3-dark' WHERE `set_name` = 'sys_application' AND `module` = 'system' AND `name` = 'about' AND `icon` = 'info-circle col-blue3-dark';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'sys_application' AND `module` = 'system' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'compass' WHERE `set_name` = 'sys_homepage_submenu' AND `module` = 'system' AND `name` = 'explore' AND `icon` = 'compass ';
UPDATE `sys_menu_items` SET `icon` = 'flame' WHERE `set_name` = 'sys_homepage_submenu' AND `module` = 'system' AND `name` = 'updates' AND `icon` = 'fire';
UPDATE `sys_menu_items` SET `icon` = 'hash' WHERE `set_name` = 'sys_homepage_submenu' AND `module` = 'system' AND `name` = 'trends' AND `icon` = 'hashtag';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_tabbar' AND `module` = 'system' AND `name` = 'profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'menu' WHERE `set_name` = 'sys_toolbar_site' AND `module` = 'system' AND `name` = 'main-menu' AND `icon` = 'bars';
UPDATE `sys_menu_items` SET `icon` = 'qr-code' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'system' AND `name` = 'apps' AND `icon` = 'qrcode';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'system' AND `name` = 'account' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'system' AND `name` = 'login' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'gauge' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'dashboard' AND `icon` = 'tachometer-alt';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'account-settings' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'cart' AND `icon` = 'cart-plus';
UPDATE `sys_menu_items` SET `icon` = 'log-out' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'logout' AND `icon` = 'sign-out-alt';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'account-profile-switcher' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'account-settings-info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'account-settings-email' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'funnel' WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'profile-settings-cfilter' AND `icon` = 'filter';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'account-settings-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'gauge' WHERE `set_name` = 'sys_account_dashboard' AND `module` = 'system' AND `name` = 'dashboard' AND `icon` = 'tachometer-alt';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'sys_cmts_item_manage' AND `module` = 'system' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'sys_cmts_item_manage' AND `module` = 'system' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'quote' WHERE `set_name` = 'sys_cmts_item_actions' AND `module` = 'system' AND `name` = 'item-quote' AND `icon` = 'quote-right';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis' WHERE `set_name` = 'sys_cmts_item_actions' AND `module` = 'system' AND `name` = 'item-more' AND `icon` = 'ellipsis-h';
UPDATE `sys_menu_items` SET `icon` = 'brand-facebook' WHERE `set_name` = 'sys_social_sharing' AND `module` = 'system' AND `name` = 'social-sharing-facebook' AND `icon` = 'fab facebook-f';
UPDATE `sys_menu_items` SET `icon` = 'brand-x' WHERE `set_name` = 'sys_social_sharing' AND `module` = 'system' AND `name` = 'social-sharing-twitter' AND `icon` = 'fab twitter';
UPDATE `sys_menu_items` SET `icon` = 'brand-pinterest' WHERE `set_name` = 'sys_social_sharing' AND `module` = 'system' AND `name` = 'social-sharing-pinterest' AND `icon` = 'fab pinterest';
UPDATE `sys_menu_items` SET `icon` = 'brand-linkedin' WHERE `set_name` = 'sys_social_sharing' AND `module` = 'system' AND `name` = 'social-sharing-linked_in' AND `icon` = 'fab linkedin';
UPDATE `sys_menu_items` SET `icon` = 'brand-whatsapp' WHERE `set_name` = 'sys_social_sharing' AND `module` = 'system' AND `name` = 'social-sharing-whatsapp' AND `icon` = 'fab whatsapp';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'system' AND `name` = 'cmts-administration' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'profile-stats-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'square-pen' WHERE `set_name` = 'sys_wiki' AND `module` = 'system' AND `name` = 'edit' AND `icon` = 'edit';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'sys_wiki' AND `module` = 'system' AND `name` = 'delete-version' AND `icon` = 'times';
UPDATE `sys_menu_items` SET `icon` = 'circle-x' WHERE `set_name` = 'sys_wiki' AND `module` = 'system' AND `name` = 'delete-block' AND `icon` = 'times-circle';
UPDATE `sys_menu_items` SET `icon` = 'languages' WHERE `set_name` = 'sys_wiki' AND `module` = 'system' AND `name` = 'translate' AND `icon` = 'language';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'sys_wiki' AND `module` = 'system' AND `name` = 'history' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'square-pen' WHERE `set_name` = 'sys_favorite_list' AND `module` = 'system' AND `name` = 'edit' AND `icon` = 'edit';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'sys_favorite_list' AND `module` = 'system' AND `name` = 'delete' AND `icon` = 'times';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'friends' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'friend-requests' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'user-round-check' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'sent-friend-requests' AND `icon` = 'user-check';
UPDATE `sys_menu_items` SET `icon` = 'contact-round' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'follow-suggestions' AND `icon` = 'address-book';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'followers' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'following' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'friend-suggestions' AND `icon` = 'users';
UPDATE `sys_pages_blocks` SET `icon` = 'user-round-key' WHERE `object` = 'sys_login' AND `module` = 'system' AND `title_system` = '_sys_page_block_system_title_login' AND `title` = '_sys_page_block_title_login' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:10:\"login_form\";s:5:\"class\";s:17:\"TemplServiceLogin\";}' AND `icon` = '';
UPDATE `sys_pages_blocks` SET `icon` = 'user-round-plus' WHERE `object` = 'sys_create_account' AND `module` = 'system' AND `title_system` = '' AND `title` = '_sys_page_block_title_create_account' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:19:\"create_account_form\";s:6:\"params\";a:0:{}s:5:\"class\";s:19:\"TemplServiceAccount\";}' AND `icon` = '';
UPDATE `sys_pages_blocks` SET `icon` = 'user-round-plus' WHERE `object` = 'sys_account_profile_switcher' AND `module` = 'system' AND `title_system` = '' AND `title` = '_sys_page_block_title_account_profile_create' AND `type` = 'menu' AND `content` = 'sys_add_profile' AND `icon` = 'user-plus';
