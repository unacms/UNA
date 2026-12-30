
-- SETTINGS
SET @iTypeOrder = (SELECT MAX(`order`) FROM `sys_options_types` WHERE `group` = 'modules');
INSERT INTO `sys_options_types`(`group`, `name`, `caption`, `icon`, `order`) VALUES 
('modules', 'bx_podcasts', '_bx_podcasts', 'bx_podcasts@modules/boonex/podcasts/|std-icon.svg', IF(ISNULL(@iTypeOrder), 1, @iTypeOrder + 1));
SET @iTypeId = LAST_INSERT_ID();

INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `order`)
VALUES (@iTypeId, 'bx_podcasts', '_bx_podcasts', 1);
SET @iCategId = LAST_INSERT_ID();

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`) VALUES
('bx_podcasts_enable_auto_approve', 'on', @iCategId, '_bx_podcasts_option_enable_auto_approve', 'checkbox', '', '', '', 0),
('bx_podcasts_summary_chars', '700', @iCategId, '_bx_podcasts_option_summary_chars', 'digit', '', '', '', 1),
('bx_podcasts_plain_summary_chars', '200', @iCategId, '_bx_podcasts_option_plain_summary_chars', 'digit', '', '', '', 2),
('bx_podcasts_per_page_browse', '12', @iCategId, '_bx_podcasts_option_per_page_browse', 'digit', '', '', '', 10),
('bx_podcasts_per_page_profile', '6', @iCategId, '_bx_podcasts_option_per_page_profile', 'digit', '', '', '', 12),
('bx_podcasts_per_page_browse_showcase', '32', @iCategId, '_sys_option_per_page_browse_showcase', 'digit', '', '', '', 15),
('bx_podcasts_per_page_for_favorites_lists', '5', @iCategId, '_bx_podcasts_option_per_page_for_favorites_lists', 'digit', '', '', '', 17),
('bx_podcasts_podcast_browsing_unit', '10', @iCategId, '_bx_podcasts_option_podcast_browsing_unit', 'digit', '', '', '', 20),
('bx_podcasts_rss_num', '10', @iCategId, '_bx_podcasts_option_rss_num', 'digit', '', '', '', 20),
('bx_podcasts_searchable_fields', 'title,text', @iCategId, '_bx_podcasts_option_searchable_fields', 'list', '', '', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:21:"get_searchable_fields";}', 30);

-- PAGE: create entry
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_create_entry', '_bx_podcasts_page_title_sys_create_entry', '_bx_podcasts_page_title_create_entry', 'bx_podcasts', 5, 2147483647, 1, 'create-podcast', 'page.php?i=create-podcast', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_create_entry', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_create_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"entity_create";}', 0, 1, 1);

-- PAGE: add images
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_add_images', '_bx_podcasts_page_title_sys_add_images', '_bx_podcasts_page_title_add_images', 'bx_podcasts', 5, 2147483647, 1, 'add-episodes', '', '', '', '', 0, 1, 0, 'BxPodcastsPageEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageEntry.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_add_images', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_add_images', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:16:"entity_add_files";}', 0, 0, 0);

-- PAGE: edit entry
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_edit_entry', '_bx_podcasts_page_title_sys_edit_entry', '_bx_podcasts_page_title_edit_entry', 'bx_podcasts', 5, 2147483647, 1, 'edit-podcast', '', '', '', '', 0, 1, 0, 'BxPodcastsPageEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageEntry.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_edit_entry', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_edit_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:11:"entity_edit";}', 0, 0, 0);

-- PAGE: delete entry
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_delete_entry', '_bx_podcasts_page_title_sys_delete_entry', '_bx_podcasts_page_title_delete_entry', 'bx_podcasts', 5, 2147483647, 1, 'delete-podcast', '', '', '', '', 0, 1, 0, 'BxPodcastsPageEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageEntry.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_delete_entry', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_delete_entry', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"entity_delete";}', 0, 0, 0);

-- PAGE: view entry
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_entry', '_bx_podcasts_page_title_sys_view_entry', '_bx_podcasts_page_title_view_entry', 'bx_podcasts', 12, 2147483647, 1, 'view-podcast', '', '', '', '', 0, 1, 0, 'BxPodcastsPageEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('bx_podcasts_view_entry', 2, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_text', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:17:\"entity_text_block\";}', 0, 0, 1, 1),
('bx_podcasts_view_entry', 2, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_attachments', 0, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:18:\"entity_attachments\";}', 0, 0, 1, 3),
('bx_podcasts_view_entry', 4, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_social_sharing', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:21:\"entity_social_sharing\";}', 0, 0, 0, 0),
('bx_podcasts_view_entry', 2, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_comments', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:15:\"entity_comments\";}', 0, 0, 1, 4),
('bx_podcasts_view_entry', 3, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_location', 3, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:13:\"locations_map\";s:6:\"params\";a:2:{i:0;s:11:\"bx_podcasts\";i:1;s:4:\"{id}\";}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 0, 0, 1, 4),
('bx_podcasts_view_entry', 3, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_author', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:13:\"entity_author\";}', 0, 0, 1, 2),
('bx_podcasts_view_entry', 3, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_entry_context', '_bx_podcasts_page_block_title_entry_context', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"entity_context\";}', 0, 0, 1, 1),
('bx_podcasts_view_entry', 3, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_info', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:11:\"entity_info\";}', 0, 0, 1, 3),
('bx_podcasts_view_entry', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"entity_actions\";}', 0, 0, 0, 0),
('bx_podcasts_view_entry', 2, 'bx_podcasts','' , '_bx_podcasts_page_block_title_entry_all_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:18:\"entity_all_actions\";}', 0, 0, 1, 2),
('bx_podcasts_view_entry', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_reports', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"entity_reports\";}', 0, 0, 1, 6);

-- PAGE: view media
INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `content_info`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_media', 'view-podcast-media', '_bx_podcasts_page_title_sys_view_media', '_bx_podcasts_page_title_view_media', 'bx_podcasts', 12, 2147483647, 1, '', 'bx_podcasts_media', '', '', '', 0, 1, 0, 'BxPodcastsPageMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageMedia.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('bx_podcasts_view_media', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_view_media', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:10:\"media_view\";}', 0, 0, 1, 1),
('bx_podcasts_view_media', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_author', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:12:\"media_author\";}', 0, 0, 1, 1),
('bx_podcasts_view_media', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_social_sharing', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:20:\"media_social_sharing\";}', 0, 0, 0, 0),
('bx_podcasts_view_media', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_comments', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"media_comments\";}', 0, 0, 1, 3),
('bx_podcasts_view_media', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_view_media_exif', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:10:\"media_exif\";}', 0, 0, 1, 2),
('bx_podcasts_view_media', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:13:\"media_actions\";}', 0, 0, 0, 0),
('bx_podcasts_view_media', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entry_all_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:17:\"media_all_actions\";}', 0, 0, 1, 2),
('bx_podcasts_view_media', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_featured_entries_view_gallery_media', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:21:"browse_featured_media";s:6:"params";a:1:{i:0;s:7:"gallery";}}', 0, 1, 1, 3);

-- PAGE: edit media
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_edit_media', '_bx_podcasts_page_title_sys_edit_media', '_bx_podcasts_page_title_edit_media', 'bx_podcasts', 5, 2147483647, 1, 'edit-episode', '', '', '', '', 0, 1, 0, 'BxPodcastsPageMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageMedia.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_edit_media', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_edit_media', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:10:"media_edit";}', 0, 0, 0);

-- PAGE: move media
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_move_media', '_bx_podcasts_page_title_sys_move_media', '_bx_podcasts_page_title_move_media', 'bx_podcasts', 5, 2147483647, 1, 'move-episode', '', '', '', '', 0, 1, 0, 'BxPodcastsPageMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageMedia.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_move_media', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_move_media', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:10:"media_move";}', 0, 0, 0);

-- PAGE: delete media
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_delete_media', '_bx_podcasts_page_title_sys_delete_media', '_bx_podcasts_page_title_delete_media', 'bx_podcasts', 5, 2147483647, 1, 'delete-episode', '', '', '', '', 0, 1, 0, 'BxPodcastsPageMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageMedia.php');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('bx_podcasts_delete_media', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_delete_media', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:12:"media_delete";}', 0, 0, 0);

-- PAGE: view entry comments
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_entry_comments', '_bx_podcasts_page_title_sys_view_entry_comments', '_bx_podcasts_page_title_view_entry_comments', 'bx_podcasts', 5, 2147483647, 1, 'view-podcast-comments', '', '', '', '', 0, 1, 0, 'BxPodcastsPageEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_view_entry_comments', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_entry_comments', '_bx_podcasts_page_block_title_entry_comments_link', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:15:\"entity_comments\";}', 0, 0, 1);

-- PAGE: popular podcasts
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_popular', '_bx_podcasts_page_title_sys_entries_popular', '_bx_podcasts_page_title_entries_popular', 'bx_podcasts', 5, 2147483647, 1, 'podcasts-popular', 'page.php?i=podcasts-popular', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_popular', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_popular_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:14:"browse_popular";s:6:"params";a:3:{s:9:"unit_view";s:8:"extended";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);

-- PAGE: popular media
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_popular_media', '_bx_podcasts_page_title_sys_entries_popular_media', '_bx_podcasts_page_title_entries_popular_media', 'bx_podcasts', 5, 2147483647, 1, 'podcasts-popular-media', 'page.php?i=podcasts-popular-media', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowseMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowseMedia.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_popular_media', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_popular_media', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:20:"browse_popular_media";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);

-- PAGE: top podcasts
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_top', '_bx_podcasts_page_title_sys_entries_top', '_bx_podcasts_page_title_entries_top', 'bx_podcasts', 5, 2147483647, 1, 'podcasts-top', 'page.php?i=podcasts-top', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_top', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_top_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:10:"browse_top";s:6:"params";a:3:{s:9:"unit_view";s:8:"extended";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);

-- PAGE: top media
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_top_media', '_bx_podcasts_page_title_sys_entries_top_media', '_bx_podcasts_page_title_entries_top_media', 'bx_podcasts', 5, 2147483647, 1, 'podcasts-top-media', 'page.php?i=podcasts-top-media', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowseMedia', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowseMedia.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_top_media', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_top_media', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:16:"browse_top_media";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1);

-- PAGE: entries of author
INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_author', 'podcasts-author', '_bx_podcasts_page_title_sys_entries_of_author', '_bx_podcasts_page_title_entries_of_author', 'bx_podcasts', 5, 2147483647, 1, '', '', '', '', 0, 1, 0, 'BxPodcastsPageAuthor', 'modules/boonex/podcasts/classes/BxPodcastsPageAuthor.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('bx_podcasts_author', 1, 'bx_podcasts', '', '_bx_podcasts_page_block_title_entries_actions', 13, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:18:\"my_entries_actions\";}', 0, 0, 1, 1),
('bx_podcasts_author', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_favorites_of_author', '_bx_podcasts_page_block_title_favorites_of_author', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:21:"browse_favorite_lists";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}', 0, 1, 1, 2),
('bx_podcasts_author', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_favorites_of_author_media', '_bx_podcasts_page_block_title_favorites_of_author_media', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:21:\"browse_favorite_media\";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}', 0, 1, 1, 3),
('bx_podcasts_author', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_entries_of_author', '_bx_podcasts_page_block_title_entries_of_author', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:13:\"browse_author\";}', 0, 0, 1, 4),
('bx_podcasts_author', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_entries_in_context', '_bx_podcasts_page_block_title_entries_in_context', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:14:"browse_context";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";i:0;a:1:{s:13:"empty_message";b:0;}}}', 0, 0, 1, 5);


-- PAGE: favorites by list
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_favorites', '_bx_podcasts_page_title_sys_entries_favorites', '_bx_podcasts_page_title_entries_favorites', 'bx_podcasts', 12, 2147483647, 1, 'podcasts-favorites', 'page.php?i=podcasts-favorites', '', '', '', 0, 1, 0, 'BxPodcastsPageListEntry', 'modules/boonex/podcasts/classes/BxPodcastsPageListEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_favorites', 2, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_favorites_entries', '_bx_podcasts_page_block_title_favorites_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:15:"browse_favorite";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}', 0, 1, 1),
('bx_podcasts_favorites', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_favorites_entries_info', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:19:"favorites_list_info";}', 0, 0, 0),
('bx_podcasts_favorites', 3, 'bx_podcasts', '', '_bx_podcasts_page_block_title_favorites_entries_actions', 13, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:22:"favorites_list_actions";}', 0, 0, 1);



-- PAGE: entries in context
INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_context', 'podcasts-context', '_bx_podcasts_page_title_sys_entries_in_context', '_bx_podcasts_page_title_entries_in_context', 'bx_podcasts', 5, 2147483647, 1, '', '', '', '', 0, 1, 0, 'BxPodcastsPageAuthor', 'modules/boonex/podcasts/classes/BxPodcastsPageAuthor.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('bx_podcasts_context', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_entries_in_context', '_bx_podcasts_page_block_title_entries_in_context', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"browse_context\";}', 0, 0, 1, 1);

-- PAGE: module home
INSERT INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_home', 'podcasts-home', '_bx_podcasts_page_title_sys_home', '_bx_podcasts_page_title_home', 'bx_podcasts', 2, 2147483647, 1, 'page.php?i=podcasts-home', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('bx_podcasts_home', 1, 'bx_podcasts', '', '_bx_podcasts_page_block_title_featured_entries_view_extended', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:15:"browse_featured";s:6:"params";a:1:{i:0;s:8:"extended";}}', 0, 1, 1, 0),
('bx_podcasts_home', 1, 'bx_podcasts', '', '_bx_podcasts_page_block_title_featured_entries_view_gallery_media', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:21:"browse_featured_media";s:6:"params";a:1:{i:0;s:7:"gallery";}}', 0, 1, 1, 1),
('bx_podcasts_home', 1, 'bx_podcasts', '', '_bx_podcasts_page_block_title_updated_entries', 11, 2147483647, 'service', 'a:3:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:14:\"browse_updated\";s:6:\"params\";a:3:{s:9:\"unit_view\";s:8:\"extended\";s:13:\"empty_message\";b:1;s:13:\"ajax_paginate\";b:0;}}', 0, 1, 1, 2),
('bx_podcasts_home', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_podcasts', 11, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:14:\"keywords_cloud\";s:6:\"params\";a:3:{i:0;s:11:\"bx_podcasts\";i:1;s:11:\"bx_podcasts\";i:2;a:1:{s:10:\"show_empty\";b:1;}}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 1, 0, 1, 0),
('bx_podcasts_home', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_media', 11, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:14:\"keywords_cloud\";s:6:\"params\";a:2:{i:0;s:17:\"bx_podcasts_media\";i:1;s:17:\"bx_podcasts_media\";}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 1, 0, 1, 1),
('bx_podcasts_home', 2, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_media_camera', 11, 2147483647, 'service', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:14:\"keywords_cloud\";s:6:\"params\";a:2:{i:0;s:24:\"bx_podcasts_media_camera\";i:1;s:24:\"bx_podcasts_media_camera\";}s:5:\"class\";s:20:\"TemplServiceMetatags\";}', 1, 0, 1, 2);

-- PAGE: search for entries
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_search', '_bx_podcasts_page_title_sys_entries_search', '_bx_podcasts_page_title_entries_search', 'bx_podcasts', 1, 2147483647, 1, 'podcasts-search', 'page.php?i=podcasts-search', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('bx_podcasts_search', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_search_form', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:11:"bx_podcasts";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 1),
('bx_podcasts_search', 2, 'bx_podcasts', '_bx_podcasts_page_block_title_search_results', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:11:"bx_podcasts";s:10:"show_empty";b:0;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 1),
('bx_podcasts_search', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_search_form_media', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:17:"bx_podcasts_media";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 2),
('bx_podcasts_search', 2, 'bx_podcasts', '_bx_podcasts_page_block_title_search_results_media', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:17:"bx_podcasts_media";s:10:"show_empty";b:0;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 1, 2),
('bx_podcasts_search', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_search_form_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:16:"bx_podcasts_cmts";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 3),
('bx_podcasts_search', 2, 'bx_podcasts', '_bx_podcasts_page_block_title_search_results_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:16:"bx_podcasts_cmts";s:10:"show_empty";b:0;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 3),
('bx_podcasts_search', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_search_form_media_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:22:"bx_podcasts_media_cmts";}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 4),
('bx_podcasts_search', 2, 'bx_podcasts', '_bx_podcasts_page_block_title_search_results_media_cmts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:22:"bx_podcasts_media_cmts";s:10:"show_empty";b:0;}}s:5:"class";s:27:"TemplSearchExtendedServices";}', 0, 1, 0, 4);

-- PAGE: module manage own
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_manage', '_bx_podcasts_page_title_sys_manage', '_bx_podcasts_page_title_manage', 'bx_podcasts', 5, 2147483647, 1, 'podcasts-manage', 'page.php?i=podcasts-manage', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_manage', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_system_manage', '_bx_podcasts_page_block_title_manage', 11, 2147483647, 'service', 'a:2:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:12:\"manage_tools\";}', 0, 1, 0);

-- PAGE: module manage all
INSERT INTO `sys_objects_page`(`object`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `uri`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_administration', '_bx_podcasts_page_title_sys_manage_administration', '_bx_podcasts_page_title_manage', 'bx_podcasts', 5, 192, 1, 'podcasts-administration', 'page.php?i=podcasts-administration', '', '', '', 0, 1, 0, 'BxPodcastsPageBrowse', 'modules/boonex/podcasts/classes/BxPodcastsPageBrowse.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES 
('bx_podcasts_administration', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_system_manage_administration', '_bx_podcasts_page_block_title_manage', 11, 192, 'service', 'a:3:{s:6:\"module\";s:11:\"bx_podcasts\";s:6:\"method\";s:12:\"manage_tools\";s:6:\"params\";a:1:{i:0;s:14:\"administration\";}}', 0, 1, 0);

-- PAGE: add block to homepage
SET @iBlockOrder = (SELECT `order` FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `cell_id` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES 
('sys_home', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_recent_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"browse_public";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}', 1, 0, 0, IFNULL(@iBlockOrder, 0) + 1),
('sys_home', 1, 'bx_podcasts', '_bx_podcasts_page_block_title_updated_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:14:"browse_updated";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}', 1, 0, 0, IFNULL(@iBlockOrder, 0) + 2);

-- PAGES: add page block to profiles modules (trigger* page objects are processed separately upon modules enable/disable)
SET @iPBCellProfile = 3;
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`) VALUES
('trigger_page_profile_view_entry', @iPBCellProfile, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_my_entries', '_bx_podcasts_page_block_title_my_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"browse_author";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";s:28:"bx_podcasts_per_page_profile";s:13:"empty_message";b:0;}}}', 0, 0, 0);

-- PAGE: service blocks
SET @iBlockOrder = (SELECT `order` FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) VALUES
('', 0, 'bx_podcasts', '', '_bx_podcasts_page_block_title_recent_media', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:19:"browse_recent_media";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:1;}}', 0, 1, 1, @iBlockOrder + 1),
('', 0, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_podcasts', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:14:"keywords_cloud";s:6:"params";a:2:{i:0;s:11:"bx_podcasts";i:1;s:11:"bx_podcasts";}s:5:"class";s:20:"TemplServiceMetatags";}', 0, 1, 1, @iBlockOrder + 2),
('', 0, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_media', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:14:"keywords_cloud";s:6:"params";a:2:{i:0;s:17:"bx_podcasts_media";i:1;s:17:"bx_podcasts_media";}s:5:"class";s:20:"TemplServiceMetatags";}', 0, 1, 1, @iBlockOrder + 3),
('', 0, 'bx_podcasts', '', '_bx_podcasts_page_block_title_popular_keywords_media_camera', 11, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:14:"keywords_cloud";s:6:"params";a:2:{i:0;s:24:"bx_podcasts_media_camera";i:1;s:24:"bx_podcasts_media_camera";}s:5:"class";s:20:"TemplServiceMetatags";}', 0, 1, 1, @iBlockOrder + 4),
('', 0, 'bx_podcasts', '', '_bx_podcasts_page_block_title_recent_entries', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"browse_public";s:6:"params";a:3:{s:9:"unit_view";s:8:"extended";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1, @iBlockOrder + 5),
('', 0, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_recent_media_view_showcase', '_bx_podcasts_page_block_title_recent_media_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:19:"browse_recent_media";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1, @iBlockOrder + 6),
('', 0, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_popular_media_view_showcase', '_bx_podcasts_page_block_title_popular_media_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:20:"browse_popular_media";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1,@iBlockOrder + 7),
('', 0, 'bx_podcasts', '_bx_podcasts_page_block_title_sys_featured_media_view_showcase', '_bx_podcasts_page_block_title_featured_media_view_showcase', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:21:"browse_featured_media";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}', 0, 1, 1,@iBlockOrder + 8);

-- MENU: add to site menu
SET @iSiteMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_site' AND `active` = 1 AND `order` < 9999 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('sys_site', 'bx_podcasts', 'podcasts-home', '_bx_podcasts_menu_item_title_system_entries_home', '_bx_podcasts_menu_item_title_entries_home', 'page.php?i=podcasts-home', '', '', 'image', 'bx_podcasts_submenu', 2147483647, 1, 1, IFNULL(@iSiteMenuOrder, 0) + 1);

-- MENU: add to homepage menu
SET @iHomepageMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_homepage' AND `active` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('sys_homepage', 'bx_podcasts', 'podcasts-home', '_bx_podcasts_menu_item_title_system_entries_home', '_bx_podcasts_menu_item_title_entries_home', 'page.php?i=podcasts-home', '', '', 'image', 'bx_podcasts_submenu', 2147483647, 1, 1, IFNULL(@iHomepageMenuOrder, 0) + 1);

-- MENU: add to "add content" menu
SET @iAddMenuOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_add_content_links' AND `active` = 1 ORDER BY `order` DESC LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('sys_add_content_links', 'bx_podcasts', 'create-podcast', '_bx_podcasts_menu_item_title_system_create_entry', '_bx_podcasts_menu_item_title_create_entry', 'page.php?i=create-podcast', '', '', 'image', '', 2147483647, 1, 1, IFNULL(@iAddMenuOrder, 0) + 1);

-- MENU: actions menu for view entry 
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view', '_bx_podcasts_menu_title_view_entry', 'bx_podcasts_view', 'bx_podcasts', 9, 0, 1, 'BxPodcastsMenuView', 'modules/boonex/podcasts/classes/BxPodcastsMenuView.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view', 'bx_podcasts', '_bx_podcasts_menu_set_title_view_entry', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view', 'bx_podcasts', 'add-episodes-to-podcast', '_bx_podcasts_menu_item_title_system_add_images', '_bx_podcasts_menu_item_title_add_images', 'page.php?i=add-episodes&id={content_id}', '', '', 'plus', '', 2147483647, 1, 0, 10),
('bx_podcasts_view', 'bx_podcasts', 'edit-podcast', '_bx_podcasts_menu_item_title_system_edit_entry', '_bx_podcasts_menu_item_title_edit_entry', 'page.php?i=edit-podcast&id={content_id}', '', '', 'pencil-line', '', 2147483647, 1, 0, 20),
('bx_podcasts_view', 'bx_podcasts', 'delete-podcast', '_bx_podcasts_menu_item_title_system_delete_entry', '_bx_podcasts_menu_item_title_delete_entry', 'page.php?i=delete-podcast&id={content_id}', '', '', 'x', '', 2147483647, 1, 0, 30),
('bx_podcasts_view', 'bx_podcasts', 'approve', '_sys_menu_item_title_system_va_approve', '_sys_menu_item_title_va_approve', 'javascript:void(0)', 'javascript:bx_approve(this, ''{module_uri}'', {content_id});', '', 'check', '', 2147483647, 1, 0, 40);

