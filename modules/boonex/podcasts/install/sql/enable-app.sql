-- PAGES: 

-- PAGES: config_api
UPDATE `sys_pages_blocks` SET `config_api`='{"content_type":"browse_simple"}' WHERE `object`='bx_podcasts_view_entry' AND `title`='_bx_podcasts_page_block_title_entry_attachments';

-- PAGES: active_api
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_create_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_create_entry';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_add_images' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_add_images';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_edit_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_edit_entry';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_delete_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_delete_entry';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_text';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_attachments';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_comments';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_author';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_info';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_all_actions';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_view_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_author';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_comments';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_view_media_exif';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entry_all_actions';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_featured_entries_view_gallery_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_view_entry_comments' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_entry_comments' AND `title`='_bx_podcasts_page_block_title_entry_comments_link';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_popular' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_popular_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_popular_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_popular_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_top' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_top_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_top_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_top_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_author' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_entries_actions';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_author' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_favorites_of_author' AND `title`='_bx_podcasts_page_block_title_favorites_of_author';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_author' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_favorites_of_author_media' AND `title`='_bx_podcasts_page_block_title_favorites_of_author_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_author' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_entries_of_author' AND `title`='_bx_podcasts_page_block_title_entries_of_author';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_author' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_entries_in_context' AND `title`='_bx_podcasts_page_block_title_entries_in_context';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_favorites' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_favorites_entries' AND `title`='_bx_podcasts_page_block_title_favorites_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_favorites' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_favorites_entries_info';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_favorites' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_favorites_entries_actions';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_context' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_entries_in_context' AND `title`='_bx_podcasts_page_block_title_entries_in_context';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_home' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_updated_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_search' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_search_form';
UPDATE `sys_pages_blocks` SET `config_api`='{"use_as_filter":true}' WHERE `object`='bx_podcasts_search' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_search_form';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_search' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_search_results';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_manage' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_system_manage' AND `title`='_bx_podcasts_page_block_title_manage';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_administration' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_system_manage_administration' AND `title`='_bx_podcasts_page_block_title_manage';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_organizations_view_profile' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_my_entries' AND `title`='_bx_podcasts_page_block_title_my_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_persons_view_profile' AND `module`='bx_podcasts' AND `title_system`='_bx_podcasts_page_block_title_sys_my_entries' AND `title`='_bx_podcasts_page_block_title_my_entries';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_edit_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_edit_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_move_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_move_media';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_podcasts_delete_media' AND `module`='bx_podcasts' AND `title_system`='' AND `title`='_bx_podcasts_page_block_title_delete_media';
-- MENUS:

-- MENUS: config_api

-- MENUS: active_api
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='bx_podcasts' AND `name`='podcasts-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_homepage' AND `module`='bx_podcasts' AND `name`='podcasts-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_add_content_links' AND `module`='bx_podcasts' AND `name`='create-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_profile_stats' AND `module`='bx_podcasts' AND `name`='profile-stats-my-podcasts';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view' AND `module`='bx_podcasts' AND `name`='add-episodes-to-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view' AND `module`='bx_podcasts' AND `name`='edit-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view' AND `module`='bx_podcasts' AND `name`='delete-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view' AND `module`='bx_podcasts' AND `name`='approve';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='add-episodes-to-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='edit-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='delete-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='approve';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='view';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='reaction';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='score';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='favorite';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='feature';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='repost';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='report';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='notes';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='audit';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='social-sharing';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions' AND `module`='bx_podcasts' AND `name`='more-auto';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `name`='add-episodes-to-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `name`='edit-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `name`='edit-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `name`='delete-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_media' AND `module`='bx_podcasts' AND `name`='move-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='edit-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='delete-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='move-episode';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='view';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='vote';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='score';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='favorite';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='feature';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='report';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='social-sharing';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media' AND `module`='bx_podcasts' AND `name`='more-auto';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='comment';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='view';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='vote';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='score';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='favorite';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='feature';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='report';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_view_actions_media_unit' AND `module`='bx_podcasts' AND `name`='more-auto';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_my' AND `module`='bx_podcasts' AND `name`='create-podcast';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-popular';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-top';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-popular-media';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-top-media';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_submenu' AND `module`='bx_podcasts' AND `name`='podcasts-manage';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_snippet_meta' AND `module`='bx_podcasts' AND `name`='date';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_podcasts_snippet_meta' AND `module`='bx_podcasts' AND `name`='author';
