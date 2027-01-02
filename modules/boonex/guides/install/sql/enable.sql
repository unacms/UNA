-- SETTINGS

SET @iTypeOrder = (SELECT MAX(`order`) FROM `sys_options_types` WHERE `group` = 'modules');
INSERT INTO `sys_options_types`(`group`, `name`, `caption`, `icon`, `order`) VALUES
('modules', 'bx_guides', '_bx_guides', 'bx_guides@modules/boonex/guides/|std-icon.svg', IF(ISNULL(@iTypeOrder), 1, @iTypeOrder + 1));
SET @iTypeId = LAST_INSERT_ID();

INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `order`)
VALUES (@iTypeId, 'bx_guides', '_bx_guides', 1);
SET @iCategId = LAST_INSERT_ID();

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`) VALUES
('bx_guides_enable_auto_approve', 'on', @iCategId, '_bx_guides_option_enable_auto_approve', 'checkbox', '', '', '', 0),
('bx_guides_summary_chars', '700', @iCategId, '_bx_guides_option_summary_chars', 'digit', '', '', '', 1),
('bx_guides_plain_summary_chars', '240', @iCategId, '_bx_guides_option_plain_summary_chars', 'digit', '', '', '', 2),
('bx_guides_per_page_browse', '12', @iCategId, '_bx_guides_option_per_page_browse', 'digit', '', '', '', 10),
('bx_guides_per_page_profile', '6', @iCategId, '_bx_guides_option_per_page_profile', 'digit', '', '', '', 12),
('bx_guides_per_page_browse_showcase', '32', @iCategId, '_sys_option_per_page_browse_showcase', 'digit', '', '', '', 15),
('bx_guides_per_page_for_favorites_lists', '5', @iCategId, '_bx_guides_option_per_page_for_favorites_lists', 'digit', '', '', '', 17),
('bx_guides_rss_num', '10', @iCategId, '_bx_guides_option_rss_num', 'digit', '', '', '', 20),
('bx_guides_searchable_fields', 'title,text', @iCategId, '_bx_guides_option_searchable_fields', 'list', '', '', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:21:"get_searchable_fields";}', 30),
('bx_guides_auto_activation_for_categories', 'on', @iCategId, '_bx_guides_option_auto_activation_for_categories', 'checkbox', '', '', '', 35),
('bx_guides_visible_categories', '10', @iCategId, '_bx_guides_option_visible_categories', 'digit', '', '', '', 40);

-- PAGE: create entry

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_create_entry', '_bx_guides_page_title_sys_create_entry', '_bx_guides_page_title_create_entry', 'bx_guides', 5, 2147483647, 1, 'create-guide', 'page.php?i=create-guide', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_create_entry', 1, 'bx_guides', '_bx_guides_page_block_title_create_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"entity_create";}', 0, 1, 1);


-- PAGE: edit entry

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_edit_entry', '_bx_guides_page_title_sys_edit_entry', '_bx_guides_page_title_edit_entry', 'bx_guides', 5, 2147483647, 1, 'edit-guide', '', '', '', '', 0, 1, 0, 'BxGuidesPageEntry', 'modules/boonex/guides/classes/BxGuidesPageEntry.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_edit_entry', 1, 'bx_guides', '_bx_guides_page_block_title_edit_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:11:"entity_edit";}', 0, 0, 0);


-- PAGE: delete entry

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_delete_entry', '_bx_guides_page_title_sys_delete_entry', '_bx_guides_page_title_delete_entry', 'bx_guides', 5, 2147483647, 1, 'delete-guide', '', '', '', '', 0, 1, 0, 'BxGuidesPageEntry', 'modules/boonex/guides/classes/BxGuidesPageEntry.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_delete_entry', 1, 'bx_guides', '_bx_guides_page_block_title_delete_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"entity_delete";}', 0, 0, 0);


-- PAGE: view entry

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_view_entry', '_bx_guides_page_title_sys_view_entry', '_bx_guides_page_title_view_entry', 'bx_guides', 12, 2147483647, 1, 'view-guide', '', '', '', '', 0, 1, 0, 'BxGuidesPageEntry', 'modules/boonex/guides/classes/BxGuidesPageEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_guides_view_entry', 1,'bx_guides','', '_bx_guides_page_block_title_entry_breadcrumb', 13, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:17:"entity_breadcrumb";}', 0, 0, 1, 1),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_text', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:17:\"entity_text_block\";}', 0, 0, 1, 2),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_author', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:13:\"entity_author\";}', 0, 0, 1, 1),
('bx_guides_view_entry', 3, 'bx_guides', '_bx_guides_page_block_title_sys_entry_context', '_bx_guides_page_block_title_entry_context', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:14:\"entity_context\";}', 0, 0, 1, 1),
('bx_guides_view_entry', 3, 'bx_guides', '', '_bx_guides_page_block_title_entry_info', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:11:\"entity_info\";}', 0, 0, 1, 2),
('bx_guides_view_entry', 3, 'bx_guides', '', '_bx_guides_page_block_title_entry_location', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:15:\"entity_location\";}', 0, 0, 0, 0),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_all_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:18:\"entity_all_actions\";}', 0, 0, 1, 3),
('bx_guides_view_entry', 4, 'bx_guides', '', '_bx_guides_page_block_title_entry_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:14:\"entity_actions\";}', 0, 0, 0, 0),
('bx_guides_view_entry', 4, 'bx_guides', '', '_bx_guides_page_block_title_entry_social_sharing', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:21:\"entity_social_sharing\";}', 0, 0, 0, 0),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_attachments', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:18:\"entity_attachments\";}', 0, 0, 1, 4),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_comments', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:15:\"entity_comments\";}', 0, 0, 1, 6),
('bx_guides_view_entry', 3, 'bx_guides', '', '_bx_guides_page_block_title_entry_location', 3, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:13:\"locations_map\";s:6:\"params\";a:2:{i:0;s:9:\"bx_guides\";i:1;s:4:\"{id}\";}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 0, 0, 1, 3),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_polls', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:12:\"entity_polls\";}', 0, 0, 1, 5),
('bx_guides_view_entry', 3, 'bx_guides', '', '_bx_guides_page_block_title_featured_entries_view_extended', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:15:"browse_featured";s:6:"params";a:1:{i:0;s:8:"extended";}}', 0, 0, 1, 5),
('bx_guides_view_entry', 2, 'bx_guides', '', '_bx_guides_page_block_title_entry_reports', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:14:\"entity_reports\";}', 0, 0, 1, 6);


-- PAGE: view entry comments

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_view_entry_comments', '_bx_guides_page_title_sys_view_entry_comments', '_bx_guides_page_title_view_entry_comments', 'bx_guides', 5, 2147483647, 1, 'view-guide-comments', '', '', '', '', 0, 1, 0, 'BxGuidesPageEntry', 'modules/boonex/guides/classes/BxGuidesPageEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_view_entry_comments', 1, 'bx_guides', '_bx_guides_page_block_title_entry_comments', '_bx_guides_page_block_title_entry_comments_link', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:15:\"entity_comments\";}', 0, 0, 1);


-- PAGE: popular entries

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_popular', '_bx_guides_page_title_sys_entries_popular', '_bx_guides_page_title_entries_popular', 'bx_guides', 5, 2147483647, 1, 'guides-popular', 'page.php?i=guides-popular', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_popular', 1, 'bx_guides', '_bx_guides_page_block_title_popular_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:14:"browse_popular";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);

-- PAGE: top entries

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_top', '_bx_guides_page_title_sys_entries_top', '_bx_guides_page_title_entries_top', 'bx_guides', 5, 2147483647, 1, 'guides-top', 'page.php?i=guides-top', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_top', 1, 'bx_guides', '_bx_guides_page_block_title_top_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:10:"browse_top";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);


-- PAGE: recently updated entries

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_updated', '_bx_guides_page_title_sys_entries_updated', '_bx_guides_page_title_entries_updated', 'bx_guides', 5, 2147483647, 1, 'guides-updated', 'page.php?i=guides-updated', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_updated', 1, 'bx_guides', '_bx_guides_page_block_title_updated_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:14:"browse_updated";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);


-- PAGE: entries of author

INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_author', 'guides-author', '_bx_guides_page_title_sys_entries_of_author', '_bx_guides_page_title_entries_of_author', 'bx_guides', 5, 2147483647, 1, '', '', '', '', 0, 1, 0, 'BxGuidesPageAuthor', 'modules/boonex/guides/classes/BxGuidesPageAuthor.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_guides_author', 1, 'bx_guides', '', '_bx_guides_page_block_title_entries_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:18:\"my_entries_actions\";}', 0, 0, 1, 1),
('bx_guides_author', 1, 'bx_guides', '_bx_guides_page_block_title_sys_favorites_of_author', '_bx_guides_page_block_title_favorites_of_author', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:21:"browse_favorite_lists";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}', 0, 1, 1, 2),
('bx_guides_author', 1, 'bx_guides', '_bx_guides_page_block_title_sys_entries_of_author', '_bx_guides_page_block_title_entries_of_author', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:13:\"browse_author\";}', 0, 0, 1, 3),
('bx_guides_author', 1, 'bx_guides', '_bx_guides_page_block_title_sys_entries_in_context', '_bx_guides_page_block_title_entries_in_context', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:14:"browse_context";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";i:0;a:1:{s:13:"empty_message";b:0;}}}', 0, 0, 1, 4);


-- PAGE: favorites by list
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_favorites', '_bx_guides_page_title_sys_entries_favorites', '_bx_guides_page_title_entries_favorites', 'bx_guides', 12, 2147483647, 1, 'guides-favorites', 'page.php?i=guides-favorites', '', '', '', 0, 1, 0, 'BxGuidesPageListEntry', 'modules/boonex/guides/classes/BxGuidesPageListEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_favorites', 2, 'bx_guides', '_bx_guides_page_block_title_sys_favorites_entries', '_bx_guides_page_block_title_favorites_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:15:"browse_favorite";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}', 0, 1, 1),
('bx_guides_favorites', 3, 'bx_guides', '', '_bx_guides_page_block_title_favorites_entries_info', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:19:"favorites_list_info";}', 0, 0, 0),
('bx_guides_favorites', 3, 'bx_guides', '', '_bx_guides_page_block_title_favorites_entries_actions', 13, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:22:"favorites_list_actions";}', 0, 0, 1);

-- PAGE: entries in context

INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_context', 'guides-context', '_bx_guides_page_title_sys_entries_in_context', '_bx_guides_page_title_entries_in_context', 'bx_guides', 5, 2147483647, 1, '', '', '', '', 0, 1, 0, 'BxGuidesPageAuthor', 'modules/boonex/guides/classes/BxGuidesPageAuthor.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_guides_context', 1, 'bx_guides', '_bx_guides_page_block_title_sys_entries_in_context', '_bx_guides_page_block_title_entries_in_context', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:14:\"browse_context\";}', 0, 0, 1, 1),
('bx_guides_context', 1, 'bx_guides', '_bx_guides_page_block_title_sys_multi_categories_in_context', '_bx_guides_page_block_title_multi_categories_in_context', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:29:\"categories_multi_list_context\";}', 0, 0, 0, 2);

-- PAGE: module home

INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_home', 'guides-home', '_bx_guides_page_title_sys_home', '_bx_guides_page_title_home', 'bx_guides', 2, 2147483647, 1, 'page.php?i=guides-home', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_guides_home', 1, 'bx_guides', '', '_bx_guides_page_block_title_featured_entries_view_extended', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:15:"browse_featured";s:6:"params";a:1:{i:0;s:8:"extended";}}', 0, 1, 1, 0),
('bx_guides_home', 1, 'bx_guides', '', '_bx_guides_page_block_title_recent_entries_view_extended', 0, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"browse_public";s:6:"params";a:1:{i:0;s:7:"gallery";}}', 0, 1, 1, 1),
('bx_guides_home', 2, 'bx_guides', '', '_bx_guides_page_block_title_popular_keywords', 11, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:14:\"keywords_cloud\";s:6:\"params\";a:2:{i:0;s:9:\"bx_guides\";i:1;s:9:\"bx_guides\";}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 0, 1, 1, 0),
('bx_guides_home', 2, 'bx_guides', '', '_bx_guides_page_block_title_cats', 11, 2147483647, 'menu', 'bx_guides_categories', 0, 1, 1, 1),
('bx_guides_home', 2, 'bx_guides', '', '_bx_guides_page_block_title_cats', 11, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:15:\"categories_list\";s:6:\"params\";a:2:{i:0;s:14:\"bx_guides_cats\";i:1;a:1:{s:10:\"show_empty\";b:0;}}s:5:\"class\";s:20:\"TemplServiceCategory\";}', 0, 1, 0, 3),
('bx_guides_home', 2, 'bx_guides', '_bx_guides_page_block_title_sys_multicats', '_bx_guides_page_block_title_multicats', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:21:"categories_multi_list";}', 0, 1, 0, 2);

-- PAGE: search for entries

INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_search', '_bx_guides_page_title_sys_entries_search', '_bx_guides_page_title_entries_search', 'bx_guides', 1, 2147483647, 1, 'guides-search', 'page.php?i=guides-search', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_guides_search', 1, 'bx_guides', '_bx_guides_page_block_title_search_form', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:9:"bx_guides";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 1),
('bx_guides_search', 2, 'bx_guides', '_bx_guides_page_block_title_search_results', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:9:"bx_guides";s:10:"show_empty";b:1;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 2),
('bx_guides_search', 1, 'bx_guides', '_bx_guides_page_block_title_search_form_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:14:"bx_guides_cmts";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 3),
('bx_guides_search', 2, 'bx_guides', '_bx_guides_page_block_title_search_results_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:14:"bx_guides_cmts";s:10:"show_empty";b:1;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 4);


-- PAGE: module manage own
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_manage', '_bx_guides_page_title_sys_manage', '_bx_guides_page_title_manage', 'bx_guides', 5, 2147483647, 1, 'guides-manage', 'page.php?i=guides-manage', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_manage', 1, 'bx_guides', '_bx_guides_page_block_title_system_manage', '_bx_guides_page_block_title_manage', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:12:\"manage_tools\";}', 0, 1, 0);

-- PAGE: module manage all
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_administration', '_bx_guides_page_title_sys_manage_administration', '_bx_guides_page_title_manage', 'bx_guides', 5, 192, 1, 'guides-administration', 'page.php?i=guides-administration', '', '', '', 0, 1, 0, 'BxGuidesPageBrowse', 'modules/boonex/guides/classes/BxGuidesPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_guides_administration', 1, 'bx_guides', '_bx_guides_page_block_title_system_manage_administration', '_bx_guides_page_block_title_manage', 11, 192, 'service', 'a:3:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:12:\"manage_tools\";s:6:\"params\";a:1:{i:0;s:14:\"administration\";}}', 0, 1, 0);

-- PAGE: add block to homepage

SET @iBlockOrder = (SELECT `order` FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `cell_id` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('sys_home', 1, 'bx_guides', '_bx_guides_page_block_title_recent_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"browse_public";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}', 1, 0, 0, IFNULL(@iBlockOrder, 0) + 1);

-- PAGE: explore
SET @iBlockOrder = (SELECT `order` FROM `sys_pages_blocks` WHERE `object` = 'sys_explore' AND `cell_id` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('sys_explore', 1, 'bx_guides', '', '_bx_guides_page_block_title_recent_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"browse_public";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}', 0, 1, 1, IFNULL(@iBlockOrder, 0) + 1);

-- PAGES: add page block to profiles modules (trigger* page objects are processed separately upon modules enable/disable)
SET @iPBCellProfile = 3;
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('trigger_page_profile_view_entry', @iPBCellProfile, 'bx_guides', '_bx_guides_page_block_title_sys_my_entries', '_bx_guides_page_block_title_my_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"browse_author";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";s:26:"bx_guides_per_page_profile";s:13:"empty_message";b:0;}}}', 0, 0, 0);

-- PAGE: service blocks

SET @iBlockOrder = (SELECT `order` FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system` , `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('', 0, 'bx_guides', '', '_bx_guides_page_block_title_recent_entries', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:13:\"browse_public\";s:6:\"params\";a:3:{s:9:\"unit_view\";s:7:\"gallery\";s:13:\"empty_message\";b:1;s:13:\"ajax_paginate\";b:0;}}', 0, 1, IFNULL(@iBlockOrder, 0) + 1),

('', 0, 'bx_guides', '', '_bx_guides_page_block_title_recent_entries_view_full', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:13:"browse_public";s:6:"params";a:1:{i:0;s:4:"full";}}', 0, 1, IFNULL(@iBlockOrder, 0) + 2),
('', 0, 'bx_guides', '', '_bx_guides_page_block_title_popular_entries_view_extended', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:14:"browse_popular";s:6:"params";a:1:{i:0;s:8:"extended";}}', 0, 1, IFNULL(@iBlockOrder, 0) + 3),
('', 0, 'bx_guides', '', '_bx_guides_page_block_title_popular_entries_view_full', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:9:"bx_guides";s:6:"method";s:14:"browse_popular";s:6:"params";a:1:{i:0;s:4:"full";}}', 0, 1, IFNULL(@iBlockOrder, 0) + 4),
('', 0, 'bx_guides', '_bx_guides_page_block_title_sys_recent_entries_view_showcase', '_bx_guides_page_block_title_recent_entries_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:13:\"browse_public\";s:6:\"params\";a:3:{s:9:\"unit_view\";s:8:\"showcase\";s:13:\"empty_message\";b:0;s:13:\"ajax_paginate\";b:0;}}', 0, 1, IFNULL(@iBlockOrder, 0) + 5),
('', 0, 'bx_guides', '_bx_guides_page_block_title_sys_popular_entries_view_showcase', '_bx_guides_page_block_title_popular_entries_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:14:\"browse_popular\";s:6:\"params\";a:3:{s:9:\"unit_view\";s:8:\"showcase\";s:13:\"empty_message\";b:0;s:13:\"ajax_paginate\";b:0;}}', 0, 1, IFNULL(@iBlockOrder, 0) + 6),
('', 0, 'bx_guides', '_bx_guides_page_block_title_sys_featured_entries_view_showcase', '_bx_guides_page_block_title_featured_entries_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:9:\"bx_guides\";s:6:\"method\";s:15:\"browse_featured\";s:6:\"params\";a:3:{s:9:\"unit_view\";s:8:\"showcase\";s:13:\"empty_message\";b:0;s:13:\"ajax_paginate\";b:0;}}', 0, 1, IFNULL(@iBlockOrder, 0) + 7);


-- MENU: add to site menu

SET @iSiteMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_site' AND `active` = 1 AND `order` < 9999 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_site', 'bx_guides', 'guides-home', '_bx_guides_menu_item_title_system_entries_home', '_bx_guides_menu_item_title_entries_home', 'page.php?i=guides-home', '', '', 'book-open-text', 'bx_guides_submenu', 2147483647, 1, 1, IFNULL(@iSiteMenuOrder, 0) + 1);

-- MENU: add to homepage menu

SET @iHomepageMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_homepage' AND `active` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_homepage', 'bx_guides', 'guides-home', '_bx_guides_menu_item_title_system_entries_home', '_bx_guides_menu_item_title_entries_home', 'page.php?i=guides-home', '', '', 'book-open-text', 'bx_guides_submenu', 2147483647, 1, 1, IFNULL(@iHomepageMenuOrder, 0) + 1);

-- MENU: add to "add content" menu

SET @iAddMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_add_content_links' AND `active` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_add_content_links', 'bx_guides', 'create-guide', '_bx_guides_menu_item_title_system_create_entry', '_bx_guides_menu_item_title_create_entry', 'page.php?i=create-guide', '', '', 'book-open-text', '', 2147483647, 1, 1, IFNULL(@iAddMenuOrder, 0) + 1);

-- MENU: add to "create post" menu
SET @iCreateGuideOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_create_post' AND `active` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_create_post', 'bx_guides', 'create-guide', '_bx_guides_menu_item_title_system_create_entry', '_bx_guides_menu_item_title_create_entry', 'page.php?i=create-guide', '', '', 'book-open-text', '', 2147483647, 1, 0, IFNULL(@iCreateGuideOrder, 0) + 1);

-- MENU: create post form attachments (link, photo, video, etc)

INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_entry_attachments', '_bx_guides_menu_title_entry_attachments', 'bx_guides_entry_attachments', 'bx_guides', 23, 0, 1, 'BxGuidesMenuAttachments', 'modules/boonex/guides/classes/BxGuidesMenuAttachments.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_entry_attachments', 'bx_guides', '_bx_guides_menu_set_title_entry_attachments', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `editable`, `order`) VALUES
('bx_guides_entry_attachments', 'bx_guides', 'photo_simple', '_bx_guides_menu_item_title_system_cpa_photo_simple', '_bx_guides_menu_item_title_cpa_photo_simple', 'javascript:void(0)', 'javascript:{js_object_uploader_photos_simple}.showUploaderForm();', '_self', 'camera', '', '', 2147483647, '', 0, 0, 1, 1),
('bx_guides_entry_attachments', 'bx_guides', 'photo_html5', '_bx_guides_menu_item_title_system_cpa_photo_html5', '_bx_guides_menu_item_title_cpa_photo_html5', 'javascript:void(0)', 'javascript:{js_object_uploader_photos_html5}.showUploaderForm();', '_self', 'camera', '', '', 2147483647, '', 1, 0, 1, 2),
('bx_guides_entry_attachments', 'bx_guides', 'video_simple', '_bx_guides_menu_item_title_system_cpa_video_simple', '_bx_guides_menu_item_title_cpa_video_simple', 'javascript:void(0)', 'javascript:{js_object_uploader_videos_simple}.showUploaderForm();', '_self', 'video', '', '', 2147483647, '', 0, 0, 1, 3),
('bx_guides_entry_attachments', 'bx_guides', 'video_html5', '_bx_guides_menu_item_title_system_cpa_video_html5', '_bx_guides_menu_item_title_cpa_video_html5', 'javascript:void(0)', 'javascript:{js_object_uploader_videos_html5}.showUploaderForm();', '_self', 'video', '', '', 2147483647, '', 1, 0, 1, 4),
('bx_guides_entry_attachments', 'bx_guides', 'video_record_video', '_bx_guides_menu_item_title_system_cpa_video_record_video', '_bx_guides_menu_item_title_cpa_video_record_video', 'javascript:void(0)', 'javascript:{js_object_uploader_videos_record_video}.showUploaderForm();', '_self', 'circle', '', '', 2147483647, '', 1, 0, 1, 5),
('bx_guides_entry_attachments', 'bx_guides', 'sound_simple', '_bx_guides_menu_item_title_system_cpa_sound_simple', '_bx_guides_menu_item_title_cpa_sound_simple', 'javascript:void(0)', 'javascript:{js_object_uploader_sounds_simple}.showUploaderForm();', '_self', 'eighth-notes', '', '', 2147483647, '', 0, 0, 1, 6),
('bx_guides_entry_attachments', 'bx_guides', 'sound_html5', '_bx_guides_menu_item_title_system_cpa_sound_html5', '_bx_guides_menu_item_title_cpa_sound_html5', 'javascript:void(0)', 'javascript:{js_object_uploader_sounds_html5}.showUploaderForm();', '_self', 'eighth-notes', '', '', 2147483647, '', 1, 0, 1, 7),
('bx_guides_entry_attachments', 'bx_guides', 'file_simple', '_bx_guides_menu_item_title_system_cpa_file_simple', '_bx_guides_menu_item_title_cpa_file_simple', 'javascript:void(0)', 'javascript:{js_object_uploader_files_simple}.showUploaderForm();', '_self', 'file', '', '', 2147483647, '', 0, 0, 1, 8),
('bx_guides_entry_attachments', 'bx_guides', 'file_html5', '_bx_guides_menu_item_title_system_cpa_file_html5', '_bx_guides_menu_item_title_cpa_file_html5', 'javascript:void(0)', 'javascript:{js_object_uploader_files_html5}.showUploaderForm();', '_self', 'file', '', '', 2147483647, '', 1, 0, 1, 9),
('bx_guides_entry_attachments', 'bx_guides', 'poll', '_bx_guides_menu_item_title_system_cpa_poll', '_bx_guides_menu_item_title_cpa_poll', 'javascript:void(0)', 'javascript:{js_object}.showPollForm(this);', '_self', 'square-check', '', '', 2147483647, '', 1, 0, 1, 7),
('bx_guides_entry_attachments', 'bx_guides', 'add-link', '_bx_guides_menu_item_title_system_add_link', '_bx_guides_menu_item_title_add_link', 'javascript:void(0)', 'javascript:{js_object_link}.showAttachLink(this);', '_self', 'link', '', '', 2147483647, '', 1, 0, 1, 10);

-- MENU: actions menu for view entry

INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_view', '_bx_guides_menu_title_view_entry', 'bx_guides_view', 'bx_guides', 9, 0, 1, 'BxGuidesMenuView', 'modules/boonex/guides/classes/BxGuidesMenuView.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_view', 'bx_guides', '_bx_guides_menu_set_title_view_entry', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('bx_guides_view', 'bx_guides', 'edit-guide', '_bx_guides_menu_item_title_system_edit_entry', '_bx_guides_menu_item_title_edit_entry', 'page.php?i=edit-guide&id={content_id}', '', '', 'pencil-line', '', 2147483647, 1, 0, 1),
('bx_guides_view', 'bx_guides', 'delete-guide', '_bx_guides_menu_item_title_system_delete_entry', '_bx_guides_menu_item_title_delete_entry', 'page.php?i=delete-guide&id={content_id}', '', '', 'x', '', 2147483647, 1, 0, 2),
('bx_guides_view', 'bx_guides', 'approve', '_sys_menu_item_title_system_va_approve', '_sys_menu_item_title_va_approve', 'javascript:void(0)', 'javascript:bx_approve(this, ''{module_uri}'', {content_id});', '', 'check', '', 2147483647, 1, 0, 3);


-- MENU: all actions menu for view entry

INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_view_actions', '_sys_menu_title_view_actions', 'bx_guides_view_actions', 'bx_guides', 15, 0, 1, 'BxGuidesMenuViewActions', 'modules/boonex/guides/classes/BxGuidesMenuViewActions.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_view_actions', 'bx_guides', '_sys_menu_set_title_view_actions', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`) VALUES
('bx_guides_view_actions', 'bx_guides', 'edit-guide', '_bx_guides_menu_item_title_system_edit_entry', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 10),
('bx_guides_view_actions', 'bx_guides', 'delete-guide', '_bx_guides_menu_item_title_system_delete_entry', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 20),
('bx_guides_view_actions', 'bx_guides', 'approve', '_sys_menu_item_title_system_va_approve', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 30),
('bx_guides_view_actions', 'bx_guides', 'set-badges', '_sys_menu_item_title_system_set_badges', '_sys_menu_item_title_set_badges', 'javascript:void(0)', 'bx_menu_popup(''sys_set_badges'', window, {}, {module: ''bx_guides'', content_id: {content_id}});', '', 'circle-check', '', '', 0, 2147483647, 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:19:"is_badges_avaliable";}', 1, 0, 40),
('bx_guides_view_actions', 'bx_guides', 'comment', '_sys_menu_item_title_system_va_comment', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 200),
('bx_guides_view_actions', 'bx_guides', 'view', '_sys_menu_item_title_system_va_view', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 210),
('bx_guides_view_actions', 'bx_guides', 'vote', '_sys_menu_item_title_system_va_vote', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 220),
('bx_guides_view_actions', 'bx_guides', 'reaction', '_sys_menu_item_title_system_va_reaction', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 225),
('bx_guides_view_actions', 'bx_guides', 'score', '_sys_menu_item_title_system_va_score', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 230),
('bx_guides_view_actions', 'bx_guides', 'favorite', '_sys_menu_item_title_system_va_favorite', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 240),
('bx_guides_view_actions', 'bx_guides', 'feature', '_sys_menu_item_title_system_va_feature', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 250),
('bx_guides_view_actions', 'bx_guides', 'repost', '_sys_menu_item_title_system_va_repost', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 260),
('bx_guides_view_actions', 'bx_guides', 'repost-with-text', '_sys_menu_item_title_system_va_repost_with_text', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 261),
('bx_guides_view_actions', 'bx_guides', 'repost-to-context', '_sys_menu_item_title_system_va_repost_to_context', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 262),
('bx_guides_view_actions', 'bx_guides', 'report', '_sys_menu_item_title_system_va_report', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 270),
('bx_guides_view_actions', 'bx_guides', 'notes', '_sys_menu_item_title_system_va_notes', '_sys_menu_item_title_va_notes', 'javascript:void(0)', 'javascript:bx_get_notes(this,  ''{module_uri}'', {content_id});', '', 'triangle-exclamation-point', '', '', 0, 2147483647, '', 1, 0, 280),
('bx_guides_view_actions', 'bx_guides', 'audit', '_sys_menu_item_title_system_va_audit', '_sys_menu_item_title_va_audit', 'page.php?i=dashboard-audit&module=bx_guides&content_id={content_id}', '', '', 'rotate-ccw-clock', '', '', 0, 192, '', 1, 0, 290),
('bx_guides_view_actions', 'bx_guides', 'social-sharing', '_sys_menu_item_title_system_social_sharing', '_sys_menu_item_title_social_sharing', 'javascript:void(0)', 'oBxDolPage.share(this, \'{url_encoded}\')', '', 'share', '', '', 0, 2147483647, '', 1, 0, 300),
('bx_guides_view_actions', 'bx_guides', 'more-auto', '_sys_menu_item_title_system_va_more_auto', '_sys_menu_item_title_va_more_auto', 'javascript:void(0)', '', '', 'ellipsis-vertical', '', '', 0, 2147483647, '', 1, 0, 9999);