-- MENU: all actions menu for view entry 
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_actions', '_sys_menu_title_view_actions', 'bx_podcasts_view_actions', 'bx_podcasts', 15, 0, 1, 'BxPodcastsMenuViewActions', 'modules/boonex/podcasts/classes/BxPodcastsMenuViewActions.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view_actions', 'bx_podcasts', '_sys_menu_set_title_view_actions', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view_actions', 'bx_podcasts', 'add-episodes-to-podcast', '_bx_podcasts_menu_item_title_system_add_images', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 10),
('bx_podcasts_view_actions', 'bx_podcasts', 'edit-podcast', '_bx_podcasts_menu_item_title_system_edit_entry', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 20),
('bx_podcasts_view_actions', 'bx_podcasts', 'delete-podcast', '_bx_podcasts_menu_item_title_system_delete_entry', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 30),
('bx_podcasts_view_actions', 'bx_podcasts', 'approve', '_sys_menu_item_title_system_va_approve', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 40),
('bx_podcasts_view_actions', 'bx_podcasts', 'set-badges', '_sys_menu_item_title_system_set_badges', '_sys_menu_item_title_set_badges', 'javascript:void(0)', 'bx_menu_popup(''sys_set_badges'', window, {}, {module: ''bx_podcasts'', content_id: {content_id}});', '', 'circle-check', '', '', 0, 2147483647, 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:19:"is_badges_avaliable";}', 1, 0, 50),
('bx_podcasts_view_actions', 'bx_podcasts', 'comment', '_sys_menu_item_title_system_va_comment', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 200),
('bx_podcasts_view_actions', 'bx_podcasts', 'view', '_sys_menu_item_title_system_va_view', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 210),
('bx_podcasts_view_actions', 'bx_podcasts', 'vote', '_sys_menu_item_title_system_va_vote', '', '', '', '', '', '', '', 0, 2147483647, '', 0, 0, 220),
('bx_podcasts_view_actions', 'bx_podcasts', 'reaction', '_sys_menu_item_title_system_va_reaction', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 225),
('bx_podcasts_view_actions', 'bx_podcasts', 'score', '_sys_menu_item_title_system_va_score', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 230),
('bx_podcasts_view_actions', 'bx_podcasts', 'favorite', '_sys_menu_item_title_system_va_favorite', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 240),
('bx_podcasts_view_actions', 'bx_podcasts', 'feature', '_sys_menu_item_title_system_va_feature', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 250),
('bx_podcasts_view_actions', 'bx_podcasts', 'repost', '_sys_menu_item_title_system_va_repost', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 260),
('bx_podcasts_view_actions', 'bx_podcasts', 'report', '_sys_menu_item_title_system_va_report', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 270),
('bx_podcasts_view_actions', 'bx_podcasts', 'notes', '_sys_menu_item_title_system_va_notes', '_sys_menu_item_title_va_notes', 'javascript:void(0)', 'javascript:bx_get_notes(this,  ''{module_uri}'', {content_id});', '', 'triangle-exclamation-point', '', '', 0, 2147483647, '', 1, 0, 280),
('bx_podcasts_view_actions', 'bx_podcasts', 'audit', '_sys_menu_item_title_system_va_audit', '_sys_menu_item_title_va_audit', 'page.php?i=dashboard-audit&module=bx_podcasts&content_id={content_id}', '', '', 'rotate-ccw-clock', '', '', 0, 192, '', 1, 0, 290),
('bx_podcasts_view_actions', 'bx_podcasts', 'social-sharing', '_sys_menu_item_title_system_social_sharing', '_sys_menu_item_title_social_sharing', 'javascript:void(0)', 'oBxDolPage.share(this, \'{url_encoded}\')', '', 'share', '', '', 0, 2147483647, '', 1, 0, 300),
('bx_podcasts_view_actions', 'bx_podcasts', 'more-auto', '_sys_menu_item_title_system_va_more_auto', '_sys_menu_item_title_va_more_auto', 'javascript:void(0)', '', '', 'ellipsis-vertical', '', '', 0, 2147483647, '', 1, 0, 9999);


