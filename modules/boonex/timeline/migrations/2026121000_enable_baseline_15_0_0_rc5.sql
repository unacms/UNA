-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110931_rc4_timeline_en 2026110933_rc4_timeline_indexes 2026110990_rc4_timeline_version 2026111120_empty_feed_en 2026111121_empty_feed_ru 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112086_onboarding_post 2026112087_onboarding_post_en 2026112172_context_wording_en 2026112180_wording_system_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112384_profile_feed_header 2026112681_feed_actions_reactions_first 2026113040_count_all_views_option_removed 2026113041_count_all_views_option_removed_en 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1 2026120820_install_compact_feed_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_view' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_view_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_view_hot' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_item' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_item_brief' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_administration' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `designbox_id` = '14' WHERE `object` = 'trigger_page_profile_view_entry' AND `module` = 'bx_timeline' AND `title_system` = '_bx_timeline_page_block_title_system_view_profile' AND `title` = '_bx_timeline_page_block_title_view_profile' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:11:\"bx_timeline\";s:6:\"method\";s:22:\"get_block_view_profile\";s:6:\"params\";a:1:{i:0;s:6:\"{type}\";}}' AND `designbox_id` = '0';
UPDATE `sys_pages_blocks` SET `designbox_id` = '14' WHERE `object` = 'trigger_page_group_view_entry' AND `module` = 'bx_timeline' AND `title_system` = '_bx_timeline_page_block_title_system_view_profile' AND `title` = '_bx_timeline_page_block_title_view_profile' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:11:\"bx_timeline\";s:6:\"method\";s:22:\"get_block_view_profile\";s:6:\"params\";a:1:{i:0;s:6:\"{type}\";}}' AND `designbox_id` = '0';
UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'bx_timeline_menu_item_share' AND `module` = 'bx_timeline' AND `name` = 'item-send' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-pin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unpin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-stick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unstick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-promote' AND `icon` = 'certificate ';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unpromote' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'user-x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-mute' AND `icon` = 'user-slash';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-comment' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `order` = '5' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-vote' AND `order` = '20';
UPDATE `sys_menu_items` SET `order` = '6' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-reaction' AND `order` = '30';
UPDATE `sys_menu_items` SET `order` = '7' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-score' AND `order` = '40';
UPDATE `sys_menu_items` SET `icon` = 'share-2' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-share' AND `icon` = 'share-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-more' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `order` = '5' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'item-vote' AND `order` = '20';
UPDATE `sys_menu_items` SET `order` = '6' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'item-reaction' AND `order` = '30';
UPDATE `sys_menu_items` SET `order` = '7' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'item-score' AND `order` = '40';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-video-record' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_timeline' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_timeline' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_timeline' AND `name` = 'profile-stats-my-timeline' AND `icon` = 'far clock';
INSERT INTO `sys_menu_items` (`parent_id`, `set_name`, `module`, `name`, `title_system`, `title`, `title_attr`, `info`, `link`, `onclick`, `target`, `area_label`, `icon`, `icon_only`, `addon`, `addon_cache`, `markers`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `hidden_on`, `hidden_on_cxt`, `hidden_on_pt`, `hidden_on_col`, `config_api`, `primary`, `collapsed`, `persistent`, `active`, `active_api`, `copyable`, `editable`, `order`) SELECT '0', 'sys_onboarding_operator', 'bx_timeline', 'post', '_bx_timeline_menu_item_title_system_onboarding_post', '_bx_timeline_menu_item_title_onboarding_post', '', '_bx_timeline_menu_item_info_onboarding_post', 'index.php', 'return bx_onboarding_post();', '', '', 'square-pen', '0', 'a:3:{s:6:\"module\";s:11:\"bx_timeline\";s:6:\"method\";s:25:\"get_onboarding_step_state\";s:6:\"params\";a:1:{i:0;s:4:\"post\";}}', '0', '', '', '0', '2147483646', '', '', '', '0', '0', '', '0', '0', '0', '1', '0', '1', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_onboarding_operator' AND `module` = 'bx_timeline' AND `name` = 'post');
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_mute' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
DELETE FROM `sys_options` WHERE `name` = 'bx_timeline_enable_count_all_views';