-- MENU: actions menu for my entries

INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_my', '_bx_guides_menu_title_entries_my', 'bx_guides_my', 'bx_guides', 9, 0, 1, 'BxGuidesMenu', 'modules/boonex/guides/classes/BxGuidesMenu.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_my', 'bx_guides', '_bx_guides_menu_set_title_entries_my', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('bx_guides_my', 'bx_guides', 'create-guide', '_bx_guides_menu_item_title_system_create_entry', '_bx_guides_menu_item_title_create_entry', 'page.php?i=create-guide', '', '', 'book-open-text', '', 2147483647, 1, 0, 0);


-- MENU: module sub-menu

INSERT INTO `sys_objects_menu`(`object`, `title`, `title_public`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_submenu', '_bx_guides_menu_title_submenu', '_bx_guides_menu_title_public_submenu', 'bx_guides_submenu', 'bx_guides', 8, 0, 1, '', '');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_submenu', 'bx_guides', '_bx_guides_menu_set_title_submenu', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('bx_guides_submenu', 'bx_guides', 'guides-home', '_bx_guides_menu_item_title_system_entries_public', '_bx_guides_menu_item_title_entries_public', 'page.php?i=guides-home', '', '', '', '', 2147483647, 1, 1, 1),
('bx_guides_submenu', 'bx_guides', 'guides-popular', '_bx_guides_menu_item_title_system_entries_popular', '_bx_guides_menu_item_title_entries_popular', 'page.php?i=guides-popular', '', '', '', '', 2147483647, 1, 1, 2),
('bx_guides_submenu', 'bx_guides', 'guides-top', '_bx_guides_menu_item_title_system_entries_top', '_bx_guides_menu_item_title_entries_top', 'page.php?i=guides-top', '', '', '', '', 2147483647, 1, 1, 3),
('bx_guides_submenu', 'bx_guides', 'guides-search', '_bx_guides_menu_item_title_system_entries_search', '_bx_guides_menu_item_title_entries_search', 'page.php?i=guides-search', '', '', '', '', 2147483647, 0, 1, 4),
('bx_guides_submenu', 'bx_guides', 'guides-manage', '_bx_guides_menu_item_title_system_entries_manage', '_bx_guides_menu_item_title_entries_manage', 'page.php?i=guides-manage', '', '', '', '', 2147483646, 1, 1, 5);

-- MENU: categories
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_categories', '_bx_guides_menu_title_categories', '', 'bx_guides', 21, 0, 1, 'BxGuidesMenuCategories', 'modules/boonex/guides/classes/BxGuidesMenuCategories.php');

-- MENU: sub-menu for view entry
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_view_submenu', '_bx_guides_menu_title_view_entry_submenu', 'bx_guides_view_submenu', 'bx_guides', 8, 0, 1, 'BxGuidesMenuView', 'modules/boonex/guides/classes/BxGuidesMenuView.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_view_submenu', 'bx_guides', '_bx_guides_menu_set_title_view_entry_submenu', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('bx_guides_view_submenu', 'bx_guides', 'view-guide', '_bx_guides_menu_item_title_system_view_entry', '_bx_guides_menu_item_title_view_entry_submenu_entry', 'page.php?i=view-guide&id={content_id}', '', '', '', '', 2147483647, 0, 0, 1),
('bx_guides_view_submenu', 'bx_guides', 'view-guide-comments', '_bx_guides_menu_item_title_system_view_entry_comments', '_bx_guides_menu_item_title_view_entry_submenu_comments', 'page.php?i=view-guide-comments&id={content_id}', '', '', '', '', 2147483647, 0, 0, 2);

-- MENU: custom menu for snippet meta info
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_snippet_meta', '_sys_menu_title_snippet_meta', 'bx_guides_snippet_meta', 'bx_guides', 15, 0, 1, 'BxGuidesMenuSnippetMeta', 'modules/boonex/guides/classes/BxGuidesMenuSnippetMeta.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_snippet_meta', 'bx_guides', '_sys_menu_set_title_snippet_meta', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`) VALUES
('bx_guides_snippet_meta', 'bx_guides', 'author', '_sys_menu_item_title_system_sm_author', '_sys_menu_item_title_sm_author', '', '', '', '', '', 2147483647, 1, 0, 1, 1),
('bx_guides_snippet_meta', 'bx_guides', 'date', '_sys_menu_item_title_system_sm_date', '_sys_menu_item_title_sm_date', '', '', '', '', '', 2147483647, 1, 0, 1, 2),
('bx_guides_snippet_meta', 'bx_guides', 'category', '_sys_menu_item_title_system_sm_category', '_sys_menu_item_title_sm_category', '', '', '', '', '', 2147483647, 0, 0, 1, 3),
('bx_guides_snippet_meta', 'bx_guides', 'tags', '_sys_menu_item_title_system_sm_tags', '_sys_menu_item_title_sm_tags', '', '', '', '', '', 2147483647, 0, 0, 1, 4),
('bx_guides_snippet_meta', 'bx_guides', 'views', '_sys_menu_item_title_system_sm_views', '_sys_menu_item_title_sm_views', '', '', '', '', '', 2147483647, 0, 0, 1, 5),
('bx_guides_snippet_meta', 'bx_guides', 'comments', '_sys_menu_item_title_system_sm_comments', '_sys_menu_item_title_sm_comments', '', '', '', '', '', 2147483647, 0, 0, 1, 6);

-- MENU: profile stats
SET @iNotifMenuOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_menu_items` WHERE `set_name` = 'sys_profile_stats' AND `active` = 1 LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_profile_stats', 'bx_guides', 'profile-stats-my-guides', '_bx_guides_menu_item_title_system_manage_my_guides', '_bx_guides_menu_item_title_manage_my_guides', 'page.php?i=guides-author&profile_id={member_id}', '', '_self', 'book-open-text', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:41:"get_menu_addon_manage_tools_profile_stats";}', '', 2147483646, 1, 0, @iNotifMenuOrder + 1);

-- MENU: manage tools submenu
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_menu_manage_tools', '_bx_guides_menu_title_manage_tools', 'bx_guides_menu_manage_tools', 'bx_guides', 6, 0, 1, 'BxGuidesMenuManageTools', 'modules/boonex/guides/classes/BxGuidesMenuManageTools.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES
('bx_guides_menu_manage_tools', 'bx_guides', '_bx_guides_menu_set_title_manage_tools', 0);

--INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
--('bx_guides_menu_manage_tools', 'bx_guides', 'delete-with-content', '_bx_guides_menu_item_title_system_delete_with_content', '_bx_guides_menu_item_title_delete_with_content', 'javascript:void(0)', 'javascript:{js_object}.onClickDeleteWithContent({content_id});', '_self', 'far trash-alt', '', 128, 1, 0, 0);

-- MENU: dashboard manage tools
SET @iManageMenuOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_menu_items` WHERE `set_name`='sys_account_dashboard_manage_tools' LIMIT 1);
INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_account_dashboard_manage_tools', 'bx_guides', 'guides-administration', '_bx_guides_menu_item_title_system_admt_guides', '_bx_guides_menu_item_title_admt_guides', 'page.php?i=guides-administration', '', '_self', 'book-open-text', 'a:2:{s:6:"module";s:9:"bx_guides";s:6:"method";s:27:"get_menu_addon_manage_tools";}', '', 192, 1, 0, @iManageMenuOrder + 1);