-- MENU: actions menu for view media
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_media', '_bx_podcasts_menu_title_view_media', 'bx_podcasts_view_media', 'bx_podcasts', 9, 0, 1, 'BxPodcastsMenuView', 'modules/boonex/podcasts/classes/BxPodcastsMenuView.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view_media', 'bx_podcasts', '_bx_podcasts_menu_set_title_view_media', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view_media', 'bx_podcasts', 'add-episodes-to-podcast', '_bx_podcasts_menu_item_title_system_add_images', '_bx_podcasts_menu_item_title_add_images', 'page.php?i=add-episodes&id={content_id}', '', '', 'plus', '', 2147483647, 1, 0, 10),
('bx_podcasts_view_media', 'bx_podcasts', 'edit-podcast', '_bx_podcasts_menu_item_title_system_edit_podcast', '_bx_podcasts_menu_item_title_edit_podcast', 'page.php?i=edit-podcast&id={content_id}', '', '', 'pencil-line', '', 2147483647, 1, 0, 20),
('bx_podcasts_view_media', 'bx_podcasts', 'edit-episode', '_bx_podcasts_menu_item_title_system_edit_image', '_bx_podcasts_menu_item_title_edit_image', 'javascript:void(0)', 'javascript:{js_object}.editMedia(this, {media_id});', '', 'pencil-line', '', 2147483647, 1, 0, 30),
('bx_podcasts_view_media', 'bx_podcasts', 'delete-episode', '_bx_podcasts_menu_item_title_system_delete_image', '_bx_podcasts_menu_item_title_delete_image', 'javascript:void(0)', 'javascript:{js_object}.deleteMedia(this, {media_id});', '', 'x', '', 2147483647, 1, 0, 40),
('bx_podcasts_view_media', 'bx_podcasts', 'move-episode', '_bx_podcasts_menu_item_title_system_move_image', '_bx_podcasts_menu_item_title_move_image', 'javascript:void(0)', 'javascript:{js_object}.moveMedia(this, {media_id});', '', 'repeat', '', 2147483647, 1, 0, 50);


