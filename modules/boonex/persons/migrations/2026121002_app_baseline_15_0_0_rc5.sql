-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110920_profile_memberships 2026110921_profile_memberships_en 2026110930_rc4_persons 2026110990_rc4_persons_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111810_card_buttons_in_apps 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112345_birthday_optional 2026112346_privacy_form 2026112347_privacy_form_en 2026112383_explore_block 2026112384_membership_members_only 2026112460_profile_stats_as_on_site 2026112595_search_tab_off 2026112715_module_title_key_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1 2026120700_enable_browse_home_canvas
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_pages_blocks` SET `designbox_id` = '0' WHERE `object` = 'bx_persons_home' AND `module` = 'bx_persons' AND `title_system` = '' AND `title` = '_bx_persons_page_block_title_latest_profiles' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:10:\"bx_persons\";s:6:\"method\";s:22:\"browse_recent_profiles\";s:6:\"params\";a:1:{i:0;b:1;}}' AND `designbox_id` = '11';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"content_type\":\"browse_simple\",\"header_more_url\":\"/persons-home\",\"view\":\"row\"}' WHERE `object` = 'sys_explore' AND `module` = 'bx_persons' AND `title_system` = '' AND `title` = '_bx_persons_page_block_title_latest_profiles' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:10:\"bx_persons\";s:6:\"method\";s:22:\"browse_recent_profiles\";s:6:\"params\";a:2:{i:0;b:0;i:1;b:0;}}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = '1' WHERE `object` = 'sys_explore' AND `module` = 'bx_persons' AND `title_system` = '' AND `title` = '_bx_persons_page_block_title_latest_profiles' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:10:\"bx_persons\";s:6:\"method\";s:22:\"browse_recent_profiles\";s:6:\"params\";a:2:{i:0;b:0;i:1;b:0;}}' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_site' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_add_profile_links' AND `module` = 'bx_persons' AND `name` = 'create-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-friend-add' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-acl-level' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'badge' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-badge' AND `icon` = 'fa-certificate';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-account' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `visible_for_levels` = '2147483646' WHERE `set_name` = 'bx_persons_view_meta' AND `module` = 'bx_persons' AND `name` = 'membership' AND `visible_for_levels` = '2147483647';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_persons_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_persons_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-search' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'view-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-friends' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-friend-requests' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-manage-profiles' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-subscriptions' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-subscribed-me' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-related-me' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_followings' AND `module` = 'bx_persons' AND `name` = 'persons' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'funnel' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'manage-cf' AND `icon` = 'filter';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'bx_persons_snippet_meta' AND `module` = 'bx_persons' AND `name` = 'obj-friends' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'bx_persons_snippet_meta' AND `module` = 'bx_persons' AND `name` = 'befriend' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'bx_persons_snippet_meta' AND `module` = 'bx_persons' AND `name` = 'obj-subscriptions' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_profile_memberships' AND `module` = 'bx_persons' AND `name` = 'persons' AND `active_api` = '0';