-- MENU: add menu item to profiles modules (trigger* menu sets are processed separately upon modules enable/disable)

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('trigger_profile_view_submenu', 'bx_guides', 'guides-author', '_bx_guides_menu_item_title_system_view_entries_author', '_bx_guides_menu_item_title_view_entries_author', 'page.php?i=guides-author&profile_id={profile_id}', '', '', 'book-open-text', '', 2147483647, 1, 0, 0),
('trigger_group_view_submenu', 'bx_guides', 'guides-context', '_bx_guides_menu_item_title_system_view_entries_in_context', '_bx_guides_menu_item_title_view_entries_in_context', 'page.php?i=guides-context&profile_id={profile_id}', '', '', 'book-open-text', '', 2147483647, 1, 0, 0);


-- PRIVACY

INSERT INTO `sys_objects_privacy` (`object`, `module`, `action`, `title`, `default_group`, `table`, `table_field_id`, `table_field_author`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_allow_view_to', 'bx_guides', 'view', '_bx_guides_form_entry_input_allow_view_to', '3', 'bx_guides_guides', 'id', 'author', '', ''),
('bx_guides_allow_view_favorite_list', 'bx_guides', 'view_favorite_list', '_bx_guides_form_entry_input_allow_view_favorite_list', '3', 'bx_guides_favorites_lists', 'id', 'author_id', '', '');


-- ACL

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'create entry', NULL, '_bx_guides_acl_action_create_entry', '', 1, 3);
SET @iIdActionEntryCreate = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'delete entry', NULL, '_bx_guides_acl_action_delete_entry', '', 1, 3);
SET @iIdActionEntryDelete = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'view entry', NULL, '_bx_guides_acl_action_view_entry', '', 1, 0);
SET @iIdActionEntryView = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'set thumb', NULL, '_bx_guides_acl_action_set_thumb', '', 1, 3);
SET @iIdActionSetThumb = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'edit any entry', NULL, '_bx_guides_acl_action_edit_any_entry', '', 1, 3);
SET @iIdActionEntryEditAny = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_guides', 'delete any entry', NULL, '_bx_guides_acl_action_delete_any_entry', '', 1, 3);
SET @iIdActionEntryDeleteAny = LAST_INSERT_ID();