-- MENU: all actions menu for view media page 
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_actions_media', '_bx_podcasts_menu_title_view_actions_media', 'bx_podcasts_view_actions_media', 'bx_podcasts', 15, 0, 1, 'BxPodcastsMenuViewActionsMedia', 'modules/boonex/podcasts/classes/BxPodcastsMenuViewActionsMedia.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view_actions_media', 'bx_podcasts', '_bx_podcasts_menu_set_title_view_actions_media', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view_actions_media', 'bx_podcasts', 'add-episodes-to-podcast', '_bx_podcasts_menu_item_title_system_add_images', '', '', '', '', '', '', '', 0, 2147483647, 0, 0, 10),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'edit-podcast', '_bx_podcasts_menu_item_title_system_edit_podcast', '', '', '', '', '', '', '', 0, 2147483647, 0, 0, 20),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'edit-episode', '_bx_podcasts_menu_item_title_system_edit_image', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 30),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'delete-episode', '_bx_podcasts_menu_item_title_system_delete_image', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 40),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'move-episode', '_bx_podcasts_menu_item_title_system_move_image', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 50),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'comment', '_sys_menu_item_title_system_va_comment', '', '', '', '', '', '', '', 0, 2147483647, 0, 0, 200),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'view', '_sys_menu_item_title_system_va_view', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 210),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'vote', '_sys_menu_item_title_system_va_vote', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 220),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'score', '_sys_menu_item_title_system_va_score', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 230),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'favorite', '_sys_menu_item_title_system_va_favorite', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 240),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'feature', '_sys_menu_item_title_system_va_feature', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 250),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'report', '_sys_menu_item_title_system_va_report', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 260),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'social-sharing', '_sys_menu_item_title_system_social_sharing', '_sys_menu_item_title_social_sharing', 'javascript:void(0)', 'oBxDolPage.share(this, \'{url_encoded}\')', '', 'share', '', '', 0, 2147483647, 1, 0, 300),
('bx_podcasts_view_actions_media', 'bx_podcasts', 'more-auto', '_sys_menu_item_title_system_va_more_auto', '_sys_menu_item_title_va_more_auto', 'javascript:void(0)', '', '', 'ellipsis-vertical', '', '', 0, 2147483647, 1, 0, 9999);

