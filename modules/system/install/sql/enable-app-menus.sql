--
-- NEO APP: menus
---

--
-- 'config_api' settings
--
UPDATE `sys_objects_menu` SET `config_api`='{"icon":"compass"}' WHERE `object`='sys_homepage_submenu';
-- Home menu: the apps draw it as a grid, as the site does
UPDATE `sys_objects_menu` SET `config_api`='{"view":"grid"}' WHERE `object`='sys_homepage';
UPDATE `sys_objects_menu` SET `config_api`='{"view":"cards"}' WHERE `object`='sys_add_profile';
UPDATE `sys_objects_menu` SET `config_api`='{}' WHERE `object`='sys_ntfs_submenu';
-- Settings: `hub` is the section's own page, where the apps show the menu as a list on phones and tablets (the menu's
-- `section_nav_small`), in the sections its items without a link make (Account, the current profile); `icon` is the
-- section's icon in the apps (the gear: Lucide `settings`, as the account menu's Settings item is drawn); deleting the
-- account is in the destructive colour (`danger`)
UPDATE `sys_objects_menu` SET `config_api`='{"hub":"settings","icon":"settings"}' WHERE `object`='sys_account_settings_submenu';
UPDATE `sys_menu_items` SET `config_api`='{"danger":true}' WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-delete';
UPDATE `sys_menu_items` SET `config_api`='{"badge":"friends"}' WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='friends';
-- Site menu: Log in and Sign up show as buttons above the other items, in the apps and in UNA's phone sidebar (`primary` picks the prominent one)
UPDATE `sys_menu_items` SET `config_api`='{"button":true}' WHERE `set_name`='sys_site' AND `module`='system' AND `name` IN ('login', 'create-account');
-- Site menu (the visitors' header menu): the same
UPDATE `sys_menu_items` SET `config_api`='{"button":true}' WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name` IN ('login', 'create-account');

--
-- 'active_api' switch
--
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='system' AND `name`='home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='system' AND `name`='login';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='system' AND `name`='create-account';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='login';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='create-account';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_panel' AND `module`='system' AND `name`='member-avatar';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_panel' AND `module`='system' AND `name`='member-menu';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_panel' AND `module`='system' AND `name`='member-followings';
-- the apps' drawer only (`drawer`): the web app's sidebar leaves them out, its header and footer have them
UPDATE `sys_menu_items` SET `active_api`=1, `config_api`='{"drawer":true}' WHERE `set_name`='sys_site_panel' AND `module`='system' AND `name` IN ('homepage-menu', 'account-menu', 'footer-menu');
-- the apps' sidebar (API v2 GET /navigation): its groups and the Apps Menu's items; Member Menu and Member Following stay off as installed
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_sidebar' AND `module`='system' AND `name`='member-avatar';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_sidebar' AND `module`='system' AND `name`='apps-menu';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_sidebar' AND `module`='system' AND `name`='public-menu';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_sidebar' AND `module`='system' AND `name`='member-memberships';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_menu' AND `module`='system' AND `name`='home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_menu' AND `module`='system' AND `name`='explore';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_menu' AND `module`='system' AND `name`='profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_apps_menu' AND `module`='system' AND `name`='connections';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_application' AND `module`='system' AND `name`='home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_application' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_application' AND `module`='system' AND `name`='more-auto';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_homepage_submenu' AND `module`='system' AND `name`='explore';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_homepage_submenu' AND `module`='system' AND `name`='updates';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_homepage_submenu' AND `module`='system' AND `name`='trends';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='terms';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='privacy';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='copyright';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='switch_language';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='color_scheme';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='sounds';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='accessibility';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='edit_mode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='powered_by';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_site' AND `module`='system' AND `name`='main-menu';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='search';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_application' AND `module`='system' AND `name`='search';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_application' AND `module`='system' AND `name`='add-content';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='add-content';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='apps';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='account';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='login';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='create-account';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_toolbar_visitor' AND `module`='system' AND `name` IN ('search', 'login', 'create-account');
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_popup' AND `module`='system' AND `name`='profile-active';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_popup' AND `module`='system' AND `name`='profile-notifications';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_popup' AND `module`='system' AND `name`='profile-switcher';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_popup' AND `module`='system' AND `name`='profile-create';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='switch-profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='dashboard';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='account-settings';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='studio';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='cart';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_notifications' AND `module`='system' AND `name`='logout';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name` IN ('account-settings-section-account', 'account-settings-section-profile');
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-info';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-email';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-password';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-connectors';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-privacy';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_settings' AND `module`='system' AND `name`='account-settings-delete';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_dashboard' AND `module`='system' AND `name`='dashboard';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_dashboard' AND `module`='system' AND `name`='dashboard-admin';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_dashboard' AND `module`='system' AND `name`='dashboard-subscriptions';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_manage' AND `module`='system' AND `name`='item-report';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_manage' AND `module`='system' AND `name`='item-edit';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_manage' AND `module`='system' AND `name`='item-delete';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_actions' AND `module`='system' AND `name`='item-reaction';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_actions' AND `module`='system' AND `name`='item-reply';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_actions' AND `module`='system' AND `name`='item-quote';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_actions' AND `module`='system' AND `name`='item-more';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_counters' AND `module`='system' AND `name`='item-vote';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_counters' AND `module`='system' AND `name`='item-reaction';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_meta' AND `module`='system' AND `name`='author';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_meta' AND `module`='system' AND `name`='in-reply-to';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_cmts_item_meta' AND `module`='system' AND `name`='date';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_social_sharing' AND `module`='system' AND `name`='social-sharing-facebook';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_social_sharing' AND `module`='system' AND `name`='social-sharing-twitter';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_social_sharing' AND `module`='system' AND `name`='social-sharing-pinterest';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_social_sharing' AND `module`='system' AND `name`='social-sharing-linked_in';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_social_sharing' AND `module`='system' AND `name`='social-sharing-whatsapp';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_dashboard_manage_tools' AND `module`='system' AND `name`='cmts-administration';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_dashboard_content_manage' AND `module`='system' AND `name`='cmts';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_profile_stats' AND `module`='system' AND `name`='friend-suggestions';
-- Profile is off in the apps, as on the site: the row above the menu links to the profile. Turning app sync on again
-- applies it on a site that skipped the migration while sync was off.
UPDATE `sys_menu_items` SET `active_api`=0 WHERE `set_name`='sys_profile_stats' AND `module`='system' AND `name`='profile-stats-profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_dashboard_account' AND `module`='system' AND `name`='profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_dashboard_account' AND `module`='system' AND `name`='stats';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_dashboard_account' AND `module`='system' AND `name`='preferences';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_dashboard_account' AND `module`='system' AND `name`='logout';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_preferences' AND `module`='system' AND `name`='settings';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_preferences' AND `module`='system' AND `name`='switch-language';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_preferences' AND `module`='system' AND `name`='color-scheme';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_wiki' AND `module`='system' AND `name`='edit';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_wiki' AND `module`='system' AND `name`='delete-version';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_wiki' AND `module`='system' AND `name`='delete-block';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_wiki' AND `module`='system' AND `name`='translate';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_wiki' AND `module`='system' AND `name`='history';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_favorite_list' AND `module`='system' AND `name`='edit';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_favorite_list' AND `module`='system' AND `name`='delete';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_studio_account_popup' AND `module`='system' AND `name`='account';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_studio_account_popup' AND `module`='system' AND `name`='edit';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_studio_account_popup' AND `module`='system' AND `name`='language';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_studio_account_popup' AND `module`='system' AND `name`='logout';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='network';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='friends';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='friend-suggestions';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='friend-requests';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='sent-friend-requests';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='follow-suggestions';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='followers';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_con_submenu' AND `module`='system' AND `name`='following';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_ntfs_submenu' AND `module`='system' AND `name`='context-invitations';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='explore';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='friends';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='terms';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='privacy';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='profile';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_tabbar' AND `module`='system' AND `name`='dashboard';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_onboarding_operator' AND `module`='system';

UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_profile_stats' AND `name`='favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites' AND `link`='page.php?i=favorites';