SET @iUnauthenticated = 1;
SET @iAccount = 2;
SET @iStandard = 3;
SET @iUnconfirmed = 4;
SET @iPending = 5;
SET @iSuspended = 6;
SET @iModerator = 7;
SET @iAdministrator = 8;
SET @iPremium = 9;

INSERT INTO `sys_acl_matrix` (`IDLevel`, `IDAction`) VALUES

-- entry create
(@iAdministrator, @iIdActionEntryCreate),

-- entry delete
(@iStandard, @iIdActionEntryDelete),
(@iModerator, @iIdActionEntryDelete),
(@iAdministrator, @iIdActionEntryDelete),
(@iPremium, @iIdActionEntryDelete),

-- entry view
(@iUnauthenticated, @iIdActionEntryView),
(@iAccount, @iIdActionEntryView),
(@iStandard, @iIdActionEntryView),
(@iUnconfirmed, @iIdActionEntryView),
(@iPending, @iIdActionEntryView),
(@iModerator, @iIdActionEntryView),
(@iAdministrator, @iIdActionEntryView),
(@iPremium, @iIdActionEntryView),

-- set entry thumb
(@iStandard, @iIdActionSetThumb),
(@iModerator, @iIdActionSetThumb),
(@iAdministrator, @iIdActionSetThumb),
(@iPremium, @iIdActionSetThumb),