-- MENU: actions menu for media unit
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_actions_media_unit', '_bx_podcasts_menu_title_view_actions_media_unit', 'bx_podcasts_view_actions_media_unit', 'bx_podcasts', 15, 0, 1, 'BxPodcastsMenuViewActionsMedia', 'modules/boonex/podcasts/classes/BxPodcastsMenuViewActionsMedia.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', '_bx_podcasts_menu_set_title_view_actions_media_unit', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'comment', '_sys_menu_item_title_system_va_comment', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 200),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'view', '_sys_menu_item_title_system_va_view', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 210),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'vote', '_sys_menu_item_title_system_va_vote', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 220),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'score', '_sys_menu_item_title_system_va_score', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 230),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'favorite', '_sys_menu_item_title_system_va_favorite', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 240),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'feature', '_sys_menu_item_title_system_va_feature', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 250),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'report', '_sys_menu_item_title_system_va_report', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 260),
('bx_podcasts_view_actions_media_unit', 'bx_podcasts', 'more-auto', '_sys_menu_item_title_system_va_more_auto', '_sys_menu_item_title_va_more_auto', 'javascript:void(0)', '', '', 'ellipsis-vertical', '', '', 0, 2147483647, 1, 0, 9999);

-- MENU: actions menu for my entries
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_my', '_bx_podcasts_menu_title_entries_my', 'bx_podcasts_my', 'bx_podcasts', 9, 0, 1, 'BxPodcastsMenu', 'modules/boonex/podcasts/classes/BxPodcastsMenu.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_my', 'bx_podcasts', '_bx_podcasts_menu_set_title_entries_my', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_my', 'bx_podcasts', 'create-podcast', '_bx_podcasts_menu_item_title_system_create_entry', '_bx_podcasts_menu_item_title_create_entry', 'page.php?i=create-podcast', '', '', 'layers-plus', '', 2147483647, 1, 0, 0);

