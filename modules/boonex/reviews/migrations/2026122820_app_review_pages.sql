-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_create_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_create_entry' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"entity_create";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_edit_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_edit_entry' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:11:"entity_edit";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_delete_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_delete_entry' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"entity_delete";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_info' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:11:"entity_info";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_context' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:14:"entity_context";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_voting_options' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:21:"entity_voting_options";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_location' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:4:{s:6:"module";s:6:"system";s:6:"method";s:13:"locations_map";s:6:"params";a:2:{i:0;s:10:"bx_reviews";i:1;s:4:"{id}";}s:5:"class";s:20:"TemplServiceMetatags";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_author' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"entity_author";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_text' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:17:"entity_text_block";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_all_actions' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:18:"entity_all_actions";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_attachments' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:18:"entity_attachments";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_polls' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:12:"entity_polls";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_comments' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:15:"entity_comments";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_featured_entries_view_extended' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:15:"browse_featured";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_view_entry_comments' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entry_comments_link' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:15:"entity_comments";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_popular' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_popular_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:14:"browse_popular";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_top' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_top_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:10:"browse_top";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_updated' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_updated_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:14:"browse_updated";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;s:13:"ajax_paginate";b:0;}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_author' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entries_actions' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:18:"my_entries_actions";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_author' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_favorites_of_author' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:21:"browse_favorite_lists";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:8:"showcase";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_author' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entries_of_author' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"browse_author";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_author' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entries_in_context' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:14:"browse_context";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_favorites' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_favorites_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:15:"browse_favorite";s:6:"params";a:2:{s:10:"profile_id";s:12:"{profile_id}";s:6:"params";a:3:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:0;s:13:"ajax_paginate";b:0;}}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_favorites' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_favorites_entries_info' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:19:"favorites_list_info";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_favorites' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_favorites_entries_actions' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:22:"favorites_list_actions";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_context' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_entries_in_context' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:14:"browse_context";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_home' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_featured_entries_view_extended' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:15:"browse_featured";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_home' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_recent_entries_view_extended' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"browse_public";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_home' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_reviewed_content' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:23:"browse_reviewed_content";}';
UPDATE `sys_pages_blocks` SET `active_api`=1, `config_api`='{"use_as_filter":true}' WHERE `object`='bx_reviews_search' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_search_form' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:10:"bx_reviews";}}s:5:"class";s:27:"TemplSearchExtendedServices";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_search' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_search_results' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:10:"bx_reviews";s:10:"show_empty";b:1;}}s:5:"class";s:27:"TemplSearchExtendedServices";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_manage' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_manage' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:2:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:12:"manage_tools";}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reviews_administration' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_manage' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:12:"manage_tools";s:6:"params";a:1:{i:0;s:14:"administration";}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='trigger_page_profile_view_entry' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_my_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"browse_author";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";s:27:"bx_reviews_per_page_profile";s:13:"empty_message";b:0;}}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_organizations_view_profile' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_my_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"browse_author";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";s:27:"bx_reviews_per_page_profile";s:13:"empty_message";b:0;}}}';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_persons_view_profile' AND `module`='bx_reviews' AND `title`='_bx_reviews_page_block_title_my_entries' AND `type`='service' AND `active`=1
    AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `class`='' AND `deletable`=0
    AND `content`='a:3:{s:6:"module";s:10:"bx_reviews";s:6:"method";s:13:"browse_author";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";s:27:"bx_reviews_per_page_profile";s:13:"empty_message";b:0;}}}';

UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site' AND `module`='bx_reviews' AND `name`='reviews-home'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_homepage' AND `module`='bx_reviews' AND `name`='reviews-home'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_add_content_links' AND `module`='bx_reviews' AND `name`='create-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=create-review';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_entry_attachments' AND `module`='bx_reviews' AND `name`='photo_html5'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_entry_attachments' AND `module`='bx_reviews' AND `name`='video_html5'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_entry_attachments' AND `module`='bx_reviews' AND `name`='video_record_video'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_entry_attachments' AND `module`='bx_reviews' AND `name`='file_html5'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_entry_attachments' AND `module`='bx_reviews' AND `name`='poll'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view' AND `module`='bx_reviews' AND `name`='edit-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=edit-review&id={content_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view' AND `module`='bx_reviews' AND `name`='delete-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=delete-review&id={content_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view' AND `module`='bx_reviews' AND `name`='approve'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='javascript:void(0)';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='edit-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='delete-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='view'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='reaction'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='score'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='favorite'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='feature'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_view_actions' AND `module`='bx_reviews' AND `name`='report'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_my' AND `module`='bx_reviews' AND `name`='create-review'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=create-review';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_submenu' AND `module`='bx_reviews' AND `name`='reviews-home'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_submenu' AND `module`='bx_reviews' AND `name`='reviews-popular'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-popular';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_submenu' AND `module`='bx_reviews' AND `name`='reviews-top'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-top';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reviews_submenu' AND `module`='bx_reviews' AND `name`='reviews-manage'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-manage';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_profile_stats' AND `module`='bx_reviews' AND `name`='profile-stats-my-reviews'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-author&profile_id={member_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_account_dashboard_manage_tools' AND `module`='bx_reviews' AND `name`='reviews-administration'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-administration';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='trigger_profile_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-author'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-author&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='trigger_group_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_organizations_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-author'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-author&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_persons_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-author'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-author&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_courses_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_events_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_groups_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_spaces_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`='' AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