-- edit any entry
(@iModerator, @iIdActionEntryEditAny),
(@iAdministrator, @iIdActionEntryEditAny),

-- delete any entry
(@iAdministrator, @iIdActionEntryDeleteAny);


-- SEARCH
SET @iSearchOrder = (SELECT IFNULL(MAX(`Order`), 0) FROM `sys_objects_search`);
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `ClassName`, `ClassPath`) VALUES
('bx_guides', '_bx_guides', @iSearchOrder + 1, 'BxGuidesSearchResult', 'modules/boonex/guides/classes/BxGuidesSearchResult.php'),
('bx_guides_cmts', '_bx_guides_cmts', @iSearchOrder + 2, 'BxGuidesCmtsSearchResult', 'modules/boonex/guides/classes/BxGuidesCmtsSearchResult.php');

-- METATAGS
INSERT INTO `sys_objects_metatags` (`object`, `module`, `table_keywords`, `table_locations`, `table_mentions`, `override_class_name`, `override_class_file`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_meta_keywords', 'bx_guides_meta_locations', 'bx_guides_meta_mentions', '', '');

-- CATEGORY
INSERT INTO `sys_objects_category` (`object`, `module`, `search_object`, `form_object`, `list_name`, `table`, `field`, `join`, `where`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_cats', 'bx_guides', 'bx_guides', 'bx_guides', 'bx_guides_cats', 'bx_guides_guides', 'cat', 'INNER JOIN `sys_profiles` ON (`sys_profiles`.`id` = ABS(`bx_guides_guides`.`author`))', 'AND `sys_profiles`.`status` = ''active''', '', '');

-- STATS
SET @iMaxOrderStats = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_statistics`);
INSERT INTO `sys_statistics` (`module`, `name`, `title`, `link`, `icon`, `query`, `order`) VALUES
('bx_guides', 'bx_guides', '_bx_guides', 'page.php?i=guides-home', 'book-open-text', 'SELECT COUNT(*) FROM `bx_guides_guides` WHERE 1 AND `status` = ''active'' AND `status_admin` = ''active''', @iMaxOrderStats + 1);

-- CHARTS
SET @iMaxOrderCharts = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_objects_chart`);
INSERT INTO `sys_objects_chart` (`object`, `title`, `table`, `field_date_ts`, `field_date_dt`, `field_status`, `query`, `active`, `order`, `class_name`, `class_file`) VALUES
('bx_guides_growth', '_bx_guides_chart_growth', 'bx_guides_guides', 'added', '', 'status,status_admin', '', 1, @iMaxOrderCharts + 1, 'BxDolChartGrowth', ''),
('bx_guides_growth_speed', '_bx_guides_chart_growth_speed', 'bx_guides_guides', 'added', '', 'status,status_admin', '', 1, @iMaxOrderCharts + 2, 'BxDolChartGrowthSpeed', '');

-- GRIDS: moderation tools
INSERT INTO `sys_objects_grid` (`object`, `source_type`, `source`, `table`, `field_id`, `field_order`, `field_active`, `paginate_url`, `paginate_per_page`, `paginate_simple`, `paginate_get_start`, `paginate_get_per_page`, `filter_fields`, `filter_fields_translatable`, `filter_mode`, `sorting_fields`, `sorting_fields_translatable`, `visible_for_levels`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_administration', 'Sql', 'SELECT * FROM `bx_guides_guides` WHERE 1 ', 'bx_guides_guides', 'id', 'added', 'status_admin', '', 20, NULL, 'start', '', 'title,text', '', 'like', 'reports', '', 192, 'BxGuidesGridAdministration', 'modules/boonex/guides/classes/BxGuidesGridAdministration.php'),
('bx_guides_common', 'Sql', 'SELECT * FROM `bx_guides_guides` WHERE 1 ', 'bx_guides_guides', 'id', 'added', 'status', '', 20, NULL, 'start', '', 'title,text', '', 'like', '', '', 2147483647, 'BxGuidesGridCommon', 'modules/boonex/guides/classes/BxGuidesGridCommon.php');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`) VALUES
('bx_guides_administration', 'checkbox', '_sys_select', '2%', 0, '', '', 1),
('bx_guides_administration', 'switcher', '_bx_guides_grid_column_title_adm_active', '8%', 0, '', '', 2),
('bx_guides_administration', 'reports', '_sys_txt_reports_title', '5%', 0, '', '', 3),
('bx_guides_administration', 'title', '_bx_guides_grid_column_title_adm_title', '25%', 0, '25', '', 4),
('bx_guides_administration', 'added', '_bx_guides_grid_column_title_adm_added', '20%', 1, '25', '', 5),
('bx_guides_administration', 'author', '_bx_guides_grid_column_title_adm_author', '20%', 0, '25', '', 6),
('bx_guides_administration', 'actions', '', '20%', 0, '', '', 7),