-- MENU: module sub-menu
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_submenu', '_bx_podcasts_menu_title_submenu', 'bx_podcasts_submenu', 'bx_podcasts', 8, 0, 1, '', '');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_submenu', 'bx_podcasts', '_bx_podcasts_menu_set_title_submenu', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-home', '_bx_podcasts_menu_item_title_system_entries_recent', '_bx_podcasts_menu_item_title_entries_recent', 'page.php?i=podcasts-home', '', '', '', '', 2147483647, 1, 1, 1),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-popular', '_bx_podcasts_menu_item_title_system_entries_popular', '_bx_podcasts_menu_item_title_entries_popular', 'page.php?i=podcasts-popular', '', '', '', '', 2147483647, 1, 1, 2),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-top', '_bx_podcasts_menu_item_title_system_entries_top', '_bx_podcasts_menu_item_title_entries_top', 'page.php?i=podcasts-top', '', '', '', '', 2147483647, 1, 1, 3),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-popular-media', '_bx_podcasts_menu_item_title_system_entries_popular_media', '_bx_podcasts_menu_item_title_entries_popular_media', 'page.php?i=podcasts-popular-media', '', '', '', '', 2147483647, 1, 1, 4),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-top-media', '_bx_podcasts_menu_item_title_system_entries_top_media', '_bx_podcasts_menu_item_title_entries_top_media', 'page.php?i=podcasts-top-media', '', '', '', '', 2147483647, 1, 1, 5),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-search', '_bx_podcasts_menu_item_title_system_entries_search', '_bx_podcasts_menu_item_title_entries_search', 'page.php?i=podcasts-search', '', '', '', '', 2147483647, 0, 1, 6),
('bx_podcasts_submenu', 'bx_podcasts', 'podcasts-manage', '_bx_podcasts_menu_item_title_system_entries_manage', '_bx_podcasts_menu_item_title_entries_manage', 'page.php?i=podcasts-manage', '', '', '', '', 2147483646, 1, 1, 7);

-- MENU: sub-menu for view entry
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_view_submenu', '_bx_podcasts_menu_title_view_entry_submenu', 'bx_podcasts_view_submenu', 'bx_podcasts', 8, 0, 1, 'BxPodcastsMenuView', 'modules/boonex/podcasts/classes/BxPodcastsMenuView.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_view_submenu', 'bx_podcasts', '_bx_podcasts_menu_set_title_view_entry_submenu', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('bx_podcasts_view_submenu', 'bx_podcasts', 'view-podcast', '_bx_podcasts_menu_item_title_system_view_entry', '_bx_podcasts_menu_item_title_view_entry_submenu_entry', 'page.php?i=view-podcast&id={content_id}', '', '', '', '', 2147483647, 0, 0, 1),
('bx_podcasts_view_submenu', 'bx_podcasts', 'view-podcast-comments', '_bx_podcasts_menu_item_title_system_view_entry_comments', '_bx_podcasts_menu_item_title_view_entry_submenu_comments', 'page.php?i=view-podcast-comments&id={content_id}', '', '', '', '', 2147483647, 0, 0, 2);

-- MENU: custom menu for snippet meta info
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_snippet_meta', '_sys_menu_title_snippet_meta', 'bx_podcasts_snippet_meta', 'bx_podcasts', 15, 0, 1, 'BxPodcastsMenuSnippetMeta', 'modules/boonex/podcasts/classes/BxPodcastsMenuSnippetMeta.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_snippet_meta', 'bx_podcasts', '_sys_menu_set_title_snippet_meta', 0);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`) VALUES 
('bx_podcasts_snippet_meta', 'bx_podcasts', 'date', '_sys_menu_item_title_system_sm_date', '_sys_menu_item_title_sm_date', '', '', '', '', '', 2147483647, 1, 0, 1, 1),
('bx_podcasts_snippet_meta', 'bx_podcasts', 'author', '_sys_menu_item_title_system_sm_author', '_sys_menu_item_title_sm_author', '', '', '', '', '', 2147483647, 1, 0, 1, 2),
('bx_podcasts_snippet_meta', 'bx_podcasts', 'tags', '_sys_menu_item_title_system_sm_tags', '_sys_menu_item_title_sm_tags', '', '', '', '', '', 2147483647, 0, 0, 1, 3),
('bx_podcasts_snippet_meta', 'bx_podcasts', 'views', '_sys_menu_item_title_system_sm_views', '_sys_menu_item_title_sm_views', '', '', '', '', '', 2147483647, 0, 0, 1, 4),
('bx_podcasts_snippet_meta', 'bx_podcasts', 'comments', '_sys_menu_item_title_system_sm_comments', '_sys_menu_item_title_sm_comments', '', '', '', '', '', 2147483647, 0, 0, 1, 5),
('bx_podcasts_snippet_meta', 'bx_podcasts', 'items', '_bx_podcasts_menu_item_title_system_sm_items', '_bx_podcasts_menu_item_title_sm_items', '', '', '', '', '', 2147483647, 0, 0, 1, 6);

-- MENU: profile stats
SET @iNotifMenuOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_menu_items` WHERE `set_name` = 'sys_profile_stats' AND `active` = 1 LIMIT 1);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES
('sys_profile_stats', 'bx_podcasts', 'profile-stats-my-podcasts', '_bx_podcasts_menu_item_title_system_manage_my_podcasts', '_bx_podcasts_menu_item_title_manage_my_podcasts', 'page.php?i=podcasts-author&profile_id={member_id}', '', '_self', 'image', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:41:"get_menu_addon_manage_tools_profile_stats";}', '', 2147483646, 1, 0, @iNotifMenuOrder + 1);

-- MENU: manage tools submenu
INSERT INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_menu_manage_tools', '_bx_podcasts_menu_title_manage_tools', 'bx_podcasts_menu_manage_tools', 'bx_podcasts', 6, 0, 1, 'BxPodcastsMenuManageTools', 'modules/boonex/podcasts/classes/BxPodcastsMenuManageTools.php');

INSERT INTO `sys_menu_sets`(`set_name`, `module`, `title`, `deletable`) VALUES 
('bx_podcasts_menu_manage_tools', 'bx_podcasts', '_bx_podcasts_menu_set_title_manage_tools', 0);

--INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
--('bx_podcasts_menu_manage_tools', 'bx_podcasts', 'delete-with-content', '_bx_podcasts_menu_item_title_system_delete_with_content', '_bx_podcasts_menu_item_title_delete_with_content', 'javascript:void(0)', 'javascript:{js_object}.onClickDeleteWithContent({content_id});', '_self', 'far trash-alt', '', 128, 1, 0, 0);

-- MENU: dashboard manage tools
SET @iManageMenuOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_menu_items` WHERE `set_name`='sys_account_dashboard_manage_tools' LIMIT 1);
INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('sys_account_dashboard_manage_tools', 'bx_podcasts', 'podcasts-administration', '_bx_podcasts_menu_item_title_system_admt_podcasts', '_bx_podcasts_menu_item_title_admt_podcasts', 'page.php?i=podcasts-administration', '', '_self', 'image', 'a:2:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:27:"get_menu_addon_manage_tools";}', '', 192, 1, 0, @iManageMenuOrder + 1);

