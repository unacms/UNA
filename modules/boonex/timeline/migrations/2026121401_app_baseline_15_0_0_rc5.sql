-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110931_rc4_timeline_en 2026110933_rc4_timeline_indexes 2026110990_rc4_timeline_version 2026111120_empty_feed_en 2026111121_empty_feed_ru 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112086_onboarding_post 2026112087_onboarding_post_en 2026112172_context_wording_en 2026112180_wording_system_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112384_profile_feed_header 2026112681_feed_actions_reactions_first 2026113040_count_all_views_option_removed 2026113041_count_all_views_option_removed_en 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1 2026120820_install_compact_feed_en 2026121145_install_feedback_actions_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_timeline_item' AND `cover` = '1';
UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'bx_timeline_menu_item_share' AND `module` = 'bx_timeline' AND `name` = 'item-send' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-comment' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `order` = '6' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-reaction' AND `order` = '30';
UPDATE `sys_menu_items` SET `icon` = 'share-2' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-share' AND `icon` = 'share-alt';
UPDATE `sys_menu_items` SET `order` = '6' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'item-reaction' AND `order` = '30';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-video-record' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `order` = '22' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `order` = '21';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_timeline' AND `name` = 'profile-stats-my-timeline' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `order` = '42' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_timeline' AND `name` = 'profile-stats-my-timeline' AND `order` = '41';
UPDATE `sys_menu_items` SET `order` = '32' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_timeline' AND `name` = 'timeline-administration' AND `order` = '31';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_onboarding_operator' AND `module` = 'bx_timeline' AND `name` = 'post' AND `active_api` = '0';