('bx_guides_common', 'checkbox', '_sys_select', '2%', 0, '', '', 1),
('bx_guides_common', 'switcher', '_bx_guides_grid_column_title_adm_active', '8%', 0, '', '', 2),
('bx_guides_common', 'title', '_bx_guides_grid_column_title_adm_title', '40%', 0, '35', '', 3),
('bx_guides_common', 'added', '_bx_guides_grid_column_title_adm_added', '15%', 1, '25', '', 4),
('bx_guides_common', 'status_admin', '_bx_guides_grid_column_title_adm_status_admin', '15%', 0, '16', '', 5),
('bx_guides_common', 'actions', '', '20%', 0, '', '', 6);


INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`) VALUES
('bx_guides_administration', 'bulk', 'delete', '_bx_guides_grid_action_title_adm_delete', '', 0, 1, 1),
('bx_guides_administration', 'bulk', 'clear_reports', '_bx_guides_grid_action_title_adm_clear_reports', '', 0, 1, 1),
('bx_guides_administration', 'single', 'edit', '_bx_guides_grid_action_title_adm_edit', 'pencil-line', 1, 0, 1),
('bx_guides_administration', 'single', 'delete', '_bx_guides_grid_action_title_adm_delete', 'x', 1, 1, 2),
('bx_guides_administration', 'single', 'settings', '_bx_guides_grid_action_title_adm_more_actions', 'settings', 1, 0, 3),
('bx_guides_administration', 'single', 'audit_content', '_bx_guides_grid_action_title_adm_audit_content', 'search', 1, 0, 4),
('bx_guides_administration', 'single', 'clear_reports', '_bx_guides_grid_action_title_adm_clear_reports', 'eraser', 1, 0, 5),

('bx_guides_common', 'bulk', 'delete', '_bx_guides_grid_action_title_adm_delete', '', 0, 1, 1),
('bx_guides_common', 'single', 'edit', '_bx_guides_grid_action_title_adm_edit', 'pencil-line', 1, 0, 1),
('bx_guides_common', 'single', 'delete', '_bx_guides_grid_action_title_adm_delete', 'x', 1, 1, 2),
('bx_guides_common', 'single', 'settings', '_bx_guides_grid_action_title_adm_more_actions', 'settings', 1, 0, 3);

-- UPLOADERS

INSERT INTO `sys_objects_uploader` (`object`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_html5', 1, 'BxGuidesUploaderHTML5', 'modules/boonex/guides/classes/BxGuidesUploaderHTML5.php'),
('bx_guides_record_video', 1, 'BxGuidesUploaderRecordVideo', 'modules/boonex/guides/classes/BxGuidesUploaderRecordVideo.php'),
('bx_guides_photos_html5', 1, 'BxGuidesUploaderHTML5Attach', 'modules/boonex/guides/classes/BxGuidesUploaderHTML5Attach.php'),
('bx_guides_videos_html5', 1, 'BxGuidesUploaderHTML5Attach', 'modules/boonex/guides/classes/BxGuidesUploaderHTML5Attach.php'),
('bx_guides_videos_record_video', 1, 'BxGuidesUploaderRecordVideoAttach', 'modules/boonex/guides/classes/BxGuidesUploaderRecordVideoAttach.php'),
('bx_guides_sounds_html5', 1, 'BxGuidesUploaderHTML5Attach', 'modules/boonex/guides/classes/BxGuidesUploaderHTML5Attach.php'),
('bx_guides_files_html5', 1, 'BxGuidesUploaderHTML5Attach', 'modules/boonex/guides/classes/BxGuidesUploaderHTML5Attach.php');

-- ALERTS

INSERT INTO `sys_alerts_handlers` (`name`, `class`, `file`, `service_call`) VALUES
('bx_guides', 'BxGuidesAlertsResponse', 'modules/boonex/guides/classes/BxGuidesAlertsResponse.php', '');
SET @iHandler := LAST_INSERT_ID();

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`) VALUES
('system', 'save_setting', @iHandler),
('profile', 'delete', @iHandler),

('bx_guides_videos_mp4', 'transcoded', @iHandler);


-- CRON
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`) VALUES
('bx_guides_publishing', '* * * * *', 'BxGuidesCronPublishing', 'modules/boonex/guides/classes/BxGuidesCronPublishing.php', '');