-- MENU: add menu item to profiles modules (trigger* menu sets are processed separately upon modules enable/disable)
INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`) VALUES 
('trigger_profile_view_submenu', 'bx_podcasts', 'podcasts-author', '_bx_podcasts_menu_item_title_system_view_entries_author', '_bx_podcasts_menu_item_title_view_entries_author', 'page.php?i=podcasts-author&profile_id={profile_id}', '', '', 'image', '', 2147483647, 1, 0, 0),
('trigger_group_view_submenu', 'bx_podcasts', 'podcasts-context', '_bx_podcasts_menu_item_title_system_view_entries_in_context', '_bx_podcasts_menu_item_title_view_entries_in_context', 'page.php?i=podcasts-context&profile_id={profile_id}', '', '', 'image', '', 2147483647, 1, 0, 0);


-- PRIVACY 
INSERT INTO `sys_objects_privacy` (`object`, `module`, `action`, `title`, `default_group`, `table`, `table_field_id`, `table_field_author`, `override_class_name`, `override_class_file`) VALUES
('bx_podcasts_allow_view_to', 'bx_podcasts', 'view', '_bx_podcasts_form_entry_input_allow_view_to', '3', 'bx_podcasts_podcasts', 'id', 'author', '', ''),
('bx_podcasts_allow_view_favorite_list', 'bx_podcasts', 'view_favorite_list', '_bx_podcasts_form_entry_input_allow_view_favorite_list', '3', 'bx_podcasts_favorites_lists', 'id', 'author_id', '', '');


-- ACL
SET @newSearchAction = NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module` = 'bx_podcasts' AND `Name` = 'custom search');
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'bx_podcasts', 'custom search', '_sys_acl_action_custom_search', '', 1, 0 FROM DUAL WHERE @newSearchAction;
INSERT INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT `ID`, LAST_INSERT_ID() FROM `sys_acl_levels` WHERE @newSearchAction;

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'create entry', NULL, '_bx_podcasts_acl_action_create_entry', '', 1, 3);
SET @iIdActionEntryCreate = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'delete entry', NULL, '_bx_podcasts_acl_action_delete_entry', '', 1, 3);
SET @iIdActionEntryDelete = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'view entry', NULL, '_bx_podcasts_acl_action_view_entry', '', 1, 0);
SET @iIdActionEntryView = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'set thumb', NULL, '_bx_podcasts_acl_action_set_thumb', '', 1, 3);
SET @iIdActionSetThumb = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'edit any entry', NULL, '_bx_podcasts_acl_action_edit_any_entry', '', 1, 3);
SET @iIdActionEntryEditAny = LAST_INSERT_ID();

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`) VALUES
('bx_podcasts', 'delete any entry', NULL, '_bx_podcasts_acl_action_delete_any_entry', '', 1, 3);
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
(@iStandard, @iIdActionEntryCreate),
(@iModerator, @iIdActionEntryCreate),
(@iAdministrator, @iIdActionEntryCreate),
(@iPremium, @iIdActionEntryCreate),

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
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) VALUES
('bx_podcasts', '_bx_podcasts', @iSearchOrder + 1, 1, 'BxPodcastsSearchResult', 'modules/boonex/podcasts/classes/BxPodcastsSearchResult.php'),
('bx_podcasts_cmts', '_bx_podcasts_cmts', @iSearchOrder + 2, 1, 'BxPodcastsCmtsSearchResult', 'modules/boonex/podcasts/classes/BxPodcastsCmtsSearchResult.php'),
('bx_podcasts_media', '_bx_podcasts_media', @iSearchOrder + 3, 1, 'BxPodcastsSearchResultMedia', 'modules/boonex/podcasts/classes/BxPodcastsSearchResultMedia.php'),
('bx_podcasts_media_cmts', '_bx_podcasts_media_cmts', @iSearchOrder + 4, 1, 'BxPodcastsCmtsSearchResultMedia', 'modules/boonex/podcasts/classes/BxPodcastsCmtsSearchResultMedia.php'),
('bx_podcasts_media_camera', '_bx_podcasts_media', @iSearchOrder + 5, 0, 'BxPodcastsSearchResultMediaCamera', 'modules/boonex/podcasts/classes/BxPodcastsSearchResultMediaCamera.php');


-- METATAGS
INSERT INTO `sys_objects_metatags` (`object`, `module`, `table_keywords`, `table_locations`, `table_mentions`, `override_class_name`, `override_class_file`) VALUES
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_meta_keywords', 'bx_podcasts_meta_locations', 'bx_podcasts_meta_mentions', '', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_meta_keywords_media', '', '', '', ''),
('bx_podcasts_media_camera', 'bx_podcasts', 'bx_podcasts_meta_keywords_media_camera', '', '', '', '');


-- STATS
SET @iMaxOrderStats = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_statistics`);
INSERT INTO `sys_statistics` (`module`, `name`, `title`, `link`, `icon`, `query`, `order`) VALUES 
('bx_podcasts', 'bx_podcasts', '_bx_podcasts', 'page.php?i=podcasts-home', 'image', 'SELECT COUNT(*) FROM `bx_podcasts_podcasts` WHERE 1 AND `status` = ''active'' AND `status_admin` = ''active''', @iMaxOrderStats + 1),
('bx_podcasts', 'bx_podcasts_media', '_bx_podcasts_media', '', 'image', 'SELECT COUNT(*) FROM `bx_podcasts_files` WHERE 1', @iMaxOrderStats + 2);


-- CHARTS
SET @iMaxOrderCharts = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_objects_chart`);
INSERT INTO `sys_objects_chart` (`object`, `title`, `table`, `field_date_ts`, `field_date_dt`, `field_status`, `query`, `active`, `order`, `class_name`, `class_file`) VALUES
('bx_podcasts_growth', '_bx_podcasts_chart_growth', 'bx_podcasts_podcasts', 'added', '', 'status,status_admin', '', 1, @iMaxOrderCharts + 1, 'BxDolChartGrowth', ''),
('bx_podcasts_growth_speed', '_bx_podcasts_chart_growth_speed', 'bx_podcasts_podcasts', 'added', '', 'status,status_admin', '', 1, @iMaxOrderCharts + 2, 'BxDolChartGrowthSpeed', ''),
('bx_podcasts_growth_media', '_bx_podcasts_chart_growth_media', 'bx_podcasts_files', 'added', '', '', '', 1, @iMaxOrderCharts + 3, 'BxDolChartGrowth', ''),
('bx_podcasts_growth_speed_media', '_bx_podcasts_chart_growth_speed_media', 'bx_podcasts_files', 'added', '', '', '', 1, @iMaxOrderCharts + 4, 'BxDolChartGrowthSpeed', '');


-- GRIDS: moderation tools
INSERT INTO `sys_objects_grid` (`object`, `source_type`, `source`, `table`, `field_id`, `field_order`, `field_active`, `paginate_url`, `paginate_per_page`, `paginate_simple`, `paginate_get_start`, `paginate_get_per_page`, `filter_fields`, `filter_fields_translatable`, `filter_mode`, `sorting_fields`, `sorting_fields_translatable`, `visible_for_levels`, `override_class_name`, `override_class_file`) VALUES
('bx_podcasts_administration', 'Sql', 'SELECT * FROM `bx_podcasts_podcasts` WHERE 1 ', 'bx_podcasts_podcasts', 'id', 'added', 'status_admin', '', 20, NULL, 'start', '', 'title,text', '', 'like', 'reports', '', 192, 'BxPodcastsGridAdministration', 'modules/boonex/podcasts/classes/BxPodcastsGridAdministration.php'),
('bx_podcasts_common', 'Sql', 'SELECT * FROM `bx_podcasts_podcasts` WHERE 1 ', 'bx_podcasts_podcasts', 'id', 'added', 'status', '', 20, NULL, 'start', '', 'title,text', '', 'like', '', '', 2147483647, 'BxPodcastsGridCommon', 'modules/boonex/podcasts/classes/BxPodcastsGridCommon.php');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`) VALUES
('bx_podcasts_administration', 'checkbox', '_sys_select', '2%', 0, '', '', 1),
('bx_podcasts_administration', 'switcher', '_bx_podcasts_grid_column_title_adm_active', '8%', 0, '', '', 2),
('bx_podcasts_administration', 'reports', '_sys_txt_reports_title', '5%', 0, '', '', 3),
('bx_podcasts_administration', 'title', '_bx_podcasts_grid_column_title_adm_title', '25%', 0, '', '', 4),
('bx_podcasts_administration', 'added', '_bx_podcasts_grid_column_title_adm_added', '20%', 1, '25', '', 5),
('bx_podcasts_administration', 'author', '_bx_podcasts_grid_column_title_adm_author', '20%', 0, '25', '', 6),
('bx_podcasts_administration', 'actions', '', '20%', 0, '', '', 7),

('bx_podcasts_common', 'checkbox', '_sys_select', '2%', 0, '', '', 1),
('bx_podcasts_common', 'switcher', '', '8%', 0, '', '', 2),
('bx_podcasts_common', 'title', '_bx_podcasts_grid_column_title_adm_title', '40%', 0, '', '', 3),
('bx_podcasts_common', 'added', '_bx_podcasts_grid_column_title_adm_added', '15%', 1, '25', '', 4),
('bx_podcasts_common', 'status_admin', '_bx_podcasts_grid_column_title_adm_status_admin', '15%', 0, '16', '', 5),
('bx_podcasts_common', 'actions', '', '20%', 0, '', '', 6);

INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`) VALUES
('bx_podcasts_administration', 'bulk', 'delete', '_bx_podcasts_grid_action_title_adm_delete', '', 0, 1, 1),
('bx_podcasts_administration', 'bulk', 'clear_reports', '_bx_podcasts_grid_action_title_adm_clear_reports', '', 0, 1, 2),
('bx_podcasts_administration', 'single', 'edit', '_bx_podcasts_grid_action_title_adm_edit', 'pencil-line', 1, 0, 1),
('bx_podcasts_administration', 'single', 'delete', '_bx_podcasts_grid_action_title_adm_delete', 'x', 1, 1, 2),
('bx_podcasts_administration', 'single', 'settings', '_bx_podcasts_grid_action_title_adm_more_actions', 'settings', 1, 0, 3),
('bx_podcasts_administration', 'single', 'audit_content', '_bx_podcasts_grid_action_title_adm_audit_content', 'search', 1, 0, 4),
('bx_podcasts_administration', 'single', 'clear_reports', '_bx_podcasts_grid_action_title_adm_clear_reports', 'eraser', 1, 0, 5),
('bx_podcasts_common', 'bulk', 'delete', '_bx_podcasts_grid_action_title_adm_delete', '', 0, 1, 1),
('bx_podcasts_common', 'single', 'edit', '_bx_podcasts_grid_action_title_adm_edit', 'pencil-line', 1, 0, 1),
('bx_podcasts_common', 'single', 'delete', '_bx_podcasts_grid_action_title_adm_delete', 'x', 1, 1, 2),
('bx_podcasts_common', 'single', 'settings', '_bx_podcasts_grid_action_title_adm_more_actions', 'settings', 1, 0, 3);


-- UPLOADERS
INSERT INTO `sys_objects_uploader` (`object`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_podcasts_html5', 1, 'BxPodcastsUploaderHTML5', 'modules/boonex/podcasts/classes/BxPodcastsUploaderHTML5.php'),
('bx_podcasts_record_video', 1, 'BxPodcastsUploaderRecordVideo', 'modules/boonex/podcasts/classes/BxPodcastsUploaderRecordVideo.php'),
('bx_podcasts_crop', 1, 'BxPodcastsUploaderCrop', 'modules/boonex/podcasts/classes/BxPodcastsUploaderCrop.php');


-- ALERTS
INSERT INTO `sys_alerts_handlers` (`name`, `class`, `file`, `service_call`) VALUES 
('bx_podcasts', 'BxPodcastsAlertsResponse', 'modules/boonex/podcasts/classes/BxPodcastsAlertsResponse.php', '');
SET @iHandler := LAST_INSERT_ID();

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`) VALUES
('system', 'save_setting', @iHandler),
('profile', 'delete', @iHandler),

('bx_podcasts_files', 'file_deleted', @iHandler),
('bx_podcasts_video_mp4', 'transcoded', @iHandler);


-- CRON
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`) VALUES
('bx_podcasts_import', '*/5 * * * *', 'BxPodcastsCronImport', 'modules/boonex/podcasts/classes/BxPodcastsCronImport.php', '');
